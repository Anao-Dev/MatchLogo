<?php
$email = isset($_GET['email']) ? $_GET['email'] : '';
$nao_verificado = isset($_GET['nao_verificado']);
$reenviado = isset($_GET['reenviado']);
$erro_envio = isset($_GET['erro_envio']);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MatchLogo · Verifique seu email</title>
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

    .pending-container {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .pending-card {
        max-width: 550px;
        width: 100%;
        background: white;
        border-radius: 48px;
        padding: 50px 40px;
        box-shadow: 0 40px 60px -20px rgba(123, 44, 191, 0.3);
        text-align: center;
    }

    .pending-icon {
        font-size: 5rem;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        margin-bottom: 20px;
    }

    .email-highlight {
        background: #f8f9fa;
        padding: 15px 20px;
        border-radius: 60px;
        font-weight: 600;
        color: var(--roxo);
        margin: 25px 0;
        word-break: break-all;
    }

    .btn-resend {
        background: var(--gradient-primary);
        color: white;
        border: none;
        border-radius: 60px;
        padding: 15px 40px;
        font-weight: 600;
        transition: all 0.2s;
        margin-top: 20px;
        width: 100%;
    }

    .btn-resend:hover {
        transform: translateY(-3px);
        box-shadow: 0 20px 30px -10px rgba(247, 37, 133, 0.4);
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border-radius: 60px;
        padding: 15px;
        margin-bottom: 20px;
    }

    .alert-warning {
        background: #fff3cd;
        color: #856404;
        border-radius: 60px;
        padding: 15px;
        margin-bottom: 20px;
    }
    </style>
</head>

<body>
    <div class="pending-container">
        <div class="pending-card">
            <div class="pending-icon">
                <i class="bi bi-envelope-check-fill"></i>
            </div>

            <h2 class="gradient-text mb-3">Verifique seu email</h2>

            <?php if ($reenviado): ?>
            <div class="alert-success">
                <i class="bi bi-check-circle-fill me-2"></i>
                Novo email de verificação enviado! Verifique sua caixa de entrada.
            </div>
            <?php endif; ?>

            <?php if ($erro_envio): ?>
            <div class="alert-warning">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                Erro ao enviar email. Tente novamente mais tarde.
            </div>
            <?php endif; ?>

            <?php if ($nao_verificado): ?>
            <p class="text-secondary mb-2">Seu email ainda não foi verificado.</p>
            <?php endif; ?>

            <p class="text-secondary">Enviamos um link de confirmação para:</p>

            <div class="email-highlight">
                <i class="bi bi-envelope-fill me-2"></i>
                <?php echo htmlspecialchars($email ?: 'seu email'); ?>
            </div>

            <p class="text-secondary small">
                Clique no link enviado para ativar sua conta.<br>
                Não recebeu? Verifique sua caixa de spam.
            </p>

            <form action="functions_php/reenviar_verificacao.php" method="POST">
                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                <button type="submit" name="reenviar" class="btn-resend">
                    <i class="bi bi-arrow-repeat me-2"></i>Reenviar email de verificação
                </button>
            </form>

            <div class="mt-4">
                <a href="login.php" class="text-decoration-none" style="color: var(--rosa);">
                    <i class="bi bi-arrow-left me-2"></i>Voltar para o login
                </a>
            </div>
        </div>
    </div>
</body>

</html>