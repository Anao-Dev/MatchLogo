<?php
session_start();
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/email_config.php';
require_once __DIR__ . '/funcoes_email.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $senha = $_POST['senha'];
    
    if (empty($email) || empty($senha)) {
        header('Location: ../login.php?error=empty');
        exit();
    }
    
    $sql = "SELECT id, nome_completo, email, senha, foto_perfil, email_verificado, token_verificacao, token_expiracao 
            FROM usuarios WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        // ============================================
        // VERIFICAR SE EMAIL FOI VERIFICADO
        // ============================================
        if ($row['email_verificado'] == 0) {
            // Verificar se o token ainda é válido ou gerar novo
            if (empty($row['token_verificacao']) || strtotime($row['token_expiracao']) < time()) {
                // Gerar novo token
                $novo_token = bin2hex(random_bytes(32));
                $nova_expiracao = date('Y-m-d H:i:s', strtotime('+24 hours'));
                
                $update = "UPDATE usuarios SET token_verificacao = ?, token_expiracao = ? WHERE id = ?";
                $stmt_update = mysqli_prepare($conn, $update);
                mysqli_stmt_bind_param($stmt_update, "ssi", $novo_token, $nova_expiracao, $row['id']);
                mysqli_stmt_execute($stmt_update);
                mysqli_stmt_close($stmt_update);
                
                $token_para_enviar = $novo_token;
            } else {
                $token_para_enviar = $row['token_verificacao'];
            }
            
            // ============================================
            // REENVIAR EMAIL DE VERIFICAÇÃO
            // ============================================
            $email_enviado = enviarEmailVerificacao($email, $row['nome_completo'], $token_para_enviar);
            
            // Redirecionar com mensagem
            if ($email_enviado) {
                header('Location: ../verificacao_pendente.php?email=' . urlencode($email) . '&reenviado=1');
            } else {
                header('Location: ../verificacao_pendente.php?email=' . urlencode($email) . '&erro_envio=1');
            }
            exit();
        }
        
        // ============================================
        // VERIFICAR SENHA (EMAIL VERIFICADO)
        // ============================================
        if (password_verify($senha, $row['senha'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_nome'] = $row['nome_completo'];
            $_SESSION['user_email'] = $row['email'];
            $_SESSION['user_foto'] = $row['foto_perfil'];
            
            // Redirecionar para página anterior se existir
            if (isset($_SESSION['redirect_after_login'])) {
                $redirect = $_SESSION['redirect_after_login'];
                unset($_SESSION['redirect_after_login']);
                header('Location: ../' . $redirect);
            } else {
                header('Location: ../explorar.php');
            }
            exit();
        } else {
            header('Location: ../login.php?error=invalid');
            exit();
        }
    } else {
        header('Location: ../login.php?error=notfound');
        exit();
    }
    
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
} else {
    header('Location: ../login.php');
    exit();
}
?>