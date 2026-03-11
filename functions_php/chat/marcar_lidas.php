<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

$usuario_id = $_SESSION['user_id'];
$conversa_id = isset($_POST['conversa_id']) ? (int)$_POST['conversa_id'] : 0;

if ($conversa_id <= 0) {
    echo json_encode(['error' => 'Conversa inválida']);
    exit();
}

// Marcar mensagens como lidas
$sql = "UPDATE mensagens 
        SET lida = 1, lida_em = NOW() 
        WHERE conversa_id = ? AND destinatario_id = ? AND lida = 0";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $conversa_id, $usuario_id);

if (mysqli_stmt_execute($stmt)) {
    $linhas_afetadas = mysqli_stmt_affected_rows($stmt);
    echo json_encode(['success' => true, 'marcadas' => $linhas_afetadas]);
} else {
    echo json_encode(['error' => 'Erro ao marcar mensagens']);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>