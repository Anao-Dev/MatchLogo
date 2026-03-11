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

// Buscar todas as conversas do usuário
$sql = "SELECT c.*, 
               u.id as outro_usuario_id,
               u.nome_completo as outro_nome,
               u.foto_perfil as outro_foto,
               (SELECT COUNT(*) FROM mensagens 
                WHERE conversa_id = c.id 
                AND destinatario_id = ? 
                AND lida = 0) as nao_lidas,
               (SELECT tipo FROM mensagens 
                WHERE conversa_id = c.id 
                ORDER BY criada_em DESC LIMIT 1) as ultimo_tipo
        FROM conversas c
        JOIN usuarios u ON (u.id = c.usuario1_id OR u.id = c.usuario2_id)
        WHERE (c.usuario1_id = ? OR c.usuario2_id = ?)
          AND u.id != ?
        ORDER BY c.ultima_atualizacao DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iiii", $usuario_id, $usuario_id, $usuario_id, $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$conversas = [];
while ($row = mysqli_fetch_assoc($result)) {
    
    // ============================================
    // TRATAMENTO ESPECIAL PARA MENSAGENS DE FOTO
    // ============================================
    $ultima_msg = !empty($row['ultima_mensagem']) ? $row['ultima_mensagem'] : 'Nenhuma mensagem ainda';
    
    // Se for uma mensagem de foto, mostrar ícone de câmera
    if ($row['ultimo_tipo'] === 'foto') {
        $ultima_msg = '📷 Foto';
    } 
    // Se for texto, truncar se necessário
    elseif (strlen($ultima_msg) > 30) {
        $ultima_msg = substr($ultima_msg, 0, 30) . '...';
    }
    
    $conversas[] = [
        'id' => $row['id'],
        'outro_usuario' => [
            'id' => $row['outro_usuario_id'],
            'nome' => $row['outro_nome'],
            'foto' => $row['outro_foto'] ? '/MatchLogo/uploads/perfil/' . $row['outro_foto'] : null
        ],
        'ultima_mensagem' => $ultima_msg,
        'ultima_atualizacao' => formatarTempoMensagem($row['ultima_atualizacao']),
        'nao_lidas' => (int)$row['nao_lidas']
    ];
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

echo json_encode(['success' => true, 'conversas' => $conversas]);
?>