document.addEventListener('DOMContentLoaded', () => {
    const statusMessage = document.getElementById('status-message');
    const userData = JSON.parse(localStorage.getItem('userData'));

    if (userData) {
        preencherFormularioAtualizar(userData);
        configurarAtualizacaoUsuario();
        verificarStatusAtualizacao();
    } else {
        if (statusMessage) {
            statusMessage.textContent = 'Você precisa estar logado para acessar esta página.';
            statusMessage.style.display = 'block';
            statusMessage.style.backgroundColor = '#f8d7da';
            statusMessage.style.color = '#721c24';
            statusMessage.style.border = '1px solid #f5c6cb';
        }
        setTimeout(() => {
            window.location.href = 'login.html';
        }, 2000);
    }

    function preencherFormularioAtualizar(data) {
        document.getElementById('nome').value = data.nome || '';
        document.getElementById('data_nascimento').value = data.data_nascimento || '';
        document.getElementById('email').value = data.email || '';
        document.getElementById('telefone').value = data.telefone || '';
        document.getElementById('cpf').value = data.cpf || '';
    }

    function configurarAtualizacaoUsuario() {
        const atualizarForm = document.getElementById('atualizar-form');
        if (atualizarForm) {
            atualizarForm.addEventListener('submit', function (e) {
                const novaSenha = document.getElementById('nova_senha').value;
                const confirmarSenha = document.getElementById('confirmar_senha').value;

                if (novaSenha !== confirmarSenha) {
                    e.preventDefault();
                    showMessage('A nova senha e a confirmação não coincidem!', 'error');
                }
            });
        }
    }

    function verificarStatusAtualizacao() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('sucesso') === '1') {
            showMessage('Dados atualizados com sucesso!', 'success');
        }
    }

    function showMessage(message, type) {
        if (statusMessage) {
            statusMessage.textContent = message;
            statusMessage.style.display = 'block';
            statusMessage.style.backgroundColor = type === 'success' ? '#d4edda' : '#f8d7da';
            statusMessage.style.color = type === 'success' ? '#155724' : '#721c24';
            statusMessage.style.border = type === 'success' ? '1px solid #c3e6cb' : '1px solid #f5c6cb';
            setTimeout(() => {
                statusMessage.style.display = 'none';
            }, 5000);
        }
    }
});
