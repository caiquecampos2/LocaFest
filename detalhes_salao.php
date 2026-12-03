<?php
include 'conexao.php';
session_start();

// Função para formatar corretamente o tipo do salão
function formatarTipoSalao($tipo) {
    $formatacoes = [
        'area-verde' => 'Área Verde',
        'chacara' => 'Chácara',
        'espaco-gourmet' => 'Espaço Gourmet',
        'salao-festas' => 'Salão de Festas'
    ];
    
    return $formatacoes[$tipo] ?? ucwords(str_replace('-', ' ', $tipo));
}

// Verifica se usuário está logado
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

// Verifica se existe ID do salão
if (isset($_GET['id'])) {
    $id_salao = $_GET['id'];
    
    $sql = "SELECT s.*, u.nome, u.telefone 
            FROM salao s 
            JOIN usuario u ON s.cpf = u.cpf 
            WHERE s.id_salao = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if (!$stmt) {
        die("Erro na preparação da query: " . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, "i", $id_salao);
    
    if (!mysqli_stmt_execute($stmt)) {
        die("Erro na execução da query: " . mysqli_error($conn));
    }
    
    $result = mysqli_stmt_get_result($stmt);
    $salao = mysqli_fetch_assoc($result);
    
    if (!$salao) {
        die("Salão não encontrado.");
    }
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(formatarTipoSalao($salao['tipo_salao'])) ?> - LocaFest</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="salao.css">
    <link rel="icon" type="image/png" href="favicon.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

<!-- CSS DO MODAL + CARROSSEL -->
<style>
.modal {
    position: fixed;
    display: none; /* COMEÇA FECHADO */
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;

    /* FUNDO EMBAÇADO SUAVE */
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    background-color: rgba(0,0,0,0.15);
    
    /* Centralização flexível - SÓ QUANDO ABERTO */
    align-items: center;
    justify-content: center;
    padding: 20px;
    box-sizing: border-box;
}

/* QUANDO O MODAL ESTIVER ABERTO */
.modal.aberto {
    display: flex !important;
}

.modal-content {
    width: 70vw;
    height: auto;
    max-height: 90vh;
    max-width: 1200px;
    object-fit: contain;
    border-radius: 12px;
    box-shadow: 0 0 20px rgba(0,0,0,0.4);
    margin: 0 auto;
    background: white; /* fundo para conteúdo */
}

.modal-close {
    position: absolute;
    top: 20px;
    right: 40px;
    color: #fff;
    font-size: 40px;
    cursor: pointer;
    font-weight: bold;
    z-index: 10000;
    background: rgba(0,0,0,0.5);
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    border: none;
}

.modal-prev, .modal-next {
    cursor: pointer;
    position: absolute;
    top: 50%;
    transform: translateY(-45%);
    padding: 16px;
    color: white;
    font-size: 40px;
    font-weight: bold;
    user-select: none;
    background: rgba(0,0,0,0.5);
    border-radius: 50%;
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10000;
    border: none;
}

.modal-prev { left: 30px; }
.modal-next { right: 30px; }

.image-item img {
    cursor: pointer;
    border-radius: 8px;
    transition: transform 0.3s ease;
}

.image-item img:hover {
    transform: scale(1.05);
}

/* RESPONSIVIDADE */
@media (max-width: 1024px) {
    .modal-content {
        width: 80vw;
        max-height: 85vh;
    }
    
    .modal-close {
        top: 15px;
        right: 25px;
        font-size: 35px;
        width: 45px;
        height: 45px;
    }
    
    .modal-prev, .modal-next {
        font-size: 35px;
        width: 50px;
        height: 50px;
        padding: 12px;
    }
    
    .modal-prev { left: 20px; }
    .modal-next { right: 20px; }
}

@media (max-width: 768px) {
    .modal {
        padding: 15px;
    }
    
    .modal-content {
        width: 90vw;
        max-height: 80vh;
    }
    
    .modal-close {
        top: 10px;
        right: 15px;
        font-size: 30px;
        width: 40px;
        height: 40px;
    }
    
    .modal-prev, .modal-next {
        font-size: 30px;
        width: 45px;
        height: 45px;
        padding: 10px;
    }
    
    .modal-prev { left: 15px; }
    .modal-next { right: 15px; }
}

@media (max-width: 480px) {
    .modal {
        padding: 10px;
    }
    
    .modal-content {
        width: 95vw;
        max-height: 75vh;
        border-radius: 8px;
    }
    
    .modal-close {
        top: 5px;
        right: 10px;
        font-size: 25px;
        width: 35px;
        height: 35px;
    }
    
    .modal-prev, .modal-next {
        font-size: 25px;
        width: 40px;
        height: 40px;
        padding: 8px;
    }
    
    .modal-prev { left: 10px; }
    .modal-next { right: 10px; }
}

/* Para garantir que imagens muito grandes se ajustem */
.modal-content img {
    max-width: 100%;
    max-height: 100%;
    width: auto;
    height: auto;
    object-fit: contain;
    border-radius: 12px;
    display: block;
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
            <?php if(isset($_SESSION['usuario']) && $_SESSION['usuario']['proprietario'] == 1): ?>
                <a href="anuncio.php">Quero Anunciar</a>
                <a href="reservas_recebidas.php">Vendas</a>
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

<!-- MODAL DA IMAGEM -->
<div id="imageModal" class="modal">
    <span class="modal-close">&times;</span>
    <span class="modal-prev">&#10094;</span>
    <span class="modal-next">&#10095;</span>
    <img class="modal-content" id="modalImage">
</div>

<main class="details-container">
    <div class="details-images">

        <?php
        $imagens_existentes = [];
        for($i = 1; $i <= 4; $i++):
            if (!empty($salao["imagem$i"])) $imagens_existentes[] = $i;
        ?>
            <div class="image-item">
                <img src="exibir_imagem.php?id=<?= $id_salao ?>&numero=<?= $i ?>">
            </div>
        <?php endfor; ?>

    </div>

    <div class="details-content">
        <h1><?= htmlspecialchars(formatarTipoSalao($salao['tipo_salao'])) ?></h1>

        <div class="details-info">
            <p><strong><i class="fas fa-map-marker-alt"></i> Localização:</strong> <?= htmlspecialchars($salao['endereco']) ?></p>
            <p><strong><i class="fas fa-users"></i> Capacidade:</strong> <?= $salao['capacidade'] ?> pessoas</p>
            <p><strong><i class="fas fa-expand-arrows-alt"></i> Tamanho:</strong> <?= $salao['tamanho'] ?>m²</p>
            <p><strong><i class="fas fa-door-open"></i> Cômodos:</strong> <?= htmlspecialchars($salao['comodos']) ?></p>
            <p><strong>Semana:</strong> R$ <?= number_format($salao['preco'], 2, ',', '.') ?></p>
            <p><strong>Fim de Semana:</strong> R$ <?= number_format($salao['preco_fim_semana'], 2, ',', '.') ?></p>
        </div>

        <div class="actions">
            <button class="btn-back" onclick="window.history.back()">
                <i class="fas fa-arrow-left"></i> Voltar
            </button>

            <?php if($usuario_logado): ?>
                <a href="reserva.php?id=<?= $id_salao ?>" class="btn-alugar">
                    <i class="fas fa-calendar-check"></i> Alugar
                </a>
            <?php else: ?>
                <a href="login.html" class="btn-alugar">
                    <i class="fas fa-sign-in-alt"></i> Fazer Login para Alugar
                </a>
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

<!-- SCRIPT DO MODAL + CARROSSEL -->
<script>
let imagens = [
    <?php foreach ($imagens_existentes as $i): ?>
        "exibir_imagem.php?id=<?= $id_salao ?>&numero=<?= $i ?>",
    <?php endforeach; ?>
];

let imgIndex = 0;

const modal = document.getElementById("imageModal");
const modalImg = document.getElementById("modalImage");

document.querySelectorAll('.image-item img').forEach((img, index) => {
    img.addEventListener('click', () => {
        imgIndex = index;
        modal.style.display = "block";
        modalImg.src = imagens[imgIndex];
    });
});

document.querySelector(".modal-close").onclick = () => {
    modal.style.display = "none";
};

document.querySelector(".modal-next").onclick = () => {
    imgIndex = (imgIndex + 1) % imagens.length;
    modalImg.src = imagens[imgIndex];
};

document.querySelector(".modal-prev").onclick = () => {
    imgIndex = (imgIndex - 1 + imagens.length) % imagens.length;
    modalImg.src = imagens[imgIndex];
};

modal.onclick = (event) => {
    if (event.target === modal) modal.style.display = "none";
};
</script>

</body>
</html>

<?php
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
} else {
    header("Location: procura.php");
    exit();
}
?>
