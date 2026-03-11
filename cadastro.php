<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MatchLogo · Criar conta</title>
    <!-- Bootstrap 5 + Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- CSS principal -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
    :root {
        --roxo: #7B2CBF;
        --rosa: #F72585;
        --branco: #F8F9FA;
        --cinza-escuro: #343A40;
        --gradient-primary: linear-gradient(135deg, #7B2CBF, #F72585);
    }

    body {
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        min-height: 100vh;
    }

    .auth-section {
        padding: 60px 0;
        min-height: calc(100vh - 76px - 300px);
    }

    .auth-card {
        border-radius: 48px !important;
        box-shadow: 0 40px 60px -20px rgba(123, 44, 191, 0.3) !important;
        background: rgba(255, 255, 255, 0.98) !important;
        overflow: hidden;
    }

    .auth-title {
        font-size: 2.5rem;
        font-weight: 800;
    }

    .auth-subtitle {
        color: #6c757d;
        font-size: 1.1rem;
    }

    .form-floating>.form-control-modern {
        height: 60px !important;
        padding-left: 45px;
    }

    .form-floating>label {
        padding-left: 45px;
    }

    .form-floating i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        z-index: 10;
        color: #adb5bd;
    }

    .form-control-modern {
        border-radius: 60px;
        border: 1px solid #e9ecef;
        background: white;
        transition: 0.2s;
    }

    .form-control-modern:focus {
        border-color: var(--roxo);
        box-shadow: 0 0 0 4px rgba(123, 44, 191, 0.15);
    }

    .auth-link {
        color: var(--rosa);
        text-decoration: none;
        font-weight: 500;
    }

    .auth-link:hover {
        color: var(--roxo);
        text-decoration: underline;
    }

    .divider {
        display: flex;
        align-items: center;
        color: #adb5bd;
        margin: 20px 0;
    }

    .divider::before,
    .divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: #e9ecef;
    }

    .divider span {
        margin: 0 15px;
    }

    .btn-social {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        border: 1px solid #e9ecef;
        background: white;
        color: var(--cinza-escuro);
        font-size: 1.2rem;
        transition: 0.2s;
        opacity: 0.6;
        cursor: not-allowed;
    }

    /* Estilo para os seletores de vibe e atração (SEM BOLINHAS) */
    .vibe-selector,
    .atracao-selector {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin: 20px 0 30px;
    }

    .vibe-option,
    .atracao-option {
        flex: 1 1 auto;
        min-width: 120px;
    }

    .vibe-option input[type="radio"],
    .atracao-option input[type="radio"] {
        display: none;
        /* ESSA É A MAGIA - ESCONDE AS BOLINHAS */
    }

    .vibe-option label,
    .atracao-option label {
        display: block;
        text-align: center;
        padding: 15px 20px;
        background: #f8f9fa;
        border-radius: 60px;
        cursor: pointer;
        transition: all 0.2s;
        border: 2px solid transparent;
        font-weight: 500;
        width: 100%;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
    }

    .vibe-option input[type="radio"]:checked+label,
    .atracao-option input[type="radio"]:checked+label {
        background: var(--gradient-primary);
        color: white;
        transform: translateY(-3px);
        box-shadow: 0 10px 20px -5px rgba(247, 37, 133, 0.4);
        border-color: transparent;
    }

    .vibe-option label:hover,
    .atracao-option label:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 16px -5px rgba(123, 44, 191, 0.3);
        background: #ffffff;
        border: 2px solid var(--roxo);
    }

    .filter-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--cinza-escuro);
        margin-bottom: 15px;
    }

    .filter-title i {
        color: var(--rosa);
    }

    /* Coluna visual direita */
    .auth-visual {
        background: linear-gradient(145deg, #f8f0ff, #ffe6f0);
        border-radius: 0 48px 48px 0;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
    }

    .visual-content {
        padding: 40px 20px;
        text-align: center;
    }

    .visual-title {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 30px;
    }

    .visual-cards {
        position: relative;
        height: 250px;
        margin-bottom: 30px;
    }

    .mini-card {
        position: absolute;
        width: 180px;
        background: white;
        border-radius: 20px;
        padding: 12px;
        box-shadow: 0 20px 30px -8px rgba(0, 0, 0, 0.15);
        display: flex;
        align-items: center;
        gap: 10px;
        animation: floatCard 5s infinite ease-in-out;
    }

    .mini-card img {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        object-fit: cover;
    }

    .mini-info {
        text-align: left;
    }

    .mini-info strong {
        display: block;
        font-size: 0.9rem;
    }

    .mini-info span {
        font-size: 0.8rem;
        color: #6c757d;
    }

    .card-1 {
        top: 0;
        left: 0;
        animation-delay: 0s;
    }

    .card-2 {
        top: 60px;
        right: 0;
        animation-delay: 0.5s;
    }

    .card-3 {
        bottom: 20px;
        left: 20px;
        animation-delay: 1s;
    }

    @keyframes floatCard {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-8px);
        }
    }

    .visual-quote {
        font-style: italic;
        color: #495057;
        margin: 30px 0 15px;
    }

    .visual-badge {
        display: inline-block;
        background: white;
        padding: 8px 24px;
        border-radius: 60px;
        font-weight: 600;
        box-shadow: 0 10px 20px -5px rgba(123, 44, 191, 0.2);
    }

    .visual-badge i {
        color: var(--rosa);
        margin-right: 6px;
    }

    @media (max-width: 768px) {
        .auth-section {
            padding: 30px 0;
        }

        .auth-title {
            font-size: 2rem;
        }

        .vibe-option,
        .atracao-option {
            min-width: calc(50% - 10px);
        }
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
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link active" href="cadastro.php">Cadastro</a></li>
                </ul>
                <div class="d-flex gap-2">
                    <a href="login.php" class="btn btn-outline-gradient">Entrar</a>
                    <a href="cadastro.php" class="btn btn-gradient">Cadastrar</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- ==================== PÁGINA DE CADASTRO ==================== -->
    <section class="auth-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <!-- Card com grid interno -->
                    <div class="auth-card p-0">
                        <div class="row g-0">
                            <!-- Coluna esquerda: formulário -->
                            <div class="col-lg-7 p-4 p-lg-5">
                                <div class="auth-header mb-4">
                                    <h1 class="auth-title gradient-text">Criar conta</h1>
                                    <p class="auth-subtitle">Entre para a comunidade e encontre sua vibe</p>
                                </div>

                                <!-- FORMULÁRIO DE CADASTRO -->
                                <form action="./functions_php/cadastro_process.php" method="POST" class="auth-form"
                                    id="cadastroForm" enctype="multipart/form-data">
                                    <input type="hidden" name="csrf_token" value="">

                                    <!-- Nome completo -->
                                    <div class="form-floating mb-3">
                                        <input type="text" class="form-control form-control-modern" id="nome_completo"
                                            name="nome_completo" placeholder="Seu nome completo" required>
                                        <label for="nome_completo"><i class="bi bi-person me-2"></i>Nome
                                            completo</label>
                                    </div>

                                    <!-- Email -->
                                    <div class="form-floating mb-3">
                                        <input type="email" class="form-control form-control-modern" id="email"
                                            name="email" placeholder="seu@email.com" required>
                                        <label for="email"><i class="bi bi-envelope me-2"></i>E-mail</label>
                                    </div>

                                    <!-- Data nascimento e gênero -->
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-6">
                                            <div class="form-floating">
                                                <input type="date" class="form-control form-control-modern"
                                                    id="data_nasc" name="data_nasc" required>
                                                <label for="data_nasc"><i
                                                        class="bi bi-calendar me-2"></i>Nascimento</label>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-floating">
                                                <select class="form-select form-control-modern" id="genero"
                                                    name="genero" required>
                                                    <option value="" selected disabled>Selecione</option>
                                                    <option value="F">Feminino</option>
                                                    <option value="M">Masculino</option>
                                                    <option value="NB">Não binário</option>
                                                    <option value="O">Outro</option>
                                                </select>
                                                <label for="genero"><i
                                                        class="bi bi-gender-ambiguous me-2"></i>Gênero</label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- NOVO: Atração sexual (SEM BOLINHAS) -->
                                    <div class="filter-title mt-3">
                                        <i class="bi bi-heart-fill me-2"></i>
                                        <strong>Estou interessado em...</strong>
                                    </div>

                                    <div class="atracao-selector">
                                        <div class="atracao-option">
                                            <input type="radio" name="atracao" value="homens" id="atracao_homens"
                                                required>
                                            <label for="atracao_homens">
                                                <i class="bi bi-gender-male me-2"></i>Homens
                                            </label>
                                        </div>
                                        <div class="atracao-option">
                                            <input type="radio" name="atracao" value="mulheres" id="atracao_mulheres">
                                            <label for="atracao_mulheres">
                                                <i class="bi bi-gender-female me-2"></i>Mulheres
                                            </label>
                                        </div>
                                        <div class="atracao-option">
                                            <input type="radio" name="atracao" value="trans" id="atracao_trans">
                                            <label for="atracao_trans">
                                                <i class="bi bi-gender-trans me-2"></i>Pessoas Trans
                                            </label>
                                        </div>
                                        <div class="atracao-option">
                                            <input type="radio" name="atracao" value="todos" id="atracao_todos">
                                            <label for="atracao_todos">
                                                <i class="bi bi-people me-2"></i>Todos os gêneros
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Cidade e estado -->
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-8">
                                            <div class="form-floating">
                                                <input type="text" class="form-control form-control-modern" id="cidade"
                                                    name="cidade" placeholder="Cidade" required>
                                                <label for="cidade"><i class="bi bi-geo-alt me-2"></i>Cidade</label>
                                            </div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="form-floating">
                                                <select class="form-select form-control-modern" id="estado"
                                                    name="estado" required>
                                                    <option value="" selected disabled>UF</option>
                                                    <option value="AC">AC</option>
                                                    <option value="AL">AL</option>
                                                    <option value="AP">AP</option>
                                                    <option value="AM">AM</option>
                                                    <option value="BA">BA</option>
                                                    <option value="CE">CE</option>
                                                    <option value="DF">DF</option>
                                                    <option value="ES">ES</option>
                                                    <option value="GO">GO</option>
                                                    <option value="MA">MA</option>
                                                    <option value="MT">MT</option>
                                                    <option value="MS">MS</option>
                                                    <option value="MG">MG</option>
                                                    <option value="PA">PA</option>
                                                    <option value="PB">PB</option>
                                                    <option value="PR">PR</option>
                                                    <option value="PE">PE</option>
                                                    <option value="PI">PI</option>
                                                    <option value="RJ">RJ</option>
                                                    <option value="RN">RN</option>
                                                    <option value="RS">RS</option>
                                                    <option value="RO">RO</option>
                                                    <option value="RR">RR</option>
                                                    <option value="SC">SC</option>
                                                    <option value="SP">SP</option>
                                                    <option value="SE">SE</option>
                                                    <option value="TO">TO</option>
                                                </select>
                                                <label for="estado">UF</label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Vibe preferida -->
                                    <div class="filter-title mt-3">
                                        <i class="bi bi-music-note-beamed me-2"></i>
                                        <strong>Vibe musical preferida</strong>
                                    </div>

                                    <div class="vibe-selector">
                                        <div class="vibe-option">
                                            <input type="radio" name="vibe_preferida" value="rock" id="vibe_rock">
                                            <label for="vibe_rock">Rock</label>
                                        </div>
                                        <div class="vibe-option">
                                            <input type="radio" name="vibe_preferida" value="pop" id="vibe_pop">
                                            <label for="vibe_pop">Pop</label>
                                        </div>
                                        <div class="vibe-option">
                                            <input type="radio" name="vibe_preferida" value="eletronica"
                                                id="vibe_eletronica">
                                            <label for="vibe_eletronica">Eletrônica</label>
                                        </div>
                                        <div class="vibe-option">
                                            <input type="radio" name="vibe_preferida" value="hiphop" id="vibe_hiphop">
                                            <label for="vibe_hiphop">Hip Hop</label>
                                        </div>
                                        <div class="vibe-option">
                                            <input type="radio" name="vibe_preferida" value="samba" id="vibe_samba">
                                            <label for="vibe_samba">Samba</label>
                                        </div>
                                        <div class="vibe-option">
                                            <input type="radio" name="vibe_preferida" value="indie" id="vibe_indie">
                                            <label for="vibe_indie">Indie</label>
                                        </div>
                                    </div>

                                    <!-- Senha e confirmação -->
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-6">
                                            <div class="form-floating">
                                                <input type="password" class="form-control form-control-modern"
                                                    id="senha" name="senha" placeholder="Senha" required minlength="6">
                                                <label for="senha"><i class="bi bi-lock me-2"></i>Senha (mín. 6)</label>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-floating">
                                                <input type="password" class="form-control form-control-modern"
                                                    id="confirmar_senha" name="confirmar_senha"
                                                    placeholder="Confirmar senha" required>
                                                <label for="confirmar_senha"><i
                                                        class="bi bi-lock-fill me-2"></i>Confirmar</label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Foto de perfil (upload) -->
                                    <div class="mb-4">
                                        <label for="foto_perfil" class="form-label fw-500">
                                            <i class="bi bi-camera me-2"></i>Foto de perfil (opcional)
                                        </label>
                                        <input type="file" class="form-control form-control-modern" id="foto_perfil"
                                            name="foto_perfil" accept="image/jpeg,image/png,image/webp">
                                        <small class="text-secondary">Formatos: JPG, PNG, WEBP. Máx 5MB.</small>
                                    </div>

                                    <!-- Termos -->
                                    <div class="form-check mb-4">
                                        <input class="form-check-input" type="checkbox" id="termos" name="termos"
                                            required>
                                        <label class="form-check-label" for="termos">
                                            Eu aceito os <a href="#" class="auth-link">Termos de uso</a> e
                                            <a href="#" class="auth-link">Política de privacidade</a>
                                        </label>
                                    </div>

                                    <!-- Botão -->
                                    <button type="submit" name="cadastrar" class="btn btn-gradient w-100 py-3 mb-3">
                                        Criar conta grátis
                                    </button>

                                    <div class="divider">
                                        <span>ou</span>
                                    </div>

                                    <!-- Redes sociais (mock) -->
                                    <div class="d-flex gap-2 justify-content-center mt-3">
                                        <button type="button" class="btn-social" disabled><i
                                                class="bi bi-google"></i></button>
                                        <button type="button" class="btn-social" disabled><i
                                                class="bi bi-facebook"></i></button>
                                        <button type="button" class="btn-social" disabled><i
                                                class="bi bi-apple"></i></button>
                                    </div>

                                    <p class="text-center mt-4 mb-0">
                                        Já tem conta? <a href="login.php" class="auth-link">Fazer login</a>
                                    </p>
                                </form>
                            </div>

                            <!-- Coluna direita: visual com cards e apelo -->
                            <div class="col-lg-5 d-none d-lg-block auth-visual">
                                <div class="visual-content">
                                    <h3 class="visual-title">Entre para a <span class="gradient-text">vibe</span></h3>
                                    <div class="visual-cards">
                                        <div class="mini-card card-1">
                                            <img src="https://images.unsplash.com/photo-1623039497026-00af61471107?q=80&w=687&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D"
                                                alt="perfil">
                                            <div class="mini-info">
                                                <strong>Luna, 23</strong>
                                                <span><i class="bi bi-geo-alt"></i> SP</span>
                                            </div>
                                        </div>
                                        <div class="mini-card card-2">
                                            <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=100&h=120&fit=crop"
                                                alt="perfil">
                                            <div class="mini-info">
                                                <strong>Matheus, 27</strong>
                                                <span><i class="bi bi-geo-alt"></i> RJ</span>
                                            </div>
                                        </div>
                                        <div class="mini-card card-3">
                                            <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100&h=120&fit=crop"
                                                alt="perfil">
                                            <div class="mini-info">
                                                <strong>Isabela, 24</strong>
                                                <span><i class="bi bi-geo-alt"></i> BH</span>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="visual-quote">"Encontrei pessoas incríveis que amam a mesma música que
                                        eu."</p>
                                    <div class="visual-badge">
                                        <i class="bi bi-lightning-charge-fill"></i> +50k matches
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Mensagens de feedback PHP -->
                    <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger mt-3 rounded-5">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <?php 
              $error = $_GET['error'];
              if ($error == 'email_exists') echo 'Este e-mail já está cadastrado.';
              elseif ($error == 'password_mismatch') echo 'As senhas não coincidem.';
              elseif ($error == 'weak_password') echo 'A senha deve ter pelo menos 6 caracteres.';
              elseif ($error == 'terms') echo 'Você precisa aceitar os termos.';
              elseif ($error == 'file') echo 'Erro ao enviar a imagem.';
              else echo 'Erro ao cadastrar. Tente novamente.';
            ?>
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
    <script>
    (function() {
        // Validação front-end de senha
        const form = document.getElementById('cadastroForm');
        const senha = document.getElementById('senha');
        const confirmar = document.getElementById('confirmar_senha');

        if (form && senha && confirmar) {
            form.addEventListener('submit', function(e) {
                if (senha.value !== confirmar.value) {
                    e.preventDefault();
                    alert('As senhas não coincidem!');
                } else if (senha.value.length < 6) {
                    e.preventDefault();
                    alert('A senha deve ter pelo menos 6 caracteres');
                }
            });
        }

        // Preview de foto (opcional)
        const fotoInput = document.getElementById('foto_perfil');
        if (fotoInput) {
            fotoInput.addEventListener('change', function(e) {
                if (this.files && this.files[0]) {
                    // Aqui você pode adicionar preview se quiser
                    console.log('Foto selecionada:', this.files[0].name);
                }
            });
        }
    })();
    </script>
</body>

</html>