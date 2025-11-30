<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['proprietario'] != 1) {
    die("Acesso negado ou você não é um proprietário.");
}

$id_salao = $_GET['id'] ?? null;
$cpf_logado = $_SESSION['usuario']['cpf'];

if (!$id_salao) {
    die("ID do salão não fornecido.");
}

$sql_check = "SELECT cpf, imagem1, imagem2, imagem3, imagem4 FROM salao WHERE id_salao = ?";
$stmt_check = mysqli_prepare($conn, $sql_check);
mysqli_stmt_bind_param($stmt_check, "i", $id_salao);
mysqli_stmt_execute($stmt_check);
$result_check = mysqli_stmt_get_result($stmt_check);
$salao_info = mysqli_fetch_assoc($result_check);
mysqli_stmt_close($stmt_check);

if (!$salao_info) {
    die("Salão não encontrado.");
}

if ($salao_info['cpf'] !== $cpf_logado) {
    die("Você não tem permissão para excluir este anúncio.");
}

// LINHA 33 CORRIGIDA: Mudança de 'status' para 'statusreserva'
$sql_check_reservas = "SELECT id_reserva FROM reserva WHERE id_salao = ? AND statusreserva IN ('Pendente', 'Confirmada')";
$stmt_check_reservas = mysqli_prepare($conn, $sql_check_reservas);
mysqli_stmt_bind_param($stmt_check_reservas, "i", $id_salao);
mysqli_stmt_execute($stmt_check_reservas);
$result_reservas = mysqli_stmt_get_result($stmt_check_reservas);

if (mysqli_num_rows($result_reservas) > 0) {

    mysqli_stmt_close($stmt_check_reservas);
    
    // Manutenção da correção anterior
    header("Location: procura.php?statusreserva=erro_reserva"); 
    exit();
}
mysqli_stmt_close($stmt_check_reservas); 

for ($i = 1; $i <= 4; $i++) {
    $caminho = $salao_info["imagem{$i}"];
    if ($caminho && file_exists($caminho)) {
        unlink($caminho);
    }
}


$sql_delete = "DELETE FROM salao WHERE id_salao = ?";
$stmt_delete = mysqli_prepare($conn, $sql_delete);
mysqli_stmt_bind_param($stmt_delete, "i", $id_salao);

if (mysqli_stmt_execute($stmt_delete)) {
    
    echo "<script>alert('Anúncio excluído com sucesso!'); window.location.href='procura.php';</script>";
} else {
    echo "<script>alert('Erro ao excluir anúncio: " . mysqli_error($conn) . "'); window.location.href='procura.php';</script>";
}

mysqli_stmt_close($stmt_delete);
mysqli_close($conn);
?>