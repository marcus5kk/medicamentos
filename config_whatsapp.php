<?php
require_once 'config.php';
verificarLogin();

$pdo = conectarBanco();
$sucesso = '';
$erro = '';

// Buscar dados do usuário
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch();

// Processar atualização
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $whatsapp = limparInput($_POST['whatsapp']);
    
    if (!empty($whatsapp)) {
        // Validação básica do número
        $whatsapp_limpo = preg_replace('/[^0-9]/', '', $whatsapp);
        
        if (strlen($whatsapp_limpo) >= 10 && strlen($whatsapp_limpo) <= 13) {
            $stmt = $pdo->prepare("UPDATE usuarios SET whatsapp = ? WHERE id = ?");
            
            if ($stmt->execute([$whatsapp_limpo, $_SESSION['usuario_id']])) {
                $sucesso = 'Número do WhatsApp salvo com sucesso! Você receberá lembretes automáticos.';
                $usuario['whatsapp'] = $whatsapp_limpo;
            } else {
                $erro = 'Erro ao salvar número. Tente novamente.';
            }
        } else {
            $erro = 'Número de WhatsApp inválido. Digite apenas números com DDD.';
        }
    } else {
        // Remover WhatsApp
        $stmt = $pdo->prepare("UPDATE usuarios SET whatsapp = NULL WHERE id = ?");
        if ($stmt->execute([$_SESSION['usuario_id']])) {
            $sucesso = 'WhatsApp removido. Você não receberá mais lembretes automáticos.';
            $usuario['whatsapp'] = null;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurar WhatsApp - Sistema de Medicamentos</title>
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
            <a href="index.php" class="nav-link">Dashboard</a>
            <a href="cadastro_medicamentos.php" class="nav-link">Cadastrar Medicamento</a>
            <a href="meus_medicamentos.php" class="nav-link">Meus Medicamentos</a>
            <a href="historico.php" class="nav-link">Histórico</a>
            <a href="config_whatsapp.php" class="nav-link active">WhatsApp</a>
        </nav>

        <main class="main">
            <div class="config-section">
                <h2>📱 Configuração do WhatsApp</h2>
                <p>Configure seu número do WhatsApp para receber lembretes automáticos dos seus medicamentos.</p>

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

                <div class="whatsapp-status">
                    <?php if ($usuario['whatsapp']): ?>
                        <div class="status-card status-active">
                            <div class="status-icon">✅</div>
                            <div class="status-info">
                                <h3>WhatsApp Ativo</h3>
                                <p>Número: +55 <?php echo formatarWhatsApp($usuario['whatsapp']); ?></p>
                                <small>Você receberá lembretes automáticos neste número</small>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="status-card status-inactive">
                            <div class="status-icon">❌</div>
                            <div class="status-info">
                                <h3>WhatsApp Inativo</h3>
                                <p>Nenhum número configurado</p>
                                <small>Configure seu número para receber lembretes</small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <form method="POST" class="config-form">
                    <div class="form-group">
                        <label for="whatsapp">Número do WhatsApp:</label>
                        <input type="tel" id="whatsapp" name="whatsapp" 
                               value="<?php echo $usuario['whatsapp'] ? $usuario['whatsapp'] : ''; ?>"
                               placeholder="11999999999">
                        <small>Digite apenas números com DDD (Ex: 11999999999)</small>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Salvar Configuração</button>
                    </div>
                </form>

                <div class="info-section">
                    <h3>ℹ️ Como funciona?</h3>
                    <ul>
                        <li>Configure seu número do WhatsApp acima</li>
                        <li>O sistema enviará lembretes automáticos nos horários dos seus medicamentos</li>
                        <li>Também receberá alertas quando o estoque estiver baixo</li>
                        <li>As mensagens são enviadas automaticamente, você não precisa fazer nada</li>
                    </ul>
                </div>

                <div class="security-note">
                    <p><strong>🔒 Segurança:</strong> Seu número é usado apenas para envio de lembretes. Nunca compartilhamos com terceiros.</p>
                </div>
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

</body>
</html>

<?php
function formatarWhatsApp($numero) {
    // Formatar número para exibição: (11) 99999-9999
    if (strlen($numero) === 11) {
        return '(' . substr($numero, 0, 2) . ') ' . 
               substr($numero, 2, 5) . '-' . 
               substr($numero, 7, 4);
    }
    return $numero;
}
?>