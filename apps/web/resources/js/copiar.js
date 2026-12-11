// Botão "copiar" — um listener delegado para a página inteira. Nasceu na
// listagem por canal e vale também para a página do local: qualquer elemento
// com `data-copiar` copia o valor e troca o rótulo por "copiado" por 1,6 s.
export function ligarCopiar() {
    document.addEventListener('click', (evento) => {
        const botao = evento.target.closest('[data-copiar]');

        if (!botao) {
            return;
        }

        const rotulo = botao.querySelector('.rotulo-copiar');
        const original = rotulo ? rotulo.textContent : '';

        const pronto = () => {
            if (!rotulo) {
                return;
            }

            rotulo.textContent = 'copiado';
            window.setTimeout(() => {
                rotulo.textContent = original;
            }, 1600);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(botao.getAttribute('data-copiar')).then(pronto);
            return;
        }

        const campo = document.createElement('textarea');
        campo.value = botao.getAttribute('data-copiar');
        document.body.appendChild(campo);
        campo.select();
        document.execCommand('copy');
        document.body.removeChild(campo);
        pronto();
    });
}
