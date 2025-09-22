<?php
require_once 'config.php';

verificarLogin();

$pdo = conectarBanco();

// Buscar medicamentos do usuário com horários
$group_concat = (DB_TYPE === 'pgsql') ? 'STRING_AGG(hm.horario::text, \',\' ORDER BY hm.horario)' : 'GROUP_CONCAT(hm.horario ORDER BY hm.horario)';

$stmt = $pdo->prepare("
    SELECT m.*, 
           $group_concat as horarios,
           COUNT(hm.id) as total_horarios,
           CASE 
               WHEN m.quantidade_atual <= 5 THEN 'baixo'
               WHEN m.quantidade_atual <= 10 THEN 'medio'
               ELSE 'alto'
           END as status_estoque
    FROM medicamentos m 
    LEFT JOIN horarios_medicamentos hm ON m.id = hm.medicamento_id AND hm.ativo = TRUE
    WHERE m.usuario_id = ? AND m.ativo = TRUE 
    GROUP BY m.id 
    ORDER BY m.data_cadastro DESC
");
$stmt->execute([$_SESSION['usuario_id']]);
$medicamentos = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Medicamentos - Sistema de Medicamentos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>💊 Meus Medicamentos</h1>
            <div class="user-info">
                <span>Bem-vindo, <?php echo htmlspecialchars($_SESSION['nome_completo'] ?: $_SESSION['usuario']); ?>!</span>
                <a href="logout.php" class="btn-logout">Sair</a>
            </div>
        </header>

        <nav class="nav">
            <a href="index.php" class="nav-link">Dashboard</a>
            <a href="cadastro_medicamentos.php" class="nav-link">Cadastrar Medicamento</a>
            <a href="meus_medicamentos.php" class="nav-link active">Meus Medicamentos</a>
            <a href="historico.php" class="nav-link">Histórico</a>
            <a href="config_whatsapp.php" class="nav-link">WhatsApp</a>
            <?php if($_SESSION['usuario'] === 'admin'): ?>
                <a href="painel_admin.php" class="nav-link admin">Admin</a>
            <?php endif; ?>
        </nav>

        <main class="main">
            <div class="section-header">
                <h2>📋 Lista Completa de Medicamentos</h2>
                <div class="section-actions">
                    <a href="cadastro_medicamentos.php" class="btn btn-primary">+ Novo Medicamento</a>
                </div>
            </div>

            <?php if (empty($medicamentos)): ?>
                <div class="empty-state">
                    <h3>Nenhum medicamento cadastrado</h3>
                    <p>Comece cadastrando seu primeiro medicamento!</p>
                    <a href="cadastro_medicamentos.php" class="btn btn-primary">Cadastrar Medicamento</a>
                </div>
            <?php else: ?>
                <div class="medicamentos-list">
                    <?php foreach ($medicamentos as $med): ?>
                        <div class="medicamento-card-detail">
                            <div class="med-header">
                                <div class="med-title">
                                    <h3><?php echo htmlspecialchars($med['nome_medicamento']); ?></h3>
                                    <span class="med-tipo"><?php echo ucfirst($med['tipo']); ?></span>
                                </div>
                                <div class="med-status estoque-<?php echo $med['status_estoque']; ?>">
                                    <?php echo (float)$med['quantidade_atual']; ?>
                                </div>
                            </div>

                            <div class="med-body">
                                <div class="med-info-grid">
                                    <div class="info-item">
                                        <label>Dosagem:</label>
                                        <span><?php echo htmlspecialchars($med['dosagem']); ?></span>
                                    </div>
                                    
                                    <div class="info-item">
                                        <label>Período:</label>
                                        <span>
                                            <?php echo date('d/m/Y', strtotime($med['data_inicio'])); ?>
                                            <?php if ($med['data_fim']): ?>
                                                até <?php echo date('d/m/Y', strtotime($med['data_fim'])); ?>
                                            <?php else: ?>
                                                - Contínuo
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    
                                    <div class="info-item">
                                        <label>Horários:</label>
                                        <span>
                                            <?php if ($med['horarios']): ?>
                                                <?php 
                                                $horarios = explode(',', $med['horarios']);
                                                foreach ($horarios as $horario) {
                                                    echo '<span class="horario-tag">' . date('H:i', strtotime($horario)) . '</span>';
                                                }
                                                ?>
                                            <?php else: ?>
                                                Nenhum horário definido
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    
                                    <?php if ($med['observacoes']): ?>
                                    <div class="info-item full-width">
                                        <label>Observações:</label>
                                        <span><?php echo htmlspecialchars($med['observacoes']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <?php if ($med['status_estoque'] === 'baixo'): ?>
                                    <div class="alerta-estoque">
                                        ⚠️ Estoque baixo! Considere reabastecer em breve.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="med-actions">
                                <a href="registrar_uso.php?id=<?php echo $med['id']; ?>" class="btn btn-success btn-small">
                                    ✅ Registrar Uso
                                </a>
                                <a href="editar_medicamento.php?id=<?php echo $med['id']; ?>" class="btn btn-secondary btn-small">
                                    ✏️ Editar
                                </a>
                                <a href="excluir_medicamento.php?id=<?php echo $med['id']; ?>" class="btn btn-danger btn-small" onclick="return confirm('Tem certeza que deseja excluir este medicamento?')">
                                    🗑️ Excluir
                                </a>
                                <a href="historico_medicamento.php?id=<?php echo $med['id']; ?>" class="btn btn-secondary btn-small">
                                    📊 Histórico
                                </a>
                                <a href="reabastecer.php?id=<?php echo $med['id']; ?>" class="btn btn-primary btn-small">
                                    📦 Reabastecer
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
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
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 0 1rem;
        }

        .section-header h2 {
            margin: 0;
            color: #333;
        }

        .medicamentos-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            padding: 0 1rem;
        }

        .medicamento-card-detail {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .medicamento-card-detail:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        .med-header {
            background: #f8f9fa;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e9ecef;
        }

        .med-title h3 {
            margin: 0 0 0.5rem 0;
            color: #333;
            font-size: 1.3rem;
        }

        .med-status {
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .med-body {
            padding: 1.5rem;
        }

        .med-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .info-item.full-width {
            grid-column: 1 / -1;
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
        }

        .horario-tag {
            background: #667eea;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-right: 0.5rem;
            display: inline-block;
        }

        .med-actions {
            display: flex;
            gap: 0.75rem;
            padding: 1rem 1.5rem;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
            flex-wrap: wrap;
        }

        @media (max-width: 768px) {
            .section-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .med-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .med-info-grid {
                grid-template-columns: 1fr;
            }

            .med-actions {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>