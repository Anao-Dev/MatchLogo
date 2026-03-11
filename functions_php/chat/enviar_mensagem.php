<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once 'chat_funcoes.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Não autorizado']);
    exit();
}

$remetente_id = $_SESSION['user_id'];
$destinatario_id = isset($_POST['destinatario_id']) ? (int)$_POST['destinatario_id'] : 0;
$mensagem = isset($_POST['mensagem']) ? trim($_POST['mensagem']) : '';

if ($destinatario_id <= 0 || empty($mensagem)) {
    echo json_encode(['error' => 'Dados inválidos']);
    exit();
}

if ($remetente_id == $destinatario_id) {
    echo json_encode(['error' => 'Não pode enviar mensagem para si mesmo']);
    exit();
}

if (strlen($mensagem) > 1000) {
    echo json_encode(['error' => 'Mensagem muito longa (máx 1000 caracteres)']);
    exit();
}

// Obter ou criar conversa
$conversa_id = criarOuObterConversa($conn, $remetente_id, $destinatario_id);

// Inserir mensagem com tipo 'texto'
$sql = "INSERT INTO mensagens (conversa_id, remetente_id, destinatario_id, mensagem, tipo) 
        VALUES (?, ?, ?, ?, 'texto')";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iiis", $conversa_id, $remetente_id, $destinatario_id, $mensagem);

if (mysqli_stmt_execute($stmt)) {
    $mensagem_id = mysqli_insert_id($conn);
    
    // Criar notificação
    $notif_sql = "INSERT INTO notificacoes (usuario_id, remetente_id, tipo) 
                  VALUES (?, ?, 'mensagem')";
    $notif_stmt = mysqli_prepare($conn, $notif_sql);
    mysqli_stmt_bind_param($notif_stmt, "ii", $destinatario_id, $remetente_id);
    mysqli_stmt_execute($notif_stmt);
    mysqli_stmt_close($notif_stmt);
    
    // Buscar dados da mensagem inserida
    $select_sql = "SELECT m.*, u.nome_completo, u.foto_perfil 
                   FROM mensagens m
                   JOIN usuarios u ON m.remetente_id = u.id
                   WHERE m.id = ?";
    $select_stmt = mysqli_prepare($conn, $select_sql);
    mysqli_stmt_bind_param($select_stmt, "i", $mensagem_id);
    mysqli_stmt_execute($select_stmt);
    $result = mysqli_stmt_get_result($select_stmt);
    $nova_msg = mysqli_fetch_assoc($result);
    mysqli_stmt_close($select_stmt);
    
    echo json_encode([
        'success' => true,
        'mensagem' => [
            'id' => $nova_msg['id'],
            'mensagem' => $nova_msg['mensagem'],
            'tipo' => 'texto',
            'criada_em' => $nova_msg['criada_em'],
            'hora' => date('H:i', strtotime($nova_msg['criada_em']))
        ]
    ]);
} else {
    echo json_encode(['error' => 'Erro ao enviar mensagem']);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>