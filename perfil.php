<?php
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'perfil.php';
    header('Location: login.php?error=need_login');
    exit();
}

require_once './functions_php/config/config.php';
require_once './functions_php/config/upload_config.php';

$user_id = $_SESSION['user_id'];
$mensagem_sucesso = '';
$mensagem_erro = '';

// Buscar dados atuais do usuário
$sql = "SELECT id, nome_completo, email, data_nasc, genero, atracao, cidade, estado, foto_perfil, bio, vibe_preferida 
        FROM usuarios WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Se não encontrar o usuário, redirecionar
if (!$user) {
    session_destroy();
    header('Location: login.php?error=notfound');
    exit();
}

// Processar atualização do perfil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['excluir_conta'])) {
    $nome_completo = mysqli_real_escape_string($conn, $_POST['nome_completo']);
    $cidade = mysqli_real_escape_string($conn, $_POST['cidade']);
    $estado = $_POST['estado'];
    $bio = mysqli_real_escape_string($conn, $_POST['bio']);
    $vibe_preferida = !empty($_POST['vibe_preferida']) ? $_POST['vibe_preferida'] : null;
    $data_nasc = $_POST['data_nasc'];
    $genero = $_POST['genero'];
    $atracao = $_POST['atracao'];
    
    // Processar upload da foto
    $foto_nome = $user['foto_perfil'];
    
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] == 0) {
        $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $extensoes_permitidas) && $_FILES['foto_perfil']['size'] <= 5 * 1024 * 1024) {
            $foto_nome = uniqid() . '.' . $ext;
            $destino = 'uploads/perfil/' . $foto_nome;
            
            if (!is_dir('uploads/perfil/')) {
                mkdir('uploads/perfil/', 0777, true);
            }
            
            if (!empty($user['foto_perfil']) && file_exists('uploads/perfil/' . $user['foto_perfil'])) {
                unlink('uploads/perfil/' . $user['foto_perfil']);
            }
            
            if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $destino)) {
                $_SESSION['user_foto'] = $foto_nome;
            } else {
                $mensagem_erro = "Erro ao fazer upload da imagem.";
            }
        } else {
            $mensagem_erro = "Formato de imagem não permitido ou arquivo muito grande (máx 5MB).";
        }
    }
    
    // Atualizar dados no banco
    $update_sql = "UPDATE usuarios SET 
                   nome_completo = ?, 
                   cidade = ?, 
                   estado = ?, 
                   bio = ?, 
                   vibe_preferida = ?,
                   data_nasc = ?,
                   genero = ?,
                   atracao = ?,
                   foto_perfil = ?
                   WHERE id = ?";
    
    $update_stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($update_stmt, "sssssssssi", 
        $nome_completo, 
        $cidade, 
        $estado, 
        $bio, 
        $vibe_preferida,
        $data_nasc,
        $genero,
        $atracao,
        $foto_nome,
        $user_id
    );
    
    if (mysqli_stmt_execute($update_stmt)) {
        $_SESSION['user_nome'] = $nome_completo;
        $mensagem_sucesso = "Perfil atualizado com sucesso!";
        
        $user['nome_completo'] = $nome_completo;
        $user['cidade'] = $cidade;
        $user['estado'] = $estado;
        $user['bio'] = $bio;
        $user['vibe_preferida'] = $vibe_preferida;
        $user['data_nasc'] = $data_nasc;
        $user['genero'] = $genero;
        $user['atracao'] = $atracao;
        $user['foto_perfil'] = $foto_nome;
    } else {
        $mensagem_erro = "Erro ao atualizar perfil. Tente novamente.";
    }
    
    mysqli_stmt_close($update_stmt);
}

