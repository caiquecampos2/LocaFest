<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['proprietario'] != 1) {
    header("Location: login.html");
    exit();
}

$id_salao = $_GET['id'] ?? null;
$cpf_logado = $_SESSION['usuario']['cpf'];

if (!$id_salao) {
    die("ID do salão não fornecido.");
}

$sql = "SELECT * FROM salao WHERE id_salao = ? AND cpf = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "is", $id_salao, $cpf_logado);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$salao = mysqli_fetch_assoc($result);

if (!$salao) {
    die("Salão não encontrado ou você não tem permissão para editá-lo.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tipo_salao = $_POST['tipoAmbiente'];
    $descricao = $_POST['outrasInformacoes'];
    $capacidade = (int)$_POST['capacidade'];
    $tamanho = $_POST['tamanho'];
    $comodos = $_POST['comodosBanheiros'];
    $endereco = $_POST['localizacao'];
    
    $preco_semana = floatval(str_replace(['R$', '.', ','], ['', '', '.'], $_POST['precoSemana']));
    $preco_fim_semana = floatval(str_replace(['R$', '.', ','], ['', '', '.'], $_POST['precoFimDeSemana']));
    
    $caminhos_imagens = [
        1 => $salao['imagem1'],
        2 => $salao['imagem2'], 
        3 => $salao['imagem3'],
        4 => $salao['imagem4']
    ];
    $imagens_antigas = [];
    $imagens_novas = [];
    
    for ($i = 1; $i <= 4; $i++) {
        $field_name = 'imageUpload' . $i;
        
        if (isset($_FILES[$field_name]) && $_FILES[$field_name]['error'] == 0) {
            $file = $_FILES[$field_name];
            
            $tipo_imagem = mime_content_type($file['tmp_name']);
            $tipos_permitidos = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp'
            ];

            if (isset($tipos_permitidos[$tipo_imagem]) && $file['size'] <= 2 * 1024 * 1024) {
                $imagem_anterior = $caminhos_imagens[$i]
                    ? __DIR__ . DIRECTORY_SEPARATOR . basename($caminhos_imagens[$i])
                    : null;

                $novo_nome = 'upload_' . uniqid('', true) . '_' . $i . '.' . $tipos_permitidos[$tipo_imagem];
                $caminho_destino = __DIR__ . DIRECTORY_SEPARATOR . $novo_nome;
                
                if (move_uploaded_file($file['tmp_name'], $caminho_destino)) {
                    if ($imagem_anterior && is_file($imagem_anterior)) {
                        $imagens_antigas[] = $imagem_anterior;
                    }
                    $caminhos_imagens[$i] = $novo_nome;
                    $imagens_novas[] = $caminho_destino;
                } else {
                    error_log("Erro ao salvar imagem $i durante a edição do salão.");
                }
            }
        }
    }
    
    $sql_update = "UPDATE salao SET 
                    tipo_salao = ?, 
                    descricao = ?, 
                    capacidade = ?, 
                    tamanho = ?, 
                    comodos = ?, 
                    endereco = ?, 
                    preco = ?, 
                    preco_fim_semana = ?,
                    imagem1 = ?, 
                    imagem2 = ?, 
                    imagem3 = ?, 
                    imagem4 = ?
                  WHERE id_salao = ? AND cpf = ?";
    
    $stmt_update = mysqli_prepare($conn, $sql_update);
    mysqli_stmt_bind_param($stmt_update, "ssisssddssssis", 
        $tipo_salao, $descricao, $capacidade, $tamanho, $comodos, $endereco,
        $preco_semana, $preco_fim_semana,
        $caminhos_imagens[1], $caminhos_imagens[2], $caminhos_imagens[3], $caminhos_imagens[4],
        $id_salao, $cpf_logado
    );
    
    if (mysqli_stmt_execute($stmt_update)) {
        foreach ($imagens_antigas as $imagem_antiga) {
            unlink($imagem_antiga);
        }
        echo "<script>alert('Salão atualizado com sucesso!'); window.location.href = 'procura.php';</script>";
    } else {
        foreach ($imagens_novas as $imagem_nova) {
            unlink($imagem_nova);
        }
        echo "<script>alert('Erro ao atualizar salão: " . mysqli_error($conn) . "');</script>";
    }
    
    mysqli_stmt_close($stmt_update);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

$usuario_logado = true;
$usuario_nome = $_SESSION['usuario']['nome'] ?? 'Usuário';
$usuario_email = $_SESSION['usuario']['email'] ?? '';
$data_nascimento = $_SESSION['usuario']['data_nascimento'] ?? '';
$proprietario = $_SESSION['usuario']['proprietario'] ?? 0;
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Salão - LocaFest</title>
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
    
    <?php if ($proprietario == 1): ?>
        <a href="anuncio.php">Quero Anunciar</a>
        <a href="reservas_recebidas.php">Vendas</a>
    <?php endif; ?>
</nav>
            <div id="auth-buttons">
                <?php if($usuario_logado): ?>
                    <img id="menu-icon" src="https://www.svgrepo.com/show/509382/menu.svg" alt="Menu" style="cursor:pointer; width: 30px; height: 30px;">
                <?php else: ?>
                    <a class="login-btn" href="login.html">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <aside id="side-menu">
        <?php if($usuario_logado): ?>
        <div id="logged-in-menu">
            <div class="menu-content">
                <center>
                    <h2 class="oi">Minha conta</h2>
                </center>
                <div class="user-info">
                    <img src="perfil.png" alt="Ícone de usuário" class="user-icon">
                    <span class="user-name"><?= htmlspecialchars($usuario_nome) ?></span>
                </div>
                <div class="user-data">
                    <center><span class="label">Nasc:</span>
                        <span class="value"><?= htmlspecialchars($data_nascimento) ?></span>
                    </center>
                </div>
                <div class="user-data">
                    <center><span class="label">Email:</span>
                        <span class="value"><?= htmlspecialchars($usuario_email) ?></span>
                    </center>
                </div>
                <div class="user-data">
                    <center><span class="label">Status:</span>
                        <span class="value">
                            <?= $proprietario == 1 ? 'Proprietário' : 'Usuário' ?>
                        </span>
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

                <a href="logout.php" id="logout-option" class="menu-option">
                    <img src="sair.png" alt="Ícone de sair">
                    <span>Sair</span>
                </a>
            </div>
        </div>
        <?php else: ?>
        <div id="logged-out-menu">
            <div class="menu-content">
                <h2>Menu</h2>
                <a href="login.html" class="menu-option">
                    <img src="https://www.svgrepo.com/show/507914/login-3.svg" alt="Ícone de login">
                    <span>Entrar</span>
                </a>
            </div>
        </div>
        <?php endif; ?>
    </aside>
    
    <main class="anuncio-container">
        <div class="anuncio-box">
            <h1>Editar Anúncio</h1>
            <form id="anuncio-form" action="editar_salao.php?id=<?= $id_salao ?>" method="post" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="tipoAmbiente">Tipo de ambiente:</label>
                        <select id="tipoAmbiente" name="tipoAmbiente">
                            <option value="">Selecione o tipo de ambiente</option>
                            <option value="area-verde" <?= $salao['tipo_salao'] == 'area-verde' ? 'selected' : '' ?>>Área Verde</option>
                            <option value="chacara" <?= $salao['tipo_salao'] == 'chacara' ? 'selected' : '' ?>>Chácara</option>
                            <option value="espaco-gourmet" <?= $salao['tipo_salao'] == 'espaco-gourmet' ? 'selected' : '' ?>>Espaço Gourmet</option>
                            <option value="salao-festas" <?= $salao['tipo_salao'] == 'salao-festas' ? 'selected' : '' ?>>Salão de Festas</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Imagens do salão (até 4):</label>
                    <div class="upload-grid">
                        <?php for ($i = 1; $i <= 4; $i++): ?>
                            <div class="upload-box" id="upload-box-<?= $i ?>">
                                <input type="file" id="imageUpload<?= $i ?>" name="imageUpload<?= $i ?>" accept="image/*" class="file-input">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <span>Clique para alterar imagem</span>
                                <?php if (!empty($salao["imagem$i"])): ?>
                                    <img src="exibir_imagem.php?id=<?= $id_salao ?>&numero=<?= $i ?>" alt="Preview">
                                    <button type="button" class="remove-image">&times;</button>
                                <?php else: ?>
                                    <img src="" alt="Preview">
                                    <button type="button" class="remove-image">&times;</button>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="precoSemana">Preço Segunda à Quinta:</label>
                        <input type="text" id="precoSemana" name="precoSemana" placeholder="Ex: R$ 1.200,00" value="R$ <?= number_format($salao['preco'], 2, ',', '.') ?>">
                    </div>
                    <div class="form-group">
                        <label for="precoFimDeSemana">Preço Fins de semana e feriados:</label>
                        <input type="text" id="precoFimDeSemana" name="precoFimDeSemana" placeholder="Ex: R$ 2.000,00" value="R$ <?= number_format($salao['preco_fim_semana'], 2, ',', '.') ?>">
                    </div>
                </div>

                <div class="form-row form-row-dupla">
                    <div class="form-group">
                        <label for="tamanho">Tamanho (m²):</label>
                        <input type="text" id="tamanho" name="tamanho" placeholder="Digite o tamanho" value="<?= htmlspecialchars($salao['tamanho']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="capacidade">Capacidade (pessoas):</label>
                        <input type="text" id="capacidade" name="capacidade" placeholder="Digite aqui" value="<?= htmlspecialchars($salao['capacidade']) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="comodosBanheiros">Cômodos e Banheiros:</label>
                    <input type="text" id="comodosBanheiros" name="comodosBanheiros" placeholder="Digite a quantidade" value="<?= htmlspecialchars($salao['comodos']) ?>">
                </div>

                <div class="form-group">
                    <label for="localizacao">Localização:</label>
                    <textarea id="localizacao" name="localizacao" placeholder="Digite o endereço completo" rows="3"><?= htmlspecialchars($salao['endereco']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="outrasInformacoes">Outras informações:</label>
                    <textarea id="outrasInformacoes" name="outrasInformacoes" placeholder="Digite informações adicionais" rows="3"><?= htmlspecialchars($salao['descricao']) ?></textarea>
                </div>

                <button type="submit" class="btn-anunciar">Atualizar Anúncio</button>
                <a href="procura.php" class="btn-update" style="display: block; text-align: center; margin-top: 10px; background: #f4f4e4; color: #387559; border: 2px solid #387559;">Cancelar</a>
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

    <script>
        // Dados do usuário para JavaScript
        const usuarioLogado = <?php echo $usuario_logado ? 'true' : 'false'; ?>;
        const userData = {
            nome: '<?php echo addslashes($usuario_nome); ?>',
            email: '<?php echo addslashes($usuario_email); ?>',
            data_nascimento: '<?php echo addslashes($data_nascimento); ?>',
            proprietario: <?php echo $proprietario; ?>
        };
        
        if (usuarioLogado) {
            localStorage.setItem('isLoggedIn', 'true');
            localStorage.setItem('userData', JSON.stringify(userData));
        } else {
            localStorage.removeItem('isLoggedIn');
            localStorage.removeItem('userData');
        }
    </script>

    <script src="anunciar.js"></script>
    <script src="main.js"></script>
</body>
</html>