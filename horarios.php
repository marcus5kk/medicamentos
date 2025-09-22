<?php
require_once 'config.php';
verificarLogin();

$erro = '';
$horarios = [];
$medicamentos = [];

$pdo = conectarBanco();

try {
    // Paginação
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per_page = 15;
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
    $filtro_horario = $_GET['horario'] ?? '';
    $filtro_periodo = $_GET['periodo'] ?? '';
    
    // Construir query de horários
    $where_conditions = ["m.usuario_id = ?", "m.ativo = TRUE", "hm.ativo = TRUE"];
    $params = [$_SESSION['usuario_id']];
    
    if ($filtro_medicamento && is_numeric($filtro_medicamento)) {
        $where_conditions[] = "m.id = ?";
        $params[] = $filtro_medicamento;
    }
    
    if ($filtro_horario) {
        $where_conditions[] = "TIME(hm.horario) = ?";
        $params[] = $filtro_horario;
    }
    
    if ($filtro_periodo) {
        switch ($filtro_periodo) {
            case 'manha':
                $where_conditions[] = "TIME(hm.horario) BETWEEN '06:00' AND '11:59'";
                break;
            case 'tarde':
                $where_conditions[] = "TIME(hm.horario) BETWEEN '12:00' AND '17:59'";
                break;
            case 'noite':
                $where_conditions[] = "TIME(hm.horario) BETWEEN '18:00' AND '23:59'";
                break;
            case 'madrugada':
                $where_conditions[] = "(TIME(hm.horario) BETWEEN '00:00' AND '05:59')";
                break;
        }
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Contar total de registros
    $count_params = $params; // Cópia dos parâmetros para contagem
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM horarios_medicamentos hm
        JOIN medicamentos m ON hm.medicamento_id = m.id
        WHERE {$where_clause}
    ");
    $stmt->execute($count_params);
    $total_registros = $stmt->fetchColumn();
    $total_pages = ceil($total_registros / $per_page);
    
    // Buscar horários com paginação
    $stmt = $pdo->prepare("
        SELECT hm.*, m.nome_medicamento, m.dosagem, m.tipo as medicamento_tipo,
               m.quantidade_atual, m.quantidade_por_dose,
               CASE 
                   WHEN TIME(hm.horario) BETWEEN '06:00' AND '11:59' THEN 'Manhã'
                   WHEN TIME(hm.horario) BETWEEN '12:00' AND '17:59' THEN 'Tarde'
                   WHEN TIME(hm.horario) BETWEEN '18:00' AND '23:59' THEN 'Noite'
                   ELSE 'Madrugada'
               END as periodo_dia
        FROM horarios_medicamentos hm
        JOIN medicamentos m ON hm.medicamento_id = m.id
        WHERE {$where_clause}
        ORDER BY hm.horario ASC, m.nome_medicamento ASC
        LIMIT ? OFFSET ?
    ");
    $params[] = $per_page;
    $params[] = $offset;
    $stmt->execute($params);
    $horarios = $stmt->fetchAll();
    
    // Buscar estatísticas
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_horarios,
            COUNT(DISTINCT m.id) as total_medicamentos,
            SUM(CASE WHEN TIME(hm.horario) BETWEEN '06:00' AND '11:59' THEN 1 ELSE 0 END) as total_manha,
            SUM(CASE WHEN TIME(hm.horario) BETWEEN '12:00' AND '17:59' THEN 1 ELSE 0 END) as total_tarde,
            SUM(CASE WHEN TIME(hm.horario) BETWEEN '18:00' AND '23:59' THEN 1 ELSE 0 END) as total_noite,
            SUM(CASE WHEN TIME(hm.horario) BETWEEN '00:00' AND '05:59' THEN 1 ELSE 0 END) as total_madrugada
        FROM horarios_medicamentos hm
        JOIN medicamentos m ON hm.medicamento_id = m.id
        WHERE {$where_clause}
    ");
    $stmt->execute($count_params);
    $estatisticas = $stmt->fetch();
    
} catch (Exception $e) {
    $erro = 'Erro ao carregar horários: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Todos os Horários - Sistema de Medicamentos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>🕐 Todos os Horários</h1>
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
                    <h3>🔍 Filtrar Horários</h3>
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
                                <label for="periodo">Período do Dia</label>
                                <select id="periodo" name="periodo">
                                    <option value="">Todos os períodos</option>
                                    <option value="manha" <?php echo ($filtro_periodo === 'manha') ? 'selected' : ''; ?>>🌅 Manhã (06:00-11:59)</option>
                                    <option value="tarde" <?php echo ($filtro_periodo === 'tarde') ? 'selected' : ''; ?>>☀️ Tarde (12:00-17:59)</option>
                                    <option value="noite" <?php echo ($filtro_periodo === 'noite') ? 'selected' : ''; ?>>🌙 Noite (18:00-23:59)</option>
                                    <option value="madrugada" <?php echo ($filtro_periodo === 'madrugada') ? 'selected' : ''; ?>>🌃 Madrugada (00:00-05:59)</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="horario">Horário Específico</label>
                                <input type="time" id="horario" name="horario" value="<?php echo htmlspecialchars($filtro_horario); ?>">
                            </div>
                        </div>
                        
                        <div class="filtros-actions">
                            <button type="submit" class="btn btn-primary">Filtrar</button>
                            <a href="horarios.php" class="btn btn-secondary">Limpar Filtros</a>
                        </div>
                    </form>
                </div>

                <!-- Estatísticas -->
                <?php if (isset($estatisticas)): ?>
                <div class="estatisticas-section">
                    <h3>📈 Resumo dos Horários</h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $estatisticas['total_horarios']; ?></div>
                            <div class="stat-label">Total de Horários</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $estatisticas['total_medicamentos']; ?></div>
                            <div class="stat-label">Medicamentos</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $estatisticas['total_manha']; ?></div>
                            <div class="stat-label">Manhã</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $estatisticas['total_tarde']; ?></div>
                            <div class="stat-label">Tarde</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $estatisticas['total_noite']; ?></div>
                            <div class="stat-label">Noite</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $estatisticas['total_madrugada']; ?></div>
                            <div class="stat-label">Madrugada</div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Lista de Horários -->
                <div class="horarios-section">
                    <h3>⏰ Lista de Horários</h3>
                    
                    <?php if (empty($horarios)): ?>
                        <div class="empty-state">
                            <p>Nenhum horário encontrado com os filtros aplicados.</p>
                            <p>Tente ajustar os filtros ou remova-os para ver todos os horários.</p>
                        </div>
                    <?php else: ?>
                        <div class="horarios-grid">
                            <?php foreach ($horarios as $horario): ?>
                                <div class="horario-item">
                                    <div class="horario-header">
                                        <div class="horario-time">
                                            <span class="time"><?php echo date('H:i', strtotime($horario['horario'])); ?></span>
                                            <span class="periodo"><?php echo $horario['periodo_dia']; ?></span>
                                        </div>
                                        <div class="horario-actions">
                                            <a href="editar_medicamento.php?id=<?php echo $horario['medicamento_id']; ?>" class="btn btn-small">✏️ Editar</a>
                                            <a href="registrar_uso.php?id=<?php echo $horario['medicamento_id']; ?>" class="btn btn-small btn-success">✅ Registrar Uso</a>
                                        </div>
                                    </div>
                                    
                                    <div class="horario-medicamento">
                                        <h4>💊 <?php echo htmlspecialchars($horario['nome_medicamento']); ?></h4>
                                        <div class="medicamento-detalhes">
                                            <span class="dosagem">
                                                <strong>Dosagem:</strong> <?php echo htmlspecialchars($horario['dosagem']); ?>
                                            </span>
                                            <span class="quantidade">
                                                <strong>Qtd. por dose:</strong> <?php echo (float)($horario['quantidade_por_dose'] ?? 1); ?>
                                            </span>
                                            <span class="estoque">
                                                <strong>Estoque:</strong> 
                                                <span class="estoque-valor <?php echo $horario['quantidade_atual'] <= 5 ? 'estoque-baixo' : ''; ?>">
                                                    <?php echo (float)$horario['quantidade_atual']; ?> unidades
                                                </span>
                                            </span>
                                            <span class="tipo">
                                                <strong>Tipo:</strong> <?php echo ucfirst($horario['medicamento_tipo']); ?>
                                            </span>
                                        </div>
                                        
                                        <?php if ($horario['quantidade_atual'] <= 5): ?>
                                            <div class="alerta-estoque">
                                                ⚠️ Estoque baixo! Considere reabastecer em breve.
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Paginação -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <div class="pagination-info">
                                    Página <?php echo $page; ?> de <?php echo $total_pages; ?> 
                                    (<?php echo $total_registros; ?> horários)
                                </div>
                                <div class="pagination-links">
                                    <?php 
                                    // Construir URL base mantendo filtros
                                    $url_params = [];
                                    if ($filtro_medicamento) $url_params['medicamento'] = $filtro_medicamento;
                                    if ($filtro_periodo) $url_params['periodo'] = $filtro_periodo;
                                    if ($filtro_horario) $url_params['horario'] = $filtro_horario;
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
        .filtros-section, .estatisticas-section, .horarios-section {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #e9ecef;
        }
        
        .filtros-section h3, .estatisticas-section h3, .horarios-section h3 {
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
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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
        
        /* Grid para horários no desktop */
        .horarios-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }
        
        .horario-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.25rem;
            border-left: 4px solid #667eea;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            height: fit-content;
        }
        
        .horario-item:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        
        .horario-header {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e9ecef;
        }
        
        .horario-time {
            display: flex;
            flex-direction: column;
            align-items: center;
            background: #667eea;
            color: white;
            padding: 0.75rem;
            border-radius: 8px;
            width: 100%;
        }
        
        .time {
            font-size: 1.5rem;
            font-weight: bold;
            line-height: 1;
        }
        
        .periodo {
            font-size: 0.8rem;
            opacity: 0.9;
            margin-top: 0.25rem;
        }
        
        .horario-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
            margin-top: auto;
        }
        
        .horario-actions .btn {
            text-align: center;
        }
        
        .horario-medicamento {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .horario-medicamento h4 {
            margin: 0 0 1rem 0;
            color: #333;
            font-size: 1.1rem;
            text-align: center;
        }
        
        .medicamento-detalhes {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem 1rem;
            margin-bottom: 1rem;
        }
        
        .medicamento-detalhes span {
            background: white;
            padding: 0.5rem 0.75rem;
            border-radius: 4px;
            border: 1px solid #e9ecef;
        }
        
        .medicamento-detalhes span {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .medicamento-detalhes strong {
            font-size: 0.85rem;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .estoque-valor {
            color: #28a745;
            font-weight: 600;
        }
        
        .estoque-valor.estoque-baixo {
            color: #dc3545;
        }
        
        .alerta-estoque {
            background: #fff3cd;
            color: #856404;
            padding: 0.75rem;
            border-radius: 4px;
            border: 1px solid #ffeaa7;
            font-size: 0.9rem;
            text-align: center;
        }
        
        @media (max-width: 1200px) {
            .horarios-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 900px) {
            .horarios-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 600px) {
            .horarios-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .horario-item {
                padding: 1rem;
                border-left-width: 3px;
            }
            
            .horario-header {
                gap: 0.75rem;
                margin-bottom: 0.75rem;
                padding-bottom: 0.75rem;
            }
            
            .horario-time {
                padding: 0.5rem;
            }
            
            .time {
                font-size: 1.25rem;
            }
            
            .periodo {
                font-size: 0.75rem;
            }
            
            .horario-actions {
                display: flex;
                flex-direction: row;
                gap: 0.5rem;
            }
            
            .horario-actions .btn {
                flex: 1;
                font-size: 0.85rem;
                padding: 0.5rem 0.75rem;
            }
            
            .medicamento-detalhes {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .medicamento-detalhes span {
                background: white;
                padding: 0.5rem;
                border-radius: 4px;
                border: 1px solid #e9ecef;
            }
            
            .medicamento-detalhes strong {
                font-size: 0.8rem;
            }
            
            .alerta-estoque {
                padding: 0.5rem;
                font-size: 0.85rem;
            }
        }
    </style>
</body>
</html>