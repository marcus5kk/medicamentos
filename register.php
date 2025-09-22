<?php
require_once 'config.php';

$erro = '';
$sucesso = '';
$token = $_GET['token'] ?? '';
$empresa_info = null;

// Se usuário já está logado, redirecionar
if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$pdo = conectarBanco();

// Se há token, buscar empresa
if ($token) {
    $stmt = $pdo->prepare("SELECT * FROM empresas WHERE token_cadastro = ? AND ativa = TRUE");
    $stmt->execute([$token]);
    $empresa_info = $stmt->fetch();
    
    if (!$empresa_info) {
        $erro = 'Token de cadastro inválido ou empresa inativa.';
    }
}

// Processar cadastro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = limparInput($_POST['usuario']);
    $senha = $_POST['senha'];
    $confirmar_senha = $_POST['confirmar_senha'];
    $nome_completo = limparInput($_POST['nome_completo']);
    $email = limparInput($_POST['email']);
    $whatsapp = limparInput($_POST['whatsapp']);
    
    // Validações
    if (empty($usuario) || empty($senha) || empty($confirmar_senha)) {
        $erro = 'Por favor, preencha todos os campos obrigatórios.';
    } elseif (strlen($usuario) < 3) {
        $erro = 'O usuário deve ter pelo menos 3 caracteres.';
    } elseif (strlen($senha) < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } elseif ($senha !== $confirmar_senha) {
        $erro = 'As senhas não coincidem.';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'E-mail inválido.';
    } else {
        $pdo = conectarBanco();
        
        // Verificar se usuário já existe
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario]);
        
        if ($stmt->fetchColumn() > 0) {
            $erro = 'Este usuário já está cadastrado.';
        } else {
            // Cadastrar usuário
            $senha_hash = criptografarSenha($senha);
            
            // Se tem token válido, vincular à empresa (nível 3), senão usuário sem empresa (nível 3)
            $nivel_acesso = 3;
            $empresa_id = $empresa_info ? $empresa_info['id'] : null;
            
            $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, senha, nome_completo, email, whatsapp, nivel_acesso, empresa_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$usuario, $senha_hash, $nome_completo, $email, $whatsapp, $nivel_acesso, $empresa_id])) {
                if ($empresa_info) {
                    $sucesso = "Usuário cadastrado com sucesso na empresa <strong>{$empresa_info['nome_empresa']}</strong>! Você pode fazer login agora.";
                } else {
                    $sucesso = 'Usuário cadastrado com sucesso! Você pode fazer login agora.';
                }
            } else {
                $erro = 'Erro ao cadastrar usuário. Tente novamente.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - Sistema de Medicamentos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>🏥 Criar Conta</h1>
                <?php if ($empresa_info): ?>
                    <p>Cadastro na empresa: <strong><?php echo htmlspecialchars($empresa_info['nome_empresa']); ?></strong></p>
                <?php else: ?>
                    <p>Cadastre-se para começar a gerenciar seus medicamentos</p>
                <?php endif; ?>
            </div>

            <?php if ($erro): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($erro); ?>
                </div>
            <?php endif; ?>

            <?php if ($sucesso): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($sucesso); ?>
                    <p><a href="login.php">Clique aqui para fazer login</a></p>
                </div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="usuario">Usuário: *</label>
                    <input type="text" id="usuario" name="usuario" required 
                           value="<?php echo isset($_POST['usuario']) ? htmlspecialchars($_POST['usuario']) : ''; ?>"
                           placeholder="Mínimo 3 caracteres">
                </div>

                <div class="form-group">
                    <label for="nome_completo">Nome Completo:</label>
                    <input type="text" id="nome_completo" name="nome_completo" 
                           value="<?php echo isset($_POST['nome_completo']) ? htmlspecialchars($_POST['nome_completo']) : ''; ?>"
                           placeholder="Seu nome completo">
                </div>

                <div class="form-group">
                    <label for="email">E-mail:</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                           placeholder="seu@email.com">
                </div>

                <div class="form-group">
                    <label for="whatsapp">WhatsApp: (para receber lembretes)</label>
                    <input type="tel" id="whatsapp" name="whatsapp" 
                           value="<?php echo isset($_POST['whatsapp']) ? htmlspecialchars($_POST['whatsapp']) : ''; ?>"
                           placeholder="(11) 99999-9999">
                    <small>Digite seu número com DDD para receber lembretes automáticos</small>
                </div>

                <div class="form-group">
                    <label for="senha">Senha: *</label>
                    <input type="password" id="senha" name="senha" required 
                           placeholder="Mínimo 6 caracteres">
                </div>

                <div class="form-group">
                    <label for="confirmar_senha">Confirmar Senha: *</label>
                    <input type="password" id="confirmar_senha" name="confirmar_senha" required 
                           placeholder="Digite a senha novamente">
                </div>

                <button type="submit" class="btn btn-primary btn-full">Cadastrar</button>
            </form>

            <div class="login-footer">
                <p>Já tem conta? <a href="login.php">Faça login aqui</a></p>
            </div>
        </div>
    </div>
</body>
</html>