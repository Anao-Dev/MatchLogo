<?php
// php/config/database.php
$host = 'localhost';
$user = 'root';        // usuário padrão XAMPP
$password = '';        // senha padrão XAMPP é vazia
$database = 'matchlogo_db';

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Erro de conexão: " . mysqli_connect_error());
}

// Definir charset para UTF-8
mysqli_set_charset($conn, "utf8mb4");
?>