<?php
require_once 'config.php';
verificarLogin();

$erro = '';
$historico = [];
$medicamentos = [];

$pdo = conectarBanco();

try {
    // Paginação
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per_page = 10;
    $offset = ($page - 1) * $per_page;
    
    // Buscar lista de medicamentos do usuário para filtro
    $stmt = $pdo->prepare("
        SELECT id, nome_medicamento 
        FROM medicamentos 
        WHERE usuario_id = ? AND ativo = TRUE 
        ORDER BY nome_medicamento
    ");
    $stmt->execute([$_SESSION['usuario_id']]);
    $medicamentos = $stmt->fetchAll();
    
    // Filtros
    $filtro_medicamento = $_GET['medicamento'] ?? '';
    $filtro_tipo = $_GET['tipo'] ?? '';
    $filtro_data_inicio = $_GET['data_inicio'] ?? '';
    $filtro_data_fim = $_GET['data_fim'] ?? '';
    
    // Construir query de histórico
    $where_conditions = ["m.usuario_id = ?"];
    $params = [$_SESSION['usuario_id']];
    
    if ($filtro_medicamento && is_numeric($filtro_medicamento)) {
        $where_conditions[] = "m.id = ?";
        $params[] = $filtro_medicamento;
    }
    
    if ($filtro_tipo) {
        if ($filtro_tipo === 'uso') {
            $where_conditions[] = "ce.quantidade_atual < ce.quantidade_anterior";
        } elseif ($filtro_tipo === 'reabastecimento') {
            $where_conditions[] = "ce.quantidade_atual > ce.quantidade_anterior";
        }
    }
    
    if ($filtro_data_inicio) {
        $where_conditions[] = "DATE(ce.data_movimentacao) >= ?";
        $params[] = $filtro_data_inicio;
    }
    
    if ($filtro_data_fim) {
        $where_conditions[] = "DATE(ce.data_movimentacao) <= ?";
        $params[] = $filtro_data_fim;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Contar total de registros
    $count_params = $params; // Cópia dos parâmetros para contagem
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM controle_estoque ce
        JOIN medicamentos m ON ce.medicamento_id = m.id
        WHERE {$where_clause} AND m.ativo = TRUE
    ");
    $stmt->execute($count_params);
    $total_registros = $stmt->fetchColumn();
    $total_pages = ceil($total_registros / $per_page);
    
    // Buscar histórico geral com paginação
    $stmt = $pdo->prepare("
        SELECT ce.*, m.nome_medicamento, m.tipo as medicamento_tipo,
               ce.data_movimentacao as data_movimentacao_ajustada,
               '💊 Histórico' as tipo_formatado
        FROM controle_estoque ce
        JOIN medicamentos m ON ce.medicamento_id = m.id
        WHERE {$where_clause} AND m.ativo = TRUE
        ORDER BY ce.data_movimentacao DESC
        LIMIT ? OFFSET ?
    ");
    $params[] = $per_page;
    $params[] = $offset;
    $stmt->execute($params);
    $historico = $stmt->fetchAll();
    
    // Buscar estatísticas
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_eventos,
            SUM(CASE WHEN ce.quantidade_atual < ce.quantidade_anterior THEN 1 ELSE 0 END) as total_usos,
            SUM(CASE WHEN ce.quantidade_atual > ce.quantidade_anterior THEN 1 ELSE 0 END) as total_reabastecimentos,
            SUM(CASE WHEN ce.quantidade_atual < ce.quantidade_anterior THEN ABS(ce.quantidade_atual - ce.quantidade_anterior) ELSE 0 END) as total_medicamentos_usados,
            SUM(CASE WHEN ce.quantidade_atual > ce.quantidade_anterior THEN ABS(ce.quantidade_atual - ce.quantidade_anterior) ELSE 0 END) as total_medicamentos_reabastecidos
        FROM controle_estoque ce
        JOIN medicamentos m ON ce.medicamento_id = m.id
        WHERE {$where_clause} AND m.ativo = TRUE
    ");
    $stmt->execute($count_params);
    $estatisticas = $stmt->fetch();
    
} catch (Exception $e) {
    $erro = 'Erro ao carregar histórico: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico Geral - Sistema de Medicamentos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>📊 Histórico Geral</h1>
            <div class="user-info">
                <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome_completo'] ?? $_SESSION['usuario']); ?>!</span>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </header>

        <nav class="nav">
            <a href="index.php" class="nav-link">Dashboard</a>
            <a href="cadastro_medicamentos.php" class="nav-link">Cadastrar Medicamento</a>
            <a href="meus_medicamentos.php" class="nav-link">Meus Medicamentos</a>
            <a href="historico.php" class="nav-link active">Histórico</a>
            <a href="config_whatsapp.php" class="nav-link">WhatsApp</a>
            <?php if($_SESSION['usuario'] === 'admin'): ?>
                <a href="painel_admin.php" class="nav-link admin">Admin</a>
            <?php endif; ?>
        </nav>

        <main class="main">
            <?php if ($erro): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($erro); ?>
                </div>
            <?php else: ?>

                <!-- Filtros -->
                <div class="filtros-section">
                    <h3>🔍 Filtrar Histórico</h3>
                    <form method="GET" class="filtros-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="medicamento">Medicamento</label>
                                <select id="medicamento" name="medicamento">
                                    <option value="">Todos os medicamentos</option>
                                    <?php foreach ($medicamentos as $med): ?>
                                        <option value="<?php echo $med['id']; ?>" 
                                                <?php echo ($filtro_medicamento == $med['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($med['nome_medicamento']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="tipo">Tipo de Evento</label>
                                <select id="tipo" name="tipo">
                                    <option value="">Todos os tipos</option>
                                    <option value="uso" <?php echo ($filtro_tipo === 'uso') ? 'selected' : ''; ?>>💊 Uso</option>
                                    <option value="reabastecimento" <?php echo ($filtro_tipo === 'reabastecimento') ? 'selected' : ''; ?>>📦 Reabastecimento</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="data_inicio">Data Início</label>
                                <input type="date" id="data_inicio" name="data_inicio" value="<?php echo htmlspecialchars($filtro_data_inicio); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="data_fim">Data Fim</label>
                                <input type="date" id="data_fim" name="data_fim" value="<?php echo htmlspecialchars($filtro_data_fim); ?>">
                            </div>
                        </div>
                        
                        <div class="filtros-actions">
                            <button type="submit" class="btn btn-primary">Filtrar</button>
                            <a href="historico.php" class="btn btn-secondary">Limpar Filtros</a>
                        </div>
                    </form>
                </div>

                <!-- Estatísticas -->
                <?php if (isset($estatisticas)): ?>
                <div class="estatisticas-section">
                    <h3>📈 Resumo</h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $estatisticas['total_eventos']; ?></div>
                            <div class="stat-label">Total de Eventos</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $estatisticas['total_usos']; ?></div>
                            <div class="stat-label">Usos Registrados</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $estatisticas['total_reabastecimentos']; ?></div>
                            <div class="stat-label">Reabastecimentos</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo (float)$estatisticas['total_medicamentos_usados']; ?></div>
                            <div class="stat-label">Total Consumido</div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Lista do Histórico -->
                <div class="historico-section">
                    <h3>📋 Histórico de Eventos</h3>
                    
                    <?php if (empty($historico)): ?>
                        <div class="empty-state">
                            <p>Nenhum evento encontrado com os filtros aplicados.</p>
                            <p>Tente ajustar os filtros ou remova-os para ver todos os eventos.</p>
                        </div>
                    <?php else: ?>
                        <div class="historico-list">
                            <?php foreach ($historico as $evento): ?>
                                <?php 
                                $diferenca = $evento['quantidade_atual'] - $evento['quantidade_anterior'];
                                $tipo_movimento = $diferenca > 0 ? 'reabastecimento' : 'uso';
                                ?>
                                <div class="historico-item tipo-<?php echo $tipo_movimento; ?>">
                                    <div class="evento-header">
                                        <div class="evento-titulo">
                                            <span class="evento-tipo"><?php echo $evento['tipo_formatado']; ?></span>
                                            <span class="medicamento-nome">
                                                💊 <?php echo htmlspecialchars($evento['nome_medicamento']); ?>
                                            </span>
                                        </div>
                                        <span class="evento-data"><?php 
                                            $dt = new DateTime($evento['data_movimentacao_ajustada'], new DateTimeZone('UTC'));
                                            $dt->setTimezone(new DateTimeZone('America/Sao_Paulo'));
                                            echo $dt->format('d/m/Y H:i');
                                        ?></span>
                                    </div>
                                    
                                    <div class="evento-detalhes">
                                        <div class="detalhes-info">
                                            <span class="quantidade">
                                                Quantidade: 
                                                <?php if ($diferenca < 0): ?>
                                                    <span class="quantidade-uso"><?php echo (float)$diferenca; ?></span>
                                                <?php else: ?>
                                                    <span class="quantidade-reabastecimento">+<?php echo (float)$diferenca; ?></span>
                                                <?php endif; ?>
                                            </span>
                                            <span class="saldo">
                                                Saldo: <?php echo (float)$evento['quantidade_anterior']; ?> → <?php echo (float)$evento['quantidade_atual']; ?>
                                            </span>
                                        </div>
                                        
                                        <?php if (!empty($evento['observacoes'])): ?>
                                            <div class="evento-observacao">
                                                <strong>Observação:</strong> <?php echo htmlspecialchars($evento['observacoes']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="evento-actions">
                                        <a href="historico_medicamento.php?id=<?php echo $evento['medicamento_id']; ?>" class="btn btn-small">
                                            Ver Histórico Completo
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Paginação -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <div class="pagination-info">
                                    Página <?php echo $page; ?> de <?php echo $total_pages; ?> 
                                    (<?php echo $total_registros; ?> registros)
                                </div>
                                <div class="pagination-links">
                                    <?php 
                                    // Construir URL base mantendo filtros
                                    $url_params = [];
                                    if ($filtro_medicamento) $url_params['medicamento'] = $filtro_medicamento;
                                    if ($filtro_tipo) $url_params['tipo'] = $filtro_tipo;
                                    if ($filtro_data_inicio) $url_params['data_inicio'] = $filtro_data_inicio;
                                    if ($filtro_data_fim) $url_params['data_fim'] = $filtro_data_fim;
                                    ?>
                                    
                                    <?php if ($page > 1): ?>
                                        <?php $url_params['page'] = $page - 1; ?>
                                        <a href="?<?php echo http_build_query($url_params); ?>" class="btn btn-small">← Anterior</a>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                        <?php $url_params['page'] = $i; ?>
                                        <a href="?<?php echo http_build_query($url_params); ?>" 
                                           class="btn btn-small <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <?php $url_params['page'] = $page + 1; ?>
                                        <a href="?<?php echo http_build_query($url_params); ?>" class="btn btn-small">Próxima →</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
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
        .filtros-section, .estatisticas-section, .historico-section {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #e9ecef;
        }
        
        .filtros-section h3, .estatisticas-section h3, .historico-section h3 {
            margin: 0 0 1.5rem 0;
            color: #333;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 0.5rem;
        }
        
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
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #333;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        .filtros-actions {
            text-align: center;
        }
        
        .filtros-actions .btn {
            margin: 0 0.5rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .stat-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 6px;
            text-align: center;
            border-left: 4px solid #007bff;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #007bff;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        
        .historico-item {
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
        
        .evento-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .evento-titulo {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .evento-tipo {
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .medicamento-nome {
            color: #666;
            font-size: 0.9rem;
        }
        
        .evento-data {
            font-weight: 500;
            color: #666;
        }
        
        .detalhes-info {
            display: flex;
            gap: 1rem;
            margin-bottom: 0.5rem;
            flex-wrap: wrap;
        }
        
        .quantidade-uso {
            color: #fd7e14;
            font-weight: 600;
        }
        
        .quantidade-reabastecimento {
            color: #28a745;
            font-weight: 600;
        }
        
        .evento-observacao {
            background: white;
            padding: 0.75rem;
            border-radius: 4px;
            margin: 0.5rem 0;
            border: 1px solid #e9ecef;
            font-size: 0.9rem;
        }
        
        .evento-actions {
            text-align: right;
            margin-top: 1rem;
        }
        
        .limite-aviso {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 4px;
        }
    </style>
</body>
</html>