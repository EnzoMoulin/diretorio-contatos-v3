/**
 * Modo balcão: o campo nasce focado e com o termo selecionado. O `autofocus`
 * do HTML cobre a abertura; este módulo garante o foco na volta pelo histórico
 * e deixa o texto selecionado para digitar a próxima busca sem apagar letra
 * por letra. Nada aqui é obrigatório para buscar — sem JS o campo e o Enter
 * continuam funcionando.
 */
export function ligarBalcao() {
    const campo = document.getElementById('balcao-q');

    if (!(campo instanceof HTMLInputElement)) {
        return;
    }

    const focar = () => {
        if (document.activeElement !== campo) {
            campo.focus({ preventScroll: true });
        }

        campo.select();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', focar, { once: true });
    } else {
        focar();
    }

    window.addEventListener('pageshow', (evento) => {
        if (evento.persisted) {
            focar();
        }
    });
}
