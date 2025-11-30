<?php
session_start();
include "conexao.php";

$cpf = $_POST['cpf'] ?? '';
$senha = $_POST['senha'] ?? '';

if (empty($cpf) || empty($senha)) {
    echo "Preencha CPF e senha.<br><a href='login.html'>Voltar</a>";
    exit;
}

// Limpar dados para prevenir SQL Injection
$cpf = mysqli_real_escape_string($conn, $cpf);

$sql = "SELECT * FROM usuario WHERE cpf = '$cpf'";
$result = mysqli_query($conn, $sql);

if (!$result) {
    echo "Erro no banco de dados: " . mysqli_error($conn);
    exit;
}

if (mysqli_num_rows($result) > 0) {
    $usuario = mysqli_fetch_assoc($result);

    if ($senha === $usuario['senha']) {
        // Login bem-sucedido
        $_SESSION['usuario'] = [
            'cpf' => $usuario['cpf'],
            'nome' => $usuario['nome'],
            'email' => $usuario['email'],
            'data_nascimento' => $usuario['data_nascimento'],
            'telefone' => $usuario['telefone'],
            'proprietario' => $usuario['proprietario']
        ];

        echo "<script>
            localStorage.setItem('isLoggedIn', 'true');
            localStorage.setItem('userData', JSON.stringify(" . json_encode($_SESSION['usuario']) . "));
            window.location.href = 'index.php';
        </script>";
        exit;
    } else {
        echo "Senha incorreta.<br><a href='login.html'>Tentar novamente</a>";
    }
} else {
    echo "CPF não encontrado.<br><a href='login.html'>Tentar novamente</a>";
}

mysqli_close($conn);
?>