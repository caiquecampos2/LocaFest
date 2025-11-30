<?php
// Inclui a conexão com o banco de dados. Presume-se que 'conexao.php' define a variável $conn.
include "conexao.php"; 

// --- 1. COLETA E SANEAMENTO DE DADOS ---
$nome = trim($_POST['nome']); 
$data_nascimento = $_POST['data_nascimento']; 
$email = trim(strtolower($_POST['email'])); 
$cpf = preg_replace('/[^0-9]/', '', $_POST['cpf']); 
$senha = $_POST['senha']; 
$confirmar = $_POST['confirmar_senha']; 
$telefone = preg_replace('/[^0-9]/', '', $_POST['telefone']); 
$proprietario_input = $_POST['proprietario']; 
$aceitar_termo = $_POST['aceitar_termo'] ?? null; // NOVO campo para o termo

// --- 2. VALIDAÇÕES CRÍTICAS ---

// Verifica campos obrigatórios
if (empty($nome) || empty($data_nascimento) || empty($email) || empty($cpf) || empty($senha) || empty($telefone)) {
    echo "Preencha todos os campos obrigatórios!<br>";
    echo "<a href='cadastro.html'>Voltar</a>"; 
    exit(); 
}

// Verifica se as senhas fornecidas coincidem
if ($senha !== $confirmar) {
    echo "As senhas não coincidem!<br>";
    echo "<a href='cadastro.html'>Voltar</a>"; 
    exit();
}

// Verifica se o CPF tem 11 dígitos
if (strlen($cpf) !== 11) {
    echo "O CPF deve conter 11 dígitos!<br>";
    echo "<a href='cadastro.html'>Voltar</a>"; 
    exit();
}

// --- 3. TRATAMENTO DO CAMPO PROPRIETÁRIO ---

// Converte a string de proprietário para o valor inteiro (1 ou 0)
$proprietario = (strtoupper($proprietario_input) === 'SIM') ? 1 : 0;

// Validação se o valor de proprietário é válido (SIM ou NÃO)
$nao_values = ['NÃO', 'NAO'];
if ($proprietario !== 1 && !in_array(strtoupper($proprietario_input), $nao_values)) {
    echo "Valor inválido para proprietário! Use 'SIM' ou 'NÃO'.<br>";
    echo "<a href='cadastro.html'>Voltar</a>"; 
    exit();
}

// **CORREÇÃO: VALIDAÇÃO DO TERMO**
// Se for proprietário (1), o termo deve estar marcado ('on')
if ($proprietario == 1 && $aceitar_termo !== 'on') {
    echo "Para se cadastrar como proprietário, você deve aceitar o termo de taxa de anúncio!<br>";
    echo "<a href='cadastro.html'>Voltar</a>"; 
    exit();
}

// --- 4. VERIFICAÇÃO DE DUPLICIDADE (CPF/EMAIL) ---

$check_sql = $conn->prepare("SELECT cpf FROM usuario WHERE cpf = ? OR email = ?");
$check_sql->bind_param("ss", $cpf, $email);
$check_sql->execute();
$check_sql->store_result();

if ($check_sql->num_rows > 0) {
    echo "Erro: Já existe um usuário cadastrado com este CPF ou E-mail.<br>";
    echo "<a href='cadastro.html'>Voltar</a>";
    exit();
}
$check_sql->close();

// --- 5. INSERÇÃO NO BANCO ---

// A senha é armazenada em texto simples, o que não é seguro. Idealmente, use `password_hash()`.
$stmt = $conn->prepare("INSERT INTO usuario (cpf, nome, data_nascimento, email, telefone, senha, proprietario) 
                         VALUES (?, ?, ?, ?, ?, ?, ?)");

if (!$stmt) {
    die("Erro na preparação do SQL: " . $conn->error);
}

// O tipo 'i' para proprietário é importante, pois ele é um TINYINT (1 ou 0)
$stmt->bind_param("ssssssi", $cpf, $nome, $data_nascimento, $email, $telefone, $senha, $proprietario);

if ($stmt->execute()) {
    // Redireciona para a página de login com mensagem de sucesso
    header("Location: login.html?status=success");
} else {
    echo "Erro ao cadastrar: " . $stmt->error . "<br>";
    echo "<a href='cadastro.html'>Voltar</a>";
}

$stmt->close();
$conn->close();
?>