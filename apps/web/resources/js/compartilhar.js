// Compartilhar — usa `navigator.share` onde existe (celular) e, sem ele, copia
// o link canônico da ficha com aviso. O que se compartilha é a **URL**, não o
// texto da tela: quem recebe cai na ficha certa, com o valor atual do banco.
function avisar(texto) {
    let aviso = document.querySelector('.toast');

    if (!aviso) {
        aviso = document.createElement('p');
        aviso.className = 'toast';
        aviso.setAttribute('role', 'status');
        aviso.setAttribute('aria-live', 'polite');
        document.body.appendChild(aviso);
    }

    aviso.textContent = texto;
    aviso.classList.add('toast-visivel');

    window.clearTimeout(avisar.tempo);
    avisar.tempo = window.setTimeout(() => {
        aviso.classList.remove('toast-visivel');
    }, 2400);
}

function copiarLink(url) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        return navigator.clipboard.writeText(url);
    }

    const campo = document.createElement('textarea');
    campo.value = url;
    document.body.appendChild(campo);
    campo.select();
    document.execCommand('copy');
    document.body.removeChild(campo);

    return Promise.resolve();
}

export function ligarCompartilhar() {
    document.addEventListener('click', (evento) => {
        const botao = evento.target.closest('[data-compartilhar]');

        if (!botao) {
            return;
        }

        const url = botao.getAttribute('data-url');

        if (!url) {
            return;
        }

        const titulo = botao.getAttribute('data-titulo') || document.title;

        if (navigator.share) {
            navigator.share({ title: titulo, url }).catch(() => {
                // Cancelar o menu do sistema não é erro e não vira aviso.
            });

            return;
        }

        copiarLink(url).then(() => avisar('Link do contato copiado'));
    });
}
