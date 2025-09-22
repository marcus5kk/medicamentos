<?php
require_once 'config.php';

verificarLogin();

$pdo = conectarBanco();
$erro = '';
$sucesso = '';

// Verificar se ID foi fornecido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: meus_medicamentos.php');
    exit;
}

$medicamento_id = (int)$_GET['id'];

// Buscar medicamento
$stmt = $pdo->prepare("SELECT *, COALESCE(medida, 'comprimido(s)') as medida FROM medicamentos WHERE id = ? AND usuario_id = ? AND ativo = TRUE");
$stmt->execute([$medicamento_id, $_SESSION['usuario_id']]);
$medicamento = $stmt->fetch();

if (!$medicamento) {
    header('Location: meus_medicamentos.php');
    exit;
}

// Processar reabastecimento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo_reabastecimento = $_POST['tipo_reabastecimento'];
    $quantidade_adicionada = (float)$_POST['quantidade_adicionada'];
    $novo_total = (float)$_POST['novo_total'];
    $observacoes = limparInput($_POST['observacoes']);
    
    if (($tipo_reabastecimento === 'adicionar' && $quantidade_adicionada <= 0) || 
        ($tipo_reabastecimento === 'total' && $novo_total <= 0)) {
        $erro = 'Informe a quantidade solicitada.';
    } elseif ($tipo_reabastecimento === 'total' && $novo_total < $medicamento['quantidade_atual']) {
        $erro = 'O novo total não pode ser menor que a quantidade atual.';
    } else {
        try {
            $pdo->beginTransaction();
            
            if ($tipo_reabastecimento === 'adicionar') {
                // Adicionar à quantidade atual
                $nova_quantidade_atual = $medicamento['quantidade_atual'] + $quantidade_adicionada;
                $novo_quantidade_total = max($medicamento['quantidade_total'], $nova_quantidade_atual);
            } else {
                // Definir novo total
                $nova_quantidade_atual = $novo_total;
                $novo_quantidade_total = $novo_total;
            }
            
            // Atualizar medicamento
            $stmt = $pdo->prepare("UPDATE medicamentos SET quantidade_atual = ?, quantidade_total = ? WHERE id = ?");
            $stmt->execute([$nova_quantidade_atual, $novo_quantidade_total, $medicamento_id]);
            
            // Registrar no controle de estoque
            $stmt = $pdo->prepare("
                INSERT INTO controle_estoque (medicamento_id, quantidade_anterior, quantidade_atual, motivo, observacoes) 
                VALUES (?, ?, ?, 'reposicao', ?)
            ");
            $stmt->execute([
                $medicamento_id,
                $medicamento['quantidade_atual'],
                $nova_quantidade_atual,
                $observacoes ?: 'Reabastecimento registrado pelo usuário'
            ]);
            
            $pdo->commit();
            $sucesso = 'Reabastecimento registrado com sucesso!';
            
            // Atualizar dados do medicamento
            $medicamento['quantidade_atual'] = $nova_quantidade_atual;
            $medicamento['quantidade_total'] = $novo_quantidade_total;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $erro = 'Erro ao registrar reabastecimento: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reabastecer - <?php echo htmlspecialchars($medicamento['nome_medicamento']); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>📦 Reabastecer Medicamento</h1>
            <div class="user-info">
                <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome_completo'] ?? $_SESSION['usuario']); ?>!</span>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </header>

        <nav class="nav">
            <a href="index.php" class="nav-link">Dashboard</a>
            <a href="cadastro_medicamentos.php" class="nav-link">Cadastrar Medicamento</a>
            <a href="meus_medicamentos.php" class="nav-link">Meus Medicamentos</a>
            <a href="historico.php" class="nav-link">Histórico</a>
            <?php if($_SESSION['usuario'] === 'admin'): ?>
                <a href="painel_admin.php" class="nav-link admin">Admin</a>
            <?php endif; ?>
        </nav>

        <main class="main">
            <div class="form-container">
                <div class="medicamento-info" style="text-align: center; margin-bottom: 2rem;">
                    <h2>💊 <?php echo htmlspecialchars($medicamento['nome_medicamento']); ?></h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Dosagem:</label>
                            <span><?php echo htmlspecialchars($medicamento['dosagem']); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Estoque Atual:</label>
                            <span class="estoque-atual"><?php echo $medicamento['quantidade_atual']; ?> <?php echo htmlspecialchars($medicamento['medida']); ?></span>
                        </div>
                    </div>
                </div>

                <?php if ($erro): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($erro); ?>
                    </div>
                <?php endif; ?>

                <?php if ($sucesso): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($sucesso); ?>
                        <p style="margin-top: 1rem;">
                            Novo estoque: <strong><?php echo $medicamento['quantidade_atual']; ?> <?php echo htmlspecialchars($medicamento['medida']); ?></strong>
                        </p>
                        <p>
                            <a href="meus_medicamentos.php">Voltar aos medicamentos</a> | 
                            <a href="index.php">Ir ao dashboard</a>
                        </p>
                    </div>
                <?php endif; ?>

                <form method="POST" class="reabastecimento-form">
                    <fieldset class="form-section">
                        <legend>Opções de Reabastecimento</legend>
                        
                        <div class="opcoes-reabastecimento">
                            <div class="opcao">
                                <input type="radio" id="opcao_adicionar" name="tipo_reabastecimento" value="adicionar" checked onchange="toggleOpcoes()">
                                <label for="opcao_adicionar">Adicionar quantidade ao estoque atual</label>
                            </div>
                            
                            <div class="opcao">
                                <input type="radio" id="opcao_total" name="tipo_reabastecimento" value="total" onchange="toggleOpcoes()">
                                <label for="opcao_total">Definir novo estoque total</label>
                            </div>
                        </div>
                        
                        <div id="grupo_adicionar" class="form-group">
                            <label for="quantidade_adicionada">Quantidade a Adicionar:</label>
                            <input type="number" id="quantidade_adicionada" name="quantidade_adicionada" 
                                   min="0.01" step="0.01" value="30" placeholder="Ex: 30 ou 30.5">
                            <small>Esta quantidade será somada ao estoque atual (<?php echo $medicamento['quantidade_atual']; ?>)</small>
                        </div>
                        
                        <div id="grupo_total" class="form-group" style="display: none;">
                            <label for="novo_total">Novo Estoque Total:</label>
                            <input type="number" id="novo_total" name="novo_total" 
                                   min="<?php echo $medicamento['quantidade_atual']; ?>" step="0.01"
                                   placeholder="Ex: 60 ou 60.5">
                            <small>Mínimo: <?php echo $medicamento['quantidade_atual']; ?> (quantidade atual)</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="observacoes">Observações (opcional):</label>
                            <textarea id="observacoes" name="observacoes" rows="3" 
                                      placeholder="Ex: Comprado na farmácia X, lote Y, vencimento Z"></textarea>
                        </div>
                    </fieldset>

                    <div class="preview-section">
                        <h3>📊 Previsão do Estoque</h3>
                        <div class="preview-grid">
                            <div class="preview-item">
                                <label>Estoque Atual:</label>
                                <span id="preview-atual"><?php echo $medicamento['quantidade_atual']; ?></span>
                            </div>
                            <div class="preview-item">
                                <label>Após Reabastecimento:</label>
                                <span id="preview-novo">-</span>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">📦 Confirmar Reabastecimento</button>
                        <a href="meus_medicamentos.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </main>

        <footer class="footer">
            <p>&copy; 2024 Sistema de Lembrete de Medicamentos</p>
        </footer>
    </div>

    <style>
        .opcoes-reabastecimento {
            margin-bottom: 1.5rem;
        }

        .opcao {
            margin-bottom: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 6px;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .opcao input[type="radio"] {
            width: auto;
        }

        .opcao label {
            margin: 0;
            font-weight: 500;
            cursor: pointer;
        }

        .preview-section {
            background: #e8f4fd;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 1.5rem 0;
        }

        .preview-section h3 {
            margin: 0 0 1rem 0;
            color: #0066cc;
        }

        .preview-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .preview-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            background: white;
            border-radius: 6px;
        }

        .preview-item label {
            font-weight: 600;
            margin: 0;
        }

        .preview-item span {
            font-weight: bold;
            color: #667eea;
        }

        .estoque-atual {
            font-weight: 600;
            color: #dc3545;
        }
    </style>

    <script>
        const estoqueAtual = <?php echo $medicamento['quantidade_atual']; ?>;
        
        function toggleOpcoes() {
            const opcaoAdicionar = document.getElementById('opcao_adicionar');
            const grupoAdicionar = document.getElementById('grupo_adicionar');
            const grupoTotal = document.getElementById('grupo_total');
            
            if (opcaoAdicionar.checked) {
                grupoAdicionar.style.display = 'block';
                grupoTotal.style.display = 'none';
                document.getElementById('quantidade_adicionada').required = true;
                document.getElementById('novo_total').required = false;
            } else {
                grupoAdicionar.style.display = 'none';
                grupoTotal.style.display = 'block';
                document.getElementById('quantidade_adicionada').required = false;
                document.getElementById('novo_total').required = true;
            }
            
            atualizarPreview();
        }
        
        function atualizarPreview() {
            const opcaoAdicionar = document.getElementById('opcao_adicionar');
            const quantidadeAdicionada = parseFloat(document.getElementById('quantidade_adicionada').value) || 0;
            const novoTotal = parseFloat(document.getElementById('novo_total').value) || 0;
            
            let novoEstoque;
            
            if (opcaoAdicionar.checked) {
                novoEstoque = estoqueAtual + quantidadeAdicionada;
            } else {
                novoEstoque = novoTotal;
            }
            
            document.getElementById('preview-novo').textContent = novoEstoque > 0 ? novoEstoque : '-';
        }
        
        // Event listeners
        document.getElementById('quantidade_adicionada').addEventListener('input', atualizarPreview);
        document.getElementById('novo_total').addEventListener('input', atualizarPreview);
        
        // Inicializar
        atualizarPreview();
    </script>
</body>
</html>