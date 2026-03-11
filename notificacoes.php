<?php
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'notificacoes.php';
    header('Location: login.php?error=need_login');
    exit();
}

require_once 'functions_php/config/config.php';

$usuario_id = $_SESSION['user_id'];

// Buscar notificações
$sql = "SELECT n.*, 
               u.nome_completo as remetente_nome, 
               u.foto_perfil as remetente_foto
        FROM notificacoes n
        JOIN usuarios u ON n.remetente_id = u.id
        WHERE n.usuario_id = ?
        ORDER BY n.data_criacao DESC
        LIMIT 50";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$notificacoes = [];
$nao_lidas = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $notificacoes[] = $row;
    if ($row['lida'] == 0) {
        $nao_lidas++;
    }
}

mysqli_stmt_close($stmt);

// Marcar todas como lidas se veio com parametro
if (isset($_GET['marcar_todas'])) {
    $update = "UPDATE notificacoes SET lida = 1 WHERE usuario_id = ?";
    $update_stmt = mysqli_prepare($conn, $update);
    mysqli_stmt_bind_param($update_stmt, "i", $usuario_id);
    mysqli_stmt_execute($update_stmt);
    mysqli_stmt_close($update_stmt);
    header('Location: notificacoes.php');
    exit();
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MatchLogo · Notificações</title>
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

    /* ===== CORREÇÃO DO HEADER - padding-top para não tampar o conteúdo ===== */
    body {
      padding-top: 80px; /* Altura da navbar fixa */
      background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
      min-height: 100vh;
    }

    .navbar-modern {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1030;
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      box-shadow: 0 2px 20px rgba(0,0,0,0.1);
    }

    /* Container principal com espaçamento correto */
    .notifications-container {
      max-width: 800px;
      margin: 20px auto 40px;
      padding: 0 20px;
    }

    /* Cabeçalho das notificações */
    .notifications-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
      flex-wrap: wrap;
      gap: 15px;
      background: white;
      padding: 20px 30px;
      border-radius: 60px;
      box-shadow: 0 10px 30px -10px rgba(123,44,191,0.15);
    }

    .notifications-title {
      font-size: 2rem;
      font-weight: 800;
      margin: 0;
    }

    .badge-notification {
      background: var(--rosa);
      color: white;
      padding: 5px 15px;
      border-radius: 60px;
      font-size: 0.9rem;
      margin-left: 10px;
    }

    .btn-mark-read {
      background: transparent;
      border: 2px solid var(--roxo);
      color: var(--roxo);
      border-radius: 60px;
      padding: 10px 25px;
      font-weight: 600;
      transition: all 0.2s;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .btn-mark-read:hover {
      background: var(--roxo);
      color: white;
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(123,44,191,0.3);
    }

    /* Lista de notificações */
    .notifications-list {
      background: white;
      border-radius: 40px;
      overflow: hidden;
      box-shadow: 0 20px 40px -15px rgba(123,44,191,0.2);
    }

    .notification-item {
      display: flex;
      align-items: center;
      padding: 20px 25px;
      border-bottom: 1px solid #f0f0f0;
      transition: all 0.2s;
      cursor: pointer;
    }

    .notification-item:hover {
      background: #f8f9fa;
      transform: translateX(5px);
    }

    .notification-item.nao-lida {
      background: linear-gradient(135deg, #fff0f7, #ffffff);
      border-left: 4px solid var(--rosa);
    }

    .notification-avatar {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      margin-right: 20px;
      object-fit: cover;
      border: 2px solid transparent;
      background: var(--gradient-primary);
      padding: 2px;
    }

    .notification-content {
      flex: 1;
    }

    .notification-title {
      font-weight: 600;
      margin-bottom: 5px;
      color: var(--cinza-escuro);
    }

    .notification-title strong {
      color: var(--roxo);
    }

    .notification-time {
      font-size: 0.85rem;
      color: #6c757d;
    }

    .notification-time i {
      margin-right: 5px;
      color: var(--rosa);
    }

    .notification-icon {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.2rem;
      margin-left: 15px;
    }

    .icon-like {
      background: #fee;
      color: #dc3545;
    }

    .icon-match {
      background: #f0e7ff;
      color: var(--roxo);
    }

    /* Estado vazio */
    .empty-state {
      text-align: center;
      padding: 80px 20px;
      background: white;
      border-radius: 40px;
      box-shadow: 0 20px 40px -15px rgba(123,44,191,0.2);
    }

    .empty-state i {
      font-size: 5rem;
      color: #dee2e6;
      margin-bottom: 20px;
    }

    .empty-state h3 {
      color: var(--cinza-escuro);
      margin-bottom: 10px;
      font-size: 2rem;
    }

    .empty-state p {
      color: #6c757d;
      margin-bottom: 30px;
    }

    .btn-explorar {
      background: var(--gradient-primary);
      color: white;
      border: none;
      border-radius: 60px;
      padding: 15px 40px;
      font-weight: 600;
      text-decoration: none;
      display: inline-block;
      transition: all 0.3s;
    }

    .btn-explorar:hover {
      transform: translateY(-3px);
      box-shadow: 0 20px 30px -10px rgba(247,37,133,0.4);
      color: white;
    }

    /* Badge na navbar */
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

    /* Responsividade */
    @media (max-width: 768px) {
      body {
        padding-top: 70px;
      }

      .notification-item {
        flex-direction: column;
        text-align: center;
        padding: 20px 15px;
      }
      
      .notification-avatar {
        margin-right: 0;
        margin-bottom: 15px;
      }
      
      .notification-icon {
        margin-left: 0;
        margin-top: 15px;
      }

      .notifications-header {
        flex-direction: column;
        text-align: center;
        padding: 20px;
      }

      .btn-mark-read {
        width: 100%;
        justify-content: center;
      }
    }
  </style>
</head>
<body>

<!-- ==================== NAVBAR FIXA (IGUAL AO PERFIL) ==================== -->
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
        <li class="nav-item"><a class="nav-link active" href="notificacoes.php">
          <i class="bi bi-bell"></i>
          <?php if ($nao_lidas > 0): ?>
            <span class="badge-notificacao"><?php echo $nao_lidas; ?></span>
          <?php endif; ?>
        </a></li>
        <li class="nav-item"><a class="nav-link" href="perfil.php">Perfil</a></li>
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
          <a href="functions_php/logout.php" class="btn btn-gradient btn-sm">
            <i class="bi bi-box-arrow-right"></i> Sair
          </a>
        </div>
      </div>
    </div>
  </div>
</nav>

<!-- ==================== CONTEÚDO PRINCIPAL ==================== -->
<div class="notifications-container">
  
  <!-- Cabeçalho com título e botão -->
  <div class="notifications-header">
    <div>
      <h1 class="notifications-title gradient-text">Notificações</h1>
      <?php if ($nao_lidas > 0): ?>
        <span class="badge-notification"><?php echo $nao_lidas; ?> nova(s)</span>
      <?php endif; ?>
    </div>
    
    <?php if ($nao_lidas > 0): ?>
      <a href="?marcar_todas=1" class="btn-mark-read">
        <i class="bi bi-check-all"></i>
        Marcar todas como lidas
      </a>
    <?php endif; ?>
  </div>

  <!-- Lista de notificações -->
  <?php if (empty($notificacoes)): ?>
    <div class="empty-state">
      <i class="bi bi-bell-slash-fill"></i>
      <h3>Nenhuma notificação</h3>
      <p>Quando alguém curtir seu perfil, você verá aqui.</p>
      <a href="explorar.php" class="btn-explorar">
        <i class="bi bi-compass me-2"></i>Explorar perfis
      </a>
    </div>
  <?php else: ?>
    <div class="notifications-list">
      <?php foreach ($notificacoes as $notif): 
        $classe_lida = $notif['lida'] ? '' : 'nao-lida';
        $tempo = strtotime($notif['data_criacao']);
        $agora = time();
        $diferenca = $agora - $tempo;
        
        if ($diferenca < 60) {
            $tempo_texto = 'agora mesmo';
        } elseif ($diferenca < 3600) {
            $minutos = floor($diferenca / 60);
            $tempo_texto = $minutos . ' min' . ($minutos > 1 ? 's' : '');
        } elseif ($diferenca < 86400) {
            $horas = floor($diferenca / 3600);
            $tempo_texto = $horas . ' hora' . ($horas > 1 ? 's' : '');
        } else {
            $dias = floor($diferenca / 86400);
            $tempo_texto = $dias . ' dia' . ($dias > 1 ? 's' : '');
        }
      ?>
        <div class="notification-item <?php echo $classe_lida; ?>">
          <!-- Avatar -->
          <?php if (!empty($notif['remetente_foto'])): ?>
            <img src="uploads/perfil/<?php echo $notif['remetente_foto']; ?>" class="notification-avatar">
          <?php else: ?>
            <div class="notification-avatar" style="background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; color: white;">
              <i class="bi bi-person"></i>
            </div>
          <?php endif; ?>
          
          <!-- Conteúdo -->
          <div class="notification-content">
            <div class="notification-title">
              <strong><?php echo htmlspecialchars($notif['remetente_nome']); ?></strong>
              <?php if ($notif['tipo'] == 'like'): ?>
                curtiu seu perfil
              <?php elseif ($notif['tipo'] == 'match'): ?>
                deu match com você!
              <?php else: ?>
                enviou uma mensagem
              <?php endif; ?>
            </div>
            <div class="notification-time">
              <i class="bi bi-clock"></i>
              há <?php echo $tempo_texto; ?>
            </div>
          </div>
          
          <!-- Ícone -->
          <div class="notification-icon <?php echo 'icon-' . $notif['tipo']; ?>">
            <?php if ($notif['tipo'] == 'like'): ?>
              <i class="bi bi-suit-heart-fill"></i>
            <?php elseif ($notif['tipo'] == 'match'): ?>
              <i class="bi bi-lightning-charge-fill"></i>
            <?php else: ?>
              <i class="bi bi-chat-fill"></i>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- ==================== FOOTER ==================== -->
<footer class="footer mt-5">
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
          <li><a href="perfil.php">Perfil</a></li>
          <li><a href="notificacoes.php">Notificações</a></li>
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
  // Marcar notificação individual como lida ao clicar
  document.querySelectorAll('.notification-item').forEach(item => {
    item.addEventListener('click', function() {
      if (this.classList.contains('nao-lida')) {
        // Aqui você pode fazer AJAX para marcar como lida individualmente
        this.classList.remove('nao-lida');
      }
    });
  });
</script>
</body>
</html>