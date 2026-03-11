<?php
session_start();
require_once './functions_php/config/config.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';
$token_valido = false;
$email = '';

if (!empty($token)) {
    // Verificar se token existe e não expirou
    $sql = "SELECT id, email, nome_completo FROM usuarios 
            WHERE token_recuperacao = ? AND token_recuperacao_expiracao > NOW()";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if ($user) {
        $token_valido = true;
        $email = $user['email'];
        $nome = $user['nome_completo'];
    }
}

// Se não for válido e não for POST, redirecionar
if (!$token_valido && $_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: recuperar_senha.php?erro=token_invalido');
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MatchLogo · Redefinir senha</title>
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

    .redefine-container {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
    }

    .redefine-card {
        max-width: 500px;
        width: 100%;
        background: white;
        border-radius: 48px;
        padding: 40px;
        box-shadow: 0 40px 60px -20px rgba(123, 44, 191, 0.3);
    }

    .redefine-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .redefine-header i {
        font-size: 4rem;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .redefine-title {
        font-size: 2rem;
        font-weight: 800;
        margin: 20px 0 10px;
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

    .btn-redefine {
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

    .btn-redefine:hover {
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

    @media (max-width: 768px) {
        .redefine-card {
            padding: 30px 20px;
        }
    }
    </style>
</head>

<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-modern">
        <div class="container">
            <a class="navbar-brand" href="index.html">
                <i class="bi bi-heart-fill" style="color: #F72585;"></i> MatchLogo
            </a>
        </div>
    </nav>

    <!-- Conteúdo principal -->
    <div class="redefine-container">
        <div class="redefine-card">
            <div class="redefine-header">
                <i class="bi bi-key-fill"></i>
                <h1 class="redefine-title gradient-text">Redefinir senha</h1>
                <p class="text-secondary">Digite sua nova senha</p>
            </div>

            <?php if (isset($_GET['sucesso'])): ?>
            <div class="alert alert-success alert-modern">
                <i class="bi bi-check-circle-fill me-2"></i>
                Senha alterada com sucesso! <a href="login.php" class="alert-link">Fazer login</a>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['erro'])): ?>
            <div class="alert alert-danger alert-modern">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php 
          if ($_GET['erro'] == 'senhas_diferentes') echo 'As senhas não coincidem.';
          elseif ($_GET['erro'] == 'senha_curta') echo 'A senha deve ter pelo menos 6 caracteres.';
          elseif ($_GET['erro'] == 'token_invalido') echo 'Link inválido ou expirado.';
          else echo 'Erro ao redefinir senha. Tente novamente.';
        ?>
            </div>
            <?php endif; ?>

            <?php if ($token_valido): ?>
            <form action="./functions_php/redefinir_process.php" method="POST">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">

                <div class="form-floating">
                    <input type="password" class="form-control form-control-modern" id="nova_senha" name="nova_senha"
                        placeholder="Nova senha" required minlength="6">
                    <label for="nova_senha"><i class="bi bi-lock me-2"></i>Nova senha (mín. 6)</label>
                </div>

                <div class="form-floating">
                    <input type="password" class="form-control form-control-modern" id="confirmar_senha"
                        name="confirmar_senha" placeholder="Confirmar senha" required>
                    <label for="confirmar_senha"><i class="bi bi-lock-fill me-2"></i>Confirmar senha</label>
                </div>

                <button type="submit" name="redefinir" class="btn-redefine">
                    <i class="bi bi-check-circle me-2"></i>Redefinir senha
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer mt-auto">
        <div class="container text-center">
            <p class="text-secondary mb-0">&copy; 2025 MatchLogo. Todos os direitos reservados.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Validação simples
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const senha = document.getElementById('nova_senha');
            const confirmar = document.getElementById('confirmar_senha');

            if (senha.value !== confirmar.value) {
                e.preventDefault();
                alert('As senhas não coincidem!');
            } else if (senha.value.length < 6) {
                e.preventDefault();
                alert('A senha deve ter pelo menos 6 caracteres');
            }
        });
    }
    </script>
</body>

</html>