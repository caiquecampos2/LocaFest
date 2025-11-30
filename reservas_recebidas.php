<?php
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
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Vendas - LocaFest</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="reservas.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        /* Apenas estilos específicos do CONTEÚDO desta página */
        /* O Header e Menu seguem o style.css padrão */

        .reservas-container {
            /* Cor de fundo igual ao header (Bege Escuro) */
            background-color: #E5E3D4; 
            border: 1px solid #dcdcdc;
            padding: 30px;
            border-radius: 10px;
        }

        .card-dono {
            background-color: #faf9f0; /* Bege claro para contraste */
            border: 1px solid #e0e0e0;
            border-left: 5px solid #387559; /* Verde padrão */
            margin-bottom: 20px;
            padding: 20px;
            border-radius: 8px;
        }

        .header-reserva {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px dashed #ccc;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .cliente-info {
            background: #fff;
            padding: 15px;
            margin-top: 15px;
            border-radius: 8px;
            border: 1px dashed #ccc;
        }

        .no-reservations {
            background-color: #faf9f0;
            padding: 40px;
            border-radius: 8px;
            text-align: center;
        }
    </style>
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

            <div class="menu-icon" id="menu-icon">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </header>

    <div class="menu-overlay"></div>
    <aside id="side-menu">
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
                        <?php echo $proprietario == 1 ? 'Proprietário' : 'Usuário'; ?>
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

                <a href="logout.php" id="logout-option" class="menu-option">
                    <img src="sair.png" alt="Ícone de sair">
                    <span>Sair</span>
                </a>
            </div>
        </div>
    </aside>

    <main>
        <div class="reservas-container">
            <h1 style="text-align:center; color:#387559; margin-bottom:10px;">Vendas (Reservas Recebidas)</h1>
            <p style="text-align:center; margin-bottom:30px;">Gerencie as locações dos seus imóveis.</p>

            <?php if (count($reservas_recebidas) > 0): ?>
                <?php foreach ($reservas_recebidas as $reserva): ?>
                    <div class="reservation-card card-dono">
                        
                        <div class="header-reserva">
                            <h3 style="margin:0; color:#333;">
                                🏠 <?= htmlspecialchars(formatarTipoSalao($reserva['tipo_salao'])) ?>
                            </h3>
                            <span class="status-badge" style="background:#387559; color:#fff; padding:5px 10px; border-radius:15px; font-size:0.8rem;">
                                <?= $reserva['statusreserva'] ?>
                            </span>
                        </div>

                        <div class="reserva-body">
                            <p><strong>📅 Data:</strong> <?= date('d/m/Y', strtotime($reserva['data_reserva'])) ?> até <?= date('d/m/Y', strtotime($reserva['data_reserva_final'])) ?></p>
                            <p><strong>💰 Valor Total:</strong> R$ <?= number_format($reserva['preco_total'], 2, ',', '.') ?></p>
                            
                            <div class="cliente-info">
                                <h4 style="margin-top:0; color:#387559;">👤 Cliente</h4>
                                <p><strong>Nome:</strong> <?= htmlspecialchars($reserva['nome_cliente']) ?></p>
                                <p><strong>Email:</strong> <?= htmlspecialchars($reserva['email_cliente']) ?></p>
                                <p style="margin-top:10px;">
                                    <a href="https://wa.me/55<?= preg_replace('/[^0-9]/', '', $reserva['telefone_cliente']) ?>" target="_blank" style="display:inline-block; background:#25D366; color:white; padding:8px 12px; text-decoration:none; border-radius:5px; font-weight:bold;">
                                        <i class="fab fa-whatsapp"></i> Conversar no WhatsApp
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-reservations">
                    <h2>Nenhuma venda registrada ainda.</h2>
                    <p>Assim que alguém reservar seu salão, aparecerá aqui.</p>
                </div>
            <?php endif; ?>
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
    <script>
        // Garante que o main.js funcione preenchendo o localStorage se necessário
        const usuarioLogado = true;
        const userData = <?php echo json_encode($usuario); ?>;
        
        if (localStorage.getItem('isLoggedIn') !== 'true') {
            localStorage.setItem('isLoggedIn', 'true');
            localStorage.setItem('userData', JSON.stringify(userData));
        }
    </script>
</body>
</html>