document.addEventListener('DOMContentLoaded', function() {
    const cadastroForm = document.getElementById('cadastro-form');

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
});