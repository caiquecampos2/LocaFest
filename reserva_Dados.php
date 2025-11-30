<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.html");
    exit();
}

// Se o formulário foi enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Captura os dados vindos do formulário
    $id_salao = $_POST['id_salao'];
    $cpf = $_POST['cpf'];
    $data_reserva = $_POST['data_reserva'];
    $data_inicio = $_POST['data_inicio'];
    $data_fim = $_POST['data_fim'];
    $custo = $_POST['custo'];

    // Verifica se todos os dados foram preenchidos
    if (empty($id_salao) || empty($cpf) || empty($data_reserva) || empty($data_inicio) || empty($data_fim) || empty($custo)) {
        die("Erro: Dados incompletos para salvar a reserva.");
    }

    // Garante que o custo seja número
    $custo = floatval($custo);

    // Prepara o comando SQL
    $sql = "INSERT INTO reserva (id_salao, cpf, data_reserva, data_inicio, data_fim, custo) 
            VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        die("Erro na preparação do SQL: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "issssd", $id_salao, $cpf, $data_reserva, $data_inicio, $data_fim, $custo);

    // Executa a inserção
    if (mysqli_stmt_execute($stmt)) {
        // Exibe mensagem de sucesso estilizada
        echo "
        <html lang='pt-br'>
        <head>
            <meta charset='UTF-8'>
            <link rel='stylesheet' href='style.css'>
            <title>Reserva Confirmada - LocaFest</title>
        </head>
        <body>
            <div class='confirmacao-container'>
                <div class='success-icon'><i class='fas fa-check-circle'></i></div>
                <h1>Reserva Realizada com Sucesso!</h1>
                <div class='resumo-reserva'>
                    <p><strong>Data da Reserva:</strong> $data_reserva</p>
                    <p><strong>Início:</strong> $data_inicio</p>
                    <p><strong>Saída:</strong> $data_fim</p>
                    <p><strong>Valor Total:</strong> R$ " . number_format($custo, 2, ',', '.') . "</p>
                    <p class='status-pendente'>Status: Aguardando confirmação do anunciante</p>
                </div>
                <a href='pagamnento.php' class='btn-voltar'>Ir para o pagemanto</a>
            </div>

            <script src='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/js/all.min.js'></script>
        </body>
        </html>";
    } else {
        echo "Erro ao salvar reserva: " . mysqli_error($conn);
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
} else {
    header("Location: procura.php");
    exit();
}
?>