// Processar exclusão da conta
if (isset($_POST['excluir_conta'])) {
    $senha = $_POST['senha_exclusao'];
    
    $sql_senha = "SELECT senha FROM usuarios WHERE id = ?";
    $stmt_senha = mysqli_prepare($conn, $sql_senha);
    mysqli_stmt_bind_param($stmt_senha, "i", $user_id);
    mysqli_stmt_execute($stmt_senha);
    $result_senha = mysqli_stmt_get_result($stmt_senha);
    $user_senha = mysqli_fetch_assoc($result_senha);
    mysqli_stmt_close($stmt_senha);
    
    if (password_verify($senha, $user_senha['senha'])) {
        if (!empty($user['foto_perfil']) && file_exists('uploads/perfil/' . $user['foto_perfil'])) {
            unlink('uploads/perfil/' . $user['foto_perfil']);
        }
        
        $sql_delete = "DELETE FROM usuarios WHERE id = ?";
        $stmt_delete = mysqli_prepare($conn, $sql_delete);
        mysqli_stmt_bind_param($stmt_delete, "i", $user_id);
        
        if (mysqli_stmt_execute($stmt_delete)) {
            session_destroy();
            header('Location: index.html?conta_excluida=1');
            exit();
        } else {
            $mensagem_erro = "Erro ao excluir conta. Tente novamente.";
        }
        mysqli_stmt_close($stmt_delete);
    } else {
        $mensagem_erro = "Senha incorreta. A conta não foi excluída.";
    }
}

// Buscar fotos do usuário
$fotos_sql = "SELECT id, foto_path, ordem FROM fotos_usuario WHERE usuario_id = ? ORDER BY ordem ASC";
$fotos_stmt = mysqli_prepare($conn, $fotos_sql);
mysqli_stmt_bind_param($fotos_stmt, "i", $user_id);
mysqli_stmt_execute($fotos_stmt);
$fotos_result = mysqli_stmt_get_result($fotos_stmt);

$fotos = [];
while ($foto = mysqli_fetch_assoc($fotos_result)) {
    $fotos[] = [
        'id' => $foto['id'],
        'path' => $foto['foto_path'],
        'url' => '/MatchLogo/uploads/fotos/' . $foto['foto_path'],
        'ordem' => $foto['ordem']
    ];
}
mysqli_stmt_close($fotos_stmt);

