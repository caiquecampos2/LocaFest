<?php
session_start();
include "conexao.php"; 

// ------------------------------------------------------------------
// VERIFICAÇÃO DE SESSÃO E VARIÁVEIS DO USUÁRIO
// ------------------------------------------------------------------
if (!isset($_SESSION['usuario'])) {
    // Redireciona se não estiver logado
    header("Location: login.html");
    exit();
}

$usuario = $_SESSION['usuario'];
$usuario_logado = true;
$usuario_nome = $usuario['nome'] ?? 'Usuário';
$usuario_email = $usuario['email'] ?? '';
$data_nascimento = $usuario['data_nascimento'] ?? '';
$proprietario = $usuario['proprietario'] ?? 0;
$cpf_logado = $usuario['cpf'];
// ------------------------------------------------------------------

$id_salao = $_GET['id'] ?? null;
if (!$id_salao || !is_numeric($id_salao)) {
    // Redireciona se não houver ID válido
    header("Location: procura.php");
    exit();
}

$mensagem_status = null;

// ------------------------------------------------------------------
// 1. BUSCAR DADOS DO SALÃO E PREÇOS
// ------------------------------------------------------------------
$sql_salao = "SELECT * FROM salao WHERE id_salao = ?";
$stmt_salao = $conn->prepare($sql_salao);
$stmt_salao->bind_param("i", $id_salao);
$stmt_salao->execute();
$result_salao = $stmt_salao->get_result();

if ($result_salao->num_rows === 0) {
    echo "<h1>Erro: Salão não encontrado.</h1>";
    exit();
}
$salao = $result_salao->fetch_assoc();
$cpf_proprietario = $salao['cpf']; // CPF do proprietário do imóvel

// ------------------------------------------------------------------
// 2. BUSCAR DATAS JÁ RESERVADAS - CORRIGIDO PARA BUSCAR TODOS OS DIAS RESERVADOS
// ------------------------------------------------------------------
$sql_reservas = "SELECT data_reserva, data_reserva_final FROM reserva WHERE id_salao = ?";
$stmt_reservas = $conn->prepare($sql_reservas);
$stmt_reservas->bind_param("i", $id_salao);
$stmt_reservas->execute();
$result_reservas = $stmt_reservas->get_result();

// Array para armazenar TODAS as datas individuais que estão reservadas
$todas_datas_reservadas = [];

while ($row = $result_reservas->fetch_assoc()) {
    $data_inicio = new DateTime($row['data_reserva']);
    $data_final = new DateTime($row['data_reserva_final']);
    
    // Adiciona todos os dias entre data_reserva e data_reserva_final
    $periodo = new DatePeriod(
        $data_inicio,
        new DateInterval('P1D'),
        $data_final->modify('+1 day') // +1 para incluir a data final
    );
    
    foreach ($periodo as $data) {
        $todas_datas_reservadas[] = $data->format('Y-m-d');
    }
}

// ------------------------------------------------------------------
// 3. DETERMINAR RESTRIÇÕES E PREÇOS
// ------------------------------------------------------------------
$is_proprietario_do_imovel = ($cpf_logado === $cpf_proprietario);

// Preços: Usamos os campos da tabela salão
$preco_semana = $salao['preco_semana'] ?? 500.00; // Preço de Segunda a Quinta
$preco_fim_semana = $salao['preco'] ?? 800.00;     // Preço de Sexta a Domingo/Feriados

