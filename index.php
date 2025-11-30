<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    $usuario_logado = false;
    $usuario_nome = '';
    $usuario_email = '';
    $data_nascimento = '';
    $proprietario = 0;
} else {
    $usuario_logado = true;
    $usuario_nome = $_SESSION['usuario']['nome'] ?? 'Usuário';
    $usuario_email = $_SESSION['usuario']['email'] ?? '';
    $data_nascimento = $_SESSION['usuario']['data_nascimento'] ?? '';
    $proprietario = $_SESSION['usuario']['proprietario'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <title>LocaFest - Quem Somos</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <link rel="icon" type="image/png" href="favicon.png">
</head>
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
<body>
    <header>
        <div class="container-header">
            <img src="logo.png" class="logo" alt="Locafest">
            <nav>
    <a href="index.php">Home</a>
    <a href="procura.php">Estou Procurando</a>
    
    <?php if ($proprietario == 1): ?>
        <a href="anuncio.php">Quero Anunciar</a>
       
    <?php endif; ?>
</nav>
            <div id="auth-buttons">
                <?php if($usuario_logado): ?>
                    
                    <img id="menu-icon" src="https://www.svgrepo.com/show/509382/menu.svg" alt="Menu" style="cursor:pointer;">
                <?php else: ?>
                    <a class="login-btn" href="login.html">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

   <aside id="side-menu">
    <?php if($usuario_logado): ?>
    <!-- Usuário logado -->
    <div id="logged-in-menu">
        <div class="menu-content">
            <center><h2 class="oi">Minha conta</h2></center>
            <div class="user-info">
                <img src="perfil.png" alt="Ícone de usuário" class="user-icon">
                <span class="user-name"><?php echo htmlspecialchars($usuario_nome); ?></span>
            </div>
           <div class="user-data">
                <center><span class="label">Nasc:</span>
                <span id="user-birthdate" class="value"><?php echo htmlspecialchars($data_nascimento); ?></span></center>
            </div>
            <div class="user-data">
                <center><span class="label">Email:</span>
                <span id="user-email" class="value"><?php echo htmlspecialchars($usuario_email); ?></span></center>
            </div>
            <div class="user-data">
                <center><span class="label">Status:</span>
                <span class="value">
                    <?php 
                    if(isset($_SESSION['usuario'])) {
                        echo $_SESSION['usuario']['proprietario'] == 1 ? 'Proprietário' : 'Usuário';
                    }
                    ?>
                </span></center>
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

    <section class="quem-somos">
        <div class="box">
            <div class="textos">
                <h1>Quem Somos:</h1>
                <p>
                    Somos uma plataforma digital criada com o intuito de transformar a forma como
                    eventos são planejados e espaços são alugados. Nossa missão é conectar de forma
                    segura e eficiente proprietários de salões a clientes que buscam o ambiente ideal
                    para suas celebrações. Acreditamos que a organização de eventos deve ser prática,
                    confiável e acessível, por isso desenvolvemos uma solução que oferece desde filtros
                    personalizados até um sistema de reservas com contratos e gestão integrada.
                </p>
                <p>
                    O projeto foi motivado pela necessidade de modernizar um mercado ainda muito
                    informal. Com tecnologia, compromisso e foco na experiência do usuário, criamos
                    um ambiente onde segurança, transparência e praticidade andam lado a lado. Nosso
                    objetivo é profissionalizar o setor e proporcionar mais tranquilidade tanto para
                    quem aluga quanto para quem oferece os espaços.
                </p>
            </div>
            <img class="icone" src="https://cdn-icons-png.freepik.com/256/11318/11318505.png?semt=ais_white_label" />
        </div>
    </section>

    <footer>
        <div class="rodape">
            <span>E-mail: suporte@locafest.com.br</span>
            <span>© 2025 LocaFest Todos os direitos reservados.</span>
            <span>WhatsApp: (14) 99999-9999</span>
        </div>
    </footer>
    
    <script>
    // Dados para JavaScript - método mais seguro
    const usuarioLogado = <?php echo $usuario_logado ? 'true' : 'false'; ?>;
    const userData = {
        nome: '<?php echo addslashes($usuario_nome); ?>',
        email: '<?php echo addslashes($usuario_email); ?>',
        data_nascimento: '<?php echo addslashes($data_nascimento); ?>',
        proprietario: <?php echo $proprietario; ?>
    };
    
    // Sincronizar com localStorage
    if (usuarioLogado) {
        localStorage.setItem('isLoggedIn', 'true');
        localStorage.setItem('userData', JSON.stringify(userData));
    } else {
        localStorage.removeItem('isLoggedIn');
        localStorage.removeItem('userData');
    }
    </script>
    
    <script src="index.js"></script>
    <script src="main.js"></script>
</body>
</html>