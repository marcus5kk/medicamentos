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
$stmt = $pdo->prepare("SELECT * FROM medicamentos WHERE id = ? AND usuario_id = ? AND ativo = TRUE");
$stmt->execute([$medicamento_id, $_SESSION['usuario_id']]);
$medicamento = $stmt->fetch();

if (!$medicamento) {
    header('Location: meus_medicamentos.php');
    exit;
}

// Processar registro de uso
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantidade_usada = (float)$_POST['quantidade_usada'];
    $observacoes = limparInput($_POST['observacoes']);
    
    if ($quantidade_usada <= 0) {
        $erro = 'A quantidade deve ser maior que zero.';
    } elseif ($quantidade_usada > $medicamento['quantidade_atual']) {
        $erro = 'Quantidade usada não pode ser maior que o estoque atual.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Atualizar quantidade atual (arredondar para evitar problemas de ponto flutuante)
            $nova_quantidade = round((float)$medicamento['quantidade_atual'] - (float)$quantidade_usada, 2);
            
            $stmt = $pdo->prepare("UPDATE medicamentos SET quantidade_atual = ? WHERE id = ?");
            $stmt->execute([$nova_quantidade, $medicamento_id]);
            
            // Registrar no controle de estoque
            $stmt = $pdo->prepare("
                INSERT INTO controle_estoque (medicamento_id, quantidade_anterior, quantidade_atual, motivo, observacoes) 
                VALUES (?, ?, ?, 'uso', ?)
            ");
            $stmt->execute([
                $medicamento_id,
                $medicamento['quantidade_atual'],
                $nova_quantidade,
                $observacoes ?: 'Uso registrado pelo usuário'
            ]);
            
            $pdo->commit();
            $sucesso = 'Uso registrado com sucesso!';
            
            // Atualizar dados do medicamento
            $medicamento['quantidade_atual'] = $nova_quantidade;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $erro = 'Erro ao registrar uso: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Uso - <?php echo htmlspecialchars($medicamento['nome_medicamento']); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>✅ Registrar Uso de Medicamento</h1>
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
            <?php if($_SESSION['usuario'] === 'admin'): ?>
                <a href="painel_admin.php" class="nav-link admin">Admin</a>
            <?php endif; ?>
        </nav>

        <main class="main">
            <div class="form-container">
                <div class="medicamento-info">
                    <h2>💊 <?php echo htmlspecialchars($medicamento['nome_medicamento']); ?></h2>
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Dosagem:</label>
                            <span><?php echo htmlspecialchars($medicamento['dosagem']); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Estoque Atual:</label>
                            <span class="estoque-valor"><?php echo (float)$medicamento['quantidade_atual']; ?> unidades</span>
                        </div>
                        <div class="info-item">
                            <label>Tipo:</label>
                            <span><?php echo ucfirst($medicamento['tipo']); ?></span>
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
                        
                        <?php if ($medicamento['quantidade_atual'] <= 5): ?>
                            <div style="margin-top: 1rem; padding: 1rem; background: #fff3cd; border-radius: 6px;">
                                <strong>⚠️ Aviso:</strong> Seu estoque está baixo (<?php echo (float)$medicamento['quantidade_atual']; ?> unidades restantes). 
                                Considere <a href="reabastecer.php?id=<?php echo $medicamento_id; ?>">reabastecer</a> em breve.
                            </div>
                        <?php endif; ?>
                        
                        <p style="margin-top: 1rem;">
                            <a href="meus_medicamentos.php">Voltar aos medicamentos</a> | 
                            <a href="index.php">Ir ao dashboard</a>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if ($medicamento['quantidade_atual'] > 0): ?>
                    <form method="POST" class="uso-form">
                        <fieldset class="form-section">
                            <legend>Registrar Uso</legend>
                            
                            <div class="form-group">
                                <label for="quantidade_usada">Quantidade Usada: *</label>
                                <input type="number" id="quantidade_usada" name="quantidade_usada" 
                                       min="0.01" max="<?php echo $medicamento['quantidade_atual']; ?>" 
                                       value="1" step="0.01" required>
                                <small>Máximo disponível: <?php echo (float)$medicamento['quantidade_atual']; ?> unidades</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="observacoes">Observações (opcional):</label>
                                <textarea id="observacoes" name="observacoes" rows="3" 
                                          placeholder="Ex: Tomado conforme horário, com alimento, etc."></textarea>
                            </div>
                        </fieldset>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-success">✅ Registrar Uso</button>
                            <a href="meus_medicamentos.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>❌ Estoque Esgotado</h3>
                        <p>Este medicamento não possui estoque disponível.</p>
                        <a href="reabastecer.php?id=<?php echo $medicamento_id; ?>" class="btn btn-primary">
                            📦 Reabastecer Agora
                        </a>
                        <a href="meus_medicamentos.php" class="btn btn-secondary">Voltar</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <footer class="footer">
            <p>&copy; 2024 Sistema de Lembrete de Medicamentos</p>
        </footer>
    </div>

    <style>
        .medicamento-info {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .medicamento-info h2 {
            margin: 0 0 1rem 0;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 0.5rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .info-item label {
            font-weight: 600;
            color: #666;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-item span {
            color: #333;
            font-size: 1rem;
        }

        .estoque-valor {
            font-weight: 600;
            color: #667eea;
        }

        .uso-form {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .form-section {
            border: none;
            padding: 2rem;
            margin: 0;
        }

        .form-section legend {
            background: #28a745;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>