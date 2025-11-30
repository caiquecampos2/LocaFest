document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('login-form');
    const cadastroForm = document.getElementById('cadastro-form');

    // Configurar formulário de LOGIN
// Configurar formulário de LOGIN
if (loginForm) {
    loginForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        console.log('Tentando fazer login...');

        try {
            const formData = new FormData(loginForm);
            
            console.log('Enviando dados:');
            for (let [key, value] of formData.entries()) {
                console.log(`${key}: ${value}`);
            }

            const response = await fetch('login.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`Erro HTTP: ${response.status}`);
            }

            const resultText = await response.text();
            console.log('Resposta bruta:', resultText);

            // Tentar parsear como JSON
            let result;
            try {
                result = JSON.parse(resultText);
            } catch (e) {
                console.error('Resposta não é JSON válido:', resultText);
                throw new Error('Resposta inválida do servidor');
            }

            console.log('Resposta JSON:', result);

            if (result.status === 'success') {
                // Login bem-sucedido
                localStorage.setItem('isLoggedIn', 'true');
                localStorage.setItem('userData', JSON.stringify(result.userData));
                window.location.href = 'index.html';
            } else {
                alert(result.message || 'Erro no login');
            }

        } catch (error) {
            console.error('Erro completo:', error);
            alert('Erro: ' + error.message);
        }
    });
}
    // Resto do código permanece igual...
    // Configurar formulário de CADASTRO
    if (cadastroForm) {
        cadastroForm.addEventListener('submit', function(e) {
            const senha = document.getElementById('senha').value;
            const confirmar = document.getElementById('confirmar_senha').value;
            
            if (senha !== confirmar) {
                e.preventDefault();
                alert('As senhas não coincidem!');
                return false;
            }
            
            // Validar proprietário
            const proprietario = document.getElementById('proprietario').value.toUpperCase();
            if (proprietario !== 'SIM' && proprietario !== 'NÃO' && proprietario !== 'NAO') {
                e.preventDefault();
                alert('Para "É proprietário?" digite apenas SIM ou NÃO');
                return false;
            }
            
            return true;
        });
    }

    // Configurar menu lateral (fallback)
    const menuIcon = document.getElementById("menu-icon");
    const aside = document.querySelector("aside");

    if (menuIcon && aside) {
        menuIcon.addEventListener("click", () => {
            aside.classList.toggle("active");
        });
    }
    // Antes de enviar o form, limpe a formatação do CPF
const cpf_limpo = cpf.replace(/\D/g, '');
formData.append('cpf', cpf_limpo); // Envie sem formatação
});