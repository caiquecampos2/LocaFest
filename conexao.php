<?php
$server = "localhost:3306";
$user = "root";
$pass = "";
$bd = "locafest";

// Conectar ao banco de dados
$conn = new mysqli($server, $user, $pass, $bd);

// Verificar se houve erro na conexão
if ($conn->connect_error) {
    die("Conexão falhou: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>