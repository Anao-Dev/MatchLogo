<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

$usuario_id = $_SESSION['user_id'];
$ultimo_id = isset($_GET['ultimo_id']) ? (int)$_GET['ultimo_id'] : 0;

// Buscar total de mensagens não lidas
$sql = "SELECT COUNT(*) as total 
        FROM mensagens 
        WHERE destinatario_id = ? AND lida = 0";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
$total_nao_lidas = $row['total'];
mysqli_stmt_close($stmt);

// Buscar últimas mensagens não lidas (para notificação)
$sql_msg = "SELECT m.*, 
                   u.nome_completo as remetente_nome,
                   u.foto_perfil as remetente_foto
            FROM mensagens m
            JOIN usuarios u ON m.remetente_id = u.id
            WHERE m.destinatario_id = ? AND m.lida = 0
            ORDER BY m.criada_em DESC
            LIMIT 5";
$stmt_msg = mysqli_prepare($conn, $sql_msg);
mysqli_stmt_bind_param($stmt_msg, "i", $usuario_id);
mysqli_stmt_execute($stmt_msg);
$result_msg = mysqli_stmt_get_result($stmt_msg);

$novas_mensagens = [];
while ($row = mysqli_fetch_assoc($result_msg)) {
    $novas_mensagens[] = [
        'id' => $row['id'],
        'conversa_id' => $row['conversa_id'],
        'remetente' => $row['remetente_nome'],
        'mensagem' => substr($row['mensagem'], 0, 50) . (strlen($row['mensagem']) > 50 ? '...' : ''),
        'criada_em' => $row['criada_em']
    ];
}
mysqli_stmt_close($stmt_msg);
mysqli_close($conn);

echo json_encode([
    'success' => true,
    'total_nao_lidas' => $total_nao_lidas,
    'novas_mensagens' => $novas_mensagens
]);
?>