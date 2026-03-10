<?php
// php/login_process.php
session_start();
require_once 'config/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $senha = $_POST['senha'];
    
    if (empty($email) || empty($senha)) {
        header('Location: ../login.php?error=empty');
        exit();
    }
    
    $sql = "SELECT id, nome_completo, email, senha, foto_perfil FROM usuarios WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        if (password_verify($senha, $row['senha'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_nome'] = $row['nome_completo'];
            $_SESSION['user_email'] = $row['email'];
            $_SESSION['user_foto'] = $row['foto_perfil'];
            
            if (isset($_POST['lembrar'])) {
                setcookie('user_email', $email, time() + (86400 * 30), "/");
            }
            
            header('Location: ../explorar.php');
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