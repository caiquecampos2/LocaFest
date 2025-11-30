<?php
// cancelar_reserva.php

include 'conexao.php';
session_start();

// 1. Verificação de Login
if (!isset($_SESSION['usuario'])) {
    header("Location: login.html");
    exit();
}

$cpf_logado = $_SESSION['usuario']['cpf'];
$id_reserva = $_GET['id'] ?? null;

if (!$id_reserva || !is_numeric($id_reserva)) {
    header("Location: minhas_reservas.php?status=invalida");
    exit();
}

// 2. Segurança: Verificar se a reserva pertence ao usuário logado
$sql_check = "SELECT id_reserva FROM reserva WHERE id_reserva = ? AND cpf = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("is", $id_reserva, $cpf_logado);
$stmt_check->execute();
$result_check = $stmt_check->get_result();
$reserva_info = $result_check->fetch_assoc();
$stmt_check->close();

if (!$reserva_info) {
    // Reserva não encontrada ou não pertence ao usuário
    header("Location: minhas_reservas.php?status=invalida");
    exit();
}

// 3. EXCLUIR PERMANENTEMENTE a reserva do banco de dados
$sql_delete = "DELETE FROM reserva WHERE id_reserva = ?";
$stmt_delete = $conn->prepare($sql_delete);
$stmt_delete->bind_param("i", $id_reserva);

if ($stmt_delete->execute()) {
    $stmt_delete->close();
    $conn->close();
    // Redireciona com sucesso
    header("Location: minhas_reservas.php?status=cancelado");
    exit();
} else {
    $stmt_delete->close();
    $conn->close();
    // Redireciona com erro
    header("Location: minhas_reservas.php?status=erro_cancelar");
    exit();
}
?>