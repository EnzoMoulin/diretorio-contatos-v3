/**
 * "x" de limpar os campos de busca global e CEP.
 *
 * O botão nasce escondido e só aparece quando o campo tem texto. Quando não há
 * filtro aplicado, limpar é só apagar o rascunho e devolver o foco; quando há
 * filtro na URL, o Blade já desenhou um link para a rota limpa e o clique
 * navega para zerar o filtro — esse caminho funciona sem JavaScript.
 *
 * A escuta é delegada no documento porque a busca da gaveta nasce dentro de um
 * `<template x-if>` do Alpine: quando este módulo roda, o campo e o botão ainda
 * não existem no DOM.
 */
export function ligarLimparCampos() {
    const acharCampo = (botao) => document.getElementById(botao.dataset.limparPara);

    const atualizar = (botao) => {
        const campo = acharCampo(botao);
        if (campo) {
            botao.hidden = campo.value === '';
        }
    };

    document.querySelectorAll('[data-limpar-para]').forEach(atualizar);

    document.addEventListener('input', (evento) => {
        const campo = evento.target;
        if (!(campo instanceof HTMLInputElement) || campo.id === '') {
            return;
        }

        const botao = document.querySelector(`[data-limpar-para="${campo.id}"]`);
        if (botao) {
            botao.hidden = campo.value === '';
        }
    });

    document.addEventListener('click', (evento) => {
        const botao = evento.target.closest?.('[data-limpar-para]');
        if (!botao || botao.tagName !== 'BUTTON') {
            return;
        }

        const campo = acharCampo(botao);
        if (!campo) {
            return;
        }

        campo.value = '';
        campo.dispatchEvent(new Event('input', { bubbles: true }));
        campo.focus();
    });
}
