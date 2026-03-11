<?php
session_start();
header('Content-Type: application/json');

// ATIVAR DEBUG - REMOVA DEPOIS
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/config.php';
require_once 'chat_funcoes.php';

// Verificar login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Não autorizado']);
    exit();
}

$remetente_id = $_SESSION['user_id'];
$destinatario_id = isset($_POST['destinatario_id']) ? (int)$_POST['destinatario_id'] : 0;

// Debug
$debug = [
    'post' => $_POST,
    'files' => $_FILES,
    'remetente' => $remetente_id,
    'destinatario' => $destinatario_id
];

if ($destinatario_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Destinatário inválido', 'debug' => $debug]);
    exit();
}

if (!isset($_FILES['foto']) || $_FILES['foto']['error'] != 0) {
    $erro_upload = isset($_FILES['foto']) ? $_FILES['foto']['error'] : 'Arquivo não enviado';
    echo json_encode(['success' => false, 'error' => 'Erro no upload: ' . $erro_upload, 'debug' => $debug]);
    exit();
}

if ($remetente_id == $destinatario_id) {
    echo json_encode(['success' => false, 'error' => 'Não pode enviar foto para si mesmo', 'debug' => $debug]);
    exit();
}

// Validar arquivo
$extensoes_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
$ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $extensoes_permitidas)) {
    echo json_encode(['success' => false, 'error' => 'Formato não permitido. Use JPG, PNG, WEBP ou GIF', 'debug' => $debug]);
    exit();
}

if ($_FILES['foto']['size'] > 10 * 1024 * 1024) {
    echo json_encode(['success' => false, 'error' => 'Arquivo muito grande. Máximo 10MB', 'debug' => $debug]);
    exit();
}

// Criar diretório se não existir
$upload_dir = __DIR__ . '/../../uploads/chat/';
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0777, true)) {
        echo json_encode(['success' => false, 'error' => 'Erro ao criar diretório de upload', 'debug' => $debug]);
        exit();
    }
}

// Gerar nome único
$nome_arquivo = uniqid() . '_' . $remetente_id . '.' . $ext;
$caminho_arquivo = $upload_dir . $nome_arquivo;

if (!move_uploaded_file($_FILES['foto']['tmp_name'], $caminho_arquivo)) {
    echo json_encode(['success' => false, 'error' => 'Erro ao mover arquivo', 'debug' => $debug]);
    exit();
}

// Obter ou criar conversa
$conversa_id = criarOuObterConversa($conn, $remetente_id, $destinatario_id);

// URL pública da foto
$foto_url = '/MatchLogo/uploads/chat/' . $nome_arquivo;

// Inserir mensagem com tipo 'foto'
$sql = "INSERT INTO mensagens (conversa_id, remetente_id, destinatario_id, mensagem, tipo) 
        VALUES (?, ?, ?, ?, 'foto')";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iiis", $conversa_id, $remetente_id, $destinatario_id, $foto_url);

if (!mysqli_stmt_execute($stmt)) {
    unlink($caminho_arquivo);
    echo json_encode(['success' => false, 'error' => 'Erro ao salvar no banco: ' . mysqli_error($conn), 'debug' => $debug]);
    exit();
}

$mensagem_id = mysqli_insert_id($conn);
mysqli_stmt_close($stmt);

// Criar notificação
$notif_sql = "INSERT INTO notificacoes (usuario_id, remetente_id, tipo) VALUES (?, ?, 'foto')";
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

mysqli_close($conn);

// Sucesso!
echo json_encode([
    'success' => true,
    'mensagem' => [
        'id' => $nova_msg['id'],
        'mensagem' => $nova_msg['mensagem'],
        'tipo' => 'foto',
        'criada_em' => $nova_msg['criada_em'],
        'hora' => date('H:i', strtotime($nova_msg['criada_em']))
    ]
]);
?>