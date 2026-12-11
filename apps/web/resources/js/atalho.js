/**
 * Ctrl+K (⌘K no Mac) foca o campo de busca. É atalho, nunca o único caminho: o
 * campo do topo está em todas as telas, com rótulo acessível, e a página /busca
 * tem o próprio campo com botão.
 *
 * A página da busca vem depois do topo no DOM, então o último visível é o campo
 * dela — é o que o atalho deve focar quando a pessoa já está buscando.
 */
export function ligarAtalhoBusca() {
    document.addEventListener('keydown', (evento) => {
        if (!(evento.ctrlKey || evento.metaKey) || evento.key.toLowerCase() !== 'k') {
            return;
        }

        const campos = [...document.querySelectorAll('[data-busca-campo]')]
            .filter((campo) => campo.offsetParent !== null);

        if (campos.length === 0) {
            return;
        }

        evento.preventDefault();

        const campo = campos[campos.length - 1];
        campo.focus();
        campo.select();
    });
}
