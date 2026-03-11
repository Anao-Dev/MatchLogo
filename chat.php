<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'chat.php';
    header('Location: login.php?error=need_login');
    exit();
}

require_once './functions_php/config/config.php';
require_once './functions_php/chat/chat_funcoes.php';

$usuario_id = $_SESSION['user_id'];
$conversa_id_abrir = isset($_GET['conversa']) ? (int)$_GET['conversa'] : 0;
$usuario_id_abrir = isset($_GET['user']) ? (int)$_GET['user'] : 0;

// Buscar dados do usuário logado
$sql = "SELECT nome_completo, foto_perfil FROM usuarios WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Buscar notificações não lidas
$nao_lidas = 0;
$notif_count_sql = "SELECT COUNT(*) as total FROM notificacoes WHERE usuario_id = ? AND lida = 0";
$notif_stmt = mysqli_prepare($conn, $notif_count_sql);
if ($notif_stmt) {
    mysqli_stmt_bind_param($notif_stmt, "i", $usuario_id);
    mysqli_stmt_execute($notif_stmt);
    $notif_result = mysqli_stmt_get_result($notif_stmt);
    $notif_row = mysqli_fetch_assoc($notif_result);
    $nao_lidas = $notif_row['total'];
    mysqli_stmt_close($notif_stmt);
}

