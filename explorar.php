<?php
session_start();

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    // Salvar a URL que o usuário tentou acessar para redirecionar após o login
    $_SESSION['redirect_after_login'] = 'explorar.php';
    
    // Redirecionar para a página de login
    header('Location: login.php?error=need_login');
    exit();
}

require_once './functions_php/config/config.php';

// Processar filtros da URL
$where_conditions = [];
$params = [];
$types = "";

// Filtro de busca por texto
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = "%" . $_GET['search'] . "%";
    $where_conditions[] = "(nome_completo LIKE ? OR cidade LIKE ? OR vibe_preferida LIKE ?)";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
    $types .= "sss";
}

// Filtro por vibe
if (isset($_GET['vibe']) && $_GET['vibe'] !== 'all' && !empty($_GET['vibe'])) {
    $where_conditions[] = "vibe_preferida = ?";
    $params[] = $_GET['vibe'];
    $types .= "s";
}

// Filtro por cidade
if (isset($_GET['cidade']) && $_GET['cidade'] !== 'all' && !empty($_GET['cidade'])) {
    $city_map = [
        'sp' => 'São Paulo',
        'rj' => 'Rio de Janeiro',
        'bh' => 'Belo Horizonte',
        'poa' => 'Porto Alegre',
        'curitiba' => 'Curitiba',
        'salvador' => 'Salvador'
    ];
    
    if (isset($city_map[$_GET['cidade']])) {
        $where_conditions[] = "cidade = ?";
        $params[] = $city_map[$_GET['cidade']];
        $types .= "s";
    }
}

// Filtro por idade máxima
if (isset($_GET['max_idade']) && is_numeric($_GET['max_idade'])) {
    $data_limite = date('Y-m-d', strtotime("-" . $_GET['max_idade'] . " years"));
    $where_conditions[] = "data_nasc >= ?";
    $params[] = $data_limite;
    $types .= "s";
}

// Excluir o próprio usuário da listagem
$where_conditions[] = "id != ?";
$params[] = $_SESSION['user_id'];
$types .= "i";

// Construir query base
$sql = "SELECT id, nome_completo, email, data_nasc, genero, atracao, cidade, estado, foto_perfil, bio, vibe_preferida, 
        TIMESTAMPDIFF(YEAR, data_nasc, CURDATE()) as idade 
        FROM usuarios";

if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}

// Ordenação (mais recentes primeiro)
$sql .= " ORDER BY created_at DESC";

// Paginação
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Query para contar total (sem paginação)
$count_sql = "SELECT COUNT(*) as total FROM usuarios";
if (!empty($where_conditions)) {
    $count_sql .= " WHERE " . implode(" AND ", $where_conditions);
}

// Executar count
$count_stmt = mysqli_prepare($conn, $count_sql);

// Só vincular parâmetros se existirem
if (!empty($params)) {
    mysqli_stmt_bind_param($count_stmt, $types, ...$params);
}

mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_profiles = mysqli_fetch_assoc($count_result)['total'];
mysqli_stmt_close($count_stmt);

// Adicionar LIMIT para paginação
$sql .= " LIMIT ? OFFSET ?";
// Adicionar parâmetros do LIMIT
$params_limit = $params; // Copia os parâmetros existentes
$params_limit[] = $per_page;
$params_limit[] = $offset;
$types_limit = $types . "ii";

