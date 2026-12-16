// Teclado na página de busca: ↑/↓ percorrem os resultados sem tirar a mão do
// teclado, Esc no campo limpa o termo e Esc num resultado volta ao campo com o
// texto selecionado. Progressivo: sem JS os links continuam na ordem natural do
// Tab, e o campo continua sendo um formulário GET comum.
export function ligarBuscaTeclado() {
    const campo = document.getElementById('busca-q');
    const painel = campo?.closest('.painel-mapa');
    if (!campo || !painel) return;

    const resultados = () => [...painel.querySelectorAll('a.linha-busca')]
        .filter((link) => link.offsetParent !== null);

    const focar = (indice) => {
        const itens = resultados();
        if (!itens.length) return false;

        const alvo = itens[Math.max(0, Math.min(itens.length - 1, indice))];
        alvo.focus();
        alvo.scrollIntoView({ block: 'nearest' });
        return true;
    };

    campo.addEventListener('keydown', (evento) => {
        if (evento.altKey || evento.ctrlKey || evento.metaKey) return;

        if (evento.key === 'ArrowDown') {
            if (focar(0)) evento.preventDefault();
        } else if (evento.key === 'ArrowUp') {
            if (focar(resultados().length - 1)) evento.preventDefault();
        } else if (evento.key === 'Escape' && campo.value !== '') {
            evento.preventDefault();
            campo.value = '';
            campo.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });

    painel.addEventListener('keydown', (evento) => {
        const atual = evento.target.closest?.('a.linha-busca');
        if (!atual) return;

        const itens = resultados();
        const indice = itens.indexOf(atual);
        if (indice < 0) return;

        if (evento.key === 'ArrowDown') {
            if (indice < itens.length - 1) {
                evento.preventDefault();
                focar(indice + 1);
            }
        } else if (evento.key === 'ArrowUp') {
            evento.preventDefault();
            if (indice > 0) {
                focar(indice - 1);
            } else {
                campo.focus();
                campo.select();
            }
        } else if (evento.key === 'Home') {
            evento.preventDefault();
            focar(0);
        } else if (evento.key === 'End') {
            evento.preventDefault();
            focar(itens.length - 1);
        } else if (evento.key === 'Escape') {
            evento.preventDefault();
            campo.focus();
            campo.select();
        }
    });
}