// Se tiver user na URL, criar ou obter conversa
if ($usuario_id_abrir > 0 && $usuario_id_abrir != $usuario_id) {
    $conversa_id_abrir = criarOuObterConversa($conn, $usuario_id, $usuario_id_abrir);
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>MatchLogo · Chat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --roxo: #7B2CBF;
            --rosa: #F72585;
            --gradient-primary: linear-gradient(135deg, #7B2CBF, #F72585);
            --gradient-hover: linear-gradient(135deg, #8e3ad6, #ff3a9b);
            --chat-bg: #f0f2f5;
            --message-sent: linear-gradient(135deg, #7B2CBF, #F72585);
            --message-received: white;
            --shadow-sm: 0 2px 5px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 5px 15px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 25px rgba(123, 44, 191, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            padding-top: 0;
            background: var(--chat-bg);
            height: 100vh;
            overflow: hidden;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        .navbar-modern {
            position: relative;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(123, 44, 191, 0.1);
            border-bottom: 1px solid rgba(123, 44, 191, 0.1);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.8rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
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

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
        }

        .chat-wrapper {
            height: calc(100vh - 76px);
            display: flex;
            background: white;
            border-radius: 30px 30px 0 0;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            margin: 0 20px 20px 20px;
        }

        .conversas-sidebar {
            width: 380px;
            background: white;
            border-right: 1px solid rgba(123, 44, 191, 0.1);
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease;
        }

        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(123, 44, 191, 0.1);
            background: linear-gradient(135deg, rgba(123, 44, 191, 0.02), rgba(247, 37, 133, 0.02));
        }

        .sidebar-header h4 {
            margin: 0;
            color: var(--roxo);
            font-weight: 700;
            font-size: 1.5rem;
        }

        .btn-back-mobile {
            display: none;
            background: transparent;
            border: none;
            color: var(--roxo);
            font-size: 1.5rem;
        }

        .search-conversas {
            padding: 20px;
            border-bottom: 1px solid rgba(123, 44, 191, 0.1);
        }

        .search-conversas input {
            width: 100%;
            padding: 12px 20px;
            border-radius: 40px;
            border: 2px solid transparent;
            background: #f8f9fa;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .search-conversas input:focus {
            outline: none;
            border-color: var(--roxo);
            background: white;
            box-shadow: var(--shadow-md);
        }

        .conversas-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }

        .conversa-item {
            display: flex;
            align-items: center;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s;
            border-radius: 20px;
            margin-bottom: 5px;
            border: 1px solid transparent;
        }

        .conversa-item:hover {
            background: linear-gradient(135deg, rgba(123, 44, 191, 0.05), rgba(247, 37, 133, 0.05));
            transform: translateX(5px);
            border-color: rgba(123, 44, 191, 0.1);
        }

        .conversa-item.active {
            background: linear-gradient(135deg, rgba(123, 44, 191, 0.1), rgba(247, 37, 133, 0.1));
            border-left: 4px solid var(--rosa);
            box-shadow: var(--shadow-sm);
        }

        .conversa-avatar {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            margin-right: 15px;
            object-fit: cover;
            border: 3px solid transparent;
            background: var(--gradient-primary);
            padding: 3px;
            box-shadow: var(--shadow-sm);
        }

        .conversa-info {
            flex: 1;
            min-width: 0;
        }

        .conversa-nome {
            font-weight: 600;
            margin-bottom: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: var(--cinza-escuro);
        }

        .conversa-ultima-msg {
            font-size: 0.85rem;
            color: #6c757d;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .conversa-tempo {
            font-size: 0.7rem;
            color: #adb5bd;
            background: #f8f9fa;
            padding: 3px 8px;
            border-radius: 40px;
        }

        .badge-nao-lidas {
            background: var(--rosa);
            color: white;
            border-radius: 50%;
            min-width: 22px;
            height: 22px;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 6px;
            margin-left: 5px;
            box-shadow: 0 2px 5px rgba(247, 37, 133, 0.3);
        }

        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #f8fafc;
            position: relative;
        }

        .chat-header {
            padding: 15px 25px;
            background: white;
            border-bottom: 1px solid rgba(123, 44, 191, 0.1);
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: var(--shadow-sm);
        }

        .btn-voltar-mobile {
            display: none;
            background: transparent;
            border: none;
            color: var(--roxo);
            font-size: 1.5rem;
            padding: 0;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            transition: all 0.2s;
        }

        .btn-voltar-mobile:hover {
            background: rgba(123, 44, 191, 0.1);
        }

        .chat-header-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid transparent;
            background: var(--gradient-primary);
            padding: 3px;
        }

        .chat-header-info {
            flex: 1;
        }

        .chat-header-info h5 {
            margin: 0;
            font-weight: 700;
            color: var(--cinza-escuro);
            font-size: 1.2rem;
        }

        .chat-header-info p {
            margin: 5px 0 0;
            font-size: 0.85rem;
            color: #6c757d;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .online-dot {
            width: 8px;
            height: 8px;
            background: #2ecc71;
            border-radius: 50%;
            display: inline-block;
            animation: blink 2s infinite;
        }

        @keyframes blink {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.5;
            }
        }

        .mensagens-container {
            flex: 1;
            overflow-y: auto;
            padding: 25px;
            background: linear-gradient(135deg, #f8fafc, #f0f2f5);
            background-attachment: fixed;
        }

        .mensagem-wrapper {
            display: flex;
            margin-bottom: 20px;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .mensagem-wrapper.sent {
            justify-content: flex-end;
        }

        .mensagem-bubble {
            max-width: 60%;
            padding: 12px 18px;
            border-radius: 25px;
            position: relative;
            word-wrap: break-word;
            box-shadow: var(--shadow-md);
            transition: transform 0.2s;
        }

        .mensagem-bubble:hover {
            transform: scale(1.02);
        }

        .mensagem-wrapper.sent .mensagem-bubble {
            background: var(--message-sent);
            color: white;
            border-bottom-right-radius: 5px;
        }

        .mensagem-wrapper.received .mensagem-bubble {
            background: var(--message-received);
            color: var(--cinza-escuro);
            border-bottom-left-radius: 5px;
            border: 1px solid rgba(123, 44, 191, 0.1);
        }

        .mensagem-foto {
            max-width: 200px;
            max-height: 200px;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s;
            border: 3px solid transparent;
        }

        .mensagem-foto:hover {
            transform: scale(1.05);
            border-color: var(--rosa);
            box-shadow: var(--shadow-lg);
        }

        .mensagem-hora {
            font-size: 0.7rem;
            margin-top: 5px;
            text-align: right;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 5px;
        }

        .mensagem-wrapper.sent .mensagem-hora {
            color: rgba(255, 255, 255, 0.8);
        }

        .mensagem-wrapper.received .mensagem-hora {
            color: #adb5bd;
        }

        .mensagem-status {
            color: #4fc3f7;
        }

        .data-separator {
            text-align: center;
            margin: 20px 0;
        }

        .data-separator span {
            background: rgba(123, 44, 191, 0.1);
            color: var(--roxo);
            padding: 8px 20px;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 600;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(123, 44, 191, 0.2);
            box-shadow: var(--shadow-sm);
        }

        .chat-input-area {
            padding: 20px 25px;
            background: white;
            border-top: 1px solid rgba(123, 44, 191, 0.1);
            display: flex;
            gap: 10px;
            align-items: center;
            box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.02);
        }

        .chat-input-area input {
            flex: 1;
            padding: 15px 20px;
            border-radius: 40px;
            border: 2px solid transparent;
            background: #f8f9fa;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .chat-input-area input:focus {
            outline: none;
            border-color: var(--roxo);
            background: white;
            box-shadow: var(--shadow-md);
        }

        .btn-enviar,
        .btn-foto {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: none;
            background: var(--gradient-primary);
            color: white;
            font-size: 1.3rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-sm);
        }

        .btn-foto {
            background: var(--roxo);
        }

        .btn-enviar:hover,
        .btn-foto:hover {
            transform: scale(1.1) rotate(5deg);
            box-shadow: var(--shadow-lg);
        }

        .btn-enviar:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .empty-chat {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: #6c757d;
            background: linear-gradient(135deg, #f8fafc, #f0f2f5);
        }

        .empty-chat i {
            font-size: 5rem;
            color: #dee2e6;
            margin-bottom: 20px;
            animation: float 3s infinite;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-10px);
            }
        }

        .empty-chat h5 {
            color: var(--roxo);
            font-weight: 700;
            margin-bottom: 10px;
        }

        .modal-content {
            border-radius: 30px;
            overflow: hidden;
            border: none;
            box-shadow: var(--shadow-lg);
        }

        .modal-header {
            background: var(--gradient-primary);
            color: white;
            border: none;
            padding: 20px;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .modal-body {
            padding: 0;
            background: #000;
            text-align: center;
        }

        .modal-body img {
            max-width: 100%;
            max-height: 70vh;
            object-fit: contain;
        }

        .modal-footer {
            border: none;
            padding: 15px 20px;
            background: #f8f9fa;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--roxo);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--rosa);
        }

        @media (max-width: 768px) {
            .chat-wrapper {
                margin: 0;
                border-radius: 0;
                height: calc(100vh - 70px);
            }

            .conversas-sidebar {
                width: 100%;
                position: absolute;
                left: 0;
                top: 0;
                bottom: 0;
                z-index: 100;
                background: white;
                transform: translateX(0);
            }

            .conversas-sidebar.hide {
                transform: translateX(-100%);
            }

            .chat-area {
                width: 100%;
                position: absolute;
                left: 0;
                top: 0;
                bottom: 0;
                z-index: 200;
                background: white;
                transform: translateX(100%);
                transition: transform 0.3s ease;
            }

            .chat-area.show {
                transform: translateX(0);
            }

            .btn-back-mobile {
                display: block;
            }

            .btn-voltar-mobile {
                display: block;
            }

            .mensagem-bubble {
                max-width: 80%;
            }

            .chat-input-area {
                padding: 15px;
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
                    <li class="nav-item">
                        <a class="nav-link" href="notificacoes.php">
                            <i class="bi bi-bell"></i>
                            <?php if ($nao_lidas > 0): ?>
                                <span class="badge-notificacao"><?php echo $nao_lidas; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="perfil.php">Perfil</a></li>
                    <li class="nav-item"><a class="nav-link active" href="chat.php">Chat</a></li>
                </ul>

                <div class="d-flex gap-2">
                    <div class="user-menu">
                        <a href="perfil.php" class="text-decoration-none d-flex align-items-center gap-2">
                            <?php if (!empty($user['foto_perfil'])): ?>
                                <img src="uploads/perfil/<?php echo $user['foto_perfil']; ?>" class="user-avatar">
                            <?php else: ?>
                                <div class="user-avatar" style="background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; color: white;">
                                    <i class="bi bi-person"></i>
                                </div>
                            <?php endif; ?>
                            <span class="text-dark fw-500"><?php echo explode(' ', $user['nome_completo'])[0]; ?></span>
                        </a>
                        <a href="./functions_php/logout.php" class="btn btn-gradient btn-sm">Sair</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Wrapper do Chat -->
    <div class="chat-wrapper">
        <!-- Sidebar de conversas -->
        <div class="conversas-sidebar" id="conversasSidebar">
            <div class="sidebar-header">
                <h4>Conversas</h4>
                <button class="btn-back-mobile" onclick="ocultarSidebar()" id="btnOcultarSidebar">
                    <i class="bi bi-arrow-left"></i>
                </button>
            </div>
            <div class="search-conversas">
                <input type="text" id="searchConversas" placeholder="Buscar conversa...">
            </div>
            <div class="conversas-list" id="conversasList">
                <div class="text-center py-4 text-secondary">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Carregando conversas...</p>
                </div>
            </div>
        </div>

        <!-- Área do chat -->
        <div class="chat-area" id="chatArea">
            <div class="empty-chat" id="emptyChat">
                <div>
                    <i class="bi bi-chat-dots"></i>
                    <h5>Selecione uma conversa</h5>
                    <p class="text-secondary">Escolha uma conversa para começar a trocar mensagens</p>
                </div>
            </div>

            <div class="chat-header" id="chatHeader" style="display: none;">
                <button class="btn-voltar-mobile" onclick="voltarParaConversas()">
                    <i class="bi bi-arrow-left"></i>
                </button>
                <img src="" alt="Avatar" class="chat-header-avatar" id="chatAvatar">
                <div class="chat-header-info">
                    <h5 id="chatNome"></h5>
                    <p id="chatStatus">
                        <span class="online-dot"></span>
                        Online
                    </p>
                </div>
            </div>

            <div class="mensagens-container" id="mensagensContainer" style="display: none;"></div>

            <div class="chat-input-area" id="chatInputArea" style="display: none;">
                <button class="btn-foto" onclick="enviarFoto()" id="btnFoto">
                    <i class="bi bi-camera-fill"></i>
                </button>
                <input type="text" id="mensagemInput" placeholder="Digite sua mensagem..." maxlength="1000">
                <button class="btn-enviar" onclick="enviarMensagem()" id="enviarBtn">
                    <i class="bi bi-send-fill"></i>
                </button>
                <input type="file" id="fotoInput" accept="image/jpeg,image/png,image/webp" style="display: none;">
            </div>
        </div>
    </div>

    <!-- Modal para visualizar foto -->
    <div class="modal fade" id="fotoModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Foto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <img src="" id="modalFoto" class="img-fluid">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast de notificação -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="notificationToast" class="toast align-items-center text-bg-dark border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="toastMessage">
                    <i class="bi bi-check-circle-fill me-2" style="color: #28a745;"></i> Mensagem enviada!
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ============================================
// VARIÁVEIS GLOBAIS
// ============================================
let conversaAtual = null;
let usuarioLogado = <?php echo $usuario_id; ?>;
let ultimoIdMensagem = 0;
let loadingMensagens = false;
let conversaIdAbrir = <?php echo $conversa_id_abrir ?: 0; ?>;
let usuarioIdAbrir = <?php echo $usuario_id_abrir ?: 0; ?>;

// CONTROLES DE ENVIO - Flag única para qualquer tipo de envio
let enviando = false;

// ============================================
// FUNÇÕES DE RESPONSIVIDADE
// ============================================
function mostrarChat() {
    if (window.innerWidth <= 768) {
        document.getElementById('conversasSidebar').classList.add('hide');
        document.getElementById('chatArea').classList.add('show');
    }
}

function voltarParaConversas() {
    if (window.innerWidth <= 768) {
        document.getElementById('conversasSidebar').classList.remove('hide');
        document.getElementById('chatArea').classList.remove('show');
    }
}

function ocultarSidebar() {
    if (window.innerWidth <= 768) {
        document.getElementById('conversasSidebar').classList.add('hide');
    }
}

// ============================================
// FUNÇÕES DE CONVERSAS
// ============================================
function carregarConversas() {
    fetch('functions_php/chat/listar_conversas.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderizarConversas(data.conversas);

                if (conversaIdAbrir > 0) {
                    setTimeout(() => {
                        const conversaItem = document.querySelector(`[data-conversa-id="${conversaIdAbrir}"]`);
                        if (conversaItem) conversaItem.click();
                    }, 500);
                } else if (usuarioIdAbrir > 0) {
                    setTimeout(() => {
                        const conversaItem = document.querySelector(`[data-user-id="${usuarioIdAbrir}"]`);
                        if (conversaItem) conversaItem.click();
                    }, 500);
                }
            }
        });
}

function renderizarConversas(conversas) {
    const list = document.getElementById('conversasList');

    if (conversas.length === 0) {
        list.innerHTML = `
            <div class="text-center py-5">
                <i class="bi bi-chat-square-text" style="font-size: 4rem; color: #dee2e6;"></i>
                <p class="text-secondary mt-3">Nenhuma conversa ainda</p>
                <p class="text-secondary small">Explore perfis e comece a conversar!</p>
                <a href="explorar.php" class="btn btn-gradient btn-sm mt-3">Explorar perfis</a>
            </div>
        `;
        return;
    }

    let html = '';
    conversas.forEach(conv => {
        const foto = conv.outro_usuario.foto || 'assets/images/default-avatar.jpg';
        const activeClass = conversaAtual && conversaAtual.id === conv.id ? 'active' : '';
        const badgeNaoLidas = conv.nao_lidas > 0 ? `<span class="badge-nao-lidas">${conv.nao_lidas}</span>` : '';

        html += `
            <div class="conversa-item ${activeClass}" 
                 data-conversa-id="${conv.id}" 
                 data-user-id="${conv.outro_usuario.id}"
                 onclick="abrirConversa(${conv.id}, ${conv.outro_usuario.id}, '${conv.outro_usuario.nome.replace(/'/g, "\\'")}', '${foto}')">
                <img src="${foto}" class="conversa-avatar">
                <div class="conversa-info">
                    <div class="conversa-nome">
                        <span>${conv.outro_usuario.nome}</span>
                        <span class="conversa-tempo">${conv.ultima_atualizacao}</span>
                    </div>
                    <div class="conversa-ultima-msg">
                        ${conv.ultima_mensagem}
                        ${badgeNaoLidas}
                    </div>
                </div>
            </div>
        `;
    });

    list.innerHTML = html;
}

function abrirConversa(conversaId, outroId, nome, foto) {
    conversaAtual = { id: conversaId, outroId, nome, foto };

    document.getElementById('emptyChat').style.display = 'none';
    document.getElementById('chatHeader').style.display = 'flex';
    document.getElementById('chatInputArea').style.display = 'flex';
    document.getElementById('mensagensContainer').style.display = 'block';

    document.getElementById('chatAvatar').src = foto;
    document.getElementById('chatNome').textContent = nome;

    mostrarChat();
    carregarMensagens(conversaId);
    marcarComoLidas(conversaId);

    document.querySelectorAll('.conversa-item').forEach(item => {
        item.classList.remove('active');
        if (item.dataset.conversaId == conversaId) {
            item.classList.add('active');
        }
    });
}

// ============================================
// FUNÇÕES DE MENSAGENS
// ============================================
function carregarMensagens(conversaId) {
    loadingMensagens = true;

    fetch(`functions_php/chat/buscar_mensagens.php?conversa_id=${conversaId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderizarMensagens(data.mensagens);
                if (data.mensagens.length > 0) {
                    ultimoIdMensagem = data.mensagens[data.mensagens.length - 1].id;
                }
                scrollParaUltimaMensagem();
            }
            loadingMensagens = false;
        });
}

function renderizarMensagens(mensagens) {
    const container = document.getElementById('mensagensContainer');
    let html = '';
    let ultimaData = '';

    mensagens.forEach(msg => {
        const isSent = msg.remetente_id === usuarioLogado;
        const classe = isSent ? 'sent' : 'received';

        if (msg.data !== ultimaData) {
            html += `<div class="data-separator"><span>${msg.data}</span></div>`;
            ultimaData = msg.data;
        }

        if (msg.tipo === 'foto') {
            html += `
                <div class="mensagem-wrapper ${classe}">
                    <div class="mensagem-bubble">
                        <img src="${msg.mensagem}" class="mensagem-foto" onclick="abrirFoto('${msg.mensagem}')">
                        <div class="mensagem-hora">
                            ${msg.hora}
                            ${isSent ? '<i class="bi bi-check2-all mensagem-status"></i>' : ''}
                        </div>
                    </div>
                </div>
            `;
        } else {
            html += `
                <div class="mensagem-wrapper ${classe}">
                    <div class="mensagem-bubble">
                        <div>${msg.mensagem}</div>
                        <div class="mensagem-hora">
                            ${msg.hora}
                            ${isSent ? '<i class="bi bi-check2-all mensagem-status"></i>' : ''}
                        </div>
                    </div>
                </div>
            `;
        }
    });

    container.innerHTML = html;
}

// ============================================
// FUNÇÃO PARA ENVIAR TEXTO (CORRIGIDA)
// ============================================
function enviarMensagem() {
    if (enviando) {
        console.log('Já existe um envio em andamento');
        return;
    }
    
    if (!conversaAtual) {
        showNotification('Selecione uma conversa primeiro', 'warning');
        return;
    }

    const input = document.getElementById('mensagemInput');
    const mensagem = input.value.trim();

    if (!mensagem) return;

    enviando = true;
    document.getElementById('enviarBtn').disabled = true;

    const formData = new FormData();
    formData.append('destinatario_id', conversaAtual.outroId);
    formData.append('mensagem', mensagem);

    // Guardar a mensagem para referência
    const mensagemEnviada = mensagem;

    fetch('functions_php/chat/enviar_mensagem.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                input.value = '';
                
                // ADICIONAR COM PEQUENO ATRASO PARA EVITAR DUPLICAÇÃO
                setTimeout(() => {
                    adicionarMensagemNaTela(mensagemEnviada, 'texto', 'sent');
                }, 100);
                
                atualizarBadgesConversas();
            }
            
            enviando = false;
            document.getElementById('enviarBtn').disabled = false;
        })
        .catch(error => {
            console.error('Erro:', error);
            showNotification('Erro de conexão', 'error');
            
            enviando = false;
            document.getElementById('enviarBtn').disabled = false;
        });
}

// ============================================
// FUNÇÃO PARA ENVIAR FOTO - VERSÃO ULTRA RADICAL
// ============================================

// Cache para evitar duplicação
const fotosEnviadasCache = new Set();

function enviarFoto() {
    // Verificação 1: Flag de envio
    if (enviando) {
        showNotification('Aguarde, enviando mensagem anterior...', 'warning');
        console.log('⛔ Bloqueado: envio em andamento');
        return;
    }
    
    // Verificação 2: Conversa ativa
    if (!conversaAtual) {
        showNotification('Selecione uma conversa primeiro', 'warning');
        return;
    }

    console.log('📷 Iniciando processo de envio de foto');

    // Criar input TEMPORÁRIO (sempre novo)
    const tempInput = document.createElement('input');
    tempInput.type = 'file';
    tempInput.accept = 'image/jpeg,image/png,image/webp';
    tempInput.style.position = 'absolute';
    tempInput.style.left = '-9999px'; // Esconder longe
    tempInput.style.top = '-9999px';
    
    // Gerar ID único para este input
    const inputId = 'foto_input_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    tempInput.id = inputId;
    
    document.body.appendChild(tempInput);

    // Usar setTimeout para garantir clique único
    setTimeout(() => {
        console.log('📷 Clicando no input:', inputId);
        tempInput.click();
    }, 50);

    // Handler do change - APENAS UM LISTENER
    const changeHandler = function(event) {
        console.log('📷 Evento change disparado para:', inputId);
        
        // REMOVER O LISTENER IMEDIATAMENTE para garantir que não seja chamado de novo
        this.removeEventListener('change', changeHandler);
        
        // Prevenir múltiplas execuções com flag no próprio input
        if (this.dataset.processado === 'true') {
            console.log('⛔ Input já processado, ignorando...');
            return;
        }
        this.dataset.processado = 'true';

        const file = this.files ? this.files[0] : null;
        
        if (!file) {
            console.log('📷 Nenhum arquivo selecionado');
            limparInput();
            return;
        }

        console.log('📷 Arquivo selecionado:', file.name, file.type, file.size);

        // Verificação 3: Tipo de arquivo
        if (!file.type.startsWith('image/')) {
            showNotification('Arquivo não é uma imagem', 'error');
            limparInput();
            return;
        }

        // Verificação 4: Tamanho
        if (file.size > 10 * 1024 * 1024) {
            showNotification('Arquivo muito grande. Máximo 10MB', 'error');
            limparInput();
            return;
        }

        // Verificação 5: Cache de arquivos (evitar mesmo arquivo duas vezes)
        const fileKey = file.name + '_' + file.size + '_' + file.lastModified;
        if (fotosEnviadasCache.has(fileKey)) {
            console.log('⛔ Arquivo já enviado recentemente:', fileKey);
            showNotification('Esta foto já foi enviada', 'warning');
            limparInput();
            return;
        }
        
        // Adicionar ao cache e limpar após 5 segundos
        fotosEnviadasCache.add(fileKey);
        setTimeout(() => {
            fotosEnviadasCache.delete(fileKey);
            console.log('📷 Cache liberado para:', fileKey);
        }, 5000);

        // Marcar que está enviando
        enviando = true;
        document.getElementById('enviarBtn').disabled = true;
        showNotification('Enviando foto...', 'info');

        const formData = new FormData();
        formData.append('destinatario_id', conversaAtual.outroId);
        formData.append('foto', file);

        // Guardar referência da foto para não duplicar na tela
        const fotoUrlTemp = URL.createObjectURL(file);
        
        // Pequeno atraso antes de enviar
        setTimeout(() => {
            fetch('functions_php/chat/enviar_foto.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    console.log('📷 Resposta do servidor:', data);
                    
                    if (data.success) {
                        // Adicionar com um delay e verificação
                        setTimeout(() => {
                            // Verificar se já não tem uma mensagem igual
                            const container = document.getElementById('mensagensContainer');
                            const mensagensExistentes = container.querySelectorAll('.mensagem-foto');
                            let jaExiste = false;
                            
                            for (let img of mensagensExistentes) {
                                if (img.src === data.mensagem.mensagem) {
                                    jaExiste = true;
                                    break;
                                }
                            }
                            
                            if (!jaExiste) {
                                adicionarMensagemNaTela(data.mensagem.mensagem, 'foto', 'sent');
                            } else {
                                console.log('⛔ Foto já existe na tela, ignorando');
                            }
                        }, 200);
                        
                        atualizarBadgesConversas();
                        showNotification('Foto enviada!', 'success');
                    } else {
                        showNotification(data.error || 'Erro ao enviar foto', 'error');
                    }

                    // Liberar flags
                    enviando = false;
                    document.getElementById('enviarBtn').disabled = false;
                    URL.revokeObjectURL(fotoUrlTemp); // Limpar memória
                    limparInput();
                })
                .catch(error => {
                    console.error('📷 Erro na requisição:', error);
                    showNotification('Erro de conexão', 'error');

                    enviando = false;
                    document.getElementById('enviarBtn').disabled = false;
                    URL.revokeObjectURL(fotoUrlTemp);
                    limparInput();
                });
        }, 100);
    };

    // Função para limpar input
    const limparInput = function() {
        const input = document.getElementById(inputId);
        if (input && input.parentNode) {
            input.parentNode.removeChild(input);
            console.log('📷 Input removido:', inputId);
        }
    };

    // Adicionar o listener
    tempInput.addEventListener('change', changeHandler);
    
    // Backup: remover após 2 minutos se algo der errado
    setTimeout(() => {
        const input = document.getElementById(inputId);
        if (input) {
            console.log('📷 Removendo input órfão:', inputId);
            input.removeEventListener('change', changeHandler);
            if (input.parentNode) {
                input.parentNode.removeChild(input);
            }
        }
    }, 120000);
}

function abrirConversa(conversaId, outroId, nome, foto) {
    // LIMPAR O CONTAINER ANTES DE CARREGAR NOVAS MENSAGENS
    const container = document.getElementById('mensagensContainer');
    container.innerHTML = ''; // Limpa mensagens antigas
    
    conversaAtual = { id: conversaId, outroId, nome, foto };

    document.getElementById('emptyChat').style.display = 'none';
    document.getElementById('chatHeader').style.display = 'flex';
    document.getElementById('chatInputArea').style.display = 'flex';
    document.getElementById('mensagensContainer').style.display = 'block';

    document.getElementById('chatAvatar').src = foto;
    document.getElementById('chatNome').textContent = nome;

    mostrarChat();
    carregarMensagens(conversaId);
    marcarComoLidas(conversaId);

    document.querySelectorAll('.conversa-item').forEach(item => {
        item.classList.remove('active');
        if (item.dataset.conversaId == conversaId) {
            item.classList.add('active');
        }
    });
}

// ============================================
// FUNÇÃO PARA ADICIONAR MENSAGEM NA TELA (VERSÃO ANTI-DUPLICAÇÃO)
// ============================================
function adicionarMensagemNaTela(conteudo, tipo, classe = 'sent', hora = null) {
    const container = document.getElementById('mensagensContainer');
    
    // GERAR ID ÚNICO PARA ESTA TENTATIVA DE RENDERIZAÇÃO
    const renderId = Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    console.log(`🎨 Renderizando ${tipo} [${renderId}]:`, conteudo.substring(0, 50));
    
    if (!hora) {
        hora = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
    }
    const hoje = new Date().toLocaleDateString('pt-BR');

    // ============================================
    // VERIFICAÇÃO RADICAL PARA FOTOS
    // ============================================
    if (tipo === 'foto') {
        // Verificação 1: Verificar se a imagem já existe no DOM
        const imagensExistentes = container.querySelectorAll('.mensagem-foto');
        for (let img of imagensExistentes) {
            // Comparar URLs (ignorando parâmetros de cache)
            const urlExistente = img.src.split('?')[0];
            const urlNova = conteudo.split('?')[0];
            
            if (urlExistente === urlNova) {
                console.log(`⛔ [${renderId}] Foto já existe no DOM, ignorando renderização`);
                return;
            }
        }
        
        // Verificação 2: Verificar se a última mensagem é uma foto com o mesmo conteúdo
        const ultimaMensagem = container.lastElementChild;
        if (ultimaMensagem && ultimaMensagem.classList.contains('mensagem-wrapper')) {
            const ultimaFoto = ultimaMensagem.querySelector('.mensagem-foto');
            if (ultimaFoto) {
                const ultimaUrl = ultimaFoto.src.split('?')[0];
                const novaUrl = conteudo.split('?')[0];
                
                if (ultimaUrl === novaUrl) {
                    console.log(`⛔ [${renderId}] Última mensagem já é esta foto, ignorando`);
                    return;
                }
            }
        }
        
        // Verificação 3: Usar um cache local para as últimas 5 fotos renderizadas
        if (!window.ultimasFotosRenderizadas) {
            window.ultimasFotosRenderizadas = [];
        }
        
        const urlSemCache = conteudo.split('?')[0];
        if (window.ultimasFotosRenderizadas.includes(urlSemCache)) {
            console.log(`⛔ [${renderId}] Foto já foi renderizada recentemente (cache), ignorando`);
            return;
        }
        
        // Adicionar ao cache e manter apenas as últimas 5
        window.ultimasFotosRenderizadas.push(urlSemCache);
        if (window.ultimasFotosRenderizadas.length > 5) {
            window.ultimasFotosRenderizadas.shift();
        }
    }

    // Verificar se precisa adicionar separador de data
    const ultimaMsg = container.lastElementChild;
    if (!ultimaMsg || !ultimaMsg.classList.contains('data-separator') || !ultimaMsg.innerHTML.includes(hoje)) {
        const separador = document.createElement('div');
        separador.className = 'data-separator';
        separador.setAttribute('data-render-id', renderId);
        separador.innerHTML = `<span>${hoje}</span>`;
        container.appendChild(separador);
        console.log(`📅 [${renderId}] Separador de data adicionado: ${hoje}`);
    }

    const msgDiv = document.createElement('div');
    msgDiv.className = `mensagem-wrapper ${classe}`;
    msgDiv.setAttribute('data-render-id', renderId);

    if (tipo === 'foto') {
        msgDiv.innerHTML = `
            <div class="mensagem-bubble">
                <img src="${conteudo}" class="mensagem-foto" onclick="abrirFoto('${conteudo}')" data-render-id="${renderId}">
                <div class="mensagem-hora">
                    ${hora}
                    ${classe === 'sent' ? '<i class="bi bi-check2-all mensagem-status"></i>' : ''}
                </div>
            </div>
        `;
    } else {
        msgDiv.innerHTML = `
            <div class="mensagem-bubble">
                <div>${conteudo}</div>
                <div class="mensagem-hora">
                    ${hora}
                    ${classe === 'sent' ? '<i class="bi bi-check2-all mensagem-status"></i>' : ''}
                </div>
            </div>
        `;
    }

    container.appendChild(msgDiv);
    console.log(`✅ [${renderId}] Mensagem adicionada ao DOM`);
    scrollParaUltimaMensagem();
}



// Chamar no console: monitorarEnvios()
// ============================================
// FUNÇÕES AUXILIARES
// ============================================
function showNotification(message, tipo = 'success') {
    const toast = document.getElementById('notificationToast');
    const toastMessage = document.getElementById('toastMessage');

    let icon = 'bi-check-circle-fill';
    let color = '#28a745';

    if (tipo === 'error') {
        icon = 'bi-exclamation-triangle-fill';
        color = '#dc3545';
    } else if (tipo === 'warning') {
        icon = 'bi-exclamation-circle-fill';
        color = '#ffc107';
    } else if (tipo === 'info') {
        icon = 'bi-info-circle-fill';
        color = '#17a2b8';
    }

    toastMessage.innerHTML = `<i class="bi ${icon} me-2" style="color: ${color};"></i> ${message}`;
    const bsToast = new bootstrap.Toast(toast, { delay: 3000 });
    bsToast.show();
}

function abrirFoto(url) {
    document.getElementById('modalFoto').src = url;
    const modal = new bootstrap.Modal(document.getElementById('fotoModal'));
    modal.show();
}

function marcarComoLidas(conversaId) {
    const formData = new FormData();
    formData.append('conversa_id', conversaId);
    fetch('functions_php/chat/marcar_lidas.php', { method: 'POST', body: formData });
}

function scrollParaUltimaMensagem() {
    const container = document.getElementById('mensagensContainer');
    container.scrollTop = container.scrollHeight;
}

function atualizarBadgesConversas() {
    fetch('functions_php/chat/listar_conversas.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                data.conversas.forEach(conv => {
                    const conversaItem = document.querySelector(`[data-conversa-id="${conv.id}"]`);
                    if (conversaItem) {
                        const badgeExistente = conversaItem.querySelector('.badge-nao-lidas');
                        const ultimaMsgSpan = conversaItem.querySelector('.conversa-ultima-msg');

                        if (conv.nao_lidas > 0) {
                            if (badgeExistente) {
                                badgeExistente.textContent = conv.nao_lidas;
                            } else {
                                const novoBadge = document.createElement('span');
                                novoBadge.className = 'badge-nao-lidas';
                                novoBadge.textContent = conv.nao_lidas;
                                ultimaMsgSpan.appendChild(novoBadge);
                            }
                        } else {
                            if (badgeExistente) badgeExistente.remove();
                        }

                        const ultimaMsg = conv.ultima_mensagem;
                        const msgSpan = conversaItem.querySelector('.conversa-ultima-msg');
                        if (msgSpan) {
                            msgSpan.childNodes[0].nodeValue = ultimaMsg;
                        }
                    }
                });
            }
        });
}

function verificarNovasMensagens() {
    if (!conversaAtual) return;

    fetch(`functions_php/chat/buscar_mensagens.php?conversa_id=${conversaAtual.id}&ultimo_id=${ultimoIdMensagem}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.mensagens.length > 0) {
                const novasMensagens = data.mensagens.filter(msg => msg.id > ultimoIdMensagem);

                if (novasMensagens.length > 0) {
                    novasMensagens.forEach(msg => {
                        const isSent = msg.remetente_id === usuarioLogado;
                        adicionarMensagemNaTela(msg.mensagem, msg.tipo, isSent ? 'sent' : 'received', msg.hora);
                    });

                    ultimoIdMensagem = data.mensagens[data.mensagens.length - 1].id;

                    if (novasMensagens[0].remetente_id !== usuarioLogado) {
                        marcarComoLidas(conversaAtual.id);
                    }
                }
            }
            atualizarBadgesConversas();
        });
}

// ============================================
// EVENT LISTENERS (ÚNICOS)
// ============================================
document.getElementById('mensagemInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        enviarMensagem();
    }
});

document.getElementById('searchConversas').addEventListener('input', function(e) {
    const termo = e.target.value.toLowerCase();
    document.querySelectorAll('.conversa-item').forEach(item => {
        const nome = item.querySelector('.conversa-nome span').textContent.toLowerCase();
        item.style.display = nome.includes(termo) ? 'flex' : 'none';
    });
});

// ============================================
// INICIALIZAÇÃO
// ============================================
carregarConversas();
setInterval(verificarNovasMensagens, 3000);

// Adicione isso no final do script para monitorar
window.monitorarEnvios = function() {
    console.log('=== MONITOR DE ENVIOS ===');
    console.log('enviando:', enviando);
    console.log('conversaAtual:', conversaAtual);
    console.log('Cache de fotos:', Array.from(fotosEnviadasCache));
    console.log('=========================');
};
</script>
</body>

</html>