// Tratar mensagens de status da URL
if (isset($_GET['erro'])) {
    if ($_GET['erro'] === 'proprietario') {
        $mensagem_status = ['tipo' => 'erro', 'texto' => 'Você é o proprietário deste imóvel e não pode alugá-lo.'];
    } elseif ($_GET['erro'] === 'reservado') {
        $mensagem_status = ['tipo' => 'erro', 'texto' => 'Algumas datas deste período já estão reservadas. Por favor, selecione outras datas.'];
    } elseif ($_GET['erro'] === 'db_fail') {
         $mensagem_status = ['tipo' => 'erro', 'texto' => 'Ocorreu um erro ao processar sua reserva. Tente novamente.'];
    } elseif ($_GET['erro'] === 'datas_invalidas') {
         $mensagem_status = ['tipo' => 'erro', 'texto' => 'Datas inválidas. A data final deve ser maior ou igual à data início.'];
    }
} elseif (isset($_GET['sucesso']) && $_GET['sucesso'] === '1') {
     $mensagem_status = ['tipo' => 'sucesso', 'texto' => 'Reserva realizada com sucesso!'];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LocaFest - <?php echo htmlspecialchars($salao['nome'] ?? 'Detalhes do Salão'); ?></title>
    <link rel="stylesheet" href="style.css"> 
    <link rel="stylesheet" href="reserva.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="icon" type="image/png" href="favicon.png">
    
    <link rel="stylesheet" href="//code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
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
                
                <a href="minhas_reservas.php" class="menu-option">
                    <img src="reserva.png" alt="Ícone de reserva">
                    <span>Minhas Reservas</span>
                </a>
                                <?php if ($proprietario == 1): ?>
                    <a href="reservas_recebidas.php" class="menu-option">
                         <i class="fas fa-store" style="margin-right: 10px; color: #d4d4d4ff;"></i>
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

    <main>
        <div class="details-container">
            
            <?php if ($mensagem_status): ?>
                <div class="status-message <?php echo $mensagem_status['tipo']; ?>" style="width: 100%;"><?php echo $mensagem_status['texto']; ?></div>
            <?php endif; ?>

            <div class="salao-details">
                <h1><?php echo htmlspecialchars($salao['nome'] ?? 'Salão de Eventos'); ?></h1>
                
                <img src="<?php echo htmlspecialchars($salao['imagem1'] ?? 'placeholder.jpg'); ?>" alt="Foto do Salão">
                
                <p><strong>Localização:</strong> <?php echo htmlspecialchars($salao['endereco'] ?? 'Rua sem nome'); ?>, <?php echo htmlspecialchars($salao['cidade'] ?? 'Cidade'); ?></p>
                <p><strong>Capacidade:</strong> <?php echo htmlspecialchars($salao['capacidade'] ?? 'N/A'); ?> pessoas</p>
                <p><strong>Descrição:</strong></p>
                <p><?php echo nl2br(htmlspecialchars($salao['descricao'] ?? 'Sem descrição detalhada.')); ?></p>

                <hr style="margin: 20px 0;">
                
                <h2>Preços por Dia</h2>
                <p><strong>Diária de Semana (Segunda a Quinta):</strong> R$ <?php echo number_format($preco_semana, 2, ',', '.'); ?></p>
                <p><strong>Diária de Fim de Semana/Feriados:</strong> R$ <?php echo number_format($preco_fim_semana, 2, ',', '.'); ?></p>
            </div>
            
            <div class="reservation-box">
                <h2>Aluguel e Reserva</h2>
                
                <?php if ($mensagem_status && $mensagem_status['tipo'] === 'erro'): ?>
                    <div class="status-message erro"><?php echo $mensagem_status['texto']; ?></div>
                <?php endif; ?>

                <?php if ($is_proprietario_do_imovel): ?>
                    <div class="status-message erro" style="text-align: center;">
                        Você é o proprietário deste imóvel e não pode alugá-lo.
                    </div>
                <?php else: ?>
                    <form id="reserva-form" method="POST" action="processar_reserva.php">
                        <input type="hidden" name="id_salao" value="<?php echo $id_salao; ?>">
                        <input type="hidden" name="preco_semana" value="<?php echo $preco_semana; ?>">
                        <input type="hidden" name="preco_fim_semana" value="<?php echo $preco_fim_semana; ?>">
                        
                        <!-- CAMPOS HIDDEN PARA AS DATAS NO FORMATO CORRETO -->
                        <input type="hidden" id="data-reserva-input" name="data_reserva" value="">
                        <input type="hidden" id="data-reserva-final-input" name="data_reserva_final" value="">
                        
                        <div class="form-group">
                            <label for="datepicker-inicio">Escolha a data início:</label>
                            <input type="text" id="datepicker-inicio" placeholder="Clique para selecionar" required readonly>
                        </div>
                        
                        <div class="form-group">
                            <label for="datepicker-final">Escolha a data final:</label>
                            <input type="text" id="datepicker-final" placeholder="Clique para selecionar" required readonly>
                        </div>

                        <!-- Campos hidden para os totais -->
                        <input type="hidden" id="preco-total-input" name="preco_total" value="">
                        <input type="hidden" id="total-dias-input" name="total_dias" value="">
                        <input type="hidden" id="dias-semana-input" name="dias_semana" value="">
                        <input type="hidden" id="dias-fim-semana-input" name="dias_fim_semana" value="">

                        <div class="price-summary">
                            <p>Data Início: <strong id="data-inicio-selecionada">--</strong></p>
                            <p>Data Final: <strong id="data-final-selecionada">--</strong></p>
                            <p>Total de Dias: <strong id="total-dias">0</strong></p>
                            <p>Dias de Semana: <strong id="dias-semana">0</strong></p>
                            <p>Dias de Fim de Semana: <strong id="dias-fim-semana">0</strong></p>
                            <p>Valor Total da Reserva:<b> R$ <span id="valor-total">0,00</span></b></p>
                            
                            <!-- NOVO: Seção para mostrar parcelas -->
                            <div id="parcelas-info" style="display: none; margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 5px;">
                                <p style="margin: 5px 0; font-weight: bold; color: #387559;">Pagamento Parcelado:</p>
                                <div id="parcelas-detalhes"></div>
                            </div>
                        </div>
                        
                        <hr style="margin: 15px 0;">
                        
                        <fieldset style="border: none; padding: 0;">
                            <div class="form-group">
                                <label for="metodo_pagamento">Método de Pagamento:</label>
                                <select id="metodo_pagamento" name="metodo_pagamento" required>
                                    <option value="">Selecione...</option>
                                    <option value="cartao">Cartão de Crédito/Débito</option>
                                    <option value="pix">PIX</option>
                                </select>
                            </div>
                            
                            <div id="cartao-fields" style="display:none;">
                                <div class="form-group">
                                    <label for="tipo_cartao">Tipo de Cartão:</label>
                                    <input type="text" id="tipo_cartao" name="tipo_cartao" placeholder="Ex: Visa, Master, Elo">
                                </div>
                                <div class="form-group">
                                    <label for="parcelas">Número de Parcelas:</label>
                                    <select id="parcelas" name="parcelas">
                                        <?php for ($i = 1; $i <= 6; $i++): ?>
                                            <option value="<?php echo $i; ?>"><?php echo $i; ?>x</option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                        </fieldset>

                        <button type="submit" class="btn-update">Confirmar Reserva</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer>
        <div class="rodape">
            <span>E-mail: suporte@locafest.com.br</span>
            <span>© 2025 LocaFest Todos os direitos reservados.</span>
            <span>WhatsApp: (14) 99999-9999</span>
        </div>
    </footer>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.13.2/i18n/jquery.ui.datepicker-pt-BR.min.js"></script>

    <script>
    // Dados injetados do PHP para o JavaScript
    const usuarioLogado = <?php echo $usuario_logado ? 'true' : 'false'; ?>;
    const precoSemana = <?php echo $preco_semana; ?>;
    const precoFimSemana = <?php echo $preco_fim_semana; ?>;
    const todasDatasReservadas = <?php echo json_encode($todas_datas_reservadas); ?>;
    
    <?php if($usuario_logado): ?>
    const userData = {
        nome: '<?php echo addslashes($usuario_nome); ?>',
        email: '<?php echo addslashes($usuario_email); ?>',
        data_nascimento: '<?php echo addslashes($data_nascimento); ?>',
        proprietario: <?php echo $proprietario; ?>
    };
    localStorage.setItem('isLoggedIn', 'true');
    localStorage.setItem('userData', JSON.stringify(userData));
    <?php else: ?>
    localStorage.removeItem('isLoggedIn');
    localStorage.removeItem('userData');
    <?php endif; ?>

    // ------------------------------------------------------------------
    // LÓGICA DOS DATEPICKERS E CÁLCULO DE PREÇO - CORRIGIDA
    // ------------------------------------------------------------------
    $(function() {
        
        // Função para verificar se uma data específica está reservada
        function isDataReservada(data) {
            return todasDatasReservadas.includes(data);
        }

        // Função para verificar se algum dia do período selecionado está reservado
        function isPeriodoDisponivel(dataInicio, dataFinal) {
            const inicio = new Date(dataInicio + 'T00:00:00');
            const fim = new Date(dataFinal + 'T00:00:00');
            const dataAtual = new Date(inicio);
            
            // Verifica cada dia do período
            while (dataAtual <= fim) {
                const dataISO = dataAtual.toISOString().split('T')[0];
                
                if (isDataReservada(dataISO)) {
                    return false; // Encontrou um dia reservado
                }
                
                dataAtual.setDate(dataAtual.getDate() + 1);
            }
            
            return true; // Todos os dias estão disponíveis
        }

        // Função para obter todas as datas entre início e fim
        function obterTodasDatasPeriodo(dataInicio, dataFinal) {
            const datas = [];
            const inicio = new Date(dataInicio + 'T00:00:00');
            const fim = new Date(dataFinal + 'T00:00:00');
            const dataAtual = new Date(inicio);
            
            while (dataAtual <= fim) {
                datas.push(new Date(dataAtual));
                dataAtual.setDate(dataAtual.getDate() + 1);
            }
            
            return datas;
        }

        // Função para formatar valor em Real
        function formatarReal(valor) {
            return 'R$ ' + valor.toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // NOVA FUNÇÃO: Calcular e mostrar parcelas
        function calcularParcelas(valorTotal, numeroParcelas) {
            const valorParcela = valorTotal / numeroParcelas;
            const parcelasDetalhes = $('#parcelas-detalhes');
            
            parcelasDetalhes.empty();
            
            for (let i = 1; i <= numeroParcelas; i++) {
                const parcelaText = `${i}x de ${formatarReal(valorParcela)}`;
                parcelasDetalhes.append(`<p style="margin: 3px 0; font-size: 14px;">${parcelaText}</p>`);
            }
            
            // Mostra a seção de parcelas
            $('#parcelas-info').show();
        }

        // NOVA FUNÇÃO: Atualizar parcelas quando mudar o número de parcelas
        function atualizarParcelas() {
            const valorTotal = parseFloat($('#preco-total-input').val());
            const numeroParcelas = parseInt($('#parcelas').val());
            
            if (valorTotal > 0 && numeroParcelas > 0) {
                calcularParcelas(valorTotal, numeroParcelas);
            }
        }

        // Configuração do Datepicker para data início
        $("#datepicker-inicio").datepicker({
            dateFormat: 'dd/mm/yy', 
            minDate: 0,
            ...$.datepicker.regional['pt-BR'],
            
            beforeShowDay: function(date) {
                const dateISO = $.datepicker.formatDate('yy-mm-dd', date);
                
                if (isDataReservada(dateISO)) {
                    return [false, 'reserved-date', 'Data já reservada']; 
                }
                return [true, ''];
            },
            
            onSelect: function(dateText, inst) {
                // Atualiza a data mínima do datepicker final para ser pelo menos a data início
                $("#datepicker-final").datepicker("option", "minDate", dateText);
                
                // Recalcula o preço se ambas as datas estiverem selecionadas
                if ($("#datepicker-final").val()) {
                    calcularPrecoTotal();
                }
            }
        });

        // Configuração do Datepicker para data final
        $("#datepicker-final").datepicker({
            dateFormat: 'dd/mm/yy', 
            minDate: 0,
            ...$.datepicker.regional['pt-BR'],
            
            beforeShowDay: function(date) {
                const dateISO = $.datepicker.formatDate('yy-mm-dd', date);
                
                if (isDataReservada(dateISO)) {
                    return [false, 'reserved-date', 'Data já reservada']; 
                }
                return [true, ''];
            },
            
            onSelect: function(dateText, inst) {
                // Recalcula o preço se ambas as datas estiverem selecionadas
                if ($("#datepicker-inicio").val()) {
                    calcularPrecoTotal();
                }
            }
        });

        // Função para calcular o preço total do período - CORRIGIDA
        function calcularPrecoTotal() {
            const dataInicioText = $("#datepicker-inicio").val();
            const dataFinalText = $("#datepicker-final").val();
            
            if (!dataInicioText || !dataFinalText) {
                atualizarResumo();
                return;
            }

            // Converte para formato ISO para cálculo (dd/mm/yy para yyyy-mm-dd)
            const partesInicio = dataInicioText.split('/');
            const dataInicioISO = `${partesInicio[2]}-${partesInicio[1]}-${partesInicio[0]}`;
            const inicio = new Date(dataInicioISO + 'T00:00:00');
            
            const partesFinal = dataFinalText.split('/');
            const dataFinalISO = `${partesFinal[2]}-${partesFinal[1]}-${partesFinal[0]}`;
            const fim = new Date(dataFinalISO + 'T00:00:00');

            // Verifica se a data final é maior ou igual à data início
            if (fim < inicio) {
                alert("A data final deve ser maior ou igual à data início!");
                $("#datepicker-final").val("");
                atualizarResumo();
                return;
            }

            // Verifica se o período está disponível
            if (!isPeriodoDisponivel(dataInicioISO, dataFinalISO)) {
                alert("Algumas datas deste período já estão reservadas. Por favor, selecione outras datas.");
                $("#datepicker-inicio").val("");
                $("#datepicker-final").val("");
                atualizarResumo();
                return;
            }

            let totalDias = 0;
            let diasSemana = 0;
            let diasFimSemana = 0;
            let precoTotal = 0;
            
            // Obtém TODAS as datas do período (incluindo início e fim)
            const todasDatas = obterTodasDatasPeriodo(dataInicioISO, dataFinalISO);

            // Calcula o preço para CADA DIA do período
            todasDatas.forEach(data => {
                const dayOfWeek = data.getDay(); // 0=Dom, 1=Seg... 6=Sáb
                
                if (dayOfWeek >= 1 && dayOfWeek <= 4) {
                    precoTotal += precoSemana;
                    diasSemana++;
                } else {
                    precoTotal += precoFimSemana;
                    diasFimSemana++;
                }
                
                totalDias++;
            });

            // Atualiza a interface
            atualizarInterface(
                dataInicioText, 
                dataFinalText, 
                totalDias, 
                diasSemana, 
                diasFimSemana, 
                precoTotal,
                dataInicioISO,
                dataFinalISO
            );

            // NOVO: Atualiza as parcelas se o método for cartão
            if ($('#metodo_pagamento').val() === 'cartao') {
                atualizarParcelas();
            }
        }

        // Função para atualizar a interface - CORRIGIDA
        function atualizarInterface(dataInicio, dataFinal, totalDias, diasSemana, diasFimSemana, precoTotal, dataInicioISO, dataFinalISO) {
            $('#data-inicio-selecionada').text(dataInicio);
            $('#data-final-selecionada').text(dataFinal);
            $('#total-dias').text(totalDias);
            $('#dias-semana').text(diasSemana);
            $('#dias-fim-semana').text(diasFimSemana);
            $('#valor-total').text(precoTotal.toFixed(2).replace('.', ','));
            
            // Atualiza os campos hidden para envio - CORRIGIDO
            $('#preco-total-input').val(precoTotal.toFixed(2));
            $('#total-dias-input').val(totalDias);
            $('#dias-semana-input').val(diasSemana);
            $('#dias-fim-semana-input').val(diasFimSemana);
            
            // CORREÇÃO PRINCIPAL: Define os valores CORRETOS nos campos hidden
            $('#data-reserva-input').val(dataInicioISO); // data_reserva = data início
            $('#data-reserva-final-input').val(dataFinalISO); // data_reserva_final = data final
            
            // DEBUG no console
            console.log('Data Início (data_reserva):', dataInicioISO);
            console.log('Data Final (data_reserva_final):', dataFinalISO);
            console.log('Preço Total:', precoTotal);
        }

        // Função para atualizar o resumo quando limpar as datas
        function atualizarResumo() {
            $('#data-inicio-selecionada').text('--');
            $('#data-final-selecionada').text('--');
            $('#total-dias').text('0');
            $('#dias-semana').text('0');
            $('#dias-fim-semana').text('0');
            $('#valor-total').text('0,00');
            
            $('#preco-total-input').val('');
            $('#total-dias-input').val('');
            $('#dias-semana-input').val('');
            $('#dias-fim-semana-input').val('');
            $('#data-reserva-input').val('');
            $('#data-reserva-final-input').val('');
            
            // Esconde a seção de parcelas
            $('#parcelas-info').hide();
        }

        // Event listeners para limpar o resumo quando as datas são apagadas
        $("#datepicker-inicio, #datepicker-final").on('change', function() {
            if (!$(this).val()) {
                calcularPrecoTotal();
            }
        });
        
        // Lógica para mostrar/esconder campos de Cartão
        $('#metodo_pagamento').on('change', function() {
            if ($(this).val() === 'cartao') {
                $('#cartao-fields').slideDown();
                $('#tipo_cartao').prop('required', true);
                $('#parcelas').prop('required', true);
                
                // NOVO: Mostra parcelas se houver valor total
                const valorTotal = parseFloat($('#preco-total-input').val());
                if (valorTotal > 0) {
                    atualizarParcelas();
                }
            } else {
                $('#cartao-fields').slideUp();
                $('#tipo_cartao').prop('required', false);
                $('#parcelas').prop('required', false);
                
                // NOVO: Esconde a seção de parcelas
                $('#parcelas-info').hide();
            }
        }).trigger('change');

        // NOVO: Atualizar parcelas quando mudar o número de parcelas
        $('#parcelas').on('change', function() {
            atualizarParcelas();
        });

        // Inicializar o resumo
        atualizarResumo();
    });
    </script>
    
    <script src="main.js"></script>
</body>
</html>