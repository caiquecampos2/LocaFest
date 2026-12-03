<?php
session_start();
include "conexao.php"; 

// ------------------------------------------------------------------
// **BLOCO ESSENCIAL PARA O MENU**
// Define todas as variáveis do usuário a partir da sessão e verifica o login.
// ------------------------------------------------------------------
if (!isset($_SESSION['usuario'])) {
    header("Location: login.html");
    exit();
}

$usuario = $_SESSION['usuario'];
$usuario_logado = true;
$usuario_nome = $usuario['nome'] ?? 'Usuário';
$usuario_email = $usuario['email'] ?? '';
$data_nascimento = $usuario['data_nascimento'] ?? '';
$proprietario = $usuario['proprietario'] ?? 0;
$cpf_sessao = $usuario['cpf'];
$telefone = $usuario['telefone'] ?? '';
// ------------------------------------------------------------------

$mensagem_sucesso = null;
$mensagem_erro = null;

// --- INÍCIO DO PROCESSAMENTO DO FORMULÁRIO PADRÃO (SEM AJAX) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Coleta de dados
    $nome              = trim($_POST['nome']);
    $data_nascimento   = $_POST['data_nascimento'];
    $email             = trim(strtolower($_POST['email']));
    $telefone_form     = preg_replace('/[^0-9]/', '', $_POST['telefone']);
    // Normaliza 'SIM'/'NÃO' para 1/0
    $proprietario_input = strtoupper($_POST['proprietario']);
    $proprietario_novo = ($proprietario_input === 'SIM') ? 1 : 0;
    
    $senha             = $_POST['senha'];
    $confirmar         = $_POST['confirmar_senha'];
    $aceitar_termo     = $_POST['aceitar_termo'] ?? null; 
    
    // Validação de senhas
    if (!empty($senha) && $senha !== $confirmar) {
        $mensagem_erro = "A nova senha e a confirmação não coincidem!";
    }

    // Validação do termo de proprietário (só se estiver mudando para SIM ou se o termo for enviado)
    $proprietario_atual = $_SESSION['usuario']['proprietario'] ?? 0;
    $esta_se_tornando_proprietario = ($proprietario_novo == 1 && $proprietario_atual == 0);

    if ($esta_se_tornando_proprietario && $aceitar_termo !== 'on') {
        $mensagem_erro = "Para se tornar proprietário, você deve aceitar o termo de taxa de anúncio.";
    }

    // --- ATUALIZAÇÃO NO BANCO DE DADOS (Se não houver erros) ---
    if (is_null($mensagem_erro)) {
        
        $sql = "UPDATE usuario SET nome = ?, data_nascimento = ?, email = ?, telefone = ?, proprietario = ?";
        $params = "ssssi";
        $values = [&$nome, &$data_nascimento, &$email, &$telefone_form, &$proprietario_novo];
        
        // Se a senha foi preenchida, hash e adicione à atualização
        if (!empty($senha)) {
            $sql .= ", senha = ?";
            $params .= "s";
            $values[] = &$senha; 
        }

        $sql .= " WHERE cpf = ?";
        $params .= "s";
        $values[] = &$cpf_sessao; 

        $stmt = $conn->prepare($sql);
        
        if ($stmt && call_user_func_array([$stmt, 'bind_param'], array_merge([$params], $values))) {
            
            if ($stmt->execute()) {
                
                // Recarrega os dados do usuário na SESSION para atualizar o menu
                $sql_select = $conn->prepare("SELECT nome, email, data_nascimento, telefone, proprietario FROM usuario WHERE cpf = ?");
                $sql_select->bind_param("s", $cpf_sessao);
                $sql_select->execute();
                $result_select = $sql_select->get_result();
                
                if ($usuario_recarregado = $result_select->fetch_assoc()) {
                    // Atualiza a sessão e as variáveis PHP para o HTML
                    $_SESSION['usuario'] = array_merge($_SESSION['usuario'], $usuario_recarregado);
                    $usuario = $_SESSION['usuario'];
                    $usuario_nome = $usuario['nome'] ?? 'Usuário';
                    $proprietario = $usuario['proprietario'] ?? 0;
                    $telefone = $usuario['telefone'] ?? '';
                    $data_nascimento = $usuario['data_nascimento'] ?? '';
                }

                // Redireciona para evitar reenvio do formulário e mostrar a mensagem de sucesso
                header("Location: atualizar.php?sucesso=1");
                exit();
                
            } else {
                $mensagem_erro = "Erro ao atualizar dados: " . $stmt->error;
            }
            $stmt->close();
        } else {
             $mensagem_erro = "Erro na preparação da atualização: " . $conn->error;
        }
    }
}
// Checa se veio da URL após um redirecionamento de sucesso
if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1) {
    $mensagem_sucesso = "Dados atualizados com sucesso!";
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LocaFest - Atualizar Dados</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="icon" type="image/png" href="favicon.png">
    </head>

<body>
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
                </div>
            <div id="menu-icon">
                <i class="fas fa-bars"></i> 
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

    <main class="login-container">
        <div id="update-container">
            <h1 class="update-title">Atualizar Meus Dados</h1>

            <?php if ($mensagem_sucesso): ?>
                <div class="status-message" style="display: block; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <?= $mensagem_sucesso ?>
                </div>
            <?php elseif ($mensagem_erro): ?>
                <div class="status-message" style="display: block; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <?= $mensagem_erro ?>
                </div>
            <?php endif; ?>

            <form id="atualizar-form" action="atualizar.php" method="post">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nome">Nome completo:</label>
                        <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($usuario_nome); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="data_nascimento">Data de Nascimento:</label>
                        <input type="date" id="data_nascimento" name="data_nascimento" value="<?php echo htmlspecialchars($data_nascimento); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">E-mail:</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($usuario_email); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="telefone">Telefone:</label>
                        <input type="tel" id="telefone" name="telefone" value="<?php echo htmlspecialchars($telefone); ?>" placeholder="(xx) xxxxx-xxxx" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="cpf">CPF (Não pode ser alterado):</label>
                    <input type="text" id="cpf" name="cpf" value="<?php echo htmlspecialchars($cpf_sessao); ?>" readonly required>
                </div>

                <div class="form-group">
                    <label for="proprietario">Você é proprietário de salões de festa?</label>
                    <select id="proprietario" name="proprietario">
                        <option value="NÃO" <?php echo ($proprietario == 0) ? 'selected' : ''; ?>>NÃO</option>
                        <option value="SIM" <?php echo ($proprietario == 1) ? 'selected' : ''; ?>>SIM</option>
                    </select>
                </div>

                <div class="form-group" id="termo-proprietario-container" style="display: <?php echo ($proprietario == 1) ? 'block' : 'none'; ?>">
                    <label>
                        <input type="checkbox" name="aceitar_termo" value="on" <?php echo ($proprietario == 1) ? 'checked' : ''; ?>>
                        Eu aceito o termo de taxa mensal de anúncio para proprietários.
                    </label>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="nova_senha">Nova Senha (opcional):</label>
                        <input type="password" id="nova_senha" name="senha" placeholder="Deixe em branco para manter a atual">
                    </div>
                    <div class="form-group">
                        <label for="confirmar_senha">Confirmar Nova Senha:</label>
                        <input type="password" id="confirmar_senha" name="confirmar_senha" placeholder="Confirme a nova senha">
                    </div>
                </div>

                <button type="submit" class="btn-update">Atualizar</button>
            </form>
            
            <br>
            <a href="index.php" class="btn-update" style="display: block; text-align: center; text-decoration: none; padding: 12px;">
                Voltar para Home
            </a>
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
    // Sincroniza o status de login e dados do usuário com o localStorage
    const usuarioLogado = <?php echo $usuario_logado ? 'true' : 'false'; ?>;
    
    <?php if($usuario_logado): ?>
    const userData = <?= json_encode([
        'cpf' => $cpf_sessao,
        'nome' => $usuario_nome,
        'email' => $usuario_email,
        'data_nascimento' => $data_nascimento,
        'telefone' => $telefone,
        'proprietario' => $proprietario
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    localStorage.setItem('isLoggedIn', 'true');
    localStorage.setItem('userData', JSON.stringify(userData));
    <?php else: ?>
    localStorage.removeItem('isLoggedIn');
    localStorage.removeItem('userData');
    <?php endif; ?>

    // Lógica para mostrar/esconder o termo ao mudar o select de Proprietário
    document.addEventListener('DOMContentLoaded', function() {
        const selectProprietario = document.getElementById('proprietario');
        const termoContainer = document.getElementById('termo-proprietario-container');
        const termoCheckbox = termoContainer ? termoContainer.querySelector('input[name="aceitar_termo"]') : null;

        function toggleTermo() {
            if (selectProprietario.value.toUpperCase() === 'SIM') {
                termoContainer.style.display = 'block';
                if (termoCheckbox) termoCheckbox.setAttribute('required', 'required');
            } else {
                termoContainer.style.display = 'none';
                if (termoCheckbox) {
                    termoCheckbox.removeAttribute('required');
                }
            }
        }

        if (selectProprietario && termoContainer) {
            toggleTermo(); 
            selectProprietario.addEventListener('change', toggleTermo);
        }
    });
    </script>
    
    <script src="main.js"></script>
    <script src="atualizar.js"></script>
</body>
</html>
