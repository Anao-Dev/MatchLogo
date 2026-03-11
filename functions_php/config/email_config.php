<?php
// php/config/email_config.php

// Configurações de email (use SMTP do seu provedor)
// Exemplo com Gmail (você precisa gerar uma senha de app)
define('EMAIL_HOST', 'smtp.gmail.com');
define('EMAIL_PORT', 587);
define('EMAIL_USER', 'match.logo21@gmail.com'); // Seu email
define('EMAIL_PASS', 'tler ciec lurf tncu'); // Senha de app do Gmail
define('EMAIL_FROM', 'match.logo21@gmail.com');
define('EMAIL_FROM_NAME', 'MatchLogo');
define('MODO_EMAIL', 'smtp'); // Envia emails reais

// URL base do site
define('SITE_URL', 'http://localhost/MatchLogo');
?>