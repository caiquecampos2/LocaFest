<?php
include 'conexao.php';
session_start();

function formatarTipoSalao($tipo) {
    $formatacoes = [
        'area-verde' => 'Área Verde',
        'chacara' => 'Chácara',
        'espaco-gourmet' => 'Espaço Gourmet',
        'salao-festas' => 'Salão de Festas'
    ];
    
    return $formatacoes[$tipo] ?? ucwords(str_replace('-', ' ', $tipo));
}

// ------------------------------------------------------------------
// VERIFICAÇÃO DE SESSÃO E VARIÁVEIS DO USUÁRIO
// ------------------------------------------------------------------
if (!isset($_SESSION['usuario'])) {
    // Redireciona para a página de login
    header("Location: login.html");
    exit();
}

if (!isset($_SESSION['usuario'])) {
    $usuario_logado = false;
    $usuario_nome = '';
    $usuario_email = '';
    $data_nascimento = '';
    $proprietario = 0;
    $cpf_logado = null; 
} else {
    $usuario_logado = true;
    $usuario_nome = $_SESSION['usuario']['nome'] ?? 'Usuário';
    $usuario_email = $_SESSION['usuario']['email'] ?? '';
    $data_nascimento = $_SESSION['usuario']['data_nascimento'] ?? '';
    $proprietario = $_SESSION['usuario']['proprietario'] ?? 0;

    $cpf_logado = preg_replace('/[^0-9]/', '', $_SESSION['usuario']['cpf'] ?? '');
}

