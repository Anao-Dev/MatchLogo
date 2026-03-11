<?php
// functions_php/funcoes_email.php

require_once __DIR__ . '/config/email_config.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function enviarEmailVerificacao($email, $nome, $token) {
    $assunto = "MatchLogo - Verifique seu email";
    $link = SITE_URL . "/verificar_email.php?token=" . $token;
    
    $mensagem = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; background: #f8f9fa; margin: 0; padding: 40px; }
            .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 40px; padding: 40px; box-shadow: 0 20px 40px rgba(123,44,191,0.2); }
            .header { text-align: center; margin-bottom: 30px; }
            .header h1 { background: linear-gradient(135deg, #7B2CBF, #F72585); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-size: 32px; margin: 0; }
            .button { display: inline-block; padding: 15px 40px; background: linear-gradient(135deg, #7B2CBF, #F72585); color: white; text-decoration: none; border-radius: 60px; font-weight: bold; margin: 20px 0; transition: transform 0.2s; }
            .button:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(247,37,133,0.3); }
            .footer { text-align: center; color: #6c757d; font-size: 12px; margin-top: 30px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🎵 MatchLogo</h1>
                <h2 style='color: #343A40;'>Olá, $nome!</h2>
            </div>
            <div style='text-align: center;'>
                <p style='font-size: 16px; color: #343A40;'>Obrigado por se cadastrar no MatchLogo. Para começar a usar sua conta e encontrar pessoas com a mesma vibe, confirme seu email:</p>
                <a href='$link' class='button'>VERIFICAR MEU EMAIL</a>
                <p style='margin-top: 30px; color: #6c757d; font-size: 14px;'>Se o botão não funcionar, copie e cole este link no navegador:</p>
                <p style='background: #f8f9fa; padding: 10px; border-radius: 30px; word-break: break-all; color: #7B2CBF;'>$link</p>
                <p style='color: #6c757d; font-size: 14px;'>Este link é válido por 24 horas.</p>
            </div>
            <div class='footer'>
                <p>&copy; 2025 MatchLogo. Todos os direitos reservados.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return enviarEmailPHPMailer($email, $nome, $assunto, $mensagem);
}

function enviarEmailRecuperacao($email, $nome, $token) {
    $assunto = "MatchLogo - Recuperação de senha";
    $link = SITE_URL . "/redefinir_senha.php?token=" . $token;
    
    $mensagem = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; background: #f8f9fa; margin: 0; padding: 40px; }
            .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 40px; padding: 40px; box-shadow: 0 20px 40px rgba(123,44,191,0.2); }
            .header { text-align: center; margin-bottom: 30px; }
            .header h1 { background: linear-gradient(135deg, #7B2CBF, #F72585); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-size: 32px; margin: 0; }
            .button { display: inline-block; padding: 15px 40px; background: linear-gradient(135deg, #7B2CBF, #F72585); color: white; text-decoration: none; border-radius: 60px; font-weight: bold; margin: 20px 0; transition: transform 0.2s; }
            .button:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(247,37,133,0.3); }
            .footer { text-align: center; color: #6c757d; font-size: 12px; margin-top: 30px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🎵 MatchLogo</h1>
                <h2 style='color: #343A40;'>Olá, $nome!</h2>
            </div>
            <div style='text-align: center;'>
                <p style='font-size: 16px; color: #343A40;'>Recebemos uma solicitação para redefinir sua senha. Se foi você, clique no botão abaixo:</p>
                <a href='$link' class='button'>REDEFINIR MINHA SENHA</a>
                <p style='margin-top: 30px; color: #6c757d; font-size: 14px;'>Se o botão não funcionar, copie e cole este link no navegador:</p>
                <p style='background: #f8f9fa; padding: 10px; border-radius: 30px; word-break: break-all; color: #7B2CBF;'>$link</p>
                <p style='color: #6c757d; font-size: 14px;'>Este link é válido por 1 hora.</p>
                <p style='color: #6c757d; font-size: 14px;'>Se você não solicitou, ignore este email.</p>
            </div>
            <div class='footer'>
                <p>&copy; 2025 MatchLogo. Todos os direitos reservados.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return enviarEmailPHPMailer($email, $nome, $assunto, $mensagem);
}

function enviarEmailPHPMailer($para, $nome, $assunto, $mensagemHTML) {
    $mail = new PHPMailer(true);
    
    try {
        // Configurações do servidor (DESATIVE O DEBUG AGORA)
        $mail->isSMTP();
        $mail->Host       = EMAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = EMAIL_USER;
        $mail->Password   = EMAIL_PASS;
        $mail->SMTPSecure = 'tls';
        $mail->Port       = EMAIL_PORT;
        
        // DEBUG: desative para produção (0 = sem debug)
        $mail->SMTPDebug = 0; // Mude para 0 agora que já testou
        
        // Remetente e destinatário
        $mail->setFrom(EMAIL_FROM, EMAIL_FROM_NAME);
        $mail->addAddress($para, $nome);
        
        // Conteúdo
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $assunto;
        $mail->Body    = $mensagemHTML;
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("Erro PHPMailer: " . $mail->ErrorInfo);
        return false;
    }
}
?>