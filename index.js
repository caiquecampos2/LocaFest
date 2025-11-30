function inicializarIndex() {
    console.log('Página index.php carregada');
    
    if (usuarioLogado && userData) {
        localStorage.setItem('isLoggedIn', 'true');
        localStorage.setItem('userData', JSON.stringify(userData));
    } else {
        localStorage.removeItem('isLoggedIn');
        localStorage.removeItem('userData');
    }
    
    console.log('Index inicializado - usuário logado:', usuarioLogado);
}