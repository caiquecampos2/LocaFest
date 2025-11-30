document.addEventListener('DOMContentLoaded', () => {
    console.log('main.js carregado');
    inicializarSistema();
    verificarAutenticacao();
});

function inicializarSistema() {
    atualizarUI();
    configurarMenuLateral();
    configurarLogout();
    configurarNavegacaoProtegida();
}

// Verifica se usuário está logado
function estaLogado() {
    return localStorage.getItem('isLoggedIn') === 'true';
}

// Verificar autenticação em páginas protegidas
function verificarAutenticacao() {
    const paginasProtegidas = ['anuncio.html', 'atualizar.html', 'procura.php'];
    const paginaAtual = window.location.pathname.split('/').pop();
    
    if (paginasProtegidas.includes(paginaAtual) && !estaLogado()) {
        alert('Você precisa estar logado para acessar esta página.');
        window.location.href = 'login.html';
        return false;
    }
    return true;
}

// Controla visibilidade do menu "Quero Anunciar" para não-proprietários
function controlarMenuProprietario() {
    const userData = JSON.parse(localStorage.getItem('userData') || '{}');
    const linksAnunciar = document.querySelectorAll('a[href*="anuncio"]');
    
    if (linksAnunciar.length > 0 && userData && userData.proprietario === 0) {
        linksAnunciar.forEach(link => {
            link.style.display = 'none';
        });
    }
}

// Atualiza elementos da interface de acordo com o login
function atualizarUI() {
    const loggedIn = estaLogado();
    const loginBtn = document.querySelector('.login-btn');
    const menuIcon = document.getElementById('menu-icon');
    const loggedInMenu = document.getElementById('logged-in-menu');
    const loggedOutMenu = document.getElementById('logged-out-menu');

    // Controle de botões de login/menu
    if (loginBtn) loginBtn.style.display = loggedIn ? 'none' : 'inline-block';
    if (menuIcon) menuIcon.style.display = loggedIn ? 'block' : 'none';

    // Controle do menu lateral
    if (loggedInMenu) loggedInMenu.style.display = loggedIn ? 'block' : 'none';
    if (loggedOutMenu) loggedOutMenu.style.display = loggedIn ? 'none' : 'block';

    if (loggedIn) {
        const userData = JSON.parse(localStorage.getItem('userData') || '{}');
        const userName = document.querySelector('#logged-in-menu .user-name');
        const userEmail = document.getElementById('user-email');
        const userStatus = document.getElementById('user-status');
        const userBirthdate = document.getElementById('user-birthdate');

        if (userData && userName) {
            userName.textContent = userData.primeiro_e_segundo_nome || userData.nome || 'Usuário';
            if (userEmail) userEmail.textContent = userData.email || '';
            if (userStatus) userStatus.textContent = userData.proprietario == 1 ? 'Proprietário' : 'Usuário';
            
            // Formatar data de nascimento
            if (userBirthdate && userData.data_nascimento) {
                const data = new Date(userData.data_nascimento);
                if (!isNaN(data.getTime())) {
                    userBirthdate.textContent = data.toLocaleDateString('pt-BR');
                }
            }
        }

        // Controlar visibilidade do menu "Quero Anunciar"
        controlarMenuProprietario();

        document.body.classList.add('menu-logged-in');
    } else {
        document.body.classList.remove('menu-logged-in');
    }
}

// Configura o menu lateral
function configurarMenuLateral() {
    const menuIcon = document.getElementById('menu-icon');
    const sideMenu = document.getElementById('side-menu');

    if (menuIcon && sideMenu) {
        menuIcon.addEventListener('click', (e) => {
            e.stopPropagation();
            sideMenu.classList.add('active');

            let overlay = document.querySelector('.menu-overlay');
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.className = 'menu-overlay';
                document.body.appendChild(overlay);

                overlay.addEventListener('click', () => {
                    sideMenu.classList.remove('active');
                    overlay.remove();
                });
            }
        });

        document.addEventListener('click', (e) => {
            if (sideMenu.classList.contains('active') &&
                !sideMenu.contains(e.target) &&
                !menuIcon.contains(e.target)) {
                sideMenu.classList.remove('active');
                const overlay = document.querySelector('.menu-overlay');
                if (overlay) overlay.remove();
            }
        });
    }
}

// Configurar navegação protegida
function configurarNavegacaoProtegida() {
    const linksProtegidos = document.querySelectorAll('a[href="anuncio.php"], a[href="atualizar.html"], a[href="procura.php"]');
    
    linksProtegidos.forEach(link => {
        link.addEventListener('click', (e) => {
            if (!estaLogado()) {
                e.preventDefault();
                alert('Você precisa estar logado para acessar esta página.');
                window.location.href = 'login.html';
            }
        });
    });
}

// Logout
function configurarLogout() {
    const logoutOption = document.getElementById('logout-option');
    if (logoutOption) {
        logoutOption.addEventListener('click', (e) => {
            e.preventDefault();
            
            // Fazer logout também no servidor
            fetch('logout.php')
                .then(() => {
                    localStorage.removeItem('isLoggedIn');
                    localStorage.removeItem('userData');
                    window.location.href = 'index.php';
                })
                .catch(error => {
                    console.error('Erro no logout:', error);
                    localStorage.removeItem('isLoggedIn');
                    localStorage.removeItem('userData');
                    window.location.href = 'index.php';
                });
        });
    }
}

// Função global para verificar login (pode ser chamada de outros arquivos)
window.verificarLogin = function() {
    return estaLogado();
};

window.processarLogin = async function(cpf) {
    try {
        const formData = new FormData();
        formData.append('cpf', cpf);

        const response = await fetch('login.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.status === 'success') {
            localStorage.setItem('isLoggedIn', 'true');
            localStorage.setItem('userData', JSON.stringify(result.userData));
            
            // Atualizar UI
            atualizarUI();
            
            // Redirecionar
            window.location.href = 'index.php';
            return true;
        } else {
            alert(result.message);
            return false;
        }
    } catch (error) {
        console.error('Erro no login:', error);
        alert('Erro de comunicação com o servidor.');
        return false;
    }
};

// NOVO: Configura a funcionalidade dos botões de opções do card (3 pontinhos)
function configurarMenuOpcoesSalao() {
    // 1. Adiciona um listener a toda a janela para fechar qualquer menu
    document.addEventListener('click', function(event) {
        // Se o clique NÃO foi em um botão de opções
        if (!event.target.closest('.options-btn')) {
            // Fecha todos os menus que estiverem abertos
            document.querySelectorAll('.options-menu').forEach(menu => {
                menu.style.display = 'none';
            });
        }
    });

    // 2. Adiciona listener para cada botão de opções que existir na página
    document.querySelectorAll('.options-btn').forEach(button => {
        button.addEventListener('click', function(event) {
            event.stopPropagation(); // Impede que o clique suba para o documento e feche imediatamente
            const salaoId = this.getAttribute('data-id');
            const menu = document.getElementById(`options-menu-${salaoId}`);
            
            // Fecha todos os outros menus, exceto o atual
            document.querySelectorAll('.options-menu').forEach(otherMenu => {
                if (otherMenu !== menu) {
                    otherMenu.style.display = 'none';
                }
            });

            // Alterna a visibilidade do menu atual
            if (menu.style.display === 'block') {
                menu.style.display = 'none';
            } else {
                menu.style.display = 'block';
            }
        });
    });
}