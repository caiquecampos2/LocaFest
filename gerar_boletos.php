<?php
// Inclui o arquivo que estabelece a conexão e define $conn
include 'conexao.php'; 

// Script que deve rodar todo dia 5 útil de cada mês (via cron job)
// A função AGORA recebe a variável $conn como argumento.
function gerarBoletosMensais($conn) {
    // 1. Buscar todos os proprietários com salões ativos
    $sql = "SELECT DISTINCT u.cpf, u.nome, u.email, 
                   COUNT(s.id_salao) as total_saloes
            FROM usuario u 
            JOIN salao s ON u.cpf = s.cpf 
            WHERE u.proprietario = 1 
            AND s.disponibilidade = 1
            GROUP BY u.cpf, u.nome, u.email";
    
    // Agora o mysqli_query utiliza o objeto $conn
    $result = mysqli_query($conn, $sql); 
    
    // Verifica se a consulta retornou algum erro
    if (!$result) {
        error_log("Erro na consulta SQL: " . mysqli_error($conn));
        return; // Sai da função em caso de erro
    }

    while ($proprietario = mysqli_fetch_assoc($result)) {
        // Usando o valor R$ 79,90 sugerido no nosso último papo. Você pode ajustar.
        $valor_por_salao = 79.90; 
        $valor_total = $proprietario['total_saloes'] * $valor_por_salao;
        
        // 2. Gerar boleto (aqui você integraria com API de boletos)
        $boleto_data = [
            'cpf' => $proprietario['cpf'],
            'nome' => $proprietario['nome'],
            'email' => $proprietario['email'],
            'valor' => $valor_total,
            // A data de vencimento deve ser o 5º dia útil após o cron rodar
            'vencimento' => date('Y-m-d', strtotime('+5 weekdays')), 
            'descricao' => "Taxa de anúncio Premium - {$proprietario['total_saloes']} salão(ões)"
        ];
        
        // 3. Enviar email com o boleto
        // Você precisará definir $conn como global ou passá-lo para a função
        // se a função enviarBoletoEmail também usar o banco.
        enviarBoletoEmail($boleto_data); 
    }
}

function enviarBoletoEmail($dados) {
    // Esta função pode ser melhorada com PHPMailer ou outra biblioteca
    $para = $dados['email'];
    $assunto = "LocaFest - Boleto Mensal de Anúncios";
    $mensagem = "
    Olá {$dados['nome']},
    
    Segue seu boleto referente à taxa de anúncios do mês:
    
    Valor: R$ " . number_format($dados['valor'], 2, ',', '.') . "
    Vencimento: " . date('d/m/Y', strtotime($dados['vencimento'])) . "
    Descrição: {$dados['descricao']}
    
    O boleto será disponibilizado em nosso sistema.
    
    Atenciosamente,
    Equipe LocaFest
    ";
    
    // Usar mail() - Verifique se a função mail está configurada no seu servidor
    mail($para, $assunto, $mensagem, "From: boletos@locafest.com");
}

// Executar apenas se for chamado via linha de comando
if (php_sapi_name() === 'cli') {
    // Aqui passamos a variável $conn, que foi definida pelo 'include'
    gerarBoletosMensais($conn); 
    echo "Boletos gerados com sucesso!\n";
    
    // Boa prática: fechar a conexão no final
    mysqli_close($conn); 
}
?>