<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/upload_config.php';

// Verificar se usuário está logado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não logado']);
    exit();
}

$usuario_id = $_SESSION['user_id'];
$acao = isset($_POST['acao']) ? $_POST['acao'] : '';

// ============================================
// LISTAR FOTOS DO USUÁRIO
// ============================================
if ($acao == 'listar') {
    $sql = "SELECT id, foto_path, ordem FROM fotos_usuario 
            WHERE usuario_id = ? ORDER BY ordem ASC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $usuario_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $fotos = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $fotos[] = [
            'id' => $row['id'],
            'url' => '/MatchLogo/uploads/fotos/' . $row['foto_path'],
            'ordem' => $row['ordem']
        ];
    }
    
    echo json_encode(['success' => true, 'fotos' => $fotos]);
    exit();
}

// ============================================
// UPLOAD DE NOVA FOTO
// ============================================
if ($acao == 'upload') {
    // Verificar número de fotos atual
    $count_sql = "SELECT COUNT(*) as total FROM fotos_usuario WHERE usuario_id = ?";
    $count_stmt = mysqli_prepare($conn, $count_sql);
    mysqli_stmt_bind_param($count_stmt, "i", $usuario_id);
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $count_row = mysqli_fetch_assoc($count_result);
    $total_fotos = $count_row['total'];
    
    if ($total_fotos >= MAX_FOTOS) {
        echo json_encode(['success' => false, 'message' => 'Limite máximo de ' . MAX_FOTOS . ' fotos atingido']);
        exit();
    }
    
    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] != 0) {
        echo json_encode(['success' => false, 'message' => 'Erro no upload do arquivo']);
        exit();
    }
    
    $arquivo = $_FILES['foto'];
    $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    
    // Validar extensão
    if (!in_array($extensao, $extensoes_permitidas)) {
        echo json_encode(['success' => false, 'message' => 'Formato não permitido. Use JPG, PNG ou WEBP']);
        exit();
    }
    
    // Validar tamanho
    if ($arquivo['size'] > MAX_FILE_SIZE) {
        echo json_encode(['success' => false, 'message' => 'Arquivo muito grande. Máximo 5MB']);
        exit();
    }
    
    // Gerar nome único
    $nome_arquivo = uniqid() . '_' . $usuario_id . '.' . $extensao;
    $destino = FOTOS_DIR . $nome_arquivo;
    
    // Mover arquivo
    if (move_uploaded_file($arquivo['tmp_name'], $destino)) {
        // Inserir no banco
        $insert_sql = "INSERT INTO fotos_usuario (usuario_id, foto_path, ordem) VALUES (?, ?, ?)";
        $insert_stmt = mysqli_prepare($conn, $insert_sql);
        $nova_ordem = $total_fotos; // Última posição
        mysqli_stmt_bind_param($insert_stmt, "isi", $usuario_id, $nome_arquivo, $nova_ordem);
        
        if (mysqli_stmt_execute($insert_stmt)) {
            $foto_id = mysqli_insert_id($conn);
            echo json_encode([
                'success' => true,
                'message' => 'Foto enviada com sucesso!',
                'foto' => [
                    'id' => $foto_id,
                    'url' => '/MatchLogo/uploads/fotos/' . $nome_arquivo,
                    'ordem' => $nova_ordem
                ]
            ]);
        } else {
            unlink($destino); // Apagar arquivo se falhar no banco
            echo json_encode(['success' => false, 'message' => 'Erro ao salvar no banco de dados']);
        }
        mysqli_stmt_close($insert_stmt);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao salvar arquivo']);
    }
    exit();
}

