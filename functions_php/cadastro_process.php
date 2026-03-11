<?php
session_start();
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/email_config.php';
require_once __DIR__ . '/funcoes_email.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cadastrar'])) {
    
    $nome_completo = mysqli_real_escape_string($conn, $_POST['nome_completo']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $data_nasc = $_POST['data_nasc'];
    $genero = $_POST['genero'];
    $atracao = $_POST['atracao'];
    $cidade = mysqli_real_escape_string($conn, $_POST['cidade']);
    $estado = $_POST['estado'];
    $senha = $_POST['senha'];
    $confirmar_senha = $_POST['confirmar_senha'];
    $termos = isset($_POST['termos']) ? 1 : 0;
    
    // Validações
    $errors = [];
    
    if (empty($nome_completo) || empty($email) || empty($data_nasc) || empty($genero) || empty($atracao) || empty($cidade) || empty($estado) || empty($senha)) {
        $errors[] = "empty";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "invalid_email";
    }
    
    if ($senha !== $confirmar_senha) {
        $errors[] = "password_mismatch";
    }
    
    if (strlen($senha) < 6) {
        $errors[] = "weak_password";
    }
    
    if (!$termos) {
        $errors[] = "terms";
    }
    
    // Verificar se email já existe (mesmo não verificado)
    $check_email = "SELECT id FROM usuarios WHERE email = ?";
    $stmt = mysqli_prepare($conn, $check_email);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        $errors[] = "email_exists";
    }
    mysqli_stmt_close($stmt);
    
    // Verificar tentativas de cadastro do mesmo IP (anti-spam)
    $ip = $_SERVER['REMOTE_ADDR'];
    $check_ip = "SELECT COUNT(*) as total FROM tentativas_verificacao WHERE ip = ? AND ultima_tentativa > DATE_SUB(NOW(), INTERVAL 1 HOUR)";
    $stmt_ip = mysqli_prepare($conn, $check_ip);
    mysqli_stmt_bind_param($stmt_ip, "s", $ip);
    mysqli_stmt_execute($stmt_ip);
    $result_ip = mysqli_stmt_get_result($stmt_ip);
    $row_ip = mysqli_fetch_assoc($result_ip);
    mysqli_stmt_close($stmt_ip);
    
    if ($row_ip['total'] > 5) {
        $errors[] = "too_many_attempts";
    }
    
    // Se houver erros, redireciona
    if (!empty($errors)) {
        $error_str = implode(',', $errors);
        header("Location: ../cadastro.php?error=" . $error_str);
        exit();
    }
    
    // Upload da foto (opcional)
    $foto_nome = null;
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] == 0) {
        $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $extensoes_permitidas) && $_FILES['foto_perfil']['size'] <= 5 * 1024 * 1024) {
            $foto_nome = uniqid() . '.' . $ext;
            $destino = '../uploads/perfil/' . $foto_nome;
            
            if (!is_dir('../uploads/perfil/')) {
                mkdir('../uploads/perfil/', 0777, true);
            }
            
            move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $destino);
        } else {
            header('Location: ../cadastro.php?error=file');
            exit();
        }
    }
    
    // Hash da senha
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
    
    // Gerar token de verificação
    $token_verificacao = bin2hex(random_bytes(32));
    $token_expiracao = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    // Inserir no banco
    $sql = "INSERT INTO usuarios (nome_completo, email, data_nasc, genero, atracao, cidade, estado, senha, foto_perfil, email_verificado, token_verificacao, token_expiracao) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sssssssssss", 
        $nome_completo, $email, $data_nasc, $genero, $atracao, $cidade, $estado, $senha_hash, $foto_nome, $token_verificacao, $token_expiracao
    );
    
    if (mysqli_stmt_execute($stmt)) {
    // DEBUG - REMOVER DEPOIS
    $debug_file = __DIR__ . '/../logs/debug_cadastro.txt';
    $debug_msg = date('Y-m-d H:i:s') . " - Cadastro realizado: $email\n";
    file_put_contents($debug_file, $debug_msg, FILE_APPEND);
    
    // Registrar tentativa
    $log_ip = "INSERT INTO tentativas_verificacao (email, ip) VALUES (?, ?) ON DUPLICATE KEY UPDATE tentativas = tentativas + 1, ultima_tentativa = NOW()";
    $stmt_log = mysqli_prepare($conn, $log_ip);
    mysqli_stmt_bind_param($stmt_log, "ss", $email, $ip);
    mysqli_stmt_execute($stmt_log);
    mysqli_stmt_close($stmt_log);
    
    // Enviar email de verificação
    $email_enviado = enviarEmailVerificacao($email, $nome_completo, $token_verificacao);
    
    // DEBUG
    $debug_msg = "Email enviado? " . ($email_enviado ? "SIM" : "NÃO") . "\n";
    file_put_contents($debug_file, $debug_msg, FILE_APPEND);
    
        header('Location: ../verificacao_pendente.php?email=' . urlencode($email));
        exit();
    } else {
        header('Location: ../cadastro.php?error=db');
        exit();
    }
    
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    
} else {
    header('Location: ../cadastro.php');
    exit();
}
?>