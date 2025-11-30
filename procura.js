// procura.js - Script específico para a página de procura

// Inicialização específica da página
function inicializarProcura() {
    console.log('Página procura.php carregada');
    configurarMenusOpcoes();
}

// Função para ver detalhes do salão
function verDetalhes(idSalao) {
    window.location.href = 'detalhes_salao.php?id=' + idSalao;
}

// ------------------------------------------------------------------
// FUNÇÕES PARA O MENU DE OPÇÕES DO PROPRIETÁRIO
// ------------------------------------------------------------------

// Configurar todos os menus de opções
function configurarMenusOpcoes() {
    // Fechar menus ao clicar fora
    document.addEventListener('click', function(event) {
        if (!event.target.closest('.options-btn') && !event.target.closest('.options-menu')) {
            fecharTodosOsMenus();
        }
    });
}

// Função para abrir/fechar o menu de opções
function toggleMenu(event, idSalao) {
    event.stopPropagation();
    
    const menu = document.getElementById(`menu-${idSalao}`);
    
    // Fecha outros menus abertos
    fecharTodosOsMenus(menu);
    
    // Alterna o menu atual
    if (menu.classList.contains('show')) {
        menu.classList.remove('show');
    } else {
        menu.classList.add('show');
    }
}

// Fechar todos os menus exceto o especificado
function fecharTodosOsMenus(menuExcecao = null) {
    document.querySelectorAll('.options-menu').forEach(menu => {
        if (menu !== menuExcecao) {
            menu.classList.remove('show');
        }
    });
}

// Função para confirmar a exclusão
function confirmarExclusao(idSalao, event) {
    event.preventDefault();
    event.stopPropagation();
    
    if (confirm("⚠️ ATENÇÃO: Tem certeza que deseja excluir este anúncio?\n\nEsta ação é irreversível e todas as imagens serão removidas.")) {
        window.location.href = `excluir_salao.php?id=${idSalao}`;
    }
    
    // Fecha o menu após a tentativa
    const menu = document.getElementById(`menu-${idSalao}`);
    if (menu) menu.classList.remove('show');
}

// ------------------------------------------------------------------

// Inicializar quando o DOM estiver pronto
document.addEventListener('DOMContentLoaded', function() {
    inicializarProcura();
});

// Exportar funções para uso global
window.verDetalhes = verDetalhes;
window.toggleMenu = toggleMenu;
window.confirmarExclusao = confirmarExclusao;