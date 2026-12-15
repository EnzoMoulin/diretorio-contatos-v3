// Botão "copiar" — um listener delegado para a página inteira. Nasceu na
// listagem por canal e vale também para a página do local e para o número
// mascarado de Telefones úteis: qualquer elemento com `data-copiar` copia o
// valor. Com `.rotulo-copiar` dentro, troca o rótulo por "copiado" por 1,6 s;
// sem rótulo (o próprio número), avisa pelo toast de `data-aviso`.
import { avisar } from './aviso';

export function ligarCopiar() {
    document.addEventListener('click', (evento) => {
        const botao = evento.target.closest('[data-copiar]');

        if (!botao) {
            return;
        }

        const rotulo = botao.querySelector('.rotulo-copiar');
        const original = rotulo ? rotulo.textContent : '';
        const valor = botao.getAttribute('data-copiar') ?? '';

        const pronto = () => {
            if (!rotulo) {
                avisar(botao.getAttribute('data-aviso') || 'Copiado');
                return;
            }

            rotulo.textContent = 'copiado';
            window.setTimeout(() => {
                rotulo.textContent = original;
            }, 1600);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(valor).then(pronto);
            return;
        }

        const campo = document.createElement('textarea');
        campo.value = valor;
        document.body.appendChild(campo);
        campo.select();
        document.execCommand('copy');
        document.body.removeChild(campo);
        pronto();
    });
}
