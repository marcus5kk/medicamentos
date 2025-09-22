<?php
require_once 'config.php';

// Verificar se é usuário de empresa (nível 2)
if (!isset($_SESSION['nivel_acesso']) || $_SESSION['nivel_acesso'] != 2) {
    header('Location: login.php');
    exit;
}

$pdo = conectarBanco();

// Buscar dados da empresa
$stmt = $pdo->prepare("SELECT e.*, u.nome_completo as admin_nome FROM empresas e JOIN usuarios u ON e.id = u.empresa_id WHERE e.id = ? AND u.id = ?");
$stmt->execute([$_SESSION['empresa_id'], $_SESSION['usuario_id']]);
$empresa = $stmt->fetch();

if (!$empresa) {
    header('Location: login.php');
    exit;
}

// Buscar usuários da empresa
$stmt = $pdo->prepare("SELECT u.*, COUNT(m.id) as total_medicamentos FROM usuarios u LEFT JOIN medicamentos m ON u.id = m.usuario_id WHERE u.empresa_id = ? AND u.nivel_acesso = 3 GROUP BY u.id ORDER BY u.data_cadastro DESC");
$stmt->execute([$_SESSION['empresa_id']]);
$usuarios_empresa = $stmt->fetchAll();

// Estatísticas da empresa
$stmt = $pdo->prepare("SELECT 
    COUNT(DISTINCT u.id) as total_usuarios,
    COUNT(DISTINCT m.id) as total_medicamentos,
    COUNT(DISTINCT CASE WHEN m.quantidade_atual <= 5 THEN m.id END) as medicamentos_estoque_baixo,
    COUNT(DISTINCT hm.id) as total_mensagens
FROM usuarios u 
LEFT JOIN medicamentos m ON u.id = m.usuario_id 
LEFT JOIN historico_mensagens hm ON u.id = hm.usuario_id 
WHERE u.empresa_id = ? AND u.nivel_acesso = 3");
$stmt->execute([$_SESSION['empresa_id']]);
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Empresa - <?php echo htmlspecialchars($empresa['nome_empresa']); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>🏢 <?php echo htmlspecialchars($empresa['nome_empresa']); ?></h1>
            <div class="user-info">
                <span>Admin: <?php echo htmlspecialchars($empresa['admin_nome']); ?></span>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </header>

        <nav class="nav">
            <a href="dashboard_empresa.php" class="nav-link active">Dashboard</a>
            <a href="usuarios_empresa.php" class="nav-link">Meus Usuários</a>
            <a href="relatorios_empresa.php" class="nav-link">Relatórios</a>
        </nav>

        <main class="main">
            <!-- Cards de Estatísticas -->
            <div class="dashboard-cards">
                <div class="card">
                    <div class="card-icon">👥</div>
                    <div class="card-content">
                        <h3><?php echo $stats['total_usuarios']; ?></h3>
                        <p>Usuários Ativos</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-icon">💊</div>
                    <div class="card-content">
                        <h3><?php echo $stats['total_medicamentos']; ?></h3>
                        <p>Medicamentos Cadastrados</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-icon">⚠️</div>
                    <div class="card-content">
                        <h3><?php echo $stats['medicamentos_estoque_baixo']; ?></h3>
                        <p>Estoque Baixo</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-icon">📱</div>
                    <div class="card-content">
                        <h3><?php echo $stats['total_mensagens']; ?></h3>
                        <p>Mensagens Enviadas</p>
                    </div>
                </div>
            </div>

            <!-- Link de Cadastro -->
            <section class="section">
                <h2>🔗 Link de Cadastro da Empresa</h2>
                <div class="link-cadastro-box">
                    <p><strong>Compartilhe este link para que novos usuários se cadastrem na sua empresa:</strong></p>
                    <div class="link-display">
                        <input type="text" value="<?php echo 'http://' . $_SERVER['HTTP_HOST'] . '/register.php?token=' . $empresa['token_cadastro']; ?>" id="linkCadastro" readonly>
                        <button onclick="copyLink()" class="btn btn-primary">Copiar Link</button>
                    </div>
                    <small>Usuários que se cadastrarem por este link serão automaticamente vinculados à sua empresa.</small>
                </div>
            </section>

            <!-- Lista de Usuários Recentes -->
            <section class="section">
                <h2>👥 Usuários da Empresa</h2>
                
                <?php if (empty($usuarios_empresa)): ?>
                    <div class="empty-state">
                        <p>Nenhum usuário cadastrado ainda na sua empresa.</p>
                        <p>Compartilhe o link de cadastro acima para que pessoas se registrem!</p>
                    </div>
                <?php else: ?>
                    <div class="usuarios-grid">
                        <?php foreach (array_slice($usuarios_empresa, 0, 6) as $usuario): ?>
                            <div class="usuario-card">
                                <div class="usuario-header">
                                    <h3><?php echo htmlspecialchars($usuario['nome_completo'] ?: $usuario['usuario']); ?></h3>
                                    <span class="usuario-status">Ativo</span>
                                </div>
                                
                                <div class="usuario-info">
                                    <p><strong>Usuário:</strong> <?php echo htmlspecialchars($usuario['usuario']); ?></p>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($usuario['email'] ?: 'N/A'); ?></p>
                                    <p><strong>WhatsApp:</strong> <?php echo $usuario['whatsapp'] ? 'Configurado' : 'Não configurado'; ?></p>
                                    <p><strong>Medicamentos:</strong> <?php echo $usuario['total_medicamentos']; ?></p>
                                    <p><strong>Cadastro:</strong> <?php echo date('d/m/Y', strtotime($usuario['data_cadastro'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if (count($usuarios_empresa) > 6): ?>
                        <div class="section-footer">
                            <a href="usuarios_empresa.php" class="btn btn-secondary">Ver Todos os Usuários (<?php echo count($usuarios_empresa); ?>)</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </main>

        <footer class="footer">
            <p>&copy; 2024 Sistema de Medicamentos - Multi-Empresa</p>
        </footer>
    </div>

    <script>
        function copyLink() {
            const linkInput = document.getElementById('linkCadastro');
            linkInput.select();
            linkInput.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(linkInput.value).then(function() {
                alert('Link copiado para a área de transferência!');
            });
        }
    </script>
</body>
</html>