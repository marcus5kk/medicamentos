<?php
require_once 'config.php';
verificarLogin();

// Verificar se ID foi fornecido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: meus_medicamentos.php?erro=ID inválido');
    exit;
}

$medicamento_id = $_GET['id'];
$pdo = conectarBanco();

try {
    // Verificar se o medicamento pertence ao usuário
    $stmt = $pdo->prepare("SELECT nome_medicamento FROM medicamentos WHERE id = ? AND usuario_id = ? AND ativo = TRUE");
    $stmt->execute([$medicamento_id, $_SESSION['usuario_id']]);
    $medicamento = $stmt->fetch();
    
    if (!$medicamento) {
        header('Location: meus_medicamentos.php?erro=Medicamento não encontrado');
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Desativar medicamento (soft delete)
    $stmt = $pdo->prepare("UPDATE medicamentos SET ativo = FALSE WHERE id = ? AND usuario_id = ?");
    $stmt->execute([$medicamento_id, $_SESSION['usuario_id']]);
    
    // Desativar horários relacionados
    $stmt = $pdo->prepare("UPDATE horarios_medicamentos SET ativo = FALSE WHERE medicamento_id = ?");
    $stmt->execute([$medicamento_id]);
    
    $pdo->commit();
    
    $nome_medicamento = htmlspecialchars($medicamento['nome_medicamento']);
    header("Location: meus_medicamentos.php?sucesso=Medicamento '{$nome_medicamento}' excluído com sucesso");
    exit;
    
} catch (Exception $e) {
    $pdo->rollBack();
    $erro = urlencode('Erro ao excluir medicamento: ' . $e->getMessage());
    header("Location: meus_medicamentos.php?erro={$erro}");
    exit;
}
?>