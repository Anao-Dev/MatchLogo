<?php
session_start();
require_once 'config/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['redefinir'])) {
    
    $token = $_POST['token'];
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $nova_senha = $_POST['nova_senha'];
    $confirmar_senha = $_POST['confirmar_senha'];
    
    // Validar senhas
    if ($nova_senha !== $confirmar_senha) {
        header('Location: ../redefinir_senha.php?token=' . urlencode($token) . '&erro=senhas_diferentes');
        exit();
    }
    
    if (strlen($nova_senha) < 6) {
        header('Location: ../redefinir_senha.php?token=' . urlencode($token) . '&erro=senha_curta');
        exit();
    }
    
    // Verificar token novamente
    $sql = "SELECT id FROM usuarios 
            WHERE email = ? AND token_recuperacao = ? AND token_recuperacao_expiracao > NOW()";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $email, $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if (!$user) {
        header('Location: ../recuperar_senha.php?erro=token_invalido');
        exit();
    }
    
    // Hash da nova senha
    $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
    
    // Atualizar senha e limpar tokens
    $update = "UPDATE usuarios SET senha = ?, token_recuperacao = NULL, token_recuperacao_expiracao = NULL WHERE email = ?";
    $stmt_update = mysqli_prepare($conn, $update);
    mysqli_stmt_bind_param($stmt_update, "ss", $senha_hash, $email);
    
    if (mysqli_stmt_execute($stmt_update)) {
        header('Location: ../redefinir_senha.php?sucesso=1');
    } else {
        header('Location: ../redefinir_senha.php?token=' . urlencode($token) . '&erro=db');
    }
    
    mysqli_stmt_close($stmt_update);
    mysqli_close($conn);
    
} else {
    header('Location: ../recuperar_senha.php');
    exit();
}
?>