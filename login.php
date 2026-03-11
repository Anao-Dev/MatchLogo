<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MatchLogo · Login</title>
    <!-- Bootstrap 5 + Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- CSS principal -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
    .alert-need-login {
        background: linear-gradient(135deg, #7B2CBF10, #F7258510);
        border-left: 4px solid var(--rosa);
        border-radius: 40px;
        padding: 20px;
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .alert-need-login i {
        font-size: 2rem;
        color: var(--rosa);
    }

    .alert-need-login p {
        margin: 0;
        font-size: 1.1rem;
    }
    </style>
</head>

<body>

    <!-- ==================== NAVBAR ==================== -->
    <nav class="navbar navbar-expand-lg navbar-modern sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.html">
                <i class="bi bi-heart-fill" style="color: #F72585;"></i> MatchLogo
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="index.html">Início</a></li>
                    <li class="nav-item"><a class="nav-link" href="explorar.php">Explorar</a></li>
                    <li class="nav-item"><a class="nav-link active" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="cadastro.php">Cadastro</a></li>
                </ul>
                <div class="d-flex gap-2">
                    <a href="login.php" class="btn btn-outline-gradient">Entrar</a>
                    <a href="cadastro.php" class="btn btn-gradient">Cadastrar</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- ==================== PÁGINA DE LOGIN ==================== -->
    <section class="auth-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6 col-xl-5">

                    <!-- Mensagem de redirecionamento -->
                    <?php if (isset($_GET['error']) && $_GET['error'] == 'need_login'): ?>
                    <div class="alert-need-login">
                        <i class="bi bi-shield-lock-fill"></i>
                        <div>
                            <strong>Área restrita!</strong>
                            <p>Você precisa estar logado para acessar a página de explorar. Faça login ou crie uma
                                conta.</p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['email_verificado'])): ?>
                    <div class="alert alert-success mt-3 rounded-5">
                        <i class="bi bi-check-circle me-2"></i> Email já verificado! Faça login.
                    </div>
                    <?php endif; ?>

                    <!-- Card principal -->
                    <div class="auth-card glass-card">
                        <div class="auth-header text-center">
                            <h1 class="auth-title gradient-text">Bem-vindo de volta</h1>
                            <p class="auth-subtitle">Faça login e continue matchando</p>
                        </div>

                        <!-- FORMULÁRIO DE LOGIN -->
                        <form action="./functions_php/login_process.php" method="POST" class="auth-form" id="loginForm">
                            <input type="hidden" name="csrf_token" value="">

                            <div class="form-floating mb-3">
                                <input type="email" class="form-control form-control-modern" id="email" name="email"
                                    placeholder="seu@email.com" required autofocus>
                                <label for="email"><i class="bi bi-envelope me-2"></i>E-mail</label>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="password" class="form-control form-control-modern" id="senha" name="senha"
                                    placeholder="Senha" required>
                                <label for="senha"><i class="bi bi-lock me-2"></i>Senha</label>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="lembrar" id="lembrar">
                                    <label class="form-check-label" for="lembrar">
                                        Lembrar-me
                                    </label>
                                </div>
                                <a href="recuperar_senha.php" class="forgot-link">Esqueceu a senha?</a>
                            </div>

                            <button type="submit" name="login" class="btn btn-gradient w-100 py-3 mb-3">
                                Entrar
                            </button>

                            <div class="divider">
                                <span>ou</span>
                            </div>

                            <div class="d-flex gap-2 justify-content-center mt-3">
                                <button type="button" class="btn-social" aria-label="Google" disabled>
                                    <i class="bi bi-google"></i>
                                </button>
                                <button type="button" class="btn-social" aria-label="Facebook" disabled>
                                    <i class="bi bi-facebook"></i>
                                </button>
                                <button type="button" class="btn-social" aria-label="Apple" disabled>
                                    <i class="bi bi-apple"></i>
                                </button>
                            </div>

                            <p class="text-center mt-4 mb-0">
                                Novo por aqui? <a href="cadastro.php" class="auth-link">Crie sua conta</a>
                            </p>
                        </form>
                    </div>

                    <!-- Mensagens de erro/sucesso -->
                    <?php if (isset($_GET['error'])): ?>
                    <?php if ($_GET['error'] == 'invalid'): ?>
                    <div class="alert alert-danger mt-3 rounded-5">
                        <i class="bi bi-exclamation-triangle me-2"></i> E-mail ou senha inválidos.
                    </div>
                    <?php elseif ($_GET['error'] == 'empty'): ?>
                    <div class="alert alert-danger mt-3 rounded-5">
                        <i class="bi bi-exclamation-triangle me-2"></i> Preencha todos os campos.
                    </div>
                    <?php elseif ($_GET['error'] == 'notfound'): ?>
                    <div class="alert alert-danger mt-3 rounded-5">
                        <i class="bi bi-exclamation-triangle me-2"></i> Usuário não encontrado.
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>

                    <?php if (isset($_GET['success']) && $_GET['success'] == 'cadastro'): ?>
                    <div class="alert alert-success mt-3 rounded-5">
                        <i class="bi bi-check-circle me-2"></i> Cadastro realizado com sucesso! Faça login.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== FOOTER ==================== -->
    <footer class="footer">
        <div class="container">
            <div class="row gy-4">
                <div class="col-md-4">
                    <a class="navbar-brand" href="index.html">
                        <i class="bi bi-heart-fill" style="color: #F72585;"></i> MatchLogo
                    </a>
                    <p class="mt-3 text-secondary">Conectando pessoas pela mesma vibe desde 2025.</p>
                </div>
                <div class="col-md-2">
                    <h5>Produto</h5>
                    <ul class="list-unstyled">
                        <li><a href="explorar.php">Explorar</a></li>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="cadastro.php">Cadastro</a></li>
                    </ul>
                </div>
                <div class="col-md-2">
                    <h5>Recursos</h5>
                    <ul class="list-unstyled">
                        <li><a href="#">Segurança</a></li>
                        <li><a href="#">Blog</a></li>
                        <li><a href="#">Ajuda</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Baixe o app</h5>
                    <div class="d-flex gap-2">
                        <span class="badge bg-dark p-3"><i class="bi bi-apple"></i> App Store</span>
                        <span class="badge bg-dark p-3"><i class="bi bi-google-play"></i> Google Play</span>
                    </div>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center text-secondary">
                <small>&copy; 2025 MatchLogo. Todos os direitos reservados.</small>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>

</html>