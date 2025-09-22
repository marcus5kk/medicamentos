<?php
require_once 'config.php';

// Verificar se usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$pdo = conectarBanco();

// Buscar dados do usuário
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

// Filtrar medicamentos baseado na empresa (se usuário for de empresa)
$medicamentos_query = "
    SELECT m.*, 
           COUNT(hm.id) as total_horarios,
           COALESCE(m.quantidade_por_dose, 1.00) as quantidade_por_dose,
           CASE 
               WHEN m.quantidade_atual <= 5 THEN 'baixo'
               WHEN m.quantidade_atual <= 10 THEN 'medio'
               ELSE 'alto'
           END as status_estoque
    FROM medicamentos m 
    LEFT JOIN horarios_medicamentos hm ON m.id = hm.medicamento_id 
    WHERE m.usuario_id = ? AND m.ativo = TRUE 
    GROUP BY m.id 
    ORDER BY m.data_cadastro DESC
";

$stmt = $pdo->prepare($medicamentos_query);
$stmt->execute([$_SESSION['usuario_id']]);
$medicamentos = $stmt->fetchAll();

// Buscar próximos horários de hoje
$hora_atual = date('H:i:s');
$stmt = $pdo->prepare("
    SELECT m.nome_medicamento, m.dosagem, hm.horario, m.quantidade_atual
    FROM medicamentos m 
    JOIN horarios_medicamentos hm ON m.id = hm.medicamento_id 
    WHERE m.usuario_id = ? AND m.ativo = TRUE AND hm.ativo = TRUE
    AND hm.horario >= ?
    ORDER BY hm.horario ASC
");
$stmt->execute([$_SESSION['usuario_id'], $hora_atual]);
$proximos_horarios = $stmt->fetchAll();

// Obter datas usando timezone brasileiro (mesmo do historico.php)
$data_hoje_br = new DateTime('now', new DateTimeZone('America/Sao_Paulo'));
$data_amanha_br = clone $data_hoje_br;
$data_amanha_br->add(new DateInterval('P1D'));
$data_depois_br = clone $data_hoje_br;
$data_depois_br->add(new DateInterval('P2D'));

$hoje_str = $data_hoje_br->format('Y-m-d');
$amanha_str = $data_amanha_br->format('Y-m-d');
$depois_str = $data_depois_br->format('Y-m-d');

// Buscar alertas de estoque baixo dos próximos 3 dias (usando timezone brasileiro)
$stmt = $pdo->prepare("
    SELECT m.nome_medicamento, m.dosagem, m.quantidade_atual, m.tipo,
           ? as data_referencia,
           ? as data_amanha,
           ? as data_depois_amanha,
           (SELECT MAX(hm.data_envio) FROM historico_mensagens hm 
            WHERE hm.medicamento_id = m.id 
            AND hm.tipo_mensagem = 'estoque_baixo' 
            AND DATE(CONVERT_TZ(hm.data_envio, '+00:00', '-03:00')) = ?) as ultimo_envio_hoje,
           (SELECT MAX(hm.data_envio) FROM historico_mensagens hm 
            WHERE hm.medicamento_id = m.id 
            AND hm.tipo_mensagem = 'estoque_baixo' 
            AND DATE(CONVERT_TZ(hm.data_envio, '+00:00', '-03:00')) = ?) as ultimo_envio_amanha,
           (SELECT MAX(hm.data_envio) FROM historico_mensagens hm 
            WHERE hm.medicamento_id = m.id 
            AND hm.tipo_mensagem = 'estoque_baixo' 
            AND DATE(CONVERT_TZ(hm.data_envio, '+00:00', '-03:00')) = ?) as ultimo_envio_depois_amanha
    FROM medicamentos m 
    WHERE m.usuario_id = ? AND m.ativo = TRUE 
    AND m.quantidade_atual <= 5
    AND m.tipo = 'continuo'
    ORDER BY m.quantidade_atual ASC
");
$stmt->execute([$hoje_str, $amanha_str, $depois_str, $hoje_str, $amanha_str, $depois_str, $_SESSION['usuario_id']]);
$alertas_base = $stmt->fetchAll();

// Calcular próximo horário de envio baseado nas regras (10:00 às 20:00)
function getProximoHorarioEnvio($data_br, $hora_atual_br = null) {
    if ($hora_atual_br === null) {
        $hora_atual_br = (int)$data_br->format('H');
    }
    
    // Se é hoje e estamos antes das 10:00, próximo será às 10:00
    if ($hora_atual_br < 10) {
        return '10:00';
    }
    // Se é hoje e estamos entre 10:00 e 19:00, próximo será na próxima hora
    elseif ($hora_atual_br >= 10 && $hora_atual_br < 20) {
        return sprintf('%02d:00', $hora_atual_br + 1);
    }
    // Se é hoje e já passou das 20:00, ou é dia futuro, será às 10:00
    else {
        return '10:00';
    }
}

// Processar alertas para os próximos 3 dias (com regras das 10:00 às 20:00)
$alertas_estoque = [];
$hora_atual_br = (int)$data_hoje_br->format('H');

// Função para converter UTC para horário de São Paulo
function converterHorarioBR($datetime_str) {
    $dt = new DateTime($datetime_str, new DateTimeZone('UTC'));
    $dt->setTimezone(new DateTimeZone('America/Sao_Paulo'));
    return $dt->format('H:i');
}

foreach ($alertas_base as $med) {
    $medicamento_key = $med['nome_medicamento'] . '|' . $med['dosagem'];
    
    // HOJE - Processamento único
    if ($med['ultimo_envio_hoje']) {
        // Já foi enviado hoje
        $alertas_estoque[] = [
            'medicamento' => $med['nome_medicamento'],
            'dosagem' => $med['dosagem'],
            'quantidade_atual' => $med['quantidade_atual'],
            'data' => 'Hoje',
            'status' => 'enviado',
            'horario' => converterHorarioBR($med['ultimo_envio_hoje']),
            'data_completa' => $data_hoje_br->format('d/m/Y')
        ];
    } else {
        // Não foi enviado ainda hoje
        if ($hora_atual_br >= 20) {
            // Depois das 20:00 - fora do horário de envio para hoje
            $alertas_estoque[] = [
                'medicamento' => $med['nome_medicamento'],
                'dosagem' => $med['dosagem'],
                'quantidade_atual' => $med['quantidade_atual'],
                'data' => 'Hoje',
                'status' => 'fora_horario',
                'horario' => 'Fora do horário',
                'data_completa' => $data_hoje_br->format('d/m/Y')
            ];
        } else {
            // Entre 00:00 e 19:59 - dentro do horário de envio (pendente)
            $alertas_estoque[] = [
                'medicamento' => $med['nome_medicamento'],
                'dosagem' => $med['dosagem'],
                'quantidade_atual' => $med['quantidade_atual'],
                'data' => 'Hoje',
                'status' => 'pendente',
                'horario' => getProximoHorarioEnvio($data_hoje_br, $hora_atual_br),
                'data_completa' => $data_hoje_br->format('d/m/Y')
            ];
        }
    }
    
    // AMANHÃ - Processamento único (evitando duplicação)
    if ($med['ultimo_envio_amanha']) {
        // Já foi enviado amanhã (caso de teste ou simulação)
        $alertas_estoque[] = [
            'medicamento' => $med['nome_medicamento'],
            'dosagem' => $med['dosagem'],
            'quantidade_atual' => $med['quantidade_atual'],
            'data' => 'Amanhã',
            'status' => 'enviado',
            'horario' => converterHorarioBR($med['ultimo_envio_amanha']),
            'data_completa' => $data_amanha_br->format('d/m/Y')
        ];
    } else {
        // Não foi enviado ainda - será enviado amanhã às 10:00
        $alertas_estoque[] = [
            'medicamento' => $med['nome_medicamento'],
            'dosagem' => $med['dosagem'],
            'quantidade_atual' => $med['quantidade_atual'],
            'data' => 'Amanhã',
            'status' => 'pendente',
            'horario' => '10:00',
            'data_completa' => $data_amanha_br->format('d/m/Y')
        ];
    }
    
    // DEPOIS DE AMANHÃ - Processamento único
    if ($med['ultimo_envio_depois_amanha']) {
        // Já foi enviado depois de amanhã
        $alertas_estoque[] = [
            'medicamento' => $med['nome_medicamento'],
            'dosagem' => $med['dosagem'],
            'quantidade_atual' => $med['quantidade_atual'],
            'data' => 'Depois de amanhã',
            'status' => 'enviado',
            'horario' => converterHorarioBR($med['ultimo_envio_depois_amanha']),
            'data_completa' => $data_depois_br->format('d/m/Y')
        ];
    } else {
        // Não foi enviado ainda - será enviado depois de amanhã às 10:00
        $alertas_estoque[] = [
            'medicamento' => $med['nome_medicamento'],
            'dosagem' => $med['dosagem'],
            'quantidade_atual' => $med['quantidade_atual'],
            'data' => 'Depois de amanhã',
            'status' => 'pendente',
            'horario' => '10:00',
            'data_completa' => $data_depois_br->format('d/m/Y')
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Lembrete de Medicamentos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>🏥 Lembrete de Medicamentos</h1>
            <div class="user-info">
                <span>Bem-vindo, <?php echo htmlspecialchars($usuario['nome_completo'] ?: $usuario['usuario']); ?>!</span>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </header>

        <nav class="nav">
            <a href="index.php" class="nav-link active">Dashboard</a>
            <a href="cadastro_medicamentos.php" class="nav-link">Cadastrar Medicamento</a>
            <a href="meus_medicamentos.php" class="nav-link">Meus Medicamentos</a>
            <a href="historico.php" class="nav-link">Histórico</a>
            <a href="config_whatsapp.php" class="nav-link">WhatsApp</a>
            <?php if(isset($_SESSION['nivel_acesso']) && $_SESSION['nivel_acesso'] == 1): ?>
                <a href="painel_admin.php" class="nav-link admin">Admin Master</a>
            <?php elseif(isset($_SESSION['nivel_acesso']) && $_SESSION['nivel_acesso'] == 2): ?>
                <a href="dashboard_empresa.php" class="nav-link admin">Dashboard Empresa</a>
            <?php endif; ?>
        </nav>

        <main class="main">
            <!-- Cards de Resumo -->
            <div class="dashboard-cards">
                <div class="card">
                    <div class="card-icon">💊</div>
                    <div class="card-content">
                        <h3><?php echo count($medicamentos); ?></h3>
                        <p>Medicamentos Ativos</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-icon">⏰</div>
                    <div class="card-content">
                        <h3><?php echo count($proximos_horarios); ?></h3>
                        <p>Próximos Horários Hoje</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-icon">⚠️</div>
                    <div class="card-content">
                        <h3><?php echo count(array_filter($medicamentos, function($m) { return $m['status_estoque'] === 'baixo'; })); ?></h3>
                        <p>Estoque Baixo</p>
                    </div>
                </div>
            </div>

            <!-- Próximos Horários -->
            <section class="section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h2>🕐 Próximos Horários de Hoje</h2>
                    <a href="horarios.php" class="btn btn-small">Ver todos os horários</a>
                </div>
                
                <?php if (empty($proximos_horarios)): ?>
                    <div class="empty-state">
                        <p>Nenhum horário restante para hoje!</p>
                    </div>
                <?php else: ?>
                    <div class="horarios-list">
                        <?php foreach ($proximos_horarios as $horario): ?>
                            <div class="horario-item">
                                <div class="horario-time"><?php echo date('H:i', strtotime($horario['horario'])); ?></div>
                                <div class="horario-med">
                                    <strong><?php echo htmlspecialchars($horario['nome_medicamento']); ?></strong>
                                    <span><?php echo htmlspecialchars($horario['dosagem']); ?></span>
                                </div>
                                <div class="horario-estoque">
                                    Restam: <?php echo (float)$horario['quantidade_atual']; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Próximos Alertas de Estoque Baixo -->
            <section class="section">
                <h2 class="alertas-header" onclick="toggleAlertas()">
                    ⚠️ Próximos Alertas de Estoque Baixo 
                    <span class="arrow-toggle" id="arrow-alertas">▼</span>
                </h2>
                
                <div class="alertas-content" id="alertas-content" style="display: none;">
                <?php if (empty($alertas_estoque)): ?>
                    <div class="empty-state">
                        <p>Nenhum medicamento com estoque baixo! 👍</p>
                    </div>
                <?php else: ?>
                    <?php 
                    // Agrupar alertas por medicamento PRESERVANDO a lógica original
                    $alertas_agrupados = [];
                    foreach ($alertas_estoque as $alerta) {
                        $key = $alerta['medicamento'] . '|' . $alerta['dosagem'];
                        if (!isset($alertas_agrupados[$key])) {
                            $alertas_agrupados[$key] = [
                                'medicamento' => $alerta['medicamento'],
                                'dosagem' => $alerta['dosagem'],
                                'alertas' => []
                            ];
                        }
                        $alertas_agrupados[$key]['alertas'][] = $alerta;
                    }
                    ?>
                    
                    <div class="alertas-estoque-container">
                        <?php foreach ($alertas_agrupados as $grupo): ?>
                            <div class="alerta-medicamento-card">
                                <div class="medicamento-header">
                                    <h3><?php echo htmlspecialchars($grupo['medicamento']); ?></h3>
                                    <span class="dosagem"><?php echo htmlspecialchars($grupo['dosagem']); ?></span>
                                </div>
                                
                                <div class="alertas-timeline">
                                    <?php foreach ($grupo['alertas'] as $alerta): ?>
                                        <div class="alerta-dia">
                                            <div class="dia-info">
                                                <span class="dia-nome"><?php echo $alerta['data']; ?></span>
                                                <span class="dia-data"><?php echo $alerta['data_completa']; ?></span>
                                                <span class="dia-horario"><?php echo $alerta['horario']; ?></span>
                                            </div>
                                            <div class="status-area">
                                                <?php if ($alerta['status'] === 'enviado'): ?>
                                                    <span class="status-enviado">✅ Enviado</span>
                                                <?php elseif ($alerta['status'] === 'fora_horario'): ?>
                                                    <span class="status-fora-horario">⏰ Fora do horário</span>
                                                <?php else: ?>
                                                    <span class="status-pendente">📬 Pendente</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="alertas-info">
                        <strong>ℹ️ Como funciona:</strong> Alertas de estoque baixo são enviados automaticamente <strong>das 10:00 às 20:00</strong> (horário brasileiro). Máximo 1 alerta por dia por medicamento.
                    </div>
                <?php endif; ?>
                </div>
            </section>

            <!-- Lista de Medicamentos -->
            <section class="section">
                <h2>💊 Seus Medicamentos</h2>
                
                <?php if (empty($medicamentos)): ?>
                    <div class="empty-state">
                        <p>Você ainda não cadastrou nenhum medicamento.</p>
                        <a href="cadastro_medicamentos.php" class="btn btn-primary">Cadastrar Primeiro Medicamento</a>
                    </div>
                <?php else: ?>
                    <div class="medicamentos-grid">
                        <?php foreach ($medicamentos as $med): ?>
                            <div class="medicamento-card">
                                <div class="med-header">
                                    <h3><?php echo htmlspecialchars($med['nome_medicamento']); ?></h3>
                                    <span class="med-tipo"><?php echo ucfirst($med['tipo']); ?></span>
                                </div>
                                
                                <div class="med-info">
                                    <p><strong>Dosagem:</strong> <?php echo htmlspecialchars($med['dosagem']); ?></p>
                                    <p><strong>Dose por vez:</strong> <?php echo (float)$med['quantidade_por_dose']; ?> <?php echo htmlspecialchars($med['medida'] ?? 'comprimido(s)'); ?></p>
                                </div>
                                
                                <div class="med-estoque estoque-<?php echo $med['status_estoque']; ?>">
                                    <span class="estoque-label">Estoque:</span>
                                    <span class="estoque-valor"><?php echo (float)$med['quantidade_atual']; ?></span>
                                    
                                    <?php if ($med['status_estoque'] === 'baixo'): ?>
                                        <div class="alerta-estoque">⚠️ Estoque baixo!</div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="med-actions">
                                    <a href="editar_medicamento.php?id=<?php echo $med['id']; ?>" class="btn btn-small">✏️ Editar</a>
                                    <a href="excluir_medicamento.php?id=<?php echo $med['id']; ?>" class="btn btn-small btn-danger" onclick="return confirm('Tem certeza que deseja excluir este medicamento?')">🗑️ Excluir</a>
                                    <a href="registrar_uso.php?id=<?php echo $med['id']; ?>" class="btn btn-small btn-success">Registrar Uso</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>

        <footer class="footer">
            <div class="footer-content">
                <div class="footer-left">
                    <p>Desenvolvido por <a href="https://mvsites.com.br" target="_blank" rel="noopener noreferrer">MV Sites</a></p>
                </div>
                <div class="footer-right">
                    <p>&copy; 2024 Sistema de Lembrete de Medicamentos - Todos os direitos reservados</p>
                </div>
            </div>
        </footer>
    </div>

    <script src="script.js"></script>
    
    <script>
    function toggleAlertas() {
        const content = document.getElementById('alertas-content');
        const arrow = document.getElementById('arrow-alertas');
        
        if (content.style.display === 'none' || content.style.display === '') {
            content.style.display = 'block';
            arrow.textContent = '▲';
            arrow.style.transform = 'rotate(180deg)';
        } else {
            content.style.display = 'none';
            arrow.textContent = '▼';
            arrow.style.transform = 'rotate(0deg)';
        }
    }
    </script>
    
    <style>
    /* CSS para Header Colapsável dos Alertas */
    .alertas-header {
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        user-select: none;
        transition: color 0.2s ease;
        position: relative;
        padding-right: 2rem;
    }
    
    .alertas-header:hover {
        color: #ff6b6b;
    }
    
    .arrow-toggle {
        font-size: 1rem;
        margin-left: auto;
        transition: transform 0.3s ease;
        color: #666;
        position: absolute;
        right: 0;
        top: 50%;
        transform: translateY(-50%);
    }
    
    .alertas-content {
        overflow: hidden;
        transition: all 0.3s ease;
    }
    
    /* CSS para Alertas de Estoque Baixo - Layout em Cards Responsivo */
    .alertas-estoque-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .alerta-medicamento-card {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        border-left: 4px solid #ff6b6b;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    
    .alerta-medicamento-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    }
    
    .medicamento-header {
        display: flex;
        flex-direction: column;
        margin-bottom: 1rem;
        border-bottom: 2px solid #f0f0f0;
        padding-bottom: 0.75rem;
    }
    
    .medicamento-header h3 {
        margin: 0;
        color: #2c3e50;
        font-size: 1.1rem;
        font-weight: 700;
        line-height: 1.3;
    }
    
    .medicamento-header .dosagem {
        color: #6c757d;
        font-size: 0.9rem;
        margin-top: 0.25rem;
        font-weight: 500;
    }
    
    .alertas-timeline {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }
    
    .alerta-dia {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.75rem;
        border-radius: 8px;
        background: #f8f9fa;
        transition: background-color 0.2s ease;
    }
    
    .alerta-dia:hover {
        background: #e9ecef;
    }
    
    .dia-info {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }
    
    .dia-nome {
        font-weight: 700;
        color: #2c3e50;
        font-size: 0.9rem;
    }
    
    .dia-data {
        font-size: 0.8rem;
        color: #6c757d;
        font-weight: 500;
    }
    
    .dia-horario {
        font-weight: 600;
        color: #495057;
        font-size: 0.85rem;
        margin-top: 0.1rem;
    }
    
    .status-area {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-left: 1rem;
    }
    
    .status-enviado {
        background: linear-gradient(135deg, #28a745, #20c997);
        color: white;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }
    
    .status-pendente {
        background: linear-gradient(135deg, #ffc107, #fd7e14);
        color: white;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }
    
    .status-fora-horario {
        background: linear-gradient(135deg, #6c757d, #495057);
        color: white;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }
    
    .alertas-info {
        background: linear-gradient(135deg, #e3f2fd, #f3e5f5);
        padding: 1.2rem;
        border-radius: 10px;
        font-size: 0.9rem;
        color: #2c3e50;
        border-left: 4px solid #17a2b8;
        margin-top: 1.5rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    
    /* Responsividade - Desktop Grande: 4 cards por linha */
    @media (min-width: 1400px) {
        .alertas-estoque-container {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    
    /* Responsividade - Desktop: 3 cards por linha */
    @media (min-width: 992px) and (max-width: 1399px) {
        .alertas-estoque-container {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    
    /* Responsividade - Tablet: 2 cards por linha */
    @media (min-width: 768px) and (max-width: 991px) {
        .alertas-estoque-container {
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .alerta-medicamento-card {
            padding: 1.2rem;
        }
    }
    
    /* Responsividade - Mobile: 1 card por linha */
    @media (max-width: 767px) {
        .alertas-estoque-container {
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        
        .alerta-medicamento-card {
            padding: 1rem;
        }
        
        .alerta-dia {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .status-area {
            margin-left: 0;
            align-self: flex-end;
        }
        
        .dia-info {
            width: 100%;
        }
    }
    </style>
</body>
</html>