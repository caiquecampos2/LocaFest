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

    // Processa imagens - SALVANDO EM PASTA
    $caminhos_imagens = array_fill(1, 4, null);
    
    // Cria pasta de uploads se não existir
    if (!file_exists('uploads')) {
        mkdir('uploads', 0777, true);
    }
    
    for ($i = 1; $i <= 4; $i++) {
        $field_name = 'imageUpload' . $i;
        
        if (isset($_FILES[$field_name]) && $_FILES[$field_name]['error'] == 0) {
            $file = $_FILES[$field_name];
            
            // Verifica se é uma imagem
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            
            if (in_array($file['type'], $allowed_types)) {
                // Limita tamanho (2MB)
                if ($file['size'] <= 4 * 2048 * 2048) {
                    // Gera nome único para o arquivo
                    $novo_nome = uniqid() . '_' . $i . '.' . $file_extension;
                    $caminho_destino = 'uploads/' . $novo_nome;
                    
                    // Move o arquivo para a pasta de uploads
                    if (move_uploaded_file($file['tmp_name'], $caminho_destino)) {
                        $caminhos_imagens[$i] = $caminho_destino;
                        error_log("✅ Imagem $i salva: " . $caminho_destino);
                    } else {
                        error_log("❌ Erro ao mover imagem $i");
                    }
                } else {
                    error_log("⚠️ Imagem $i muito grande: " . $file['size'] . " bytes");
                }
            } else {
                error_log("❌ Tipo de imagem $i inválido: " . $file['type']);
            }
        } else {
            $error = $_FILES[$field_name]['error'] ?? 'N/A';
            error_log("ℹ️ Imagem $i não enviada ou com erro: " . $error);
        }
    }

    // DEBUG: Verificar caminhos das imagens
    error_log("📁 Caminhos das imagens:");
    foreach($caminhos_imagens as $i => $caminho) {
        error_log("Imagem $i: " . ($caminho ?? 'NULL'));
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

    // CORREÇÃO: Tipo do bind_param CORRETO
    // s=string, i=integer, d=double
    $bind = mysqli_stmt_bind_param(
        $stmt,
        "sssisssddsssss",  // 10 strings + 1 inteiro + 2 doubles = 13 parâmetros
        $cpf,              // s
        $tipo_salao,       // s
        $descricao,        // s
        $capacidade,       // i
        $tamanho,          // s
        $comodos,          // s
        $endereco,         // s
        $preco_semana,     // d
        $preco_fim_semana, // d
        $disponibilidade,  // s (tinyint como string)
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