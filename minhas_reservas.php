<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.html");
    exit();
}

$usuario = $_SESSION['usuario'];
$cpf_logado = $usuario['cpf'];
$usuario_nome = $usuario['nome'] ?? 'Usuário';
$proprietario = $usuario['proprietario'] ?? 0;

// CORREÇÃO: Adicionar data_reserva_final na consulta SQL
$sql = "SELECT 
            r.id_reserva, 
            r.data_reserva, 
            r.data_reserva_final,  -- ADICIONADO
            r.statusreserva,
            r.preco_total,         -- ADICIONADO se existir na tabela
            s.id_salao, 
            s.tipo_salao,
            s.endereco,
            s.preco,
            s.preco_fim_semana
        FROM reserva r
        JOIN salao s ON r.id_salao = s.id_salao
        WHERE r.cpf = ?
        ORDER BY r.data_reserva DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $cpf_logado);
$stmt->execute();
$result = $stmt->get_result();
$reservas = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// CORREÇÃO: Função para calcular o preço total do período
function calcularPrecoTotalReserva($data_inicio, $data_final, $preco_semana, $preco_fim_semana) {
    $total = 0;
    $data_atual = new DateTime($data_inicio);
    $data_fim = new DateTime($data_final);
    
    // Adiciona 1 dia para incluir a data final no cálculo
    $data_fim->modify('+1 day');
    
    while ($data_atual < $data_fim) {
        $dia_semana = $data_atual->format('w'); // 0=Dom, 1=Seg... 6=Sáb
        
        if ($dia_semana >= 1 && $dia_semana <= 4) {
            // Segunda a Quinta
            $total += $preco_semana;
        } else {
            // Sexta, Sábado, Domingo
            $total += $preco_fim_semana;
        }
        
        $data_atual->modify('+1 day');
    }
    
    return $total;
}

// CORREÇÃO: Função para contar dias da semana e fim de semana
function contarDiasReserva($data_inicio, $data_final) {
    $dias_semana = 0;
    $dias_fim_semana = 0;
    $data_atual = new DateTime($data_inicio);
    $data_fim = new DateTime($data_final);
    
    // Adiciona 1 dia para incluir a data final
    $data_fim->modify('+1 day');
    
    while ($data_atual < $data_fim) {
        $dia_semana = $data_atual->format('w');
        
        if ($dia_semana >= 1 && $dia_semana <= 4) {
            $dias_semana++;
        } else {
            $dias_fim_semana++;
        }
        
        $data_atual->modify('+1 day');
    }
    
    return [
        'total' => $dias_semana + $dias_fim_semana,
        'semana' => $dias_semana,
        'fim_semana' => $dias_fim_semana
    ];
}

function formatarTipoSalao($tipo) {
    $formatacoes = [
        'area-verde' => 'Área Verde',
        'chacara' => 'Chácara',
        'espaco-gourmet' => 'Espaço Gourmet',
        'salao-festas' => 'Salão de Festas'
    ];
    return $formatacoes[$tipo] ?? ucwords(str_replace('-', ' ', $tipo));
}

