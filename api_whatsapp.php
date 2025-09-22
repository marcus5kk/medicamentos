<?php
// API para integração com WhatsApp - Sistema de Lembretes
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once 'config.php';

function getMedicamentosHorario($pdo) {
    $hora_atual = date('H:i');
    $dia_semana = date('w') + 1; // Domingo = 1, Segunda = 2, etc.
    
    $sql = "
        SELECT DISTINCT
            u.whatsapp,
            u.nome_completo,
            m.id as medicamento_id,
            m.nome_medicamento,
            m.dosagem,
            m.medida,
            m.quantidade_atual,
            m.quantidade_por_dose,
            hm.horario,
            u.id as usuario_id
        FROM usuarios u
        JOIN medicamentos m ON u.id = m.usuario_id
        JOIN horarios_medicamentos hm ON m.id = hm.medicamento_id
        WHERE m.ativo = TRUE 
        AND hm.ativo = TRUE
        AND u.whatsapp IS NOT NULL 
        AND u.whatsapp != ''
        AND TIME(hm.horario) = ?
        AND hm.dias_semana LIKE ?
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$hora_atual, "%{$dia_semana}%"]);
    $medicamentos = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'medicamentos' => $medicamentos,
        'hora_atual' => $hora_atual,
        'dia_semana' => $dia_semana
    ]);
}

function criarLembrete($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['usuario_id'], $input['medicamento_id'], $input['mensagem'], $input['telefone'])) {
        echo json_encode(['success' => false, 'error' => 'Dados incompletos']);
        return;
    }
    
    // Se não especificado, usar 'lembrete' como padrão
    $tipo_mensagem = isset($input['tipo_mensagem']) ? $input['tipo_mensagem'] : 'lembrete';
    
    try {
        $sql = "INSERT INTO historico_mensagens (usuario_id, medicamento_id, tipo_mensagem, mensagem, telefone, status) 
                VALUES (?, ?, ?, ?, ?, 'pendente')";
        
        $stmt = $pdo->prepare($sql);
        $success = $stmt->execute([
            $input['usuario_id'],
            $input['medicamento_id'],
            $tipo_mensagem,
            $input['mensagem'],
            $input['telefone']
        ]);
        
        echo json_encode([
            'success' => $success,
            'id' => $success ? $pdo->lastInsertId() : null
        ]);
        
    } catch (PDOException $e) {
        // Log do erro para debug
        error_log("Erro ao criar lembrete: " . $e->getMessage());
        
        // Se for erro de charset, tentar versão sem emojis
        if (strpos($e->getMessage(), 'Incorrect string value') !== false) {
            $mensagem_sem_emoji = preg_replace('/[\x{1F600}-\x{1F64F}]|[\x{1F300}-\x{1F5FF}]|[\x{1F680}-\x{1F6FF}]|[\x{1F1E0}-\x{1F1FF}]|[\x{2600}-\x{26FF}]|[\x{2700}-\x{27BF}]/u', '', $input['mensagem']);
            
            try {
                $stmt = $pdo->prepare($sql);
                $success = $stmt->execute([
                    $input['usuario_id'],
                    $input['medicamento_id'],
                    $tipo_mensagem,
                    $mensagem_sem_emoji,
                    $input['telefone']
                ]);
                
                echo json_encode([
                    'success' => $success,
                    'id' => $success ? $pdo->lastInsertId() : null,
                    'warning' => 'Emojis removidos devido a limitação do banco'
                ]);
                return;
            } catch (PDOException $e2) {
                // Se ainda falhar, retornar erro
            }
        }
        
        echo json_encode([
            'success' => false, 
            'error' => 'Erro ao salvar lembrete: ' . $e->getMessage()
        ]);
    }
}

