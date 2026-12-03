<?php
include 'conexao.php';
session_start();

// VERIFICA SE O USUÁRIO ESTÁ LOGADO 
if (!isset($_SESSION['usuario'])) {
    header("Location: login.html");
    exit();
}

$usuario = $_SESSION['usuario'];
$cpf = $usuario['cpf'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Captura os campos
    $tipo_salao = $_POST['tipoAmbiente'];
    $descricao = $_POST['outrasInformacoes'];
    $capacidade = (int)$_POST['capacidade'];
    $tamanho = $_POST['tamanho'];
    $comodos = $_POST['comodosBanheiros'];
    $endereco = $_POST['localizacao'];
    
    // Formata os preços
    $preco_semana = floatval(str_replace(['R$', '.', ','], ['', '', '.'], $_POST['precoSemana']));
    $preco_fim_semana = floatval(str_replace(['R$', '.', ','], ['', '', '.'], $_POST['precoFimDeSemana']));
    
    $disponibilidade = 1;

    // Salva as imagens na raiz do projeto, sem criar uma pasta de uploads.
    $caminhos_imagens = array_fill(1, 4, null);

    $tipos_permitidos = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];
    
    for ($i = 1; $i <= 4; $i++) {
        $field_name = 'imageUpload' . $i;
        
        if (isset($_FILES[$field_name]) && $_FILES[$field_name]['error'] == 0) {
            $file = $_FILES[$field_name];

            $tipo_imagem = mime_content_type($file['tmp_name']);
            if (isset($tipos_permitidos[$tipo_imagem]) && $file['size'] <= 2 * 1024 * 1024) {
                $novo_nome = 'upload_' . uniqid('', true) . '_' . $i . '.' . $tipos_permitidos[$tipo_imagem];
                $caminho_destino = __DIR__ . DIRECTORY_SEPARATOR . $novo_nome;

                if (move_uploaded_file($file['tmp_name'], $caminho_destino)) {
                    $caminhos_imagens[$i] = $novo_nome;
                } else {
                    error_log("Erro ao salvar imagem $i.");
                }
            } else {
                error_log("Imagem $i inválida ou maior que 2 MB.");
            }
        }
    }

    // Prepara a query
    $sql = "INSERT INTO salao (cpf, tipo_salao, descricao, capacidade, tamanho, comodos, endereco, preco, preco_fim_semana, disponibilidade, imagem1, imagem2, imagem3, imagem4)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        $error = mysqli_error($conn);
        error_log("❌ Erro na preparação: " . $error);
        die("Erro na preparação: " . $error);
    }

    // s=string, i=integer, d=double
    $bind = mysqli_stmt_bind_param(
        $stmt,
        "sssisssddissss",
        $cpf,              // s
        $tipo_salao,       // s
        $descricao,        // s
        $capacidade,       // i
        $tamanho,          // s
        $comodos,          // s
        $endereco,         // s
        $preco_semana,     // d
        $preco_fim_semana, // d
        $disponibilidade,  // i
        $caminhos_imagens[1], // s
        $caminhos_imagens[2], // s
        $caminhos_imagens[3], // s
        $caminhos_imagens[4]  // s
    );

    if (!$bind) {
        $error = mysqli_error($conn);
        error_log("❌ Erro no bind: " . $error);
        die("Erro no bind: " . $error);
    }

    // Executa
    if (mysqli_stmt_execute($stmt)) {
        $id_salao = mysqli_insert_id($conn);
        error_log("🎉 Salão cadastrado com SUCESSO! ID: " . $id_salao);
        
        echo "<script>
            alert('Salão cadastrado com sucesso! ID: {$id_salao}');
            window.location.href = 'index.php';
        </script>";
    } else {
        $erro = mysqli_error($conn);
        error_log("❌ Erro ao executar query: " . $erro);
        echo "<script>
            alert('Erro ao cadastrar salão: {$erro}');
            history.back();
        </script>";
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
}
?>