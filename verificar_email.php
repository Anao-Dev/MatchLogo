<?php
session_start();
require_once './functions_php/config/config.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';
$mensagem = '';
$tipo = '';

if (!empty($token)) {
    // Verificar se token existe e não expirou
    $sql = "SELECT id, email, nome_completo FROM usuarios 
            WHERE token_verificacao = ? AND token_expiracao > NOW() AND email_verificado = 0";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if ($user) {
        // Atualizar para verificado
        $update = "UPDATE usuarios SET email_verificado = 1, token_verificacao = NULL, token_expiracao = NULL WHERE id = ?";
        $stmt_update = mysqli_prepare($conn, $update);
        mysqli_stmt_bind_param($stmt_update, "i", $user['id']);
        
        if (mysqli_stmt_execute($stmt_update)) {
            $mensagem = "Email verificado com sucesso! Agora você pode fazer login.";
            $tipo = "success";
        } else {
            $mensagem = "Erro ao verificar email. Tente novamente.";
            $tipo = "danger";
        }
        mysqli_stmt_close($stmt_update);
    } else {
        $mensagem = "Link inválido ou expirado. Solicite um novo link de verificação.";
        $tipo = "danger";
    }
} else {
    $mensagem = "Token não fornecido.";
    $tipo = "danger";
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MatchLogo · Verificação de email</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
    body {
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    .verification-container {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .verification-card {
        max-width: 500px;
        width: 100%;
        background: white;
        border-radius: 48px;
        padding: 40px;
        box-shadow: 0 40px 60px -20px rgba(123, 44, 191, 0.3);
        text-align: center;
    }

    .verification-icon {
        font-size: 5rem;
        margin-bottom: 20px;
    }

    .text-success {
        color: #28a745;
    }

    .text-danger {
        color: #dc3545;
    }
    </style>
</head>

<body>
    <div class="verification-container">
        <div class="verification-card">
            <div class="verification-icon <?php echo $tipo == 'success' ? 'text-success' : 'text-danger'; ?>">
                <i
                    class="bi bi-<?php echo $tipo == 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill'; ?>"></i>
            </div>
            <h2 class="gradient-text mb-4"><?php echo $tipo == 'success' ? 'Email verificado!' : 'Ops!'; ?></h2>
            <p class="mb-4"><?php echo $mensagem; ?></p>
            <a href="login.php" class="btn btn-gradient">Ir para o login</a>
        </div>
    </div>
</body>

</html>