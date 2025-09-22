<?php
require_once 'config.php';

verificarLogin();

$erro = '';
$sucesso = '';

$pdo = conectarBanco();

// Processar cadastro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome_medicamento = limparInput($_POST['nome_medicamento']);
    $tipo = limparInput($_POST['tipo']);
    $dosagem = limparInput($_POST['dosagem']);
    $medida = limparInput($_POST['medida'] ?? 'comprimido(s)');
    $quantidade_por_dose = (float)$_POST['quantidade_por_dose'];
    $quantidade_atual = (float)$_POST['quantidade_atual'];
    // Se quantidade_total não foi fornecida ou é 0, usar quantidade_atual como total inicial
    $quantidade_total = (float)$_POST['quantidade_total'] ?: $quantidade_atual;
    $data_inicio = $_POST['data_inicio'];
    $data_fim = $_POST['data_fim'] ?: null;
    $observacoes = limparInput($_POST['observacoes']);
    $horarios = $_POST['horarios'] ?? [];
    
    // Validações
    if (empty($nome_medicamento) || empty($tipo) || empty($dosagem) || $quantidade_atual <= 0 || $quantidade_por_dose <= 0) {
        $erro = 'Por favor, preencha todos os campos obrigatórios corretamente. A quantidade por dose deve ser maior que zero.';
    } elseif ($quantidade_atual > $quantidade_total) {
        $erro = 'A quantidade atual não pode ser maior que a quantidade total.';
    } elseif (empty($horarios)) {
        $erro = 'Defina pelo menos um horário para tomar o medicamento.';
    } elseif ($tipo === 'periodo' && empty($data_fim)) {
        $erro = 'Para medicamentos de período, defina a data de fim.';
    } elseif (!empty($data_fim) && $data_fim <= $data_inicio) {
        $erro = 'A data de fim deve ser posterior à data de início.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Inserir medicamento
            $stmt = $pdo->prepare("
                INSERT INTO medicamentos (usuario_id, nome_medicamento, tipo, dosagem, medida, quantidade_por_dose, quantidade_total, quantidade_atual, data_inicio, data_fim, observacoes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['usuario_id'], 
                $nome_medicamento, 
                $tipo, 
                $dosagem, 
                $medida,
                $quantidade_por_dose,
                $quantidade_total, 
                $quantidade_atual, 
                $data_inicio, 
                $data_fim, 
                $observacoes
            ]);
            
            $medicamento_id = $pdo->lastInsertId();
            
            // Inserir horários
            $stmt = $pdo->prepare("INSERT INTO horarios_medicamentos (medicamento_id, horario) VALUES (?, ?)");
            foreach ($horarios as $horario) {
                if (!empty($horario)) {
                    $stmt->execute([$medicamento_id, $horario]);
                }
            }
            
            // Registrar no controle de estoque
            $stmt = $pdo->prepare("
                INSERT INTO controle_estoque (medicamento_id, quantidade_anterior, quantidade_atual, motivo, observacoes) 
                VALUES (?, 0, ?, 'cadastro_inicial', 'Cadastro inicial do medicamento')
            ");
            $stmt->execute([$medicamento_id, $quantidade_atual]);
            
            $pdo->commit();
            $sucesso = 'Medicamento cadastrado com sucesso!';
            
            // Limpar formulário
            $_POST = [];
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $erro = 'Erro ao cadastrar medicamento: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Medicamento - Sistema de Medicamentos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>💊 Cadastrar Medicamento</h1>
            <div class="user-info">
                <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome_completo'] ?: $_SESSION['usuario']); ?>!</span>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </header>

        <nav class="nav">
            <a href="index.php" class="nav-link">Dashboard</a>
            <a href="cadastro_medicamentos.php" class="nav-link active">Cadastrar Medicamento</a>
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
                    <h2>📋 Dados do Medicamento</h2>
                    <p>Preencha todas as informações sobre seu medicamento</p>
                </div>

                <?php if ($erro): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($erro); ?>
                    </div>
                <?php endif; ?>

                <?php if ($sucesso): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($sucesso); ?>
                        <p><a href="index.php">Voltar ao dashboard</a> ou <a href="cadastro_medicamentos.php">cadastrar outro medicamento</a></p>
                    </div>
                <?php endif; ?>

                <form method="POST" class="medicamento-form" id="medicamento-form">
                    <!-- Informações Básicas -->
                    <fieldset class="form-section">
                        <legend>Informações Básicas</legend>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nome_medicamento">Nome do Medicamento: *</label>
                                <input type="text" id="nome_medicamento" name="nome_medicamento" required 
                                       value="<?php echo isset($_POST['nome_medicamento']) ? htmlspecialchars($_POST['nome_medicamento']) : ''; ?>"
                                       placeholder="Ex: Paracetamol, Losartana, etc.">
                            </div>
                            
                            <div class="form-group">
                                <label for="tipo">Tipo de Uso: *</label>
                                <select id="tipo" name="tipo" required onchange="toggleDataFim()">
                                    <option value="">Selecione...</option>
                                    <option value="continuo" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'continuo') ? 'selected' : ''; ?>>
                                        Contínuo (uso prolongado)
                                    </option>
                                    <option value="periodo" <?php echo (isset($_POST['tipo']) && $_POST['tipo'] === 'periodo') ? 'selected' : ''; ?>>
                                        Período (data de início e fim)
                                    </option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="dosagem">Dosagem: *</label>
                                <input type="text" id="dosagem" name="dosagem" required 
                                       value="<?php echo isset($_POST['dosagem']) ? htmlspecialchars($_POST['dosagem']) : ''; ?>"
                                       placeholder="Ex: 500mg, 10ml, etc.">
                                <small>Concentração ou força do medicamento</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="medida">Unidade de Medida: *</label>
                                <select id="medida" name="medida" required>
                                    <option value="comprimido(s)" <?php echo (isset($_POST['medida']) && $_POST['medida'] === 'comprimido(s)') ? 'selected' : ''; ?>>Comprimido(s)</option>
                                    <option value="cápsula(s)" <?php echo (isset($_POST['medida']) && $_POST['medida'] === 'cápsula(s)') ? 'selected' : ''; ?>>Cápsula(s)</option>
                                    <option value="mL" <?php echo (isset($_POST['medida']) && $_POST['medida'] === 'mL') ? 'selected' : ''; ?>>mL</option>
                                    <option value="gota(s)" <?php echo (isset($_POST['medida']) && $_POST['medida'] === 'gota(s)') ? 'selected' : ''; ?>>Gota(s)</option>
                                    <option value="ampola(s)" <?php echo (isset($_POST['medida']) && $_POST['medida'] === 'ampola(s)') ? 'selected' : ''; ?>>Ampola(s)</option>
                                    <option value="grama(s)" <?php echo (isset($_POST['medida']) && $_POST['medida'] === 'grama(s)') ? 'selected' : ''; ?>>Grama(s)</option>
                                </select>
                                <small>Unidade de medida do medicamento</small>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="quantidade_por_dose">Quantidade por Dose: *</label>
                                <input type="number" id="quantidade_por_dose" name="quantidade_por_dose" required 
                                       min="0.01" step="0.01" value="<?php echo isset($_POST['quantidade_por_dose']) ? $_POST['quantidade_por_dose'] : '1'; ?>"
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
                                       value="<?php echo isset($_POST['quantidade_atual']) ? $_POST['quantidade_atual'] : ''; ?>"
                                       placeholder="Ex: 30 (comprimidos/doses)">
                                <input type="hidden" id="quantidade_total" name="quantidade_total" value="">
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
                                       value="<?php echo isset($_POST['data_inicio']) ? $_POST['data_inicio'] : date('Y-m-d'); ?>">
                            </div>
                            
                            <div class="form-group" id="data-fim-group" style="display: none;">
                                <label for="data_fim">Data de Fim:</label>
                                <input type="date" id="data_fim" name="data_fim" 
                                       value="<?php echo isset($_POST['data_fim']) ? $_POST['data_fim'] : ''; ?>">
                                <small>Deixe em branco para uso contínuo</small>
                            </div>
                        </div>
                    </fieldset>

                    <!-- Horários -->
                    <fieldset class="form-section">
                        <legend>Horários de Uso</legend>
                        
                        <div class="horarios-container" id="horarios-container">
                            <div class="horario-item">
                                <label>Horário 1: *</label>
                                <input type="time" name="horarios[]" required 
                                       value="<?php echo isset($_POST['horarios'][0]) ? $_POST['horarios'][0] : '08:00'; ?>">
                                <button type="button" class="btn-remove-horario" onclick="removerHorario(this)" style="display: none;">×</button>
                            </div>
                        </div>
                        
                        <button type="button" class="btn btn-secondary" onclick="adicionarHorario()">+ Adicionar Horário</button>
                    </fieldset>

                    <!-- Observações -->
                    <fieldset class="form-section">
                        <legend>Observações Adicionais</legend>
                        
                        <div class="form-group">
                            <label for="observacoes">Observações:</label>
                            <textarea id="observacoes" name="observacoes" rows="3"
                                      placeholder="Ex: Tomar com alimento, evitar álcool, etc."><?php echo isset($_POST['observacoes']) ? htmlspecialchars($_POST['observacoes']) : ''; ?></textarea>
                        </div>
                    </fieldset>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">💾 Cadastrar Medicamento</button>
                        <a href="index.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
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
        let contadorHorarios = 1;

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
            
            // Sincronizar quantidade total com quantidade atual (quando está cadastrando)
            const quantidadeTotal = document.getElementById('quantidade_total');
            const quantidadeAtual = document.getElementById('quantidade_atual');
            
            quantidadeAtual.addEventListener('input', function() {
                // Ao cadastrar, quantidade total = quantidade atual (está comprando agora)
                quantidadeTotal.value = quantidadeAtual.value;
            });
        });
    </script>
</body>
</html>