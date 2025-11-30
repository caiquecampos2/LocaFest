<?php
header('Content-Type: application/json');
session_start();
include('conexao.php');

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario'])) {
    echo json_encode(['status' => 'error', 'message' => 'Usuário não logado.']);
    exit();
}

// ... Recebe os dados do POST (nome, email, etc.)
// ... Lógica para verificar a senha atual e criptografar a nova
// ... Lógica para atualizar a tabela 'usuario' no banco de dados

// Depois que a atualização der sucesso:
$cpf = $_SESSION['usuario']['cpf']; // Pega o CPF do usuário logado
$stmt = $conn->prepare("SELECT * FROM usuario WHERE cpf = ?"); // Busca os dados atualizados
$stmt->bind_param("s", $cpf);
$stmt->execute();
$resultado = $stmt->get_result();
$usuario_atualizado = $resultado->fetch_assoc();

// Retorna os novos dados do usuário para o JavaScript
echo json_encode(['status' => 'success', 'userData' => $usuario_atualizado]);

exit();

?>