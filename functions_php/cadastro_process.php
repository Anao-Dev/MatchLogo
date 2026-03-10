<?php
// php/cadastro_process.php
session_start();
require_once 'config/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cadastrar'])) {
    
    $nome_completo = mysqli_real_escape_string($conn, $_POST['nome_completo']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $data_nasc = $_POST['data_nasc'];
    $genero = $_POST['genero'];
    $cidade = mysqli_real_escape_string($conn, $_POST['cidade']);
    $estado = $_POST['estado'];
    $senha = $_POST['senha'];
    $confirmar_senha = $_POST['confirmar_senha'];
    $termos = isset($_POST['termos']) ? 1 : 0;
    
    // Validações
    $errors = [];
    
    if (empty($nome_completo) || empty($email) || empty($data_nasc) || empty($genero) || empty($cidade) || empty($estado) || empty($senha)) {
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
    
    // Verificar se email já existe
    $check_email = "SELECT id FROM usuarios WHERE email = ?";
    $stmt = mysqli_prepare($conn, $check_email);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        $errors[] = "email_exists";
    }
    mysqli_stmt_close($stmt);
    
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
    
    // Inserir no banco
    $sql = "INSERT INTO usuarios (nome_completo, email, data_nasc, genero, cidade, estado, senha, foto_perfil) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssssssss", $nome_completo, $email, $data_nasc, $genero, $cidade, $estado, $senha_hash, $foto_nome);
    
    if (mysqli_stmt_execute($stmt)) {
        header('Location: ../login.php?success=cadastro');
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