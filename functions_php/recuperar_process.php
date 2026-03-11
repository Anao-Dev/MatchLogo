<?php
session_start();
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/email_config.php';
require_once __DIR__ . '/funcoes_email.php';

// Limitar tentativas por IP
$ip = $_SERVER['REMOTE_ADDR'];
$tentativas_file = __DIR__ . '/../logs/tentativas_recuperacao.txt';
$tentativas = [];

if (file_exists($tentativas_file)) {
    $tentativas = json_decode(file_get_contents($tentativas_file), true) ?: [];
}

// Limpar tentativas antigas (> 15 minutos)
foreach ($tentativas as $ip_salvo => $dados) {
    if (time() - $dados['tempo'] > 900) { // 15 minutos
        unset($tentativas[$ip_salvo]);
    }
}

// Verificar se IP já tentou muitas vezes
if (isset($tentativas[$ip]) && $tentativas[$ip]['contador'] >= 3) {
    header('Location: ../recuperar_senha.php?erro=muitas_tentativas');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['recuperar'])) {
    
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Validar email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: ../recuperar_senha.php?erro=email_invalido');
        exit();
    }
    
    // Verificar se email existe
    $sql = "SELECT id, nome_completo, email_verificado FROM usuarios WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if ($user) {
        // Verificar se email foi verificado
        if ($user['email_verificado'] == 0) {
            mysqli_close($conn);
            header('Location: ../verificacao_pendente.php?email=' . urlencode($email) . '&nao_verificado=1');
            exit();
        }
        
        // Gerar token de recuperação
        $token = bin2hex(random_bytes(32));
        $expiracao = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Salvar token no banco
        $update = "UPDATE usuarios SET token_recuperacao = ?, token_recuperacao_expiracao = ? WHERE id = ?";
        $stmt_update = mysqli_prepare($conn, $update);
        mysqli_stmt_bind_param($stmt_update, "ssi", $token, $expiracao, $user['id']);
        mysqli_stmt_execute($stmt_update);
        mysqli_stmt_close($stmt_update);
        
        // Enviar email
        $enviado = enviarEmailRecuperacao($email, $user['nome_completo'], $token);
        
        // Registrar tentativa (mesmo se falhar, para evitar brute force)
        if (!isset($tentativas[$ip])) {
            $tentativas[$ip] = ['contador' => 1, 'tempo' => time()];
        } else {
            $tentativas[$ip]['contador']++;
            $tentativas[$ip]['tempo'] = time();
        }
        file_put_contents($tentativas_file, json_encode($tentativas));
        
        mysqli_close($conn);
        
        if ($enviado) {
            header('Location: ../recuperar_senha.php?enviado=1&email=' . urlencode($email));
        } else {
            header('Location: ../recuperar_senha.php?erro=envio_falhou');
        }
        exit();
        
    } else {
        mysqli_close($conn);
        
        // Registrar tentativa (email não existe - mesmo assim registra para evitar brute force)
        if (!isset($tentativas[$ip])) {
            $tentativas[$ip] = ['contador' => 1, 'tempo' => time()];
        } else {
            $tentativas[$ip]['contador']++;
            $tentativas[$ip]['tempo'] = time();
        }
        file_put_contents($tentativas_file, json_encode($tentativas));
        
        // Por segurança, mostrar mensagem genérica
        header('Location: ../recuperar_senha.php?enviado=1');
        exit();
    }
    
} else {
    header('Location: ../recuperar_senha.php');
    exit();
}
?>