$mensagem_status = null;
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'cancelado') {
        $mensagem_status = ['type' => 'success', 'text' => 'Reserva cancelada com sucesso.'];
    } elseif ($_GET['status'] === 'erro_cancelar') {
        $mensagem_status = ['type' => 'error', 'text' => 'Erro ao cancelar a reserva. Tente novamente.'];
    } elseif ($_GET['status'] === 'invalida') {
        $mensagem_status = ['type' => 'error', 'text' => 'Reserva inválida ou inacessível.'];
    }
}

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minhas Reservas - LocaFest</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="reservas.css">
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
                <?php endif; ?>
                  <?php if ($proprietario == 1): ?>
        <a href="reservas_recebidas.php">Vendas</a>
    <?php endif; ?>
            </nav>
            <div id="auth-buttons">
                <i class="fas fa-bars" id="menu-icon"></i>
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
                    <span class="user-name"><?= htmlspecialchars($usuario_nome) ?></span>
                </div>
                <div class="user-data">
                    <center><span class="label">Nasc:</span>
                        <span id="user-birthdate" class="value"><?= htmlspecialchars($usuario['data_nascimento'] ?? '') ?></span>
                    </center>
                </div>
                <div class="user-data">
                    <center><span class="label">Email:</span>
                        <span id="user-email" class="value"><?= htmlspecialchars($usuario['email'] ?? '') ?></span>
                    </center>
                </div>
                <div class="user-data">
                    <center><span class="label">Status:</span>
                        <span id="user-status" class="value"><?= $proprietario == 1 ? 'Proprietário' : 'Usuário' ?></span>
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

    <main>
        <div class="reservas-container">
            <h1>Minhas Reservas</h1>

            <?php if ($mensagem_status): ?>
                <div class="status-message <?= htmlspecialchars($mensagem_status['type']) ?>">
                    <?= htmlspecialchars($mensagem_status['text']) ?>
                </div>
            <?php endif; ?>

            <?php if (count($reservas) > 0): ?>
                <?php foreach ($reservas as $reserva): 
                    // CORREÇÃO: Formatar ambas as datas
                    $data_inicio_formatada = date('d/m/Y', strtotime($reserva['data_reserva']));
                    $data_final_formatada = date('d/m/Y', strtotime($reserva['data_reserva_final']));
                    
                    // CORREÇÃO: Calcular o preço total do período
                    $preco_total = calcularPrecoTotalReserva(
                        $reserva['data_reserva'], 
                        $reserva['data_reserva_final'], 
                        $reserva['preco'], 
                        $reserva['preco_fim_semana']
                    );
                    
                    // CORREÇÃO: Contar os dias
                    $dias_reserva = contarDiasReserva($reserva['data_reserva'], $reserva['data_reserva_final']);
                    
                    $tipo_formatado = formatarTipoSalao($reserva['tipo_salao']);
                ?>
                    <div class="reservation-card">
                        <div class="reservation-details">
                            <h3><?= htmlspecialchars($tipo_formatado) ?></h3>
                            <!-- CORREÇÃO: Mostrar período completo -->
                            <p><strong>Período:</strong> <?= $data_inicio_formatada ?> a <?= $data_final_formatada ?></p>
                            <p><strong>Local:</strong> <?= htmlspecialchars($reserva['endereco']) ?></p>
                            <!-- CORREÇÃO: Mostrar detalhes do cálculo -->
                            <p><strong>Dias:</strong> <?= $dias_reserva['total'] ?> (<?= $dias_reserva['semana'] ?> dias semana + <?= $dias_reserva['fim_semana'] ?> dias fim de semana)</p>
                            <p><strong>Valor Total:</strong> R$ <?= number_format($preco_total, 2, ',', '.') ?></p>
                            <br>
                            <p><a href="detalhes_salao.php?id=<?= $reserva['id_salao'] ?>">Ver Detalhes do Salão</a></p>
                        </div>
                        <div class="reservation-actions">
                            <div class="reservation-status status-<?= htmlspecialchars($reserva['statusreserva']) ?>">
                                <?= htmlspecialchars($reserva['statusreserva']) ?>
                            </div>
                            <?php if ($reserva['statusreserva'] === 'Confirmada'): ?>
                                <br>
                                <!-- CORREÇÃO: Link para cancelar reserva -->
                                <a href="cancelar_reserva.php?id=<?= $reserva['id_reserva'] ?>" 
                                   class="btn-cancelar" 
                                   onclick="return confirm('Tem certeza que deseja cancelar esta reserva? Essa ação não pode ser desfeita.')">
                                    <i class="fas fa-times-circle"></i> Cancelar
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-reservations">
                    <h2>Você não possui nenhuma reserva.</h2>
                    <p>Comece sua busca por um local perfeito agora mesmo!</p>
                    <a href="procura.php" class="btn-login" style="display:inline-block; margin-top: 15px;">Buscar</a>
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
</body>
</html>