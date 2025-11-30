<?php
session_start();
include "conexao.php";

if (!isset($_SESSION['usuario']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.html");
    exit();
}

$cpf_logado = $_SESSION['usuario']['cpf'];

$id_salao = intval($_POST['id_salao'] ?? 0);
$data_reserva = $_POST['data_reserva'] ?? '';
$data_reserva_final = $_POST['data_reserva_final'] ?? '';
$metodo_pagamento = $_POST['metodo_pagamento'] ?? '';
$tipo_cartao = $_POST['tipo_cartao'] ?? '';
$parcelas = intval($_POST['parcelas'] ?? 1);

// PEGAR TOTAL (pode vir como preco_total ou total_geral)
$preco_total = floatval($_POST['preco_total'] ?? ($_POST['total_geral'] ?? 0));

// Validar dados
if (!$id_salao || !$data_reserva || !$data_reserva_final) {
    header("Location: detalhes_salao.php?id=$id_salao&erro=datas_invalidas");
    exit();
}

$dt_inicio = DateTime::createFromFormat('Y-m-d', $data_reserva);
$dt_fim = DateTime::createFromFormat('Y-m-d', $data_reserva_final);

if (!$dt_inicio || !$dt_fim || $dt_fim < $dt_inicio) {
    header("Location: detalhes_salao.php?id=$id_salao&erro=datas_invalidas");
    exit();
}

// VERIFICAR SE O USUÁRIO É DONO DO IMÓVEL
$sql_owner = "SELECT cpf FROM salao WHERE id_salao = ?";
$stmt_owner = $conn->prepare($sql_owner);
$stmt_owner->bind_param("i", $id_salao);
$stmt_owner->execute();
$owner = $stmt_owner->get_result()->fetch_assoc();
$stmt_owner->close();

if ($owner && $owner['cpf'] === $cpf_logado) {
    header("Location: detalhes_salao.php?id=$id_salao&erro=proprietario");
    exit();
}

// VERIFICAR SE O PERÍODO JÁ ESTÁ RESERVADO
$sql_check = "SELECT id_reserva FROM reserva 
              WHERE id_salao = ? 
              AND data_reserva <= ? 
              AND data_reserva_final >= ?";

$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("iss", $id_salao, $data_reserva_final, $data_reserva);
$stmt_check->execute();
$res = $stmt_check->get_result();
$stmt_check->close();

if ($res->num_rows > 0) {
    header("Location: detalhes_salao.php?id=$id_salao&erro=reservado");
    exit();
}

/*
    INSERT FINAL COM preco_total
    8 placeholders = 8 variáveis no bind_param
*/
$sql_insert = "INSERT INTO reserva
(cpf, id_salao, data_reserva, data_reserva_final, preco_total, metodo_pagamento, tipo_cartao, parcelas, contrato, statusreserva)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 'Confirmada')";

$stmt_insert = $conn->prepare($sql_insert);
$stmt_insert->bind_param(
    "sissdssi",
    $cpf_logado,   // s
    $id_salao,    // i
    $data_reserva,       // s
    $data_reserva_final, // s
    $preco_total,        // d
    $metodo_pagamento,   // s
    $tipo_cartao,        // s
    $parcelas            // i
);

if ($stmt_insert->execute()) {
    $stmt_insert->close();
    header("Location: minhas_reservas.php?sucesso=1");
    exit();
} else {
    $stmt_insert->close();
    header("Location: detalhes_salao.php?id=$id_salao&erro=db_fail");
    exit();
}

$conn->close();
?>
