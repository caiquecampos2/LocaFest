document.addEventListener('DOMContentLoaded', function() {
    const dataInicio = document.getElementById('data_inicio');
    const dataFim = document.getElementById('data_fim');
    const diasSelecionadosContainer = document.getElementById('dias-selecionados-container');
    const diasSelecionadosLista = document.getElementById('dias-selecionados-lista');
    const resumoPreco = document.getElementById('resumo-preco');
    const btnReservar = document.getElementById('btnReservar');

    // Formatar número para Real brasileiro
    function formatarReal(valor) {
        return 'R$ ' + valor.toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    // Obter nome do dia da semana
    function getNomeDiaSemana(dia) {
        const dias = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
        return dias[dia];
    }

    function calcularReserva() {
        if (!dataInicio.value || !dataFim.value) return;

        const inicio = new Date(dataInicio.value + 'T00:00:00');
        const fim = new Date(dataFim.value + 'T00:00:00');
        const hoje = new Date();
        hoje.setHours(0, 0, 0, 0);

        // Validar datas
        if (inicio < hoje) {
            alert('Data de início não pode ser menor que hoje!');
            dataInicio.value = '';
            return;
        }

        if (fim < inicio) {
            alert('Data de término não pode ser menor que data de início!');
            dataFim.value = '';
            return;
        }

        let diasSemana = 0;
        let diasFimSemana = 0;
        let dataAtual = new Date(inicio);
        const diasSelecionados = [];

        // Calcular diferença em dias (incluindo o dia final)
        const diffTime = Math.abs(fim - inicio);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

        for (let i = 0; i < diffDays; i++) {
            const diaSemana = dataAtual.getDay();
            const dataFormatada = dataAtual.toLocaleDateString('pt-BR');
            
            if (diaSemana >= 1 && diaSemana <= 4) {
                diasSemana++;
                diasSelecionados.push({ 
                    data: dataFormatada, 
                    tipo: 'semana', 
                    preco: parseFloat(document.querySelector('input[name="preco_semana"]').value),
                    diaNome: getNomeDiaSemana(diaSemana)
                });
            } else {
                diasFimSemana++;
                diasSelecionados.push({ 
                    data: dataFormatada, 
                    tipo: 'fim_semana', 
                    preco: parseFloat(document.querySelector('input[name="preco_fim_semana"]').value),
                    diaNome: getNomeDiaSemana(diaSemana)
                });
            }

            dataAtual.setDate(dataAtual.getDate() + 1);
        }

        // Atualizar lista de dias selecionados
        diasSelecionadosLista.innerHTML = '';
        diasSelecionados.forEach(dia => {
            const div = document.createElement('div');
            div.className = 'data-item';
            div.innerHTML = `
                <span><strong>${dia.diaNome}</strong> - ${dia.data}</span>
                <span>${dia.tipo === 'semana' ? 'Dia útil' : 'Fim de semana'} - ${formatarReal(dia.preco)}</span>
            `;
            diasSelecionadosLista.appendChild(div);
        });

        // Calcular totais
        const precoSemana = parseFloat(document.querySelector('input[name="preco_semana"]').value);
        const precoFimSemana = parseFloat(document.querySelector('input[name="preco_fim_semana"]').value);
        const totalSemana = diasSemana * precoSemana;
        const totalFimSemana = diasFimSemana * precoFimSemana;
        const totalGeral = totalSemana + totalFimSemana;

        // Atualizar resumo
        document.getElementById('dias-semana').innerHTML = `
            <span>Dias de semana:</span>
            <span>${diasSemana} dias × ${formatarReal(precoSemana)} = ${formatarReal(totalSemana)}</span>
        `;
        document.getElementById('dias-fim-semana').innerHTML = `
            <span>Fim de semana:</span>
            <span>${diasFimSemana} dias × ${formatarReal(precoFimSemana)} = ${formatarReal(totalFimSemana)}</span>
        `;
        document.getElementById('total-reserva').innerHTML = `
            <span>Total:</span>
            <span>${formatarReal(totalGeral)}</span>
        `;

        // Mostrar containers
        diasSelecionadosContainer.style.display = 'block';
        resumoPreco.style.display = 'block';
        btnReservar.disabled = false;

        // Adicionar campos hidden com os totais
        document.querySelectorAll('input[name="total_semana"], input[name="total_fim_semana"], input[name="total_geral"]').forEach(input => input.remove());
        
        const form = document.getElementById('formReserva');
        
        const inputTotalSemana = document.createElement('input');
        inputTotalSemana.type = 'hidden';
        inputTotalSemana.name = 'total_semana';
        inputTotalSemana.value = totalSemana;
        form.appendChild(inputTotalSemana);

        const inputTotalFimSemana = document.createElement('input');
        inputTotalFimSemana.type = 'hidden';
        inputTotalFimSemana.name = 'total_fim_semana';
        inputTotalFimSemana.value = totalFimSemana;
        form.appendChild(inputTotalFimSemana);

        const inputTotalGeral = document.createElement('input');
        inputTotalGeral.type = 'hidden';
        inputTotalGeral.name = 'total_geral';
        inputTotalGeral.value = totalGeral;
        form.appendChild(inputTotalGeral);
    }

    // Configurar data mínima para hoje
    const hoje = new Date().toISOString().split('T')[0];
    dataInicio.min = hoje;
    dataFim.min = hoje;

    dataInicio.addEventListener('change', function() {
        if (this.value) {
            dataFim.min = this.value;
        }
        calcularReserva();
    });

    dataFim.addEventListener('change', calcularReserva);

    // Validar input manual das datas
    dataInicio.addEventListener('input', function() {
        setTimeout(() => {
            if (this.value && dataFim.value) {
                calcularReserva();
            }
        }, 100);
    });

    dataFim.addEventListener('input', function() {
        setTimeout(() => {
            if (this.value && dataInicio.value) {
                calcularReserva();
            }
        }, 100);
    });
});