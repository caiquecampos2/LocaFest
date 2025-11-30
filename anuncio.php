<?php
include 'conexao.php';
session_start();
// Inicia a sessão se ainda não estiver iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'conexao.php';

// 1. Verifica se é Proprietário
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['proprietario'] != 1) {
    header("Location: index.php");
    exit();
}

// Variáveis de sessão para o menu
$usuario = $_SESSION['usuario'];
$proprietario = $usuario['proprietario'] ?? 0;
$cpf_dono = $usuario['cpf'];
$usuario_nome = $usuario['nome'];
$usuario_email = $usuario['email'];
$data_nascimento = $usuario['data_nascimento'];

// FUNÇÃO PARA CORRIGIR O NOME
function formatarTipoSalao($tipo) {
    $formatacoes = [
        'area-verde' => 'Área Verde',
        'chacara' => 'Chácara',
        'espaco-gourmet' => 'Espaço Gourmet',
        'salao-festas' => 'Salão de Festas'
    ];
    return $formatacoes[$tipo] ?? ucwords(str_replace('-', ' ', $tipo));
}

// 2. BUSCAR RESERVAS
$sql = "SELECT 
            r.id_reserva, 
            r.data_reserva, 
            r.data_reserva_final,
            r.preco_total,
            r.statusreserva,
            s.tipo_salao, 
            s.imagem1,
            u.nome AS nome_cliente, 
            u.telefone AS telefone_cliente,
            u.email AS email_cliente
        FROM reserva r
        JOIN salao s ON r.id_salao = s.id_salao
        JOIN usuario u ON r.cpf = u.cpf
        WHERE s.cpf = ? 
        ORDER BY r.id_reserva DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $cpf_dono);
$stmt->execute();
$result = $stmt->get_result();
$reservas_recebidas = $result->fetch_all(MYSQLI_ASSOC);


