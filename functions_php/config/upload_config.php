<?php
// functions_php/config/upload_config.php

define('UPLOAD_DIR', __DIR__ . '/../../uploads/');
define('FOTOS_DIR', UPLOAD_DIR . 'fotos/');
define('MAX_FOTOS', 6); // Máximo de fotos por usuário
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Extensões permitidas
$extensoes_permitidas = ['jpg', 'jpeg', 'png', 'webp'];

// Criar diretórios se não existirem
if (!is_dir(FOTOS_DIR)) {
    mkdir(FOTOS_DIR, 0777, true);
}
?>