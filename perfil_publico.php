<?php
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php?error=need_login');
    exit();
}

require_once './functions_php/config/config.php';
require_once './functions_php/chat/chat_funcoes.php';

$usuario_logado = $_SESSION['user_id'];
$perfil_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verificar se o ID é válido
if ($perfil_id <= 0) {
    header('Location: explorar.php');
    exit();
}

// Não permitir ver o próprio perfil aqui (redirecionar para perfil.php)
if ($perfil_id == $usuario_logado) {
    header('Location: perfil.php');
    exit();
}

// Buscar dados do perfil público
$sql = "SELECT id, nome_completo, email, data_nasc, genero, atracao, cidade, estado, foto_perfil, bio, vibe_preferida,
        TIMESTAMPDIFF(YEAR, data_nasc, CURDATE()) as idade
        FROM usuarios WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $perfil_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$perfil = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Se não encontrar o perfil, redirecionar
if (!$perfil) {
    header('Location: explorar.php');
    exit();
}

// Verificar se o usuário logado já curtiu este perfil
$check_like_sql = "SELECT id FROM likes WHERE usuario_id = ? AND perfil_id = ?";
$check_like_stmt = mysqli_prepare($conn, $check_like_sql);
mysqli_stmt_bind_param($check_like_stmt, "ii", $usuario_logado, $perfil_id);
mysqli_stmt_execute($check_like_stmt);
mysqli_stmt_store_result($check_like_stmt);
$ja_curtiu = mysqli_stmt_num_rows($check_like_stmt) > 0;
mysqli_stmt_close($check_like_stmt);

// Buscar fotos do usuário
$fotos_sql = "SELECT id, foto_path, ordem FROM fotos_usuario WHERE usuario_id = ? ORDER BY ordem ASC";
$fotos_stmt = mysqli_prepare($conn, $fotos_sql);
mysqli_stmt_bind_param($fotos_stmt, "i", $perfil_id);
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

// Se não tiver fotos, usar a foto de perfil como padrão
if (empty($fotos) && !empty($perfil['foto_perfil'])) {
    $fotos[] = [
        'id' => 0,
        'path' => $perfil['foto_perfil'],
        'url' => '/MatchLogo/uploads/perfil/' . $perfil['foto_perfil'],
        'ordem' => 0
    ];
}

// Verificar se já existe conversa entre os dois
$conversa_id = null;
$check_conv_sql = "SELECT id FROM conversas 
                   WHERE (usuario1_id = ? AND usuario2_id = ?) 
                      OR (usuario1_id = ? AND usuario2_id = ?)";
$check_conv_stmt = mysqli_prepare($conn, $check_conv_sql);
mysqli_stmt_bind_param($check_conv_stmt, "iiii", $usuario_logado, $perfil_id, $perfil_id, $usuario_logado);
mysqli_stmt_execute($check_conv_stmt);
$check_conv_result = mysqli_stmt_get_result($check_conv_stmt);
if ($row = mysqli_fetch_assoc($check_conv_result)) {
    $conversa_id = $row['id'];
}
mysqli_stmt_close($check_conv_stmt);

// ============================================
// BUSCAR NOTIFICAÇÕES NÃO LIDAS
// ============================================
$nao_lidas = 0;
$notif_count_sql = "SELECT COUNT(*) as total FROM notificacoes WHERE usuario_id = ? AND lida = 0";
$notif_stmt = mysqli_prepare($conn, $notif_count_sql);
if ($notif_stmt) {
    mysqli_stmt_bind_param($notif_stmt, "i", $usuario_logado);
    mysqli_stmt_execute($notif_stmt);
    $notif_result = mysqli_stmt_get_result($notif_stmt);
    $notif_row = mysqli_fetch_assoc($notif_result);
    $nao_lidas = $notif_row['total'];
    mysqli_stmt_close($notif_stmt);
}

mysqli_close($conn);

// Arrays para mapeamento
$generos = [
    'F' => 'Feminino',
    'M' => 'Masculino',
    'NB' => 'Não binário',
    'O' => 'Outro'
];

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