// ============================================
// NOTIFICAÇÕES NÃO LIDAS
// ============================================
$nao_lidas = 0;
$notif_count_sql = "SELECT COUNT(*) as total FROM notificacoes WHERE usuario_id = ? AND lida = 0";
$notif_stmt = mysqli_prepare($conn, $notif_count_sql);
if ($notif_stmt) {
    mysqli_stmt_bind_param($notif_stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($notif_stmt);
    $notif_result = mysqli_stmt_get_result($notif_stmt);
    $notif_row = mysqli_fetch_assoc($notif_result);
    $nao_lidas = $notif_row['total'];
    mysqli_stmt_close($notif_stmt);
}

mysqli_close($conn);

// ============================================
// ARRAYS PARA MAPEAMENTO (CORRIGIDO)
// ============================================
$idade = 0;
if (!empty($user['data_nasc'])) {
    $data_nasc = new DateTime($user['data_nasc']);
    $hoje = new DateTime();
    $idade = $hoje->diff($data_nasc)->y;
}

$vibes_map = [
    'rock' => 'Rock',
    'pop' => 'Pop',
    'eletronica' => 'Eletrônica',
    'hiphop' => 'Hip Hop',
    'samba' => 'Samba',
    'indie' => 'Indie'
];

$generos_short = [
    'F' => 'Fem',
    'M' => 'Masc',
    'NB' => 'NB',
    'O' => 'Outro'
];

// ===== ARRAY $atracoes CORRIGIDO =====
$atracoes = [
    'homens' => 'Homens',
    'mulheres' => 'Mulheres',
    'trans' => 'Pessoas Trans',
    'todos' => 'Todos os gêneros'
];

$atracao_icons = [
    'homens' => 'bi-gender-male',
    'mulheres' => 'bi-gender-female',
    'trans' => 'bi-gender-trans',
    'todos' => 'bi-people'
];

$atracao_map = [
    'homens' => 'Homens',
    'mulheres' => 'Mulheres',
    'trans' => 'Pessoas Trans',
    'todos' => 'Todos os gêneros'
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MatchLogo · Meu Perfil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --roxo: #7B2CBF;
            --rosa: #F72585;
            --gradient-primary: linear-gradient(135deg, #7B2CBF, #F72585);
            --danger: #dc3545;
        }

        body {
            padding-top: 76px;
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            min-height: 100vh;
        }

        .navbar-modern {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1030;
        }

        .badge-notificacao {
            position: relative;
            top: -8px;
            right: -2px;
            display: inline-block;
            min-width: 18px;
            height: 18px;
            background: var(--rosa);
            color: white;
            border-radius: 50%;
            font-size: 0.7rem;
            line-height: 18px;
            text-align: center;
            padding: 0 4px;
            margin-left: 2px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .profile-header-card {
            background: white;
            border-radius: 40px;
            overflow: hidden;
            box-shadow: 0 20px 40px -15px rgba(123,44,191,0.2);
            margin-bottom: 30px;
        }

        .profile-cover {
            height: 250px;
            background: var(--gradient-primary);
            position: relative;
            overflow: hidden;
        }

        .profile-cover::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.unsplash.com/photo-1557683316-973673baf926?w=1200&h=400&fit=crop');
            background-size: cover;
            background-position: center;
            opacity: 0.2;
        }

        .profile-avatar-wrapper {
            position: relative;
            margin-top: -75px;
            margin-left: 40px;
            margin-bottom: 20px;
            z-index: 10;
        }

        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 6px solid white;
            object-fit: cover;
            box-shadow: 0 20px 30px -10px rgba(0,0,0,0.3);
            background: white;
            transition: all 0.3s ease;
        }

        .profile-avatar:hover {
            transform: scale(1.02);
            box-shadow: 0 30px 40px -10px rgba(123,44,191,0.4);
        }

        .profile-info-header {
            padding: 20px 40px 30px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 20px;
        }

        .profile-name-title {
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .profile-location {
            color: #6c757d;
            font-size: 1.1rem;
        }

        .profile-location i {
            color: var(--rosa);
        }

        .profile-stats {
            display: flex;
            gap: 30px;
            background: #f8f9fa;
            padding: 20px 30px;
            border-radius: 60px;
            flex-wrap: wrap;
        }

        .stat-item {
            text-align: center;
            min-width: 80px;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--roxo);
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.85rem;
        }

        .edit-section {
            background: white;
            border-radius: 40px;
            padding: 30px;
            margin: 30px 0;
            box-shadow: 0 20px 40px -15px rgba(123,44,191,0.2);
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: var(--rosa);
            font-size: 1.8rem;
        }

        .fotos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .foto-item {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            aspect-ratio: 1 / 1;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .foto-item:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 25px rgba(123,44,191,0.3);
        }

        .foto-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .foto-item .foto-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
            opacity: 0;
            transition: opacity 0.3s;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            padding: 15px;
        }

        .foto-item:hover .foto-overlay {
            opacity: 1;
        }

        .foto-item .foto-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--rosa);
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            z-index: 2;
        }

        .foto-item .foto-badge.principal {
            background: gold;
            color: var(--cinza-escuro);
        }

        .foto-ordem {
            color: white;
            font-size: 0.9rem;
            background: rgba(0,0,0,0.5);
            padding: 3px 10px;
            border-radius: 20px;
        }

        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 30px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            margin: 20px 0;
            background: #f8f9fa;
        }

        .upload-area:hover {
            border-color: var(--roxo);
            background: white;
        }

        .upload-area i {
            font-size: 3rem;
            color: var(--roxo);
            margin-bottom: 15px;
        }

        .drag-over {
            border-color: var(--rosa);
            background: #fff0f7;
        }

        .form-floating {
            margin-bottom: 20px;
        }

        .form-control-modern {
            border-radius: 60px;
            border: 1px solid #e9ecef;
            padding: 14px 22px;
            font-size: 1rem;
            transition: 0.2s;
            height: 60px !important;
        }

        .form-control-modern:focus {
            border-color: var(--roxo);
            box-shadow: 0 0 0 4px rgba(123,44,191,0.15);
        }

        textarea.form-control-modern {
            height: 120px !important;
            border-radius: 30px;
            resize: none;
        }

        .vibe-selector, .atracao-selector {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin: 20px 0 30px;
        }

        .vibe-option, .atracao-option {
            flex: 1 1 auto;
            min-width: 120px;
        }

        .vibe-option input[type="radio"],
        .atracao-option input[type="radio"] {
            display: none;
        }

        .vibe-option label,
        .atracao-option label {
            display: block;
            text-align: center;
            padding: 12px 20px;
            background: #f8f9fa;
            border-radius: 60px;
            cursor: pointer;
            transition: all 0.2s;
            border: 2px solid transparent;
            font-weight: 500;
        }

        .vibe-option input[type="radio"]:checked + label,
        .atracao-option input[type="radio"]:checked + label {
            background: var(--gradient-primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(247,37,133,0.4);
        }

        .vibe-option label:hover,
        .atracao-option label:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(123,44,191,0.2);
        }

        .photo-upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 30px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 30px;
            background: #f8f9fa;
        }

        .photo-upload-area:hover {
            border-color: var(--roxo);
            background: white;
        }

        .photo-upload-area i {
            font-size: 3rem;
            color: var(--roxo);
            margin-bottom: 10px;
        }

        .photo-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin: 15px auto 0;
            display: block;
            border: 4px solid var(--gradient-primary);
        }

        .btn-save {
            background: var(--gradient-primary);
            color: white;
            border: none;
            border-radius: 60px;
            padding: 15px 40px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.2s;
        }

        .btn-save:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 30px -10px rgba(247,37,133,0.4);
            color: white;
        }

        .btn-cancel {
            background: transparent;
            border: 2px solid #dee2e6;
            border-radius: 60px;
            padding: 15px 40px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.2s;
            text-decoration: none;
            color: var(--cinza-escuro);
        }

        .btn-cancel:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
            color: var(--cinza-escuro);
        }

        .btn-danger-gradient {
            background: linear-gradient(135deg, #dc3545, #bb2d3b);
            color: white;
            border: none;
            border-radius: 60px;
            padding: 15px 40px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.2s;
        }

        .btn-danger-gradient:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 30px -10px rgba(220,53,69,0.4);
            color: white;
        }

        .btn-outline-danger {
            background: transparent;
            border: 2px solid var(--danger);
            border-radius: 60px;
            padding: 15px 40px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.2s;
            text-decoration: none;
            color: var(--danger);
        }

        .btn-outline-danger:hover {
            background: var(--danger);
            color: white;
            transform: translateY(-2px);
        }

        .alert-modern {
            border-radius: 60px;
            padding: 15px 25px;
            border: none;
            box-shadow: 0 10px 30px -10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid transparent;
            background: var(--gradient-primary);
            padding: 2px;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .bio-text {
            font-size: 1.1rem;
            line-height: 1.6;
            color: var(--cinza-escuro);
            background: #f8f9fa;
            padding: 25px;
            border-radius: 30px;
            margin: 0 40px 30px 40px;
        }

        .atracao-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #7B2CBF20, #F7258520);
            color: var(--roxo);
            padding: 8px 20px;
            border-radius: 60px;
            font-weight: 500;
            margin-left: 40px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }

            .profile-avatar-wrapper {
                margin-left: 20px;
                margin-top: -60px;
            }
            
            .profile-avatar {
                width: 120px;
                height: 120px;
            }
            
            .profile-name-title {
                font-size: 1.8rem;
            }
            
            .profile-info-header {
                padding: 20px;
                flex-direction: column;
            }
            
            .profile-stats {
                width: 100%;
                justify-content: space-around;
                padding: 15px;
            }
            
            .edit-section {
                padding: 20px;
            }
            
            .vibe-option, .atracao-option {
                min-width: calc(50% - 10px);
            }
            
            .btn-save, .btn-cancel, .btn-danger-gradient, .btn-outline-danger {
                width: 100%;
                text-align: center;
            }
            
            .bio-text {
                margin: 0 20px 20px 20px;
                padding: 20px;
            }
            
            .atracao-badge {
                margin-left: 20px;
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
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="explorar.php">Explorar</a></li>
                 <li class="nav-item"><a class="nav-link active" href="perfil.php">Meu Perfil</a></li>
                 
                <li class="nav-item"><a class="nav-link active" href="chat.php">Chat</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="notificacoes.php">
                        <i class="bi bi-bell"></i>
                        <?php if ($nao_lidas > 0): ?>
                            <span class="badge-notificacao"><?php echo $nao_lidas; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
               
            </ul>
            
            <div class="d-flex gap-2">
                <div class="user-menu">
                    <a href="perfil.php" class="text-decoration-none d-flex align-items-center gap-2">
                        <?php if (!empty($user['foto_perfil'])): ?>
                            <img src="uploads/perfil/<?php echo $user['foto_perfil']; ?>" alt="Avatar" class="user-avatar">
                        <?php else: ?>
                            <div class="user-avatar" style="background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; color: white;">
                                <i class="bi bi-person"></i>
                            </div>
                        <?php endif; ?>
                        <span class="text-dark fw-500"><?php echo explode(' ', $user['nome_completo'])[0]; ?></span>
                    </a>
                    <a href="./functions_php/logout.php" class="btn btn-gradient btn-sm">
                        <i class="bi bi-box-arrow-right"></i> Sair
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- Conteúdo principal -->
<div class="profile-container">
    
    <!-- Card do perfil -->
    <div class="profile-header-card">
        <div class="profile-cover"></div>
        
        <div class="profile-avatar-wrapper">
            <?php if (!empty($user['foto_perfil'])): ?>
                <img src="uploads/perfil/<?php echo $user['foto_perfil']; ?>" class="profile-avatar" id="profileAvatar">
            <?php else: ?>
                <img src="assets/images/default-avatar.jpg" class="profile-avatar" id="profileAvatar">
            <?php endif; ?>
        </div>

        <div class="profile-info-header">
            <div>
                <h1 class="profile-name-title gradient-text"><?php echo htmlspecialchars($user['nome_completo']); ?></h1>
                <p class="profile-location">
                    <i class="bi bi-geo-alt-fill me-2"></i>
                    <?php echo !empty($user['cidade']) ? $user['cidade'] : 'Cidade não definida'; ?>, 
                    <?php echo !empty($user['estado']) ? $user['estado'] : 'UF'; ?>
                </p>
            </div>
            
            <div class="profile-stats">
                <div class="stat-item">
                    <div class="stat-value"><?php echo $idade ?: '—'; ?></div>
                    <div class="stat-label">anos</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo $generos_short[$user['genero']] ?? '—'; ?></div>
                    <div class="stat-label">gênero</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo $vibes_map[$user['vibe_preferida']] ?? '—'; ?></div>
                    <div class="stat-label">vibe</div>
                </div>
            </div>
        </div>

        <?php if (!empty($user['atracao'])): ?>
            <div class="atracao-badge">
                <i class="bi <?php echo $atracao_icons[$user['atracao']] ?? 'bi-heart'; ?>"></i>
                Busca: <?php echo $atracao_map[$user['atracao']] ?? 'Todos os gêneros'; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($user['bio'])): ?>
            <div class="bio-text">
                <i class="bi bi-quote me-2" style="color: var(--rosa);"></i>
                <?php echo nl2br(htmlspecialchars($user['bio'])); ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Mensagens -->
    <?php if ($mensagem_sucesso): ?>
        <div class="alert alert-success alert-modern"><?php echo $mensagem_sucesso; ?></div>
    <?php endif; ?>
    <?php if ($mensagem_erro): ?>
        <div class="alert alert-danger alert-modern"><?php echo $mensagem_erro; ?></div>
    <?php endif; ?>

    <!-- Seção de fotos -->
    <div class="edit-section">
        <h3 class="section-title">
            <i class="bi bi-images"></i>
            Suas Fotos (<?php echo MAX_FOTOS; ?> máximo)
        </h3>
        
        <div class="fotos-grid" id="fotosGrid">
            <!-- JavaScript preenche aqui -->
        </div>
        
        <div class="upload-area" id="uploadArea">
            <i class="bi bi-cloud-upload"></i>
            <h5>Clique para adicionar fotos</h5>
            <p class="text-secondary small">Formatos: JPG, PNG, WEBP (máx 5MB)</p>
            <input type="file" id="fotoInput" accept="image/jpeg,image/png,image/webp" style="display: none;" multiple>
        </div>
        
        <div class="text-center my-4" id="fotosLoading" style="display: none;">
            <div class="spinner-border text-primary"></div>
        </div>
    </div>

    <!-- Seção de edição -->
    <div class="edit-section">
        <h3 class="section-title">
            <i class="bi bi-pencil-square"></i>
            Editar perfil
        </h3>

        <form action="perfil.php" method="POST" enctype="multipart/form-data" id="editProfileForm">
            <div class="photo-upload-area" id="photoUploadArea">
                <i class="bi bi-camera"></i>
                <h5>Clique para alterar sua foto principal</h5>
                <input type="file" name="foto_perfil" id="fotoPrincipalInput" accept="image/jpeg,image/png,image/webp" style="display: none;">
                <?php if (!empty($user['foto_perfil'])): ?>
                    <img src="uploads/perfil/<?php echo $user['foto_perfil']; ?>" class="photo-preview" id="photoPreview">
                <?php endif; ?>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="text" class="form-control form-control-modern" id="nome_completo" name="nome_completo" 
                               value="<?php echo htmlspecialchars($user['nome_completo']); ?>" required>
                        <label>Nome completo</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="email" class="form-control form-control-modern" value="<?php echo $user['email']; ?>" readonly disabled>
                        <label>E-mail</label>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="date" class="form-control form-control-modern" id="data_nasc" name="data_nasc" 
                               value="<?php echo $user['data_nasc']; ?>" required>
                        <label>Data de nascimento</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-floating">
                        <select class="form-select form-control-modern" id="genero" name="genero" required>
                            <option value="F" <?php echo $user['genero'] == 'F' ? 'selected' : ''; ?>>Feminino</option>
                            <option value="M" <?php echo $user['genero'] == 'M' ? 'selected' : ''; ?>>Masculino</option>
                            <option value="NB" <?php echo $user['genero'] == 'NB' ? 'selected' : ''; ?>>Não binário</option>
                            <option value="O" <?php echo $user['genero'] == 'O' ? 'selected' : ''; ?>>Outro</option>
                        </select>
                        <label>Gênero</label>
                    </div>
                </div>
            </div>

            <!-- Atração sexual - CORRIGIDO -->
            <div class="filter-title mt-4 mb-3">
                <i class="bi bi-heart me-2" style="color: var(--rosa);"></i>
                <strong>Busco por...</strong>
            </div>
            
            <div class="atracao-selector">
                <?php foreach ($atracoes as $value => $label): ?>
                    <?php $checked = (!empty($user['atracao']) && $user['atracao'] == $value) ? 'checked' : ''; ?>
                    <div class="atracao-option">
                        <input type="radio" name="atracao" value="<?php echo $value; ?>" 
                               id="atracao_<?php echo $value; ?>" <?php echo $checked; ?> required>
                        <label for="atracao_<?php echo $value; ?>">
                            <i class="bi <?php echo $atracao_icons[$value]; ?> me-2"></i><?php echo $label; ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="form-floating">
                        <input type="text" class="form-control form-control-modern" id="cidade" name="cidade" 
                               value="<?php echo htmlspecialchars($user['cidade'] ?? ''); ?>" required>
                        <label>Cidade</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-floating">
                        <select class="form-select form-control-modern" id="estado" name="estado" required>
                            <option value="">UF</option>
                            <?php
                            $estados = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
                            foreach ($estados as $uf):
                                $selected = ($user['estado'] ?? '') == $uf ? 'selected' : '';
                            ?>
                                <option value="<?php echo $uf; ?>" <?php echo $selected; ?>><?php echo $uf; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label>UF</label>
                    </div>
                </div>
            </div>

            <div class="form-floating">
                <textarea class="form-control form-control-modern" id="bio" name="bio" style="height: 120px;"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                <label>Bio / Sobre mim</label>
            </div>

            <div class="filter-title mt-4 mb-3">
                <i class="bi bi-music-note-beamed me-2" style="color: var(--rosa);"></i>
                <strong>Vibe musical preferida</strong>
            </div>
            
            <div class="vibe-selector">
                <?php foreach ($vibes_map as $value => $label): ?>
                    <?php $checked = (!empty($user['vibe_preferida']) && $user['vibe_preferida'] == $value) ? 'checked' : ''; ?>
                    <div class="vibe-option">
                        <input type="radio" name="vibe_preferida" value="<?php echo $value; ?>" 
                               id="vibe_<?php echo $value; ?>" <?php echo $checked; ?>>
                        <label for="vibe_<?php echo $value; ?>"><?php echo $label; ?></label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex gap-3 justify-content-between mt-4 flex-wrap">
                <a href="explorar.php" class="btn-cancel">Cancelar</a>
                <div class="d-flex gap-3">
                    <button type="button" class="btn-outline-danger" data-bs-toggle="modal" data-bs-target="#excluirModal">Excluir conta</button>
                    <button type="submit" class="btn-save">Salvar alterações</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal de exclusão -->
