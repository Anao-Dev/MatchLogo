<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/config/config.php';

// Verificar se usuário está logado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não logado']);
    exit();
}

$usuario_id = $_SESSION['user_id'];
$perfil_id = isset($_POST['perfil_id']) ? (int)$_POST['perfil_id'] : 0;

if ($perfil_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit();
}

// Não permitir curtir a si mesmo
if ($usuario_id == $perfil_id) {
    echo json_encode(['success' => false, 'message' => 'Você não pode curtir a si mesmo']);
    exit();
}

// Verificar se já curtiu
$check_sql = "SELECT id FROM likes WHERE usuario_id = ? AND perfil_id = ?";
$check_stmt = mysqli_prepare($conn, $check_sql);
mysqli_stmt_bind_param($check_stmt, "ii", $usuario_id, $perfil_id);
mysqli_stmt_execute($check_stmt);
mysqli_stmt_store_result($check_stmt);

if (mysqli_stmt_num_rows($check_stmt) > 0) {
    // Já curtiu - remover like
    $delete_sql = "DELETE FROM likes WHERE usuario_id = ? AND perfil_id = ?";
    $delete_stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($delete_stmt, "ii", $usuario_id, $perfil_id);
    mysqli_stmt_execute($delete_stmt);
    mysqli_stmt_close($delete_stmt);
    
    // Remover notificação também
    $del_notif = "DELETE FROM notificacoes WHERE usuario_id = ? AND remetente_id = ? AND tipo = 'like'";
    $del_stmt = mysqli_prepare($conn, $del_notif);
    mysqli_stmt_bind_param($del_stmt, "ii", $perfil_id, $usuario_id);
    mysqli_stmt_execute($del_stmt);
    mysqli_stmt_close($del_stmt);
    
    echo json_encode(['success' => true, 'action' => 'removido']);
    exit();
}

mysqli_stmt_close($check_stmt);

// Registrar like
$insert_sql = "INSERT INTO likes (usuario_id, perfil_id) VALUES (?, ?)";
$insert_stmt = mysqli_prepare($conn, $insert_sql);
mysqli_stmt_bind_param($insert_stmt, "ii", $usuario_id, $perfil_id);

if (mysqli_stmt_execute($insert_stmt)) {
    // Criar notificação para o perfil curtido
    $notif_sql = "INSERT INTO notificacoes (usuario_id, remetente_id, tipo) VALUES (?, ?, 'like')";
    $notif_stmt = mysqli_prepare($conn, $notif_sql);
    mysqli_stmt_bind_param($notif_stmt, "ii", $perfil_id, $usuario_id);
    mysqli_stmt_execute($notif_stmt);
    mysqli_stmt_close($notif_stmt);
    
    echo json_encode(['success' => true, 'action' => 'adicionado']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao curtir']);
}

mysqli_stmt_close($insert_stmt);
mysqli_close($conn);
?>