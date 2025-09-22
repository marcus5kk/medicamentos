<?php
require_once 'config.php';

// Verificar se é admin master
if (!isset($_SESSION['nivel_acesso']) || $_SESSION['nivel_acesso'] != 1) {
    header('Location: login.php');
    exit;
}

$pdo = conectarBanco();
$erro = '';
$sucesso = '';

// Processar cadastro de empresa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome_empresa = limparInput($_POST['nome_empresa']);
    $email_empresa = limparInput($_POST['email_empresa']);
    $telefone = limparInput($_POST['telefone']);
    $endereco = limparInput($_POST['endereco']);
    $usuario_empresa = limparInput($_POST['usuario_empresa']);
    $senha_empresa = $_POST['senha_empresa'];
    
    // Validações
    if (empty($nome_empresa) || empty($usuario_empresa) || empty($senha_empresa)) {
        $erro = 'Nome da empresa, usuário e senha são obrigatórios.';
    } elseif (strlen($senha_empresa) < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } else {
        // Gerar token único para cadastro
        $token_cadastro = bin2hex(random_bytes(16));
        
        try {
            $pdo->beginTransaction();
            
            // Inserir empresa
            $stmt = $pdo->prepare("INSERT INTO empresas (nome_empresa, email_empresa, telefone, endereco, token_cadastro) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nome_empresa, $email_empresa, $telefone, $endereco, $token_cadastro]);
            $empresa_id = $pdo->lastInsertId();
            
            // Inserir usuário da empresa (nível 2)
            $senha_hash = criptografarSenha($senha_empresa);
            $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, senha, nome_completo, email, nivel_acesso, empresa_id) VALUES (?, ?, ?, ?, 2, ?)");
            $stmt->execute([$usuario_empresa, $senha_hash, $nome_empresa . ' - Admin', $email_empresa, $empresa_id]);
            
            $pdo->commit();
            $sucesso = "Empresa cadastrada com sucesso!<br>Link de cadastro: <strong>register.php?token=$token_cadastro</strong>";
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $erro = 'Erro ao cadastrar empresa: ' . $e->getMessage();
        }
    }
}

// Buscar empresas existentes
$stmt = $pdo->prepare("SELECT e.*, u.usuario as admin_usuario FROM empresas e LEFT JOIN usuarios u ON e.id = u.empresa_id AND u.nivel_acesso = 2 ORDER BY e.data_cadastro DESC");
$stmt->execute();
$empresas = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Empresas - Admin Master</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header admin-header">
            <h1>🏢 Gerenciar Empresas - Admin Master</h1>
            <div class="user-info">
                <span>Admin Master</span>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </header>

        <nav class="nav">
            <a href="painel_admin.php" class="nav-link">Dashboard</a>
            <a href="cadastro_empresas.php" class="nav-link active">Empresas</a>
            <a href="usuarios_master.php" class="nav-link">Todos Usuários</a>
        </nav>

        <main class="main">
            <div class="section">
                <h2>🆕 Cadastrar Nova Empresa</h2>

                <?php if ($erro): ?>
                    <div class="alert alert-error"><?php echo $erro; ?></div>
                <?php endif; ?>

                <?php if ($sucesso): ?>
                    <div class="alert alert-success"><?php echo $sucesso; ?></div>
                <?php endif; ?>

                <form method="POST" class="form-empresa">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nome_empresa">Nome da Empresa: *</label>
                            <input type="text" id="nome_empresa" name="nome_empresa" required
                                   value="<?php echo isset($_POST['nome_empresa']) ? htmlspecialchars($_POST['nome_empresa']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="email_empresa">E-mail da Empresa:</label>
                            <input type="email" id="email_empresa" name="email_empresa"
                                   value="<?php echo isset($_POST['email_empresa']) ? htmlspecialchars($_POST['email_empresa']) : ''; ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="telefone">Telefone:</label>
                            <input type="tel" id="telefone" name="telefone"
                                   value="<?php echo isset($_POST['telefone']) ? htmlspecialchars($_POST['telefone']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="endereco">Endereço:</label>
                            <input type="text" id="endereco" name="endereco"
                                   value="<?php echo isset($_POST['endereco']) ? htmlspecialchars($_POST['endereco']) : ''; ?>">
                        </div>
                    </div>

                    <h3>Dados do Admin da Empresa</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="usuario_empresa">Usuário Admin: *</label>
                            <input type="text" id="usuario_empresa" name="usuario_empresa" required
                                   value="<?php echo isset($_POST['usuario_empresa']) ? htmlspecialchars($_POST['usuario_empresa']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="senha_empresa">Senha: *</label>
                            <input type="password" id="senha_empresa" name="senha_empresa" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Cadastrar Empresa</button>
                </form>
            </div>

            <div class="section">
                <h2>📋 Empresas Cadastradas</h2>
                
                <?php if (empty($empresas)): ?>
                    <div class="empty-state">
                        <p>Nenhuma empresa cadastrada ainda.</p>
                    </div>
                <?php else: ?>
                    <div class="empresas-grid">
                        <?php foreach ($empresas as $empresa): ?>
                            <div class="empresa-card">
                                <div class="empresa-header">
                                    <h3><?php echo htmlspecialchars($empresa['nome_empresa']); ?></h3>
                                    <span class="empresa-status <?php echo $empresa['ativa'] ? 'ativa' : 'inativa'; ?>">
                                        <?php echo $empresa['ativa'] ? 'Ativa' : 'Inativa'; ?>
                                    </span>
                                </div>
                                
                                <div class="empresa-info">
                                    <p><strong>Admin:</strong> <?php echo htmlspecialchars($empresa['admin_usuario'] ?? 'N/A'); ?></p>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($empresa['email_empresa'] ?? 'N/A'); ?></p>
                                    <p><strong>Telefone:</strong> <?php echo htmlspecialchars($empresa['telefone'] ?? 'N/A'); ?></p>
                                    <p><strong>Cadastro:</strong> <?php echo date('d/m/Y', strtotime($empresa['data_cadastro'])); ?></p>
                                </div>
                                
                                <div class="empresa-link">
                                    <strong>Link de Cadastro:</strong><br>
                                    <code>register.php?token=<?php echo $empresa['token_cadastro']; ?></code>
                                    <button onclick="copyToClipboard('register.php?token=<?php echo $empresa['token_cadastro']; ?>')" class="btn btn-small">Copiar</button>
                                </div>
                                
                                <div class="empresa-actions">
                                    <a href="usuarios_empresa.php?empresa_id=<?php echo $empresa['id']; ?>" class="btn btn-small">Ver Usuários</a>
                                    <a href="editar_empresa.php?id=<?php echo $empresa['id']; ?>" class="btn btn-small">Editar</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <footer class="footer">
            <p>&copy; 2024 Sistema de Medicamentos - Multi-Empresa</p>
        </footer>
    </div>

    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(window.location.origin + '/' + text).then(function() {
                alert('Link copiado para a área de transferência!');
            });
        }
    </script>
</body>
</html>