function marcarMensagemEnviada($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['mensagem_id'], $input['status'])) {
        echo json_encode(['success' => false, 'error' => 'Dados incompletos']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Atualizar status da mensagem apenas se ainda não foi processada
        $sql = "UPDATE historico_mensagens SET status = ?, data_envio = CURRENT_TIMESTAMP WHERE id = ? AND status != 'enviado'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$input['status'], $input['mensagem_id']]);
        $linhas_afetadas = $stmt->rowCount();
        
        // Só debitar estoque se mensagem foi realmente marcada como enviada agora (não estava enviada antes)
        if ($input['status'] === 'enviado' && $linhas_afetadas > 0) {
            // Buscar informações do medicamento associado à mensagem (incluindo unidade de medida)
            $sql_med = "SELECT m.id, m.quantidade_atual, m.quantidade_por_dose, m.tipo, m.nome_medicamento, m.medida, hm.tipo_mensagem
                        FROM historico_mensagens hm 
                        JOIN medicamentos m ON hm.medicamento_id = m.id 
                        WHERE hm.id = ? AND hm.tipo_mensagem = 'lembrete' FOR UPDATE";
            $stmt_med = $pdo->prepare($sql_med);
            $stmt_med->execute([$input['mensagem_id']]);
            $medicamento = $stmt_med->fetch();
            
            // Debitar estoque para medicamentos contínuos e de período
            if ($medicamento && in_array($medicamento['tipo'], ['continuo', 'periodo'])) {
                $quantidade_por_dose = $medicamento['quantidade_por_dose'] ?? 1.00;
                
                // Conversão especial para gotas: 1 gota = 0,05ml
                // Se a unidade for gota(s), converter para ml para desconto do estoque
                if (($medicamento['medida'] ?? 'comprimido(s)') === 'gota(s)') {
                    $quantidade_descontar = $quantidade_por_dose * 0.05; // Converter gotas para ml
                    error_log("Conversão de gotas: {$quantidade_por_dose} gotas = {$quantidade_descontar}ml - {$medicamento['nome_medicamento']}");
                } else {
                    $quantidade_descontar = $quantidade_por_dose;
                }
                
                $nova_quantidade = max(0, $medicamento['quantidade_atual'] - $quantidade_descontar);
                
                // Atualizar quantidade atual do medicamento
                $sql_update = "UPDATE medicamentos SET quantidade_atual = ? WHERE id = ?";
                $stmt_update = $pdo->prepare($sql_update);
                $stmt_update->execute([$nova_quantidade, $medicamento['id']]);
                
                // Registrar movimentação no controle de estoque
                $sql_estoque = "INSERT INTO controle_estoque (medicamento_id, quantidade_anterior, quantidade_atual, motivo, observacoes) 
                               VALUES (?, ?, ?, 'uso', ?)";
                $stmt_estoque = $pdo->prepare($sql_estoque);
                
                // Observação detalhada incluindo conversão de gotas se aplicável
                if (($medicamento['medida'] ?? 'comprimido(s)') === 'gota(s)') {
                    $observacao = "Uso automático registrado pelo lembrete WhatsApp - {$medicamento['nome_medicamento']} - {$quantidade_por_dose} gotas (convertido para {$quantidade_descontar}ml)";
                } else {
                    $observacao = "Uso automático registrado pelo lembrete WhatsApp - {$medicamento['nome_medicamento']} - {$quantidade_por_dose} {$medicamento['medida']}";
                }
                
                $stmt_estoque->execute([
                    $medicamento['id'],
                    $medicamento['quantidade_atual'],
                    $nova_quantidade,
                    $observacao
                ]);
                
                error_log("Estoque debitado automaticamente: {$medicamento['nome_medicamento']} - Anterior: {$medicamento['quantidade_atual']}, Atual: {$nova_quantidade}");
            }
        }
        
        $pdo->commit();
        echo json_encode(['success' => true]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Erro ao marcar mensagem enviada e debitar estoque: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function getLembretesPendentes($pdo) {
    $sql = "
        SELECT hm.id, hm.usuario_id, hm.medicamento_id, hm.mensagem, hm.telefone, 
               u.nome_completo, m.nome_medicamento
        FROM historico_mensagens hm
        JOIN usuarios u ON hm.usuario_id = u.id
        JOIN medicamentos m ON hm.medicamento_id = m.id
        WHERE hm.status = 'pendente'
        ORDER BY hm.data_envio ASC
        LIMIT 50
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $lembretes = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'lembretes' => $lembretes
    ]);
}

// Verificar estoque baixo
function verificarEstoqueBaixo($pdo) {
    // Usar timezone brasileiro (mesmo do historico.php) para verificar se já foi enviado hoje
    $data_hoje_br = new DateTime('now', new DateTimeZone('America/Sao_Paulo'));
    $data_hoje_br_str = $data_hoje_br->format('Y-m-d');
    
    $sql = "
        SELECT u.whatsapp, u.nome_completo, m.nome_medicamento, 
               m.quantidade_atual, m.quantidade_total, m.medida, u.id as usuario_id, m.id as medicamento_id
        FROM medicamentos m
        JOIN usuarios u ON m.usuario_id = u.id
        WHERE m.ativo = TRUE 
        AND u.whatsapp IS NOT NULL 
        AND u.whatsapp != ''
        AND m.quantidade_atual <= 5
        AND m.tipo = 'continuo'
        AND NOT EXISTS (
            SELECT 1 FROM historico_mensagens hm 
            WHERE hm.medicamento_id = m.id 
            AND hm.tipo_mensagem = 'estoque_baixo' 
            AND DATE(CONVERT_TZ(hm.data_envio, '+00:00', '-03:00')) = ?
        )
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$data_hoje_br_str]);
    $estoques_baixos = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'estoques_baixos' => $estoques_baixos,
        'data_referencia_br' => $data_hoje_br_str,
        'debug_timezone' => 'America/Sao_Paulo'
    ]);
}

// Processar requisições
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$pdo = conectarBanco();

switch ($method) {
    case 'GET':
        if ($action === 'lembretes_pendentes') {
            getLembretesPendentes($pdo);
        } elseif ($action === 'medicamentos_horario') {
            getMedicamentosHorario($pdo);
        } elseif ($action === 'estoque_baixo') {
            verificarEstoqueBaixo($pdo);
        }
        break;
        
    case 'POST':
        if ($action === 'marcar_enviado') {
            marcarMensagemEnviada($pdo);
        } elseif ($action === 'criar_lembrete') {
            criarLembrete($pdo);
        }
        break;
}
?>