// Executar query principal
$stmt = mysqli_prepare($conn, $sql);
if (!empty($params_limit)) {
    mysqli_stmt_bind_param($stmt, $types_limit, ...$params_limit);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$profiles = [];
while ($row = mysqli_fetch_assoc($result)) {
    $profiles[] = $row;
}

mysqli_stmt_close($stmt);

// ============================================
// BUSCAR NOTIFICAÇÕES NÃO LIDAS (ANTES DE FECHAR A CONEXÃO)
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

// ============================================
// FECHAR CONEXÃO (DEPOIS DE TUDO)
// ============================================
mysqli_close($conn);

// Determinar se tem próxima página
$total_pages = ceil($total_profiles / $per_page);
$has_next = ($page * $per_page) < $total_profiles;

// Arrays para mapeamento
$atracao_icons = [
    'homens' => 'bi-gender-male',
    'mulheres' => 'bi-gender-female',
    'trans' => 'bi-gender-trans',
    'todos' => 'bi-people'
];

$atracao_nomes = [
    'homens' => 'Homens',
    'mulheres' => 'Mulheres',
    'trans' => 'Trans',
    'todos' => 'Todos'
];
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MatchLogo · Explorar perfis</title>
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

    .explore-header {
        background: linear-gradient(135deg, rgba(123, 44, 191, 0.03), rgba(247, 37, 133, 0.03));
        padding: 40px 0 20px;
        border-bottom: 1px solid rgba(123, 44, 191, 0.1);
    }

    .search-wrapper {
        max-width: 600px;
        margin: 0 auto;
        position: relative;
    }

    .search-input {
        height: 60px;
        border-radius: 60px;
        border: 2px solid transparent;
        background: white;
        padding-left: 60px;
        padding-right: 120px;
        font-size: 1.1rem;
        box-shadow: 0 10px 30px -10px rgba(123, 44, 191, 0.15);
        transition: all 0.3s ease;
    }

    .search-input:focus {
        border-color: var(--roxo);
        box-shadow: 0 15px 40px -10px rgba(123, 44, 191, 0.25);
        outline: none;
    }

    .search-icon {
        position: absolute;
        left: 20px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--roxo);
        font-size: 1.3rem;
        z-index: 10;
    }

    .search-filters-btn {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: var(--gradient-primary);
        color: white;
        border: none;
        border-radius: 40px;
        padding: 8px 20px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        z-index: 10;
        text-decoration: none;
        border: none;
    }

    .search-filters-btn:hover {
        transform: translateY(-50%) scale(1.02);
        box-shadow: 0 10px 20px -5px rgba(247, 37, 133, 0.4);
        color: white;
    }

    .filters-panel {
        max-width: 600px;
        margin: 20px auto 0;
        background: white;
        border-radius: 40px;
        padding: 0;
        max-height: 0;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 20px 40px -15px rgba(123, 44, 191, 0.2);
        opacity: 0;
    }

    .filters-panel.show {
        padding: 25px;
        max-height: 600px;
        opacity: 1;
        margin-top: 20px;
    }

    .filter-title {
        font-size: 1rem;
        font-weight: 600;
        color: var(--cinza-escuro);
        margin-bottom: 12px;
        letter-spacing: 0.5px;
    }

    .filter-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 20px;
    }

    .filter-tag {
        background: #f1f3f5;
        color: var(--cinza-escuro);
        padding: 8px 18px;
        border-radius: 40px;
        font-size: 0.9rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
        border: 1px solid transparent;
    }

    .filter-tag:hover {
        background: #e9ecef;
        transform: translateY(-2px);
    }

    .filter-tag.active {
        background: var(--gradient-primary);
        color: white;
        border-color: transparent;
    }

    .range-slider {
        width: 100%;
        margin: 15px 0;
    }

    .range-values {
        display: flex;
        justify-content: space-between;
        font-size: 0.9rem;
        color: #6c757d;
    }

    .filter-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 20px;
    }

    .btn-filter-clear {
        background: transparent;
        border: 1px solid #dee2e6;
        border-radius: 40px;
        padding: 8px 20px;
        color: var(--cinza-escuro);
        transition: 0.2s;
        text-decoration: none;
    }

    .btn-filter-clear:hover {
        background: #e9ecef;
        color: var(--cinza-escuro);
    }

    .btn-filter-apply {
        background: var(--gradient-primary);
        border: none;
        border-radius: 40px;
        padding: 8px 25px;
        color: white;
        transition: 0.2s;
        text-decoration: none;
        border: none;
    }

    .btn-filter-apply:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px -5px rgba(247, 37, 133, 0.4);
        color: white;
    }

    .results-stats {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 30px 0 20px;
    }

    .results-count {
        background: white;
        padding: 8px 20px;
        border-radius: 40px;
        font-weight: 500;
        box-shadow: 0 5px 15px -8px rgba(0, 0, 0, 0.1);
    }

    .results-count span {
        color: var(--rosa);
        font-weight: 700;
    }

    .profiles-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 25px;
        margin-bottom: 50px;
    }

    .profile-card {
        background: white;
        border-radius: 32px;
        overflow: hidden;
        box-shadow: 0 20px 30px -8px rgba(0,0,0,0.1);
        transition: all 0.3s cubic-bezier(0.2, 0.9, 0.4, 1);
        border: 1px solid rgba(123,44,191,0.08);
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .profile-card:hover {
        transform: scale(1.02) translateY(-8px);
        box-shadow: 0 32px 40px -12px rgba(123,44,191,0.25);
    }

    .profile-card img {
        width: 100%;
        aspect-ratio: 1 / 1;
        object-fit: cover;
    }

    .profile-info {
        padding: 20px 18px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .profile-name {
        font-weight: 700;
        font-size: 1.4rem;
        margin-bottom: 4px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .profile-name span {
        font-size: 1rem;
        font-weight: 400;
        color: #6c757d;
    }

    .profile-city {
        color: #6c757d;
        margin-bottom: 12px;
        font-size: 0.95rem;
    }

    .profile-city i {
        margin-right: 4px;
        color: var(--rosa);
    }

    /* Badge de atração sexual */
    .atracao-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: linear-gradient(135deg, #7B2CBF20, #F7258520);
        color: var(--roxo);
        padding: 6px 15px;
        border-radius: 60px;
        font-size: 0.85rem;
        font-weight: 500;
        margin: 8px 0 12px;
        width: fit-content;
    }

    .atracao-badge i {
        color: var(--rosa);
        font-size: 1rem;
    }

    /* Tags de vibe */
    .vibe-tag {
        background: #f1f3f5;
        color: var(--cinza-escuro);
        padding: 4px 12px;
        border-radius: 40px;
        font-size: 0.8rem;
        font-weight: 500;
        display: inline-block;
        margin-bottom: 12px;
    }

    .vibe-tag i {
        color: var(--roxo);
        margin-right: 4px;
    }

    .profile-bio-preview {
        font-size: 0.9rem;
        color: #6c757d;
        margin-bottom: 15px;
        line-height: 1.4;
        flex: 1;
    }

    .action-buttons {
        display: flex;
        gap: 10px;
        margin-top: auto;
    }

    .btn-like, .btn-match, .btn-profile {
        flex: 1;
        padding: 10px 12px;
        border-radius: 40px;
        border: none;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.2s;
        cursor: pointer;
        text-decoration: none;
    }

    .btn-like {
        background: white;
        color: #dc3545;
        border: 1px solid #e0e0e0;
    }

    .btn-like:hover {
        background: #dc3545;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(220,53,69,0.3);
    }

    .btn-match {
        background: var(--gradient-primary);
        color: white;
    }

    .btn-match:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(247,37,133,0.3);
    }

    .btn-profile {
        background: var(--roxo);
        color: white;
        border: none;
    }

    .btn-profile:hover {
        background: #8e3ad6;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(123,44,191,0.3);
        color: white;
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

    .pagination-container {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin: 40px 0;
        flex-wrap: wrap;
    }

    .pagination-link {
        padding: 10px 18px;
        border-radius: 50%;
        background: white;
        color: var(--cinza-escuro);
        text-decoration: none;
        transition: 0.2s;
        border: 1px solid #e9ecef;
        min-width: 45px;
        text-align: center;
    }

    .pagination-link:hover {
        background: var(--gradient-primary);
        color: white;
        transform: translateY(-2px);
    }

    .pagination-link.active {
        background: var(--gradient-primary);
        color: white;
        border-color: transparent;
    }

    .no-results {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 40px;
        box-shadow: 0 20px 30px -10px rgba(0, 0, 0, 0.05);
    }

    .no-results i {
        font-size: 4rem;
        color: #dee2e6;
        margin-bottom: 20px;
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

    .welcome-message {
        background: white;
        border-radius: 60px;
        padding: 15px 30px;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px -10px rgba(123, 44, 191, 0.15);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
    }

    .welcome-message h2 {
        margin: 0;
        font-size: 1.5rem;
        font-weight: 600;
    }

    .welcome-message .vibe-tag {
        background: var(--gradient-primary);
        color: white;
        padding: 8px 20px;
        border-radius: 40px;
        font-size: 0.95rem;
    }

    @media (max-width: 768px) {
        body {
            padding-top: 70px;
        }

        .search-input {
            padding-left: 50px;
            padding-right: 100px;
            font-size: 1rem;
        }

        .search-filters-btn span {
            display: none;
        }

        .search-filters-btn {
            padding: 8px 15px;
        }

        .profiles-grid {
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 15px;
        }

        .welcome-message {
            flex-direction: column;
            text-align: center;
        }

        .action-buttons {
            flex-wrap: wrap;
        }

        .btn-like, .btn-match, .btn-profile {
            flex: 1 1 auto;
            min-width: 80px;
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
                    <li class="nav-item"><a class="nav-link active" href="explorar.php">Explorar</a></li>
                    <li class="nav-item"><a class="nav-link" href="perfil.php">Perfil</a></li>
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
                            <?php if (!empty($_SESSION['user_foto'])): ?>
                            <img src="uploads/perfil/<?php echo $_SESSION['user_foto']; ?>" alt="Avatar"
                                class="user-avatar">
                            <?php else: ?>
                            <div class="user-avatar"
                                style="background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; color: white;">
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

    <!-- ==================== MENSAGEM DE BOAS-VINDAS ==================== -->
    <div class="container mt-4">
        <div class="welcome-message">
            <h2>
                <i class="bi bi-hand-thumbs-up-fill me-2" style="color: var(--rosa);"></i>
                Olá, <?php echo explode(' ', $_SESSION['user_nome'])[0]; ?>!
            </h2>
            <div class="vibe-tag">
                <i class="bi bi-music-note-beamed me-2"></i>
                Encontre pessoas com a sua vibe
            </div>
        </div>
    </div>

    <!-- ==================== HEADER DE EXPLORAÇÃO ==================== -->
    <div class="explore-header">
        <div class="container">
            <form action="explorar.php" method="GET" class="search-wrapper" id="searchForm">
                <i class="bi bi-search search-icon"></i>
                <input type="text" class="search-input" id="searchInput" name="search"
                    placeholder="Buscar por nome, cidade ou vibe..."
                    value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <button type="button" class="search-filters-btn" id="toggleFiltersBtn">
                    <i class="bi bi-sliders2"></i>
                    <span>Filtros</span>
                </button>
            </form>

            <div class="filters-panel <?php echo (isset($_GET['vibe']) || isset($_GET['cidade']) || isset($_GET['max_idade'])) ? 'show' : ''; ?>"
                id="filtersPanel">
                <form action="explorar.php" method="GET" id="filterForm">
                    <?php if (isset($_GET['search'])): ?>
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($_GET['search']); ?>">
                    <?php endif; ?>

                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="filter-title">
                                <i class="bi bi-music-note-beamed me-2" style="color: var(--rosa);"></i>Vibe musical
                            </div>
                            <div class="filter-tags" id="vibeFilter">
                                <label class="filter-tag <?php echo (!isset($_GET['vibe']) || $_GET['vibe'] == 'all') ? 'active' : ''; ?>">
                                    <input type="radio" name="vibe" value="all" style="display: none;"
                                        <?php echo (!isset($_GET['vibe']) || $_GET['vibe'] == 'all') ? 'checked' : ''; ?>> Todas
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'rock') ? 'active' : ''; ?>">
                                    <input type="radio" name="vibe" value="rock" style="display: none;"
                                        <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'rock') ? 'checked' : ''; ?>> Rock
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'pop') ? 'active' : ''; ?>">
                                    <input type="radio" name="vibe" value="pop" style="display: none;"
                                        <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'pop') ? 'checked' : ''; ?>> Pop
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'eletronica') ? 'active' : ''; ?>">
                                    <input type="radio" name="vibe" value="eletronica" style="display: none;"
                                        <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'eletronica') ? 'checked' : ''; ?>> Eletrônica
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'hiphop') ? 'active' : ''; ?>">
                                    <input type="radio" name="vibe" value="hiphop" style="display: none;"
                                        <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'hiphop') ? 'checked' : ''; ?>> Hip Hop
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'samba') ? 'active' : ''; ?>">
                                    <input type="radio" name="vibe" value="samba" style="display: none;"
                                        <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'samba') ? 'checked' : ''; ?>> Samba
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'indie') ? 'active' : ''; ?>">
                                    <input type="radio" name="vibe" value="indie" style="display: none;"
                                        <?php echo (isset($_GET['vibe']) && $_GET['vibe'] == 'indie') ? 'checked' : ''; ?>> Indie
                                </label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="filter-title">
                                <i class="bi bi-geo-alt me-2" style="color: var(--roxo);"></i>Localização
                            </div>
                            <div class="filter-tags" id="cityFilter">
                                <label class="filter-tag <?php echo (!isset($_GET['cidade']) || $_GET['cidade'] == 'all') ? 'active' : ''; ?>">
                                    <input type="radio" name="cidade" value="all" style="display: none;"
                                        <?php echo (!isset($_GET['cidade']) || $_GET['cidade'] == 'all') ? 'checked' : ''; ?>> Todas
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'sp') ? 'active' : ''; ?>">
                                    <input type="radio" name="cidade" value="sp" style="display: none;"
                                        <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'sp') ? 'checked' : ''; ?>> São Paulo
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'rj') ? 'active' : ''; ?>">
                                    <input type="radio" name="cidade" value="rj" style="display: none;"
                                        <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'rj') ? 'checked' : ''; ?>> Rio de Janeiro
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'bh') ? 'active' : ''; ?>">
                                    <input type="radio" name="cidade" value="bh" style="display: none;"
                                        <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'bh') ? 'checked' : ''; ?>> Belo Horizonte
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'poa') ? 'active' : ''; ?>">
                                    <input type="radio" name="cidade" value="poa" style="display: none;"
                                        <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'poa') ? 'checked' : ''; ?>> Porto Alegre
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'curitiba') ? 'active' : ''; ?>">
                                    <input type="radio" name="cidade" value="curitiba" style="display: none;"
                                        <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'curitiba') ? 'checked' : ''; ?>> Curitiba
                                </label>
                                <label class="filter-tag <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'salvador') ? 'active' : ''; ?>">
                                    <input type="radio" name="cidade" value="salvador" style="display: none;"
                                        <?php echo (isset($_GET['cidade']) && $_GET['cidade'] == 'salvador') ? 'checked' : ''; ?>> Salvador
                                </label>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="filter-title">
                                <i class="bi bi-calendar-heart me-2" style="color: var(--rosa);"></i>Idade máxima
                            </div>
                            <div class="range-slider">
                                <input type="range" class="form-range" min="18" max="60"
                                    value="<?php echo isset($_GET['max_idade']) ? $_GET['max_idade'] : 60; ?>"
                                    id="ageRange" name="max_idade">
                                <div class="range-values">
                                    <span>18 anos</span>
                                    <span><span id="ageValue"><?php echo isset($_GET['max_idade']) ? $_GET['max_idade'] : 60; ?></span> anos</span>
                                    <span>60 anos</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="filter-actions">
                                <a href="explorar.php" class="btn-filter-clear" id="clearFilters">
                                    <i class="bi bi-x-circle me-2"></i>Limpar
                                </a>
                                <button type="submit" class="btn-filter-apply" id="applyFilters">
                                    <i class="bi bi-check-circle me-2"></i>Aplicar
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="results-stats">
                <div class="results-count">
                    <i class="bi bi-people-fill me-2" style="color: var(--roxo);"></i>
                    <span><?php echo $total_profiles; ?></span> perfis encontrados
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== GRID DE PERFIS ==================== -->
    <section class="featured-profiles py-4">
        <div class="container">
            <?php if (empty($profiles)): ?>
            <div class="no-results">
                <i class="bi bi-emoji-frown"></i>
                <h3>Nenhum perfil encontrado</h3>
                <p class="text-secondary mb-4">Tente ajustar seus filtros ou buscar por outros termos</p>
                <a href="explorar.php" class="btn btn-gradient">Limpar filtros</a>
            </div>
            <?php else: ?>
            <div class="profiles-grid" id="profilesGrid">
                <?php foreach ($profiles as $profile): ?>
                <div class="profile-card" data-profile-id="<?php echo $profile['id']; ?>">
                    
                    <!-- Foto -->
                    <?php if ($profile['foto_perfil']): ?>
                    <img src="uploads/perfil/<?php echo $profile['foto_perfil']; ?>"
                        alt="<?php echo $profile['nome_completo']; ?>" loading="lazy">
                    <?php else: ?>
                    <img src="assets/images/default-avatar.jpg" alt="<?php echo $profile['nome_completo']; ?>"
                        loading="lazy">
                    <?php endif; ?>
                    
                    <div class="profile-info">
                        <!-- Nome e idade -->
                        <div class="profile-name">
                            <?php echo explode(' ', $profile['nome_completo'])[0]; ?>
                            <span><?php echo $profile['idade']; ?> anos</span>
                        </div>
                        
                        <!-- Localização -->
                        <div class="profile-city">
                            <i class="bi bi-geo-alt-fill"></i> <?php echo $profile['cidade']; ?>, <?php echo $profile['estado']; ?>
                        </div>
                        
                        <!-- ===== NOVO: Atração sexual ===== -->
                        <?php if (!empty($profile['atracao'])): ?>
                            <div class="atracao-badge">
                                <i class="bi <?php echo $atracao_icons[$profile['atracao']] ?? 'bi-heart'; ?>"></i>
                                Busca: <?php echo $atracao_nomes[$profile['atracao']] ?? 'Todos'; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Vibe preferida -->
                        <?php if ($profile['vibe_preferida']): ?>
                        <div class="vibe-tag">
                            <i class="bi bi-music-note-beamed"></i>
                            <?php echo $profile['vibe_preferida']; ?>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Prévia da bio -->
                        <?php if ($profile['bio']): ?>
                        <div class="profile-bio-preview">
                            <?php echo substr($profile['bio'], 0, 70) . (strlen($profile['bio']) > 70 ? '...' : ''); ?>
                        </div>
                        <?php else: ?>
                        <div class="profile-bio-preview">
                            <em>Sem bio ainda</em>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Botões de ação -->
                        <div class="action-buttons">
                            <!-- Botão Curtir -->
                            <button class="btn-like" onclick="curtirPerfil(<?php echo $profile['id']; ?>, this)">
                                <i class="bi bi-suit-heart"></i> Curtir
                            </button>
                            
                            <!-- Botão Match -->
                            <button class="btn-match" onclick="darMatch(<?php echo $profile['id']; ?>)">
                                <i class="bi bi-lightning-charge-fill"></i> Match
                            </button>
                            
                            <!-- ===== NOVO: Botão Ver Perfil ===== -->
                            <a href="perfil_publico.php?id=<?php echo $profile['id']; ?>" class="btn-profile">
                                <i class="bi bi-person"></i> Ver
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Paginação -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination-container">
                <?php
                $query_params = $_GET;
                unset($query_params['page']);
                $base_url = 'explorar.php';
                if (!empty($query_params)) {
                    $base_url .= '?' . http_build_query($query_params) . '&';
                } else {
                    $base_url .= '?';
                }
                
                for ($i = 1; $i <= $total_pages; $i++):
                ?>
                <a href="<?php echo $base_url . 'page=' . $i; ?>"
                    class="pagination-link <?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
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

    <!-- Toast de notificação -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="notificationToast" class="toast align-items-center text-bg-dark border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body" id="toastMessage">
                    <i class="bi bi-check-circle-fill me-2" style="color: #06d6a0;"></i> Ação realizada com sucesso!
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
    (function() {
        const toastEl = document.getElementById('notificationToast');
        const toast = new bootstrap.Toast(toastEl, { delay: 2000 });

        const toggleFiltersBtn = document.getElementById('toggleFiltersBtn');
        const filtersPanel = document.getElementById('filtersPanel');

        if (toggleFiltersBtn && filtersPanel) {
            toggleFiltersBtn.addEventListener('click', () => {
                filtersPanel.classList.toggle('show');
            });
        }

        const ageRange = document.getElementById('ageRange');
        const ageValue = document.getElementById('ageValue');

        if (ageRange && ageValue) {
            ageRange.addEventListener('input', (e) => {
                ageValue.textContent = e.target.value;
            });
        }

        const filterTags = document.querySelectorAll('.filter-tag');
        filterTags.forEach(tag => {
            tag.addEventListener('click', function() {
                const radio = this.querySelector('input[type="radio"]');
                if (radio) {
                    radio.checked = true;
                    const parent = this.parentNode;
                    parent.querySelectorAll('.filter-tag').forEach(t => {
                        t.classList.remove('active');
                    });
                    this.classList.add('active');
                }
            });
        });

        const searchInput = document.getElementById('searchInput');
        let searchTimeout;

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    document.getElementById('searchForm').submit();
                }, 800);
            });
        }
    })();

    function curtirPerfil(perfilId, btn) {
        btn.style.transition = 'transform 0.15s ease';
        btn.style.transform = 'scale(1.1)';
        
        setTimeout(() => {
            btn.style.transform = 'scale(1)';
        }, 150);
        
        fetch('functions_php/curtir_perfil.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'perfil_id=' + perfilId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.action === 'adicionado') {
                    btn.innerHTML = '<i class="bi bi-suit-heart-fill"></i> Curtido';
                    btn.style.background = '#dc3545';
                    btn.style.color = 'white';
                    btn.style.border = 'none';
                    showNotification('👍 Like enviado!');
                } else {
                    btn.innerHTML = '<i class="bi bi-suit-heart"></i> Curtir';
                    btn.style.background = 'white';
                    btn.style.color = '#dc3545';
                    btn.style.border = '1px solid #e0e0e0';
                    showNotification('Like removido');
                }
            } else {
                showNotification(data.message || 'Erro ao curtir');
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            showNotification('Erro de conexão');
        });
    }

    function darMatch(perfilId) {
        console.log('Match com perfil:', perfilId);
        showNotification('Match enviado! ⚡');
    }

    function showNotification(message) {
        const toastEl = document.getElementById('notificationToast');
        const toastMessage = document.getElementById('toastMessage');
        toastMessage.innerHTML = `<i class="bi bi-check-circle-fill me-2" style="color: #06d6a0;"></i> ${message}`;
        const toast = new bootstrap.Toast(toastEl, { delay: 2000 });
        toast.show();
    }
    </script>
</body>
</html>