<div class="modal fade" id="excluirModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-danger">Excluir conta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <p>Tem certeza? Esta ação é irreversível.</p>
                <form action="perfil.php" method="POST">
                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" name="senha_exclusao" required>
                        <label>Confirme sua senha</label>
                    </div>
                    <button type="submit" name="excluir_conta" class="btn btn-danger-gradient w-100">Excluir permanentemente</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal de fotos -->
<div class="modal fade" id="fotoModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Visualizar foto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img src="" id="modalFoto" class="img-fluid rounded" style="max-height: 70vh;">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-danger" id="excluirFotoBtn">Excluir</button>
                <button type="button" class="btn btn-gradient" id="definirPrincipalBtn">Definir como principal</button>
            </div>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="notificationToast" class="toast align-items-center text-bg-dark border-0">
        <div class="d-flex">
            <div class="toast-body" id="toastMessage"></div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const MAX_FOTOS = <?php echo MAX_FOTOS; ?>;
let fotosAtuais = <?php echo json_encode($fotos); ?>;

function renderizarFotos() {
    const grid = document.getElementById('fotosGrid');
    const uploadArea = document.getElementById('uploadArea');
    
    if (fotosAtuais.length === 0) {
        grid.innerHTML = '<p class="text-secondary text-center">Nenhuma foto adicionada ainda.</p>';
    } else {
        let html = '';
        fotosAtuais.sort((a, b) => a.ordem - b.ordem).forEach((foto, index) => {
            const isPrincipal = foto.path === '<?php echo $_SESSION['user_foto'] ?? ''; ?>';
            html += `
                <div class="foto-item" data-id="${foto.id}" data-url="${foto.url}" onclick="abrirModal(${foto.id})">
                    <img src="${foto.url}" alt="Foto ${index + 1}">
                    ${isPrincipal ? '<div class="foto-badge principal"><i class="bi bi-star-fill"></i></div>' : ''}
                    <div class="foto-overlay"><span class="foto-ordem">#${index + 1}</span></div>
                </div>
            `;
        });
        grid.innerHTML = html;
    }
    uploadArea.style.display = fotosAtuais.length >= MAX_FOTOS ? 'none' : 'block';
}