// ============================================
// REORDENAR FOTOS
// ============================================
if ($acao == 'reordenar') {
    $ordens = isset($_POST['ordens']) ? json_decode($_POST['ordens'], true) : [];
    
    if (empty($ordens)) {
        echo json_encode(['success' => false, 'message' => 'Nenhuma ordem fornecida']);
        exit();
    }
    
    mysqli_begin_transaction($conn);
    
    try {
        foreach ($ordens as $item) {
            $foto_id = (int)$item['id'];
            $nova_ordem = (int)$item['ordem'];
            
            // Verificar se a foto pertence ao usuário
            $check_sql = "SELECT id FROM fotos_usuario WHERE id = ? AND usuario_id = ?";
            $check_stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($check_stmt, "ii", $foto_id, $usuario_id);
            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);
            
            if (mysqli_stmt_num_rows($check_stmt) > 0) {
                $update_sql = "UPDATE fotos_usuario SET ordem = ? WHERE id = ?";
                $update_stmt = mysqli_prepare($conn, $update_sql);
                mysqli_stmt_bind_param($update_stmt, "ii", $nova_ordem, $foto_id);
                mysqli_stmt_execute($update_stmt);
                mysqli_stmt_close($update_stmt);
            }
            mysqli_stmt_close($check_stmt);
        }
        
        mysqli_commit($conn);
        echo json_encode(['success' => true, 'message' => 'Ordem atualizada com sucesso!']);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => 'Erro ao reordenar fotos']);
    }
    exit();
}

// ============================================
// EXCLUIR FOTO
// ============================================
if ($acao == 'excluir') {
    $foto_id = isset($_POST['foto_id']) ? (int)$_POST['foto_id'] : 0;
    
    if ($foto_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID inválido']);
        exit();
    }
    
    // Buscar caminho da foto
    $select_sql = "SELECT foto_path FROM fotos_usuario WHERE id = ? AND usuario_id = ?";
    $select_stmt = mysqli_prepare($conn, $select_sql);
    mysqli_stmt_bind_param($select_stmt, "ii", $foto_id, $usuario_id);
    mysqli_stmt_execute($select_stmt);
    $select_result = mysqli_stmt_get_result($select_stmt);
    $foto = mysqli_fetch_assoc($select_result);
    mysqli_stmt_close($select_stmt);
    
    if (!$foto) {
        echo json_encode(['success' => false, 'message' => 'Foto não encontrada']);
        exit();
    }
    
    // Excluir do banco
    $delete_sql = "DELETE FROM fotos_usuario WHERE id = ? AND usuario_id = ?";
    $delete_stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($delete_stmt, "ii", $foto_id, $usuario_id);
    
    if (mysqli_stmt_execute($delete_stmt)) {
        // Apagar arquivo físico
        $caminho_arquivo = FOTOS_DIR . $foto['foto_path'];
        if (file_exists($caminho_arquivo)) {
            unlink($caminho_arquivo);
        }
        echo json_encode(['success' => true, 'message' => 'Foto excluída com sucesso!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao excluir foto']);
    }
    mysqli_stmt_close($delete_stmt);
    exit();
}

// ============================================
// DEFINIR COMO FOTO PRINCIPAL (PERFIL)
// ============================================
if ($acao == 'definir_principal') {
    $foto_id = isset($_POST['foto_id']) ? (int)$_POST['foto_id'] : 0;
    
    if ($foto_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID inválido']);
        exit();
    }
    
    // Buscar caminho da foto
    $select_sql = "SELECT foto_path FROM fotos_usuario WHERE id = ? AND usuario_id = ?";
    $select_stmt = mysqli_prepare($conn, $select_sql);
    mysqli_stmt_bind_param($select_stmt, "ii", $foto_id, $usuario_id);
    mysqli_stmt_execute($select_stmt);
    $select_result = mysqli_stmt_get_result($select_stmt);
    $foto = mysqli_fetch_assoc($select_result);
    mysqli_stmt_close($select_stmt);
    
    if (!$foto) {
        echo json_encode(['success' => false, 'message' => 'Foto não encontrada']);
        exit();
    }
    
    // Atualizar foto de perfil na tabela usuarios
    $update_sql = "UPDATE usuarios SET foto_perfil = ? WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($update_stmt, "si", $foto['foto_path'], $usuario_id);
    
    if (mysqli_stmt_execute($update_stmt)) {
        $_SESSION['user_foto'] = $foto['foto_path'];
        echo json_encode(['success' => true, 'message' => 'Foto de perfil atualizada!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao atualizar foto de perfil']);
    }
    mysqli_stmt_close($update_stmt);
    exit();
}

echo json_encode(['success' => false, 'message' => 'Ação inválida']);
mysqli_close($conn);
?>