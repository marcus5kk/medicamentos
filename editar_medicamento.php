<?php
require_once 'config.php';
verificarLogin();

$erro = '';
$sucesso = '';
$medicamento = null;

// Verificar se ID foi fornecido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: meus_medicamentos.php?erro=ID inválido');
    exit;
}

$medicamento_id = $_GET['id'];
$pdo = conectarBanco();

// Buscar dados do medicamento
try {
    $stmt = $pdo->prepare("
        SELECT m.*, 
               GROUP_CONCAT(hm.horario ORDER BY hm.horario SEPARATOR ',') as horarios
        FROM medicamentos m 
        LEFT JOIN horarios_medicamentos hm ON m.id = hm.medicamento_id AND hm.ativo = TRUE
        WHERE m.id = ? AND m.usuario_id = ? AND m.ativo = TRUE
        GROUP BY m.id
    ");
    $stmt->execute([$medicamento_id, $_SESSION['usuario_id']]);
    $medicamento = $stmt->fetch();
    
    if (!$medicamento) {
        header('Location: meus_medicamentos.php?erro=Medicamento não encontrado');
        exit;
    }
    
} catch (Exception $e) {
    $erro = 'Erro ao buscar medicamento: ' . $e->getMessage();
}

// Processar formulário de edição
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$erro) {
    try {
        $pdo->beginTransaction();
        
        // Validar dados
        $nome_medicamento = trim($_POST['nome_medicamento'] ?? '');
        $tipo = $_POST['tipo'] ?? '';
        $dosagem = trim($_POST['dosagem'] ?? '');
        $medida = trim($_POST['medida'] ?? 'comprimido(s)');
        $quantidade_por_dose = (float)($_POST['quantidade_por_dose'] ?? 1);
        $observacoes = trim($_POST['observacoes'] ?? '');
        $quantidade_total = (float)($_POST['quantidade_total'] ?? 0);
        $quantidade_atual = (float)($_POST['quantidade_atual'] ?? 0);
        $data_inicio = $_POST['data_inicio'] ?? '';
        $data_fim = $_POST['data_fim'] ?? null;
        $horarios = $_POST['horarios'] ?? [];
        
        if (empty($nome_medicamento) || empty($tipo) || empty($dosagem) || $quantidade_total <= 0 || empty($data_inicio) || $quantidade_por_dose <= 0) {
            throw new Exception('Todos os campos obrigatórios devem ser preenchidos. A quantidade por dose deve ser maior que zero.');
        }
        
        // Ajustar quantidade total se necessário
        if ($quantidade_atual > $quantidade_total) {
            $quantidade_total = $quantidade_atual;
        }
        
        // Definir dias_semana como todos os dias (formato esperado pelo sistema)
        $dias_semana_padrao = '1,2,3,4,5,6,7'; // Dom a Sáb
        
        // Se tipo período, data_fim é obrigatória
        if ($tipo === 'periodo' && empty($data_fim)) {
            throw new Exception('Data de fim é obrigatória para medicamentos de período.');
        }
        
        if ($tipo === 'continuo') {
            $data_fim = null; // Limpar data fim se for contínuo
        }
        
        // Atualizar medicamento
        $sql = "UPDATE medicamentos SET 
                nome_medicamento = ?, 
                tipo = ?, 
                dosagem = ?, 
                medida = ?,
                quantidade_por_dose = ?,
                observacoes = ?, 
                quantidade_total = ?,
                quantidade_atual = ?,
                data_inicio = ?,
                data_fim = ?
                WHERE id = ? AND usuario_id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $nome_medicamento,
            $tipo,
            $dosagem,
            $medida,
            $quantidade_por_dose,
            $observacoes,
            $quantidade_total,
            $quantidade_atual,
            $data_inicio,
            $data_fim,
            $medicamento_id,
            $_SESSION['usuario_id']
        ]);
        
        // Desativar horários antigos
        $stmt = $pdo->prepare("UPDATE horarios_medicamentos SET ativo = FALSE WHERE medicamento_id = ?");
        $stmt->execute([$medicamento_id]);
        
        // Inserir novos horários
        if (!empty($horarios)) {
            $sql_horario = "INSERT INTO horarios_medicamentos (medicamento_id, horario, dias_semana, ativo) VALUES (?, ?, ?, TRUE)";
            $stmt_horario = $pdo->prepare($sql_horario);
            
            foreach ($horarios as $horario) {
                if (!empty($horario)) {
                    $stmt_horario->execute([$medicamento_id, $horario, $dias_semana_padrao]);
                }
            }
        }
        
        $pdo->commit();
        $sucesso = 'Medicamento atualizado com sucesso!';
        
        // Recarregar dados atualizados
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   GROUP_CONCAT(hm.horario ORDER BY hm.horario SEPARATOR ',') as horarios
            FROM medicamentos m 
            LEFT JOIN horarios_medicamentos hm ON m.id = hm.medicamento_id AND hm.ativo = TRUE
            WHERE m.id = ? AND m.usuario_id = ? AND m.ativo = TRUE
            GROUP BY m.id
        ");
        $stmt->execute([$medicamento_id, $_SESSION['usuario_id']]);
        $medicamento = $stmt->fetch();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $erro = 'Erro ao atualizar medicamento: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Medicamento - Sistema de Medicamentos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>✏️ Editar Medicamento</h1>
            <div class="user-info">
                <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome_completo'] ?: $_SESSION['usuario']); ?>!</span>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </header>

        <nav class="nav">
            <a href="index.php" class="nav-link">Dashboard</a>
            <a href="cadastro_medicamentos.php" class="nav-link">Cadastrar Medicamento</a>
            <a href="meus_medicamentos.php" class="nav-link">Meus Medicamentos</a>
            <a href="historico.php" class="nav-link">Histórico</a>
            <a href="config_whatsapp.php" class="nav-link">WhatsApp</a>
            <?php if($_SESSION['usuario'] === 'admin'): ?>
                <a href="painel_admin.php" class="nav-link admin">Admin</a>
            <?php endif; ?>
        </nav>

        <main class="main">
            <div class="form-container">
                <div class="form-header">
                    <h2>📋 Editar "<?php echo htmlspecialchars($medicamento['nome_medicamento'] ?? ''); ?>"</h2>
                    <p>Atualize as informações do seu medicamento</p>
                </div>

                <?php if ($erro): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($erro); ?>
                    </div>
                <?php endif; ?>

                <?php if ($sucesso): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($sucesso); ?>
                    </div>
                <?php endif; ?>

                <?php if ($medicamento): ?>
                <form method="POST" class="medication-form">
                    <!-- Informações Básicas -->
                    <fieldset class="form-section">
                        <legend>Informações Básicas</legend>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nome_medicamento">Nome do Medicamento: *</label>
                                <input type="text" id="nome_medicamento" name="nome_medicamento" required
                                       value="<?php echo htmlspecialchars($medicamento['nome_medicamento']); ?>"
                                       placeholder="Ex: Dipirona, Paracetamol, etc.">
                            </div>
                            
                            <div class="form-group">
                                <label for="tipo">Tipo de Uso: *</label>
                                <select id="tipo" name="tipo" required onchange="toggleDataFim()">
                                    <option value="continuo" <?php echo ($medicamento['tipo'] === 'continuo') ? 'selected' : ''; ?>>
                                        Contínuo (uso diário sem data de fim)
                                    </option>
                                    <option value="periodo" <?php echo ($medicamento['tipo'] === 'periodo') ? 'selected' : ''; ?>>
                                        Período (data de início e fim)
                                    </option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="dosagem">Dosagem: *</label>
                                <input type="text" id="dosagem" name="dosagem" required 
                                       value="<?php echo htmlspecialchars($medicamento['dosagem']); ?>"
                                       placeholder="Ex: 500mg, 10ml, etc.">
                                <small>Concentração ou força do medicamento</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="medida">Unidade de Medida: *</label>
                                <select id="medida" name="medida" required>
                                    <option value="comprimido(s)" <?php echo (($medicamento['medida'] ?? 'comprimido(s)') === 'comprimido(s)') ? 'selected' : ''; ?>>Comprimido(s)</option>
                                    <option value="cápsula(s)" <?php echo (($medicamento['medida'] ?? '') === 'cápsula(s)') ? 'selected' : ''; ?>>Cápsula(s)</option>
                                    <option value="mL" <?php echo (($medicamento['medida'] ?? '') === 'mL') ? 'selected' : ''; ?>>mL</option>
                                    <option value="gota(s)" <?php echo (($medicamento['medida'] ?? '') === 'gota(s)') ? 'selected' : ''; ?>>Gota(s)</option>
                                    <option value="ampola(s)" <?php echo (($medicamento['medida'] ?? '') === 'ampola(s)') ? 'selected' : ''; ?>>Ampola(s)</option>
                                    <option value="grama(s)" <?php echo (($medicamento['medida'] ?? '') === 'grama(s)') ? 'selected' : ''; ?>>Grama(s)</option>
                                </select>
                                <small>Unidade de medida do medicamento</small>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="quantidade_por_dose">Quantidade por Dose: *</label>
                                <input type="number" id="quantidade_por_dose" name="quantidade_por_dose" required 
                                       min="0.01" step="0.01" value="<?php echo $medicamento['quantidade_por_dose'] ?? 1; ?>"
                                       placeholder="Ex: 1, 2, 0.5">
                                <small>Quantas unidades tomar por vez conforme a unidade de medida selecionada</small>
                            </div>
                        </div>
                    </fieldset>

                    <!-- Controle de Estoque -->
                    <fieldset class="form-section">
                        <legend>Controle de Estoque</legend>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="quantidade_atual">Quantidade Atual: *</label>
                                <input type="number" id="quantidade_atual" name="quantidade_atual" required min="0.01" step="0.01"
                                       value="<?php echo $medicamento['quantidade_atual']; ?>"
                                       placeholder="Ex: 30 (comprimidos/doses)">
                                <input type="hidden" id="quantidade_total" name="quantidade_total" value="<?php echo $medicamento['quantidade_total']; ?>">
                            </div>
                        </div>
                    </fieldset>

                    <!-- Período de Uso -->
                    <fieldset class="form-section">
                        <legend>Período de Uso</legend>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="data_inicio">Data de Início: *</label>
                                <input type="date" id="data_inicio" name="data_inicio" required 
                                       value="<?php echo $medicamento['data_inicio'] ?: date('Y-m-d'); ?>">
                            </div>
                            
                            <div class="form-group" id="data-fim-group" style="display: none;">
                                <label for="data_fim">Data de Fim:</label>
                                <input type="date" id="data_fim" name="data_fim" 
                                       value="<?php echo $medicamento['data_fim'] ?: ''; ?>">
                                <small>Deixe em branco para uso contínuo</small>
                            </div>
                        </div>
                    </fieldset>

                    <!-- Horários -->
                    <fieldset class="form-section">
                        <legend>Horários de Uso</legend>
                        
                        <div class="horarios-container" id="horarios-container">
                            <?php 
                            $horarios_existentes = $medicamento['horarios'] ? explode(',', $medicamento['horarios']) : ['08:00'];
                            foreach ($horarios_existentes as $index => $horario): 
                            ?>
                            <div class="horario-item">
                                <label>Horário <?php echo $index + 1; ?>:<?php echo $index === 0 ? ' *' : ''; ?></label>
                                <input type="time" name="horarios[]" required 
                                       value="<?php echo htmlspecialchars($horario); ?>">
                                <button type="button" class="btn-remove-horario" onclick="removerHorario(this)" 
                                        style="display: <?php echo count($horarios_existentes) > 1 ? 'inline-block' : 'none'; ?>">×</button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <button type="button" class="btn btn-secondary" onclick="adicionarHorario()">+ Adicionar Horário</button>
                    </fieldset>

                    <!-- Observações -->
                    <fieldset class="form-section">
                        <legend>Observações Adicionais</legend>
                        
                        <div class="form-group">
                            <label for="observacoes">Observações:</label>
                            <textarea id="observacoes" name="observacoes" rows="3"
                                      placeholder="Ex: Tomar com alimento, evitar álcool, etc."><?php echo htmlspecialchars($medicamento['observacoes']); ?></textarea>
                        </div>
                    </fieldset>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">💾 Salvar Alterações</button>
                        <a href="meus_medicamentos.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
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

    <script>
        let contadorHorarios = <?php echo count($horarios_existentes); ?>;

        function toggleDataFim() {
            const tipo = document.getElementById('tipo').value;
            const dataFimGroup = document.getElementById('data-fim-group');
            const dataFimInput = document.getElementById('data_fim');
            
            if (tipo === 'periodo') {
                dataFimGroup.style.display = 'block';
                dataFimInput.required = true;
            } else {
                dataFimGroup.style.display = 'none';
                dataFimInput.required = false;
                dataFimInput.value = '';
            }
        }

        function adicionarHorario() {
            contadorHorarios++;
            const container = document.getElementById('horarios-container');
            
            const horarioDiv = document.createElement('div');
            horarioDiv.className = 'horario-item';
            
            horarioDiv.innerHTML = `
                <label>Horário ${contadorHorarios}:</label>
                <input type="time" name="horarios[]" required>
                <button type="button" class="btn-remove-horario" onclick="removerHorario(this)">×</button>
            `;
            
            container.appendChild(horarioDiv);
            
            // Mostrar botões de remover se há mais de um horário
            atualizarBotoesRemover();
        }

        function removerHorario(button) {
            button.parentElement.remove();
            atualizarBotoesRemover();
            renumerarHorarios();
        }

        function atualizarBotoesRemover() {
            const horarios = document.querySelectorAll('.horario-item');
            const botoes = document.querySelectorAll('.btn-remove-horario');
            
            botoes.forEach(botao => {
                botao.style.display = horarios.length > 1 ? 'inline-block' : 'none';
            });
        }

        function renumerarHorarios() {
            const labels = document.querySelectorAll('.horario-item label');
            labels.forEach((label, index) => {
                label.textContent = `Horário ${index + 1}:${index === 0 ? ' *' : ''}`;
            });
            contadorHorarios = labels.length;
        }

        // Inicializar toggles
        document.addEventListener('DOMContentLoaded', function() {
            toggleDataFim();
            
            // Sincronizar quantidade total com quantidade atual (na edição)
            const quantidadeTotal = document.getElementById('quantidade_total');
            const quantidadeAtual = document.getElementById('quantidade_atual');
            
            quantidadeAtual.addEventListener('input', function() {
                // Manter a quantidade total igual ou maior que a atual
                if (parseInt(quantidadeAtual.value) > parseInt(quantidadeTotal.value)) {
                    quantidadeTotal.value = quantidadeAtual.value;
                }
            });
        });
    </script>
</body>
</html>