document.getElementById('uploadArea').addEventListener('click', () => document.getElementById('fotoInput').click());

document.getElementById('fotoInput').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        const formData = new FormData();
        formData.append('acao', 'upload');
        formData.append('foto', this.files[0]);
        
        document.getElementById('fotosLoading').style.display = 'block';
        
        fetch('functions_php/gerenciar_fotos.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            document.getElementById('fotosLoading').style.display = 'none';
            if (data.success) {
                fotosAtuais.push(data.foto);
                renderizarFotos();
                showNotification(data.message);
            }
        });
    }
});

let fotoSelecionadaId = null;
function abrirModal(fotoId) {
    fotoSelecionadaId = fotoId;
    const foto = fotosAtuais.find(f => f.id == fotoId);
    if (foto) {
        document.getElementById('modalFoto').src = foto.url;
        new bootstrap.Modal(document.getElementById('fotoModal')).show();
    }
}

document.getElementById('excluirFotoBtn').addEventListener('click', function() {
    if (!fotoSelecionadaId) return;
    const formData = new FormData();
    formData.append('acao', 'excluir');
    formData.append('foto_id', fotoSelecionadaId);
    
    fetch('functions_php/gerenciar_fotos.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('fotoModal')).hide();
            fotosAtuais = fotosAtuais.filter(f => f.id != fotoSelecionadaId);
            renderizarFotos();
            showNotification(data.message);
        }
    });
});

document.getElementById('definirPrincipalBtn').addEventListener('click', function() {
    if (!fotoSelecionadaId) return;
    const formData = new FormData();
    formData.append('acao', 'definir_principal');
    formData.append('foto_id', fotoSelecionadaId);
    
    fetch('functions_php/gerenciar_fotos.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('fotoModal')).hide();
            location.reload();
        }
    });
});

document.getElementById('photoUploadArea').addEventListener('click', () => document.getElementById('fotoPrincipalInput').click());

document.getElementById('fotoPrincipalInput').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            if (document.getElementById('photoPreview')) {
                document.getElementById('photoPreview').src = e.target.result;
            }
            document.getElementById('profileAvatar').src = e.target.result;
        }
        reader.readAsDataURL(this.files[0]);
    }
});

function showNotification(message) {
    document.getElementById('toastMessage').innerHTML = message;
    new bootstrap.Toast(document.getElementById('notificationToast')).show();
}

renderizarFotos();
</script>
</body>
</html>