// VERIFICA SE O USUÁRIO ESTÁ LOGADO 
if (!isset($_SESSION['usuario'])) {
    // Redireciona para a página de login
    header("Location: login.html");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LocaFest - Anuncie</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="icon" type="image/png" href="favicon.png">
</head>

<body>
     <div vw class="enabled">
    <div vw-access-button class="active"></div>
    <div vw-plugin-wrapper>
      <div class="vw-plugin-top-wrapper"></div>
    </div>
  </div>
  <script src="https://vlibras.gov.br/app/vlibras-plugin.js"></script>
  <script>
    new window.VLibras.Widget('https://vlibras.gov.br/app');
  </script>
    <header>
        <div class="container-header">
            <img src="logo.png" class="logo" alt="Locafest">
            <nav>
                <a href="index.php">Home</a>
                <a href="procura.php">Estou Procurando</a>
                <?php if (isset($_SESSION['usuario']) && $_SESSION['usuario']['proprietario'] == 1): ?>
                    <a href="anuncio.php">Quero Anunciar</a>
                     <a href="reservas_recebidas.php">Vendas</a>
                <?php endif; ?>
            </nav>
            <div id="auth-buttons">
                <a class="login-btn" href="login.html">Login</a>
                <img id="menu-icon" src="https://www.svgrepo.com/show/509382/menu.svg" alt="Menu"
                    style="display:none; cursor:pointer;">
            </div>
        </div>
    </header>

    <aside id="side-menu">
        <div id="logged-in-menu">
            <div class="menu-content">
                <center>
                    <h2 class="oi">Minha conta</h2>
                </center>
                <div class="user-info">
                    <img src="perfil.png" alt="Ícone de usuário" class="user-icon">
                    <span class="user-name">Seu Nome</span>
                </div>
                <div class="user-data">
                    <center><span class="label">Nasc:</span>
                        <span id="user-birthdate" class="value"></span>
                    </center>
                </div>
                <div class="user-data">
                    <center><span class="label">Email:</span>
                        <span id="user-email" class="value"></span>
                    </center>
                </div>
                <div class="user-data">
                    <center><span class="label">Status:</span>
                        <span id="user-status" class="value"></span>
                    </center>
                </div>


                <a href="atualizar.php" class="menu-option">
                    <img src="edicao.png" alt="Ícone de edição">
                    <span>Atualizar meus dados</span>
                </a>

                <a href="minhas_reservas.php" class="menu-option">
                    <img src="reserva.png" alt="Ícone de reserva">
                    <span>Minhas Reservas</span>
                </a>
                <?php if ($proprietario == 1): ?>
                    <a href="reservas_recebidas.php" class="menu-option">
                         <i class="fas fa-store" style="margin-right: 10px; color: #d8d8d8ff;"></i>
                        <span>Minhas Vendas</span>
                    </a>
                <?php endif; ?>

                <a href="atualizar.php" id="logout-option" class="menu-option">
                    <img src="sair.png" alt="Ícone de sair">
                    <span>Sair</span>
                </a>
            </div>
        </div>

        <div id="logged-out-menu" style="display:none;">
            <div class="menu-content">
                <h2>Menu</h2>
                <a href="login.html" class="menu-option">
                    <img src="https://www.svgrepo.com/show/507914/login-3.svg" alt="Ícone de login">
                    <span>Entrar</span>
                </a>
            </div>
        </div>
    </aside>

    <main class="anuncio-container">
        <div class="anuncio-box">
            <h1>Anuncie seu imóvel</h1>
            <form id="anuncio-form" action="anunciar.php" method="post" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="tipoAmbiente">Tipo de ambiente:</label>
                        <select id="tipoAmbiente" name="tipoAmbiente">
                            <option value="">Selecione o tipo de ambiente</option>
                            <option value="area-verde">Área Verde</option>
                            <option value="chacara">Chácara</option>
                            <option value="espaco-gourmet">Espaço Gourmet</option>
                            <option value="salao-festas">Salão de Festas</option>
                        </select>
                    </div>
                </div>



                <div class="form-group">
                    <label>Faça upload das imagens do seu salão (até 4):</label>
                    <div class="upload-grid">
                        <div class="upload-box" id="upload-box-1">
                            <input type="file" id="imageUpload1" name="imageUpload1" accept="image/*"
                                class="file-input">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>Clique para adicionar imagem</span>
                            <img src="" alt="Preview">
                            <button type="button" class="remove-image">&times;</button>
                        </div>
                        <div class="upload-box" id="upload-box-2">
                            <input type="file" id="imageUpload2" name="imageUpload2" accept="image/*"
                                class="file-input">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>Clique para adicionar imagem</span>
                            <img src="" alt="Preview">
                            <button type="button" class="remove-image">&times;</button>
                        </div>
                        <div class="upload-box" id="upload-box-3">
                            <input type="file" id="imageUpload3" name="imageUpload3" accept="image/*"
                                class="file-input">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>Clique para adicionar imagem</span>
                            <img src="" alt="Preview">
                            <button type="button" class="remove-image">&times;</button>
                        </div>
                        <div class="upload-box" id="upload-box-4">
                            <input type="file" id="imageUpload4" name="imageUpload4" accept="image/*"
                                class="file-input">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>Clique para adicionar imagem</span>
                            <img src="" alt="Preview">
                            <button type="button" class="remove-image">&times;</button>
                        </div>
                    </div>
                </div>



                <div class="form-row">
                    <div class="form-group">
                        <label for="precoSemana">Preço Segunda à Quinta:</label>
                        <input type="text" id="precoSemana" name="precoSemana" placeholder="Ex: R$ 1.200,00">
                    </div>
                    <div class="form-group">
                        <label for="precoFimDeSemana">Preço Fins de semana e feriados:</label>
                        <input type="text" id="precoFimDeSemana" name="precoFimDeSemana" placeholder="Ex: R$ 2.000,00">
                    </div>
                </div>

                <div class="form-row form-row-dupla">
                    <div class="form-group">
                        <label for="tamanho">Tamanho (m²):</label>
                        <input type="text" id="tamanho" name="tamanho" placeholder="Digite o tamanho">
                    </div>
                    <div class="form-group">
                        <label for="capacidade">Capacidade (pessoas):</label>
                        <input type="text" id="capacidade" name="capacidade" placeholder="Digite aqui">
                    </div>
                </div>


                <div class="form-group">
                    <label for="comodosBanheiros">Cômodos e Banheiros:</label>
                    <input type="text" id="comodosBanheiros" name="comodosBanheiros" placeholder="Digite a quantidade">
                </div>

                <div class="form-group">
                    <label for="localizacao">Localização:</label>
                    <textarea id="localizacao" name="localizacao" placeholder="Digite o endereço completo"
                        rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label for="outrasInformacoes">Outras informações:</label>
                    <textarea id="outrasInformacoes" name="outrasInformacoes"
                        placeholder="Digite informações adicionais" rows="3"></textarea>
                </div>

                <button type="submit" class="btn-anunciar">Anunciar</button>
            </form>
        </div>
    </main>

    <footer>
        <div class="rodape">
            <span>E-mail: suporte@locafest.com.br</span>
            <span>© 2025 LocaFest Todos os direitos reservados.</span>
            <span>WhatsApp: (14) 99999-9999</span>
        </div>
    </footer>
    <script src="main.js"></script>
    <script src="anunciar.js"></script>

</body>

</html>