$vibes = [
    'rock' => 'Rock',
    'pop' => 'Pop',
    'eletronica' => 'Eletrônica',
    'hiphop' => 'Hip Hop',
    'samba' => 'Samba',
    'indie' => 'Indie'
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo explode(' ', $perfil['nome_completo'])[0]; ?> · MatchLogo</title>
    <!-- Bootstrap 5 + Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- CSS principal -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --roxo: #7B2CBF;
            --rosa: #F72585;
            --gradient-primary: linear-gradient(135deg, #7B2CBF, #F72585);
        }

        body {
            padding-top: 76px;
            background: #f8f9fa;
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
            margin: 20px auto 40px;
            padding: 0 20px;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--cinza-escuro);
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 60px;
            background: white;
            margin-bottom: 20px;
            transition: all 0.2s;
            border: 1px solid #e9ecef;
        }

        .back-button:hover {
            background: #f8f9fa;
            color: var(--roxo);
            transform: translateX(-3px);
        }

        /* Grid estilo Instagram/Tinder */
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 30px;
            background: white;
            border-radius: 40px;
            overflow: hidden;
            box-shadow: 0 20px 40px -15px rgba(123,44,191,0.2);
            margin-bottom: 30px;
        }

        /* Coluna da esquerda - Fotos */
        .photos-column {
            background: #000;
            position: relative;
            min-height: 500px;
        }

        .main-photo {
            width: 100%;
            height: 600px;
            object-fit: cover;
            cursor: pointer;
            transition: opacity 0.3s;
        }

        .main-photo:hover {
            opacity: 0.95;
        }

        .photo-counter {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(0,0,0,0.6);
            color: white;
            padding: 8px 15px;
            border-radius: 60px;
            font-size: 0.9rem;
            backdrop-filter: blur(5px);
            z-index: 10;
        }

        .photo-counter i {
            color: var(--rosa);
            margin-right: 5px;
        }

        .photo-thumbnails {
            position: absolute;
            bottom: 20px;
            left: 0;
            right: 0;
            display: flex;
            justify-content: center;
            gap: 10px;
            padding: 10px;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            overflow-x: auto;
        }

        .thumbnail {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            object-fit: cover;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.2s;
            opacity: 0.7;
            flex-shrink: 0;
        }

        .thumbnail:hover {
            opacity: 1;
            transform: translateY(-3px);
        }

        .thumbnail.active {
            border-color: var(--rosa);
            opacity: 1;
            transform: scale(1.05);
        }

        /* Coluna da direita - Informações */
        .info-column {
            padding: 40px;
            overflow-y: auto;
            max-height: 600px;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f0f0f0;
        }

        .profile-avatar-large {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid transparent;
            background: var(--gradient-primary);
            padding: 3px;
        }

        .profile-name-section {
            flex: 1;
        }

        .profile-name-large {
            font-size: 2.2rem;
            font-weight: 800;
            margin: 0;
            line-height: 1.2;
        }

        .profile-age {
            font-size: 1.2rem;
            color: #6c757d;
            margin-left: 10px;
        }

        .profile-location {
            color: #6c757d;
            margin-top: 5px;
        }

        .profile-location i {
            color: var(--rosa);
            margin-right: 5px;
        }

        /* Action buttons */
        .action-buttons-large {
            display: flex;
            gap: 15px;
            margin: 30px 0;
        }

        .btn-like-large, .btn-match-large, .btn-message-large {
            flex: 1;
            padding: 15px 20px;
            border-radius: 60px;
            border: none;
            font-weight: 600;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-like-large {
            background: white;
            color: #dc3545;
            border: 2px solid #dc3545;
        }

        .btn-like-large:hover {
            background: #dc3545;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(220,53,69,0.3);
        }

        .btn-like-large.curtido {
            background: #dc3545;
            color: white;
            border-color: #dc3545;
        }

        .btn-match-large {
            background: var(--gradient-primary);
            color: white;
            border: none;
        }

        .btn-match-large:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(247,37,133,0.3);
        }

        .btn-message-large {
            background: var(--roxo);
            color: white;
            border: none;
        }

        .btn-message-large:hover {
            background: #8e3ad6;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(123,44,191,0.3);
        }

        .info-section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: var(--rosa);
        }

        .bio-text {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 30px;
            line-height: 1.6;
            color: var(--cinza-escuro);
        }

        .info-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }

        .info-tag {
            background: #f1f3f5;
            color: var(--cinza-escuro);
            padding: 10px 20px;
            border-radius: 60px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-tag i {
            color: var(--roxo);
        }

        .info-tag.highlight {
            background: linear-gradient(135deg, #7B2CBF20, #F7258520);
            color: var(--roxo);
            font-weight: 500;
        }

        .info-tag.highlight i {
            color: var(--rosa);
        }

        .interests-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }

        .interest-item {
            background: white;
            border: 1px solid #e9ecef;
            padding: 10px 20px;
            border-radius: 60px;
            font-size: 0.95rem;
            transition: all 0.2s;
        }

        .interest-item:hover {
            border-color: var(--roxo);
            transform: translateY(-2px);
        }

        .interest-item i {
            color: var(--rosa);
            margin-right: 8px;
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

        @media (max-width: 992px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
            
            .photos-column {
                max-height: 500px;
            }
            
            .main-photo {
                height: 500px;
            }
            
            .info-column {
                max-height: none;
                padding: 30px;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .action-buttons-large {
                flex-direction: column;
            }
            
            .profile-name-large {
                font-size: 1.8rem;
            }
            
            .info-column {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<!-- ==================== NAVBAR ==================== -->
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
                <li class="nav-item"><a class="nav-link" href="perfil.php">Meu Perfil</a></li>
                <li class="nav-item"><a class="nav-link" href="chat.php">Chat</a></li>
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
                        <?php if (!empty($_SESSION['user_foto'])): ?>
                        <img src="uploads/perfil/<?php echo $_SESSION['user_foto']; ?>" alt="Avatar" class="user-avatar">
                        <?php else: ?>
                        <div class="user-avatar" style="background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; color: white;">
                            <i class="bi bi-person"></i>
                        </div>
                        <?php endif; ?>
                        <span class="text-dark fw-500"><?php echo explode(' ', $_SESSION['user_nome'])[0]; ?></span>
                    </a>
                    <a href="./functions_php/logout.php" class="btn btn-gradient btn-sm">
                        <i class="bi bi-box-arrow-right"></i> Sair
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- ==================== CONTEÚDO PRINCIPAL ==================== -->
<div class="profile-container">
    
    <!-- Botão voltar -->
    <a href="javascript:history.back()" class="back-button">
        <i class="bi bi-arrow-left"></i>
        Voltar
    </a>
    
    <!-- Grid principal -->
    <div class="profile-grid">
        
        <!-- Coluna da esquerda - Fotos -->
        <div class="photos-column">
            <!-- Foto principal -->
            <img src="<?php echo !empty($fotos) ? $fotos[0]['url'] : 'assets/images/default-avatar.jpg'; ?>" 
                 alt="<?php echo $perfil['nome_completo']; ?>" 
                 class="main-photo" id="mainPhoto"
                 onclick="abrirModal(0)">
            
            <!-- Contador de fotos -->
            <div class="photo-counter">
                <i class="bi bi-camera"></i>
                <span id="fotoAtual">1</span>/<span id="totalFotos"><?php echo count($fotos); ?></span>
            </div>
            
            <!-- Miniaturas -->
            <?php if (count($fotos) > 0): ?>
            <div class="photo-thumbnails" id="thumbnails">
                <?php foreach ($fotos as $index => $foto): ?>
                <img src="<?php echo $foto['url']; ?>" 
                     class="thumbnail <?php echo $index == 0 ? 'active' : ''; ?>" 
                     onclick="changePhoto('<?php echo $foto['url']; ?>', <?php echo $index + 1; ?>)">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Coluna da direita - Informações -->
        <div class="info-column">
            
            <!-- Cabeçalho do perfil -->
            <div class="profile-header">
                <?php if (!empty($perfil['foto_perfil'])): ?>
                    <img src="uploads/perfil/<?php echo $perfil['foto_perfil']; ?>" 
                         class="profile-avatar-large">
                <?php else: ?>
                    <img src="assets/images/default-avatar.jpg" class="profile-avatar-large">
                <?php endif; ?>
                
                <div class="profile-name-section">
                    <h1 class="profile-name-large">
                        <?php echo explode(' ', $perfil['nome_completo'])[0]; ?>
                        <span class="profile-age"><?php echo $perfil['idade']; ?></span>
                    </h1>
                    <p class="profile-location">
                        <i class="bi bi-geo-alt-fill"></i>
                        <?php echo $perfil['cidade'] ?: 'Cidade não informada'; ?>, 
                        <?php echo $perfil['estado'] ?: 'UF'; ?>
                    </p>
                </div>
            </div>
            
            <!-- Botões de ação -->
            <div class="action-buttons-large">
                <button class="btn-like-large <?php echo $ja_curtiu ? 'curtido' : ''; ?>" 
                        onclick="curtirPerfil(<?php echo $perfil['id']; ?>, this)"
                        id="likeButton">
                    <i class="bi <?php echo $ja_curtiu ? 'bi-suit-heart-fill' : 'bi-suit-heart'; ?>"></i>
                    <?php echo $ja_curtiu ? 'Curtido' : 'Curtir'; ?>
                </button>
                <button class="btn-match-large" onclick="darMatch(<?php echo $perfil['id']; ?>)">
                    <i class="bi bi-lightning-charge-fill"></i>
                    Match
                </button>
                
                <!-- ===== BOTÃO MENSAGEM CORRIGIDO ===== -->
                <a href="chat.php?user=<?php echo $perfil['id']; ?>" class="btn-message-large">
                    <i class="bi bi-chat-dots-fill"></i>
                    Mensagem
                </a>
            </div>
            
            <!-- Seção: Sobre -->
            <div class="info-section">
                <h3 class="section-title">
                    <i class="bi bi-person-badge"></i>
                    Sobre
                </h3>
                <div class="bio-text">
                    <?php echo $perfil['bio'] ? nl2br(htmlspecialchars($perfil['bio'])) : 'Esta pessoa ainda não escreveu uma bio.'; ?>
                </div>
            </div>
            
            <!-- Seção: Informações básicas -->
            <div class="info-section">
                <h3 class="section-title">
                    <i class="bi bi-info-circle"></i>
                    Informações
                </h3>
                <div class="info-tags">
                    <div class="info-tag highlight">
                        <i class="bi bi-gender-ambiguous"></i>
                        <?php echo $generos[$perfil['genero']] ?? 'Não informado'; ?>
                    </div>
                    
                    <?php if (!empty($perfil['atracao'])): ?>
                    <div class="info-tag highlight">
                        <i class="bi <?php echo $atracao_icons[$perfil['atracao']] ?? 'bi-heart'; ?>"></i>
                        Busca: <?php echo $atracoes[$perfil['atracao']] ?? 'Todos'; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="info-tag">
                        <i class="bi bi-cake"></i>
                        <?php echo date('d/m/Y', strtotime($perfil['data_nasc'])); ?>
                    </div>
                    
                    <div class="info-tag">
                        <i class="bi bi-envelope"></i>
                        <?php echo $perfil['email']; ?>
                    </div>
                </div>
            </div>
            
            <!-- Seção: Vibe musical -->
            <?php if (!empty($perfil['vibe_preferida'])): ?>
            <div class="info-section">
                <h3 class="section-title">
                    <i class="bi bi-music-note-beamed"></i>
                    Vibe musical
                </h3>
                <div class="interests-grid">
                    <div class="interest-item">
                        <i class="bi bi-music-note"></i>
                        <?php echo $vibes[$perfil['vibe_preferida']] ?? $perfil['vibe_preferida']; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Seção: Interesses (mock) -->
            <div class="info-section">
                <h3 class="section-title">
                    <i class="bi bi-star"></i>
                    Interesses
                </h3>
                <div class="interests-grid">
                    <div class="interest-item"><i class="bi bi-cup-hot"></i> Café</div>
                    <div class="interest-item"><i class="bi bi-bicycle"></i> Ciclismo</div>
                    <div class="interest-item"><i class="bi bi-film"></i> Cinema</div>
                    <div class="interest-item"><i class="bi bi-book"></i> Leitura</div>
                    <div class="interest-item"><i class="bi bi-palette"></i> Arte</div>
                    <div class="interest-item"><i class="bi bi-egg-fried"></i> Gastronomia</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para visualizar foto -->
<div class="modal fade" id="fotoModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Foto de <?php echo explode(' ', $perfil['nome_completo'])[0]; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img src="" id="modalFoto" class="img-fluid rounded" style="max-height: 70vh;">
            </div>
            <div class="modal-footer">
                <span class="text-secondary" id="modalContador">1/<?php echo count($fotos); ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Toast de notificação -->
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="notificationToast" class="toast align-items-center text-bg-dark border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body" id="toastMessage"></div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Dados das fotos
const fotos = <?php echo json_encode($fotos); ?>;
let fotoAtualIndex = 0;

// Trocar foto principal
function changePhoto(src, numero) {
    document.getElementById('mainPhoto').src = src;
    document.getElementById('fotoAtual').textContent = numero;
    fotoAtualIndex = numero - 1;
    
    document.querySelectorAll('.thumbnail').forEach((thumb, index) => {
        thumb.classList.remove('active');
        if (index + 1 === numero) {
            thumb.classList.add('active');
        }
    });
}

// Abrir modal com a foto
function abrirModal(index) {
    if (fotos.length === 0) return;
    
    fotoAtualIndex = index;
    document.getElementById('modalFoto').src = fotos[index].url;
    document.getElementById('modalContador').textContent = (index + 1) + '/' + fotos.length;
    
    new bootstrap.Modal(document.getElementById('fotoModal')).show();
}

// Navegação no modal com setas
document.getElementById('fotoModal').addEventListener('keydown', function(e) {
    if (e.key === 'ArrowLeft') {
        fotoAtualIndex = (fotoAtualIndex - 1 + fotos.length) % fotos.length;
        document.getElementById('modalFoto').src = fotos[fotoAtualIndex].url;
        document.getElementById('modalContador').textContent = (fotoAtualIndex + 1) + '/' + fotos.length;
    } else if (e.key === 'ArrowRight') {
        fotoAtualIndex = (fotoAtualIndex + 1) % fotos.length;
        document.getElementById('modalFoto').src = fotos[fotoAtualIndex].url;
        document.getElementById('modalContador').textContent = (fotoAtualIndex + 1) + '/' + fotos.length;
    }
});

// Curtir perfil
function curtirPerfil(perfilId, btn) {
    btn.style.transform = 'scale(1.1)';
    setTimeout(() => btn.style.transform = 'scale(1)', 150);
    
    fetch('functions_php/curtir_perfil.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'perfil_id=' + perfilId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (data.action === 'adicionado') {
                btn.innerHTML = '<i class="bi bi-suit-heart-fill"></i> Curtido';
                btn.classList.add('curtido');
                showNotification('👍 Você curtiu este perfil!');
            } else {
                btn.innerHTML = '<i class="bi bi-suit-heart"></i> Curtir';
                btn.classList.remove('curtido');
                showNotification('Like removido');
            }
        } else {
            showNotification(data.message || 'Erro ao curtir');
        }
    })
    .catch(error => showNotification('Erro de conexão'));
}

// Match
function darMatch(perfilId) {
    const btn = event.currentTarget;
    btn.style.transform = 'scale(1.1)';
    setTimeout(() => btn.style.transform = 'scale(1)', 150);
    showNotification('⚡ Match enviado! (Em breve)');
}

// Notificação
function showNotification(message) {
    const toast = document.getElementById('notificationToast');
    document.getElementById('toastMessage').innerHTML = message;
    new bootstrap.Toast(toast).show();
}
</script>
</body>
</html>