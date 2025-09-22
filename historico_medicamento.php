<?php
require_once 'config.php';
verificarLogin();

$erro = '';
$medicamento = null;
$historico = [];

// Verificar se ID foi fornecido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: meus_medicamentos.php?erro=ID inválido');
    exit;
}

$medicamento_id = $_GET['id'];
$pdo = conectarBanco();

try {
    // Paginação
    $page_historico = max(1, (int)($_GET['page_historico'] ?? 1));
    $page_mensagens = max(1, (int)($_GET['page_mensagens'] ?? 1));
    $per_page_historico = 10;
    $per_page_mensagens = 5;
    $offset_historico = ($page_historico - 1) * $per_page_historico;
    $offset_mensagens = ($page_mensagens - 1) * $per_page_mensagens;
    
    // Buscar dados do medicamento
    $stmt = $pdo->prepare("
        SELECT nome_medicamento, tipo, dosagem, quantidade_atual, quantidade_total
        FROM medicamentos 
        WHERE id = ? AND usuario_id = ? AND ativo = TRUE
    ");
    $stmt->execute([$medicamento_id, $_SESSION['usuario_id']]);
    $medicamento = $stmt->fetch();
    
    if (!$medicamento) {
        header('Location: meus_medicamentos.php?erro=Medicamento não encontrado');
        exit;
    }
    
    // Contar total de registros do histórico
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM controle_estoque WHERE medicamento_id = ?");
    $stmt->execute([$medicamento_id]);
    $total_historico = $stmt->fetchColumn();
    $total_pages_historico = ceil($total_historico / $per_page_historico);
    
    // Buscar histórico de uso com paginação
    $stmt = $pdo->prepare("
        SELECT ce.*, 
               ce.data_movimentacao as data_movimentacao_ajustada,
               '📋 Movimentação' as tipo_formatado
        FROM controle_estoque ce
        WHERE ce.medicamento_id = ?
        ORDER BY ce.data_movimentacao DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$medicamento_id, $per_page_historico, $offset_historico]);
    $historico = $stmt->fetchAll();
    
    // Contar total de mensagens (todas as mensagens, independente do status)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM historico_mensagens WHERE medicamento_id = ?");
    $stmt->execute([$medicamento_id]);
    $total_mensagens = $stmt->fetchColumn();
    $total_pages_mensagens = ceil($total_mensagens / $per_page_mensagens);
    
    // Buscar histórico de mensagens WhatsApp com paginação (todas as mensagens)
    $stmt = $pdo->prepare("
        SELECT hm.*,
               hm.data_envio as data_envio_ajustada,
               CASE 
                   WHEN hm.status = 'enviado' THEN '✅'
                   WHEN hm.status = 'pendente' THEN '⏳'
                   WHEN hm.status = 'erro' THEN '❌'
                   ELSE '❓'
               END as status_icon,
               CASE 
                   WHEN hm.tipo_mensagem = 'estoque_baixo' THEN '⚠️ Estoque Baixo'
                   WHEN hm.tipo_mensagem = 'lembrete' THEN '💊 Lembrete'
                   ELSE '📱 Mensagem'
               END as tipo_formatado
        FROM historico_mensagens hm
        WHERE hm.medicamento_id = ?
        ORDER BY hm.data_envio DESC, hm.id DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$medicamento_id, $per_page_mensagens, $offset_mensagens]);
    $mensagens = $stmt->fetchAll();
    
} catch (Exception $e) {
    $erro = 'Erro ao carregar histórico: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico - <?php echo htmlspecialchars($medicamento['nome_medicamento'] ?? 'Medicamento'); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>📊 Histórico do Medicamento</h1>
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
            <a href="whatsapp.php" class="nav-link">WhatsApp</a>
            <?php if($_SESSION['usuario'] === 'admin'): ?>
                <a href="painel_admin.php" class="nav-link admin">Admin</a>
            <?php endif; ?>
        </nav>

        <main class="main">
            <?php if ($erro): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($erro); ?>
                </div>
            <?php elseif ($medicamento): ?>
                
                <!-- Cabeçalho do Medicamento -->
                <div class="medicamento-header">
                    <h2>💊 <?php echo htmlspecialchars($medicamento['nome_medicamento']); ?></h2>
                    <div class="medicamento-info">
                        <span><strong>Tipo:</strong> <?php echo ucfirst($medicamento['tipo']); ?></span>
                        <span><strong>Dosagem:</strong> <?php echo htmlspecialchars($medicamento['dosagem']); ?></span>
                        <span><strong>Estoque:</strong> <?php echo (float)$medicamento['quantidade_atual']; ?></span>
                    </div>
                </div>

                <!-- Histórico de Uso/Reabastecimento -->
                <div class="section">
                    <h3>📈 Histórico de Uso e Reabastecimento</h3>
                    
                    <?php if (empty($historico)): ?>
                        <div class="empty-state">
                            <p>Nenhum registro de uso ou reabastecimento encontrado.</p>
                        </div>
                    <?php else: ?>
                        <div class="historico-list">
                            <?php foreach ($historico as $evento): ?>
                                <?php 
                                $diferenca = $evento['quantidade_atual'] - $evento['quantidade_anterior'];
                                $tipo_movimento = $diferenca > 0 ? 'reabastecimento' : 'uso';
                                ?>
                                <div class="historico-item tipo-<?php echo $tipo_movimento; ?>">
                                    <div class="evento-info">
                                        <span class="evento-tipo"><?php echo $evento['tipo_formatado']; ?></span>
                                        <span class="evento-data"><?php 
                                            $dt = new DateTime($evento['data_movimentacao_ajustada'], new DateTimeZone('UTC'));
                                            $dt->setTimezone(new DateTimeZone('America/Sao_Paulo'));
                                            echo $dt->format('d/m/Y H:i');
                                        ?></span>
                                    </div>
                                    <div class="evento-detalhes">
                                        <span class="quantidade">
                                            <?php if ($diferenca < 0): ?>
                                                Quantidade: <?php echo (float)$diferenca; ?>
                                            <?php else: ?>
                                                Quantidade: +<?php echo (float)$diferenca; ?>
                                            <?php endif; ?>
                                        </span>
                                        <span class="saldo-anterior">
                                            Saldo: <?php echo (float)$evento['quantidade_anterior']; ?> → <?php echo (float)$evento['quantidade_atual']; ?>
                                        </span>
                                        <?php if (!empty($evento['observacoes'])): ?>
                                            <span class="observacao"><?php echo htmlspecialchars($evento['observacoes']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Paginação do Histórico -->
                        <?php if ($total_pages_historico > 1): ?>
                            <div class="pagination">
                                <div class="pagination-info">
                                    Página <?php echo $page_historico; ?> de <?php echo $total_pages_historico; ?> 
                                    (<?php echo $total_historico; ?> registros)
                                </div>
                                <div class="pagination-links">
                                    <?php if ($page_historico > 1): ?>
                                        <a href="?id=<?php echo $medicamento_id; ?>&page_historico=<?php echo $page_historico - 1; ?>&page_mensagens=<?php echo $page_mensagens; ?>" class="btn btn-small">← Anterior</a>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page_historico - 2); $i <= min($total_pages_historico, $page_historico + 2); $i++): ?>
                                        <a href="?id=<?php echo $medicamento_id; ?>&page_historico=<?php echo $i; ?>&page_mensagens=<?php echo $page_mensagens; ?>" 
                                           class="btn btn-small <?php echo $i == $page_historico ? 'active' : ''; ?>"><?php echo $i; ?></a>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page_historico < $total_pages_historico): ?>
                                        <a href="?id=<?php echo $medicamento_id; ?>&page_historico=<?php echo $page_historico + 1; ?>&page_mensagens=<?php echo $page_mensagens; ?>" class="btn btn-small">Próxima →</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- Histórico de Mensagens WhatsApp -->
                <div class="section">
                    <h3>📱 Histórico de Lembretes WhatsApp</h3>
                    
                    <?php if (empty($mensagens)): ?>
                        <div class="empty-state">
                            <p>Nenhum lembrete WhatsApp enviado ainda.</p>
                        </div>
                    <?php else: ?>
                        <div class="mensagens-list">
                            <?php foreach ($mensagens as $msg): ?>
                                <div class="mensagem-item status-<?php echo $msg['status']; ?> tipo-<?php echo $msg['tipo_mensagem']; ?>">
                                    <div class="mensagem-header">
                                        <span class="status-icon"><?php echo $msg['status_icon']; ?></span>
                                        <span class="mensagem-tipo"><?php echo $msg['tipo_formatado']; ?></span>
                                        <span class="mensagem-data"><?php 
                                            $dt = new DateTime($msg['data_envio_ajustada'], new DateTimeZone('UTC'));
                                            $dt->setTimezone(new DateTimeZone('America/Sao_Paulo'));
                                            echo $dt->format('d/m/Y H:i');
                                        ?></span>
                                        <span class="mensagem-telefone"><?php echo htmlspecialchars($msg['telefone']); ?></span>
                                    </div>
                                    <div class="mensagem-conteudo">
                                        <?php echo nl2br(htmlspecialchars($msg['mensagem'])); ?>
                                    </div>
                                    <div class="mensagem-status">
                                        <span class="status-text">Status: <?php echo ucfirst($msg['status']); ?></span>
                                        <span class="tipo-badge"><?php echo $msg['tipo_formatado']; ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Paginação das Mensagens -->
                        <?php if ($total_pages_mensagens > 1): ?>
                            <div class="pagination">
                                <div class="pagination-info">
                                    Página <?php echo $page_mensagens; ?> de <?php echo $total_pages_mensagens; ?> 
                                    (<?php echo $total_mensagens; ?> mensagens)
                                </div>
                                <div class="pagination-links">
                                    <?php if ($page_mensagens > 1): ?>
                                        <a href="?id=<?php echo $medicamento_id; ?>&page_historico=<?php echo $page_historico; ?>&page_mensagens=<?php echo $page_mensagens - 1; ?>" class="btn btn-small">← Anterior</a>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page_mensagens - 2); $i <= min($total_pages_mensagens, $page_mensagens + 2); $i++): ?>
                                        <a href="?id=<?php echo $medicamento_id; ?>&page_historico=<?php echo $page_historico; ?>&page_mensagens=<?php echo $i; ?>" 
                                           class="btn btn-small <?php echo $i == $page_mensagens ? 'active' : ''; ?>"><?php echo $i; ?></a>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page_mensagens < $total_pages_mensagens): ?>
                                        <a href="?id=<?php echo $medicamento_id; ?>&page_historico=<?php echo $page_historico; ?>&page_mensagens=<?php echo $page_mensagens + 1; ?>" class="btn btn-small">Próxima →</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="actions-section">
                    <a href="meus_medicamentos.php" class="btn btn-secondary">⬅️ Voltar</a>
                    <a href="editar_medicamento.php?id=<?php echo $medicamento_id; ?>" class="btn btn-primary">✏️ Editar Medicamento</a>
                </div>

            <?php endif; ?>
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

    <style>
        .pagination {
            margin-top: 2rem;
            padding: 1rem 0;
            border-top: 1px solid #e9ecef;
            text-align: center;
        }
        
        .pagination-info {
            margin-bottom: 1rem;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .pagination-links {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .pagination-links .btn.active {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .medicamento-header {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            border-left: 4px solid #007bff;
        }
        
        .medicamento-header h2 {
            margin: 0 0 1rem 0;
            color: #333;
        }
        
        .medicamento-info {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
        }
        
        .medicamento-info span {
            color: #666;
            font-size: 0.9rem;
        }
        
        .section {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #e9ecef;
        }
        
        .section h3 {
            margin: 0 0 1.5rem 0;
            color: #333;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 0.5rem;
        }
        
        .historico-item, .mensagem-item {
            background: #f8f9fa;
            border-radius: 6px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid #17a2b8;
        }
        
        .historico-item.tipo-uso {
            border-left-color: #fd7e14;
        }
        
        .historico-item.tipo-reabastecimento {
            border-left-color: #28a745;
        }
        
        .evento-info, .mensagem-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .evento-detalhes {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            font-size: 0.9rem;
            color: #666;
        }
        
        .mensagem-conteudo {
            background: white;
            padding: 0.75rem;
            border-radius: 4px;
            margin: 0.5rem 0;
            border: 1px solid #e9ecef;
        }
        
        .mensagem-item.status-enviado {
            border-left-color: #28a745;
        }
        
        .mensagem-item.status-pendente {
            border-left-color: #ffc107;
        }
        
        .mensagem-item.status-erro {
            border-left-color: #dc3545;
        }
        
        /* Estilos para diferentes tipos de mensagem */
        .mensagem-item.tipo-estoque_baixo {
            border-left-color: #ffc107 !important;
            background-color: #fff8e1;
        }
        
        .mensagem-item.tipo-lembrete {
            border-left-color: #007bff !important;
        }
        
        .mensagem-tipo {
            background: #f8f9fa;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-right: 0.5rem;
        }
        
        .tipo-estoque_baixo .mensagem-tipo {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .tipo-lembrete .mensagem-tipo {
            background: #cce5ff;
            color: #004085;
            border: 1px solid #b3d7ff;
        }
        
        .tipo-badge {
            background: #e9ecef;
            color: #495057;
            padding: 0.15rem 0.4rem;
            border-radius: 3px;
            font-size: 0.75rem;
            margin-left: 0.5rem;
        }
        
        .actions-section {
            text-align: center;
            padding: 2rem 0;
        }
        
        .actions-section .btn {
            margin: 0 0.5rem;
        }
    </style>
</body>
</html>