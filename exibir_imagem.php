<?php
if (isset($_GET['id']) && isset($_GET['numero'])) {
    $id_salao = $_GET['id'];
    $numero_imagem = $_GET['numero'];
    
    include 'conexao.php';
    
    $sql = "SELECT imagem1, imagem2, imagem3, imagem4 FROM salao WHERE id_salao = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_salao);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $imagem1, $imagem2, $imagem3, $imagem4);
    mysqli_stmt_fetch($stmt);
    
    // Seleciona o caminho da imagem baseada no número
    $caminho_imagem = null;
    switch($numero_imagem) {
        case 1: $caminho_imagem = $imagem1; break;
        case 2: $caminho_imagem = $imagem2; break;
        case 3: $caminho_imagem = $imagem3; break;
        case 4: $caminho_imagem = $imagem4; break;
    }
    
    if ($caminho_imagem && file_exists($caminho_imagem)) {
        // Determina o tipo MIME baseado na extensão
        $extensao = strtolower(pathinfo($caminho_imagem, PATHINFO_EXTENSION));
        $mime_types = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp'
        ];
        
        header("Content-Type: " . ($mime_types[$extensao] ?? 'image/jpeg'));
        readfile($caminho_imagem);
    } else {
        // Imagem padrão se não houver imagem
        header("Content-Type: image/jpeg");
        readfile('https://www.aspacer.com.br/wp-content/uploads/2016/10/Sal%C3%A3o-de-Eventos-01-400x266.jpg');
    }
    
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
}
?>