$sql = "SELECT s.*, u.nome AS proprietario_nome 
        FROM salao s 
        JOIN usuario u ON s.cpf = u.cpf
        WHERE s.disponibilidade = 1";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="icon" type="image/png" href="favicon.png">
    <title>Estou Procurando - LocaFest</title>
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
<?php if ($proprietario == 1): ?>
                    <a href="reservas_recebidas.php" class="menu-option">
                         <i class="fas fa-store" style="margin-right: 10px; color: #d8d8d8ff;"></i>
                        <span>Minhas Vendas</span>
                    </a>
                <?php endif; ?>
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

    <main class="search-container">
        <div class="search-filters">
            <h2>Encontre o espaço ideal</h2>
            <form method="GET" action="procura.php">
                <div class="filters-grid">
                    <div class="form-group">
                        <label for="tipo-busca">Tipo de espaço:</label>
                        <select id="tipo-busca" name="tipo">
                            <option value="">Todos os tipos</option>
                            <option value="area-verde" <?= (isset($_GET['tipo']) && $_GET['tipo'] == 'area-verde') ? 'selected' : '' ?>>Área Verde</option>
                            <option value="chacara" <?= (isset($_GET['tipo']) && $_GET['tipo'] == 'chacara') ? 'selected' : '' ?>>Chácara</option>
                            <option value="espaco-gourmet" <?= (isset($_GET['tipo']) && $_GET['tipo'] == 'espaco-gourmet') ? 'selected' : '' ?>>Espaço Gourmet</option>
                            <option value="salao-festas" <?= (isset($_GET['tipo']) && $_GET['tipo'] == 'salao-festas') ? 'selected' : '' ?>>Salão de Festas</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="localizacao-busca">Localização:</label>
                        <input type="text" id="localizacao-busca" name="localizacao" placeholder="Endereço" value="<?= $_GET['localizacao'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label for="capacidade-busca">Capacidade mínima:</label>
                        <input type="number" id="capacidade-busca" name="capacidade" placeholder="Nº de pessoas" value="<?= $_GET['capacidade'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label for="preco-busca">Preço máximo:</label>
                        <input type="number" id="preco-busca" name="preco_maximo" placeholder="R$" value="<?= $_GET['preco_maximo'] ?? '' ?>">
                    </div>
                </div>
                <button type="submit" class="btn-anunciar" style="margin-top: 15px;">Buscar</button>
            </form>
        </div>

         <div class="results-grid">
            <?php
            
            $sql = "SELECT * FROM salao WHERE disponibilidade = 1";
            $params = [];
            $types = "";

            if (isset($_GET['tipo']) && !empty($_GET['tipo'])) {
                $sql .= " AND tipo_salao = ?";
                $params[] = $_GET['tipo'];
                $types .= "s";
            }

            if (isset($_GET['localizacao']) && !empty($_GET['localizacao'])) {
                $sql .= " AND endereco LIKE ?";
                $params[] = "%" . $_GET['localizacao'] . "%";
                $types .= "s";
            }

            if (isset($_GET['capacidade']) && !empty($_GET['capacidade'])) {
                $sql .= " AND capacidade >= ?";
                $params[] = $_GET['capacidade'];
                $types .= "i";
            }

            if (isset($_GET['preco_maximo']) && !empty($_GET['preco_maximo'])) {
                $sql .= " AND preco <= ?";
                $params[] = $_GET['preco_maximo'];
                $types .= "d";
            }

            $stmt = mysqli_prepare($conn, $sql);

            if (!$stmt) {
                die("Erro na preparação da query: " . mysqli_error($conn));
            }

            if (!empty($params)) {
                mysqli_stmt_bind_param($stmt, $types, ...$params);
            }

            if (!mysqli_stmt_execute($stmt)) {
                die("Erro na execução da query: " . mysqli_error($conn));
            }

            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) > 0) {
                while ($salao = mysqli_fetch_assoc($result)) {
             
                    $preco_formatado = number_format($salao['preco'], 2, ',', '.');

                    $tem_imagem = !empty($salao['imagem1']);
                    $imagem_src = $tem_imagem ? "exibir_imagem.php?id=" . $salao['id_salao'] . "&numero=1" : "https://www.aspacer.com.br/wp-content/uploads/2016/10/Sal%C3%A3o-de-Eventos-01-400x266.jpg";

                    $is_proprietario = isset($_SESSION['usuario']) && 
                                      $_SESSION['usuario']['cpf'] == $salao['cpf'];
                    
                    $alugueis_query = "SELECT COUNT(*) as total FROM reserva WHERE id_salao = ? AND statusreserva IN ('Pendente', 'Confirmada')";
                    $stmt_alugueis = mysqli_prepare($conn, $alugueis_query);
                    mysqli_stmt_bind_param($stmt_alugueis, "i", $salao['id_salao']);
                    mysqli_stmt_execute($stmt_alugueis);
                    $result_alugueis = mysqli_stmt_get_result($stmt_alugueis);
                    $alugueis_data = mysqli_fetch_assoc($result_alugueis);
                    $tem_alugueis = $alugueis_data['total'] > 0;
                    mysqli_stmt_close($stmt_alugueis);

                    echo '
                    <div class="result-card">
                        <div class="card-image">
                            <img src="' . $imagem_src . '" alt="' . formatarTipoSalao($salao['tipo_salao']) . '">';
                    
                    // CORREÇÃO AQUI: adicionado show-options
                    if ($is_proprietario) {
                        echo '
                            <div class="card-options show-options">
                                <button class="options-btn" onclick="toggleMenu(event, ' . $salao['id_salao'] . ')">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div class="options-menu" id="menu-' . $salao['id_salao'] . '">
                                    <a href="editar_salao.php?id=' . $salao['id_salao'] . '" class="menu-option">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>';
                        
                        if (!$tem_alugueis) {
                            echo '<a href="#" onclick="confirmarExclusao(' . $salao['id_salao'] . ', event)" class="menu-option delete-option">
                                    <i class="fas fa-trash"></i> Excluir
                                  </a>';
                        } else {
                            echo '<a href="#" class="menu-option disabled-option" title="Não é possível excluir salão com reservas ativas">
                                    <i class="fas fa-trash"></i> Excluir
                                  </a>';
                        }
                        
                        echo '
                                </div>
                            </div>';
                    }
                    
                    echo '
                        </div>
                        <div class="card-content">
                            <h3 class="card-title">' . htmlspecialchars(formatarTipoSalao($salao['tipo_salao'])) . '</h3>
                            <div class="card-details">
                                <p><i class="fas fa-map-marker-alt"></i> ' . htmlspecialchars($salao['endereco']) . '</p>
                                <p><i class="fas fa-users"></i> Até ' . $salao['capacidade'] . ' pessoas</p>
                                <p><i class="fas fa-expand-arrows-alt"></i> ' . $salao['tamanho'] . 'm²</p>
                            </div>
                            <div class="card-price">A partir de R$ ' . $preco_formatado . '</div>
                            <button class="btn-details" onclick="verDetalhes(' . $salao['id_salao'] . ')">Ver detalhes</button>
                        </div>
                    </div>';
                }
            } else {
                echo '<div class="no-results">
                    <h3>Nenhum salão encontrado</h3>
                    <p>Tente ajustar os filtros da sua busca.</p>
                </div>';
            }

            mysqli_stmt_close($stmt);
            mysqli_close($conn);
            ?>
        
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
        <?php if (isset($_SESSION['usuario'])): ?>
            localStorage.setItem('userData', JSON.stringify({
                nome: '<?= addslashes($usuario_nome) ?>',
                email: '<?= addslashes($usuario_email) ?>',
                data_nascimento: '<?= addslashes($data_nascimento) ?>',
                proprietario: <?= $proprietario ?>
            }));
            localStorage.setItem('isLoggedIn', 'true');
        <?php else: ?>
            localStorage.removeItem('isLoggedIn');
            localStorage.removeItem('userData');
        <?php endif; ?>
    </script>

    <script src="procura.js"></script>
    <script src="main.js"></script>
</body>

</html>