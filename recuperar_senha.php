<?php
session_start();
require_once './functions_php/config/config.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MatchLogo · Recuperar senha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
    :root {
        --roxo: #7B2CBF;
        --rosa: #F72585;
        --gradient-primary: linear-gradient(135deg, #7B2CBF, #F72585);
    }

    body {
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    .recover-container {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
    }

    .recover-card {
        max-width: 500px;
        width: 100%;
        background: white;
        border-radius: 48px;
        padding: 40px;
        box-shadow: 0 40px 60px -20px rgba(123, 44, 191, 0.3);
    }

    .recover-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .recover-header i {
        font-size: 4rem;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .recover-title {
        font-size: 2rem;
        font-weight: 800;
        margin: 20px 0 10px;
    }

    .recover-subtitle {
        color: #6c757d;
        font-size: 1rem;
    }

    .form-floating {
        margin-bottom: 20px;
    }

    .form-control-modern {
        border-radius: 60px;
        border: 1px solid #e9ecef;
        padding: 14px 22px;
        font-size: 1rem;
        height: 60px !important;
    }

    .form-control-modern:focus {
        border-color: var(--roxo);
        box-shadow: 0 0 0 4px rgba(123, 44, 191, 0.15);
    }

    .btn-recover {
        background: var(--gradient-primary);
        color: white;
        border: none;
        border-radius: 60px;
        padding: 15px;
        font-weight: 600;
        font-size: 1.1rem;
        width: 100%;
        transition: all 0.2s;
    }

    .btn-recover:hover {
        transform: translateY(-3px);
        box-shadow: 0 20px 30px -10px rgba(247, 37, 133, 0.4);
    }

    .alert-modern {
        border-radius: 60px;
        padding: 15px 25px;
        border: none;
        box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.1);
        margin-top: 20px;
    }

    .back-link {
        display: block;
        text-align: center;
        margin-top: 25px;
        color: #6c757d;
        text-decoration: none;
        transition: 0.2s;
    }

    .back-link:hover {
        color: var(--roxo);
    }

    .back-link i {
        margin-right: 5px;
    }

    @media (max-width: 768px) {
        .recover-card {
            padding: 30px 20px;
        }
    }
    </style>
</head>

<body>

    <!-- Navbar simples -->
    <nav class="navbar navbar-expand-lg navbar-modern">
        <div class="container">
            <a class="navbar-brand" href="index.html">
                <i class="bi bi-heart-fill" style="color: #F72585;"></i> MatchLogo
            </a>
        </div>
    </nav>

    <!-- Conteúdo principal -->
    <div class="recover-container">
        <div class="recover-card">
            <div class="recover-header">
                <i class="bi bi-shield-lock-fill"></i>
                <h1 class="recover-title gradient-text">Recuperar senha</h1>
                <p class="recover-subtitle">Digite seu email para receber um link de recuperação</p>
            </div>

            <?php if (isset($_GET['enviado'])): ?>
            <div class="alert alert-success alert-modern">
                <i class="bi bi-check-circle-fill me-2"></i>
                Se o email existir em nossa base, você receberá um link para recuperar sua senha.
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['erro']) && $_GET['erro'] == 'email_invalido'): ?>
            <div class="alert alert-danger alert-modern">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                Email inválido. Digite um email válido.
            </div>
            <?php endif; ?>

            <form action="functions_php/recuperar_process.php" method="POST">
                <div class="form-floating">
                    <input type="email" class="form-control form-control-modern" id="email" name="email"
                        placeholder="seu@email.com" required>
                    <label for="email"><i class="bi bi-envelope me-2"></i>Seu email</label>
                </div>

                <button type="submit" name="recuperar" class="btn-recover">
                    <i class="bi bi-send me-2"></i>Enviar link de recuperação
                </button>
            </form>

            <a href="login.php" class="back-link">
                <i class="bi bi-arrow-left"></i> Voltar para o login
            </a>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer mt-auto">
        <div class="container text-center">
            <p class="text-secondary mb-0">&copy; 2025 MatchLogo. Todos os direitos reservados.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>