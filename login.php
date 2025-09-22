<?php
require_once 'config.php';

$erro = '';
$sucesso = '';

// Se usuário já está logado, redirecionar
if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

// Processar login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = limparInput($_POST['usuario']);
    $senha = $_POST['senha'];
    
    if (empty($usuario) || empty($senha)) {
        $erro = 'Por favor, preencha todos os campos.';
    } else {
        $pdo = conectarBanco();
        
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario]);
        $user = $stmt->fetch();
        
        if ($user && verificarSenha($senha, $user['senha'])) {
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['usuario'] = $user['usuario'];
            $_SESSION['nome_completo'] = $user['nome_completo'];
            $_SESSION['nivel_acesso'] = $user['nivel_acesso'];
            $_SESSION['empresa_id'] = $user['empresa_id'];
            
            // Redirecionar baseado no nível de acesso
            if ($user['nivel_acesso'] == 1) {
                header('Location: painel_admin.php'); // Admin Master
            } elseif ($user['nivel_acesso'] == 2) {
                header('Location: dashboard_empresa.php'); // Empresa
            } else {
                header('Location: index.php'); // Usuário comum
            }
            exit;
        } else {
            $erro = 'Usuário ou senha incorretos.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Medicamentos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>🏥 Sistema de Medicamentos</h1>
                <p>Faça login para acessar seus lembretes</p>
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

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="usuario">Usuário:</label>
                    <input type="text" id="usuario" name="usuario" required 
                           value="<?php echo isset($_POST['usuario']) ? htmlspecialchars($_POST['usuario']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" required>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Entrar</button>
            </form>

            <div class="login-footer">
                <p>Não tem conta? <a href="register.php">Cadastre-se aqui</a></p>
                
            </div>
        </div>
    </div>
</body>
</html>