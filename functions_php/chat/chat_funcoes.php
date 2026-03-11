<?php
// functions_php/chat/chat_funcoes.php

function criarOuObterConversa($conn, $usuario1_id, $usuario2_id) {
    // Garantir que usuario1_id seja o menor para consistência
    $menor = min($usuario1_id, $usuario2_id);
    $maior = max($usuario1_id, $usuario2_id);
    
    // Verificar se conversa já existe
    $sql = "SELECT id FROM conversas 
            WHERE (usuario1_id = ? AND usuario2_id = ?) 
               OR (usuario1_id = ? AND usuario2_id = ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iiii", $menor, $maior, $maior, $menor);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        mysqli_stmt_close($stmt);
        return $row['id'];
    }
    mysqli_stmt_close($stmt);
    
    // Criar nova conversa
    $insert = "INSERT INTO conversas (usuario1_id, usuario2_id) VALUES (?, ?)";
    $stmt = mysqli_prepare($conn, $insert);
    mysqli_stmt_bind_param($stmt, "ii", $menor, $maior);
    mysqli_stmt_execute($stmt);
    $conversa_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    
    return $conversa_id;
}

function formatarTempoMensagem($timestamp) {
    $agora = time();
    $msg_time = strtotime($timestamp);
    $diferenca = $agora - $msg_time;
    
    if ($diferenca < 60) {
        return 'agora mesmo';
    } elseif ($diferenca < 3600) {
        $minutos = floor($diferenca / 60);
        return $minutos . ' min' . ($minutos > 1 ? 's' : '');
    } elseif ($diferenca < 86400) {
        return date('H:i', $msg_time);
    } elseif ($diferenca < 172800) {
        return 'ontem às ' . date('H:i', $msg_time);
    } else {
        return date('d/m/Y', $msg_time);
    }
}
?>