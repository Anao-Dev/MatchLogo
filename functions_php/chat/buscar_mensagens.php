<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once 'chat_funcoes.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

$usuario_id = $_SESSION['user_id'];
$conversa_id = isset($_GET['conversa_id']) ? (int)$_GET['conversa_id'] : 0;
$ultimo_id = isset($_GET['ultimo_id']) ? (int)$_GET['ultimo_id'] : 0;

if ($conversa_id <= 0) {
    echo json_encode(['error' => 'Conversa inválida']);
    exit();
}

// Verificar se usuário pertence à conversa
$check_sql = "SELECT id FROM conversas 
              WHERE id = ? AND (usuario1_id = ? OR usuario2_id = ?)";
$check_stmt = mysqli_prepare($conn, $check_sql);
mysqli_stmt_bind_param($check_stmt, "iii", $conversa_id, $usuario_id, $usuario_id);
mysqli_stmt_execute($check_stmt);
mysqli_stmt_store_result($check_stmt);

if (mysqli_stmt_num_rows($check_stmt) == 0) {
    echo json_encode(['error' => 'Acesso negado']);
    exit();
}
mysqli_stmt_close($check_stmt);

// ============================================
// BUSCAR MENSAGENS - OTIMIZADO COM ULTIMO_ID
// ============================================

// Query base
$sql = "SELECT m.*, 
               u.nome_completo as remetente_nome,
               u.foto_perfil as remetente_foto
        FROM mensagens m
        JOIN usuarios u ON m.remetente_id = u.id
        WHERE m.conversa_id = ?";

// Se foi fornecido um ultimo_id, buscar apenas mensagens mais recentes
if ($ultimo_id > 0) {
    $sql .= " AND m.id > ? ORDER BY m.criada_em ASC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $conversa_id, $ultimo_id);
} else {
    // Buscar todas as mensagens (primeira vez)
    $sql .= " ORDER BY m.criada_em ASC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $conversa_id);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$mensagens = [];
while ($row = mysqli_fetch_assoc($result)) {
    $mensagens[] = [
        'id' => (int)$row['id'],
        'conversa_id' => (int)$row['conversa_id'],
        'remetente_id' => (int)$row['remetente_id'],
        'destinatario_id' => (int)$row['destinatario_id'],
        'mensagem' => $row['mensagem'],
        'tipo' => $row['tipo'] ?? 'texto',
        'lida' => (bool)$row['lida'],
        'criada_em' => $row['criada_em'],
        'hora' => date('H:i', strtotime($row['criada_em'])),
        'data' => date('d/m/Y', strtotime($row['criada_em'])),
        'formatado' => formatarTempoMensagem($row['criada_em'])
    ];
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

echo json_encode(['success' => true, 'mensagens' => $mensagens]);
?>