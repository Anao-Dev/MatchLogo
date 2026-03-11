<?php
session_start();
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/email_config.php';
require_once __DIR__ . '/funcoes_email.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reenviar'])) {
    
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Buscar usuário
    $sql = "SELECT id, nome_completo, email_verificado, token_verificacao, token_expiracao 
            FROM usuarios WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if ($user) {
        // Verificar se já está verificado
        if ($user['email_verificado'] == 1) {
            header('Location: ../login.php?email_verificado=1');
            exit();
        }
        
        // Gerar novo token
        $novo_token = bin2hex(random_bytes(32));
        $nova_expiracao = date('Y-m-d H:i:s', strtotime('+24 hours'));
        
        // Atualizar no banco
        $update = "UPDATE usuarios SET token_verificacao = ?, token_expiracao = ? WHERE id = ?";
        $stmt_update = mysqli_prepare($conn, $update);
        mysqli_stmt_bind_param($stmt_update, "ssi", $novo_token, $nova_expiracao, $user['id']);
        mysqli_stmt_execute($stmt_update);
        mysqli_stmt_close($stmt_update);
        
        // Enviar email
        $enviado = enviarEmailVerificacao($email, $user['nome_completo'], $novo_token);
        
        mysqli_close($conn);
        
        if ($enviado) {
            header('Location: ../verificacao_pendente.php?email=' . urlencode($email) . '&reenviado=1');
        } else {
            header('Location: ../verificacao_pendente.php?email=' . urlencode($email) . '&erro_envio=1');
        }
        exit();
        
    } else {
        mysqli_close($conn);
        header('Location: ../login.php?error=notfound');
        exit();
    }
    
} else {
    header('Location: ../login.php');
    exit();
}
?>