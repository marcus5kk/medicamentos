<?php
require_once 'config.php';

// Verificar se é admin
verificarAdmin();

$pdo = conectarBanco();

// Buscar estatísticas gerais
$stmt = $pdo->query("SELECT COUNT(*) as total_usuarios FROM usuarios WHERE usuario != 'admin'");
$total_usuarios = $stmt->fetch()['total_usuarios'];

$stmt = $pdo->query("SELECT COUNT(*) as total_medicamentos FROM medicamentos WHERE ativo = TRUE");
$total_medicamentos = $stmt->fetch()['total_medicamentos'];

$stmt = $pdo->query("SELECT COUNT(*) as mensagens_pendentes FROM historico_mensagens WHERE status = 'pendente'");
$mensagens_pendentes = $stmt->fetch()['mensagens_pendentes'];

$stmt = $pdo->query("SELECT COUNT(*) as estoque_baixo FROM medicamentos WHERE quantidade_atual <= 5 AND ativo = TRUE");
$estoque_baixo = $stmt->fetch()['estoque_baixo'];

// Buscar usuários com seus medicamentos
$stmt = $pdo->query("
    SELECT u.id, u.usuario, u.nome_completo, u.email, u.data_cadastro,
           COUNT(m.id) as total_medicamentos,
           COUNT(CASE WHEN m.quantidade_atual <= 5 THEN 1 END) as medicamentos_estoque_baixo
    FROM usuarios u
    LEFT JOIN medicamentos m ON u.id = m.usuario_id AND m.ativo = TRUE
    WHERE u.usuario != 'admin'
    GROUP BY u.id
    ORDER BY u.data_cadastro DESC
");
$usuarios = $stmt->fetchAll();

// Buscar medicamentos com estoque baixo
$stmt = $pdo->query("
    SELECT m.*, u.usuario, u.nome_completo
    FROM medicamentos m
    JOIN usuarios u ON m.usuario_id = u.id
    WHERE m.quantidade_atual <= 5 AND m.ativo = TRUE
    ORDER BY m.quantidade_atual ASC
");
$medicamentos_estoque_baixo = $stmt->fetchAll();

// Processar ação de envio de mensagem teste
$mensagem_teste = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'teste_whatsapp') {
    // Simular envio de mensagem teste
    $mensagem_teste = 'Mensagem de teste enviada com sucesso! (Simulação - configure o WhatsApp Web para envio real)';
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin - Sistema de Medicamentos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header admin-header">
            <h1>🛠️ Painel Administrativo</h1>
            <div class="user-info">
                <span>Administrador</span>
                <a href="index.php" class="btn-logout">Voltar ao Sistema</a>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </header>

        <nav class="nav admin-nav">
            <a href="#estatisticas" class="nav-link active">Estatísticas</a>
            <a href="#usuarios" class="nav-link">Usuários</a>
            <a href="#estoque" class="nav-link">Estoque Baixo</a>
            <a href="#whatsapp" class="nav-link">WhatsApp</a>
        </nav>

        <main class="main">
            <!-- Estatísticas Gerais -->
            <section id="estatisticas" class="section">
                <h2>📊 Estatísticas Gerais</h2>
                
                <div class="admin-stats">
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-content">
                            <h3><?php echo $total_usuarios; ?></h3>
                            <p>Usuários Cadastrados</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">💊</div>
                        <div class="stat-content">
                            <h3><?php echo $total_medicamentos; ?></h3>
                            <p>Medicamentos Ativos</p>
                        </div>
                    </div>
                    
                    <div class="stat-card alert">
                        <div class="stat-icon">⚠️</div>
                        <div class="stat-content">
                            <h3><?php echo $estoque_baixo; ?></h3>
                            <p>Estoque Baixo</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">📱</div>
                        <div class="stat-content">
                            <h3><?php echo $mensagens_pendentes; ?></h3>
                            <p>Mensagens Pendentes</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Lista de Usuários -->
            <section id="usuarios" class="section">
                <h2>👥 Usuários do Sistema</h2>
                
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Usuário</th>
                                <th>Nome Completo</th>
                                <th>E-mail</th>
                                <th>Medicamentos</th>
                                <th>Estoque Baixo</th>
                                <th>Data Cadastro</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $user): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($user['usuario']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($user['nome_completo'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($user['email'] ?: '-'); ?></td>
                                    <td>
                                        <span class="badge"><?php echo $user['total_medicamentos']; ?></span>
                                    </td>
                                    <td>
                                        <?php if ($user['medicamentos_estoque_baixo'] > 0): ?>
                                            <span class="badge badge-alert"><?php echo $user['medicamentos_estoque_baixo']; ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-success">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($user['data_cadastro'])); ?></td>
                                    <td>
                                        <a href="ver_usuario.php?id=<?php echo $user['id']; ?>" class="btn btn-small">Ver Detalhes</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Medicamentos com Estoque Baixo -->
            <section id="estoque" class="section">
                <h2>⚠️ Medicamentos com Estoque Baixo</h2>
                
                <?php if (empty($medicamentos_estoque_baixo)): ?>
                    <div class="empty-state success">
                        <p>✅ Nenhum medicamento com estoque baixo no momento!</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Usuário</th>
                                    <th>Medicamento</th>
                                    <th>Dosagem</th>
                                    <th>Estoque Atual</th>
                                    <th>Estoque Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($medicamentos_estoque_baixo as $med): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($med['nome_completo'] ?: $med['usuario']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($med['nome_medicamento']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($med['dosagem']); ?></td>
                                        <td>
                                            <span class="badge badge-alert"><?php echo $med['quantidade_atual']; ?></span>
                                        </td>
                                        <td><?php echo $med['quantidade_total']; ?></td>
                                        <td>
                                            <?php if ($med['quantidade_atual'] <= 2): ?>
                                                <span class="status-critical">Crítico</span>
                                            <?php else: ?>
                                                <span class="status-warning">Baixo</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Configuração WhatsApp -->
            <section id="whatsapp" class="section">
                <h2>📱 Configuração WhatsApp Web</h2>
                
                <?php if ($mensagem_teste): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($mensagem_teste); ?>
                    </div>
                <?php endif; ?>
                
                <div class="whatsapp-config">
                    <div class="config-card">
                        <h3>Status da Conexão</h3>
                        <div class="status-indicator">
                            <span class="status-dot offline"></span>
                            <span>Desconectado</span>
                        </div>
                        <p>Para ativar o envio automático de mensagens via WhatsApp Web, você precisa:</p>
                        <ol>
                            <li>Instalar o Node.js no servidor</li>
                            <li>Configurar o script whatsapp.js</li>
                            <li>Escanear o QR Code com seu WhatsApp</li>
                            <li>Ativar o serviço automático</li>
                        </ol>
                    </div>
                    
                    <div class="config-actions">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="acao" value="teste_whatsapp">
                            <button type="submit" class="btn btn-primary">Testar Conexão</button>
                        </form>
                        
                        <a href="configurar_whatsapp.php" class="btn btn-secondary">Configurar WhatsApp</a>
                    </div>
                </div>
                
                <div class="whatsapp-instructions">
                    <h4>📋 Instruções de Configuração</h4>
                    <div class="instructions-grid">
                        <div class="instruction-item">
                            <h5>1. Instalar Dependências</h5>
                            <code>npm install whatsapp-web.js qrcode-terminal</code>
                        </div>
                        
                        <div class="instruction-item">
                            <h5>2. Script Node.js</h5>
                            <p>O arquivo whatsapp.js está preparado para integração</p>
                        </div>
                        
                        <div class="instruction-item">
                            <h5>3. Configurar Cron</h5>
                            <p>Configure um cron job para verificar horários</p>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="footer">
            <p>&copy; 2024 Sistema de Lembrete de Medicamentos - Painel Administrativo</p>
        </footer>
    </div>

    <script>
        // Navegação por abas
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remover classe active de todos os links
                document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                
                // Adicionar classe active ao link clicado
                this.classList.add('active');
                
                // Mostrar/esconder seções
                const targetId = this.getAttribute('href').substring(1);
                document.querySelectorAll('.section').forEach(section => {
                    section.style.display = section.id === targetId ? 'block' : 'none';
                });
            });
        });
        
        // Mostrar apenas a primeira seção inicialmente
        document.querySelectorAll('.section').forEach((section, index) => {
            section.style.display = index === 0 ? 'block' : 'none';
        });
    </script>
</body>
</html>