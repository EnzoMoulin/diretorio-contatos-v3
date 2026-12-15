// Aviso flutuante (toast) de retorno — usado por copiar e compartilhar.
// `role=status` já anuncia o texto no leitor de tela; o toast dá o retorno
// visual por 2,4 s.
export function avisar(texto) {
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
