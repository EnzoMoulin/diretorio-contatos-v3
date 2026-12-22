/**
 * Sugestões ao vivo da busca global na barra do topo e na gaveta (22/12/2026).
 *
 * A barra do topo e a gaveta viram um combobox: a partir de 2 caracteres,
 * depois de 200 ms sem digitar, consultam a mesma `/api/v1/busca` da paleta e
 * dos resultados completos, com AbortController para descartar respostas
 * antigas. Os itens são os mesmos da paleta (ícone, título, meta e destino,
 * vindos de `busca-rapida.js`). Enter no campo continua enviando para `/busca`;
 * com uma opção focada pelo ↑/↓, o Enter abre a opção. Esc fecha a lista
 * primeiro e, se ela já estiver fechada, limpa o campo.
 *
 * A busca da gaveta nasce dentro de `<template x-if>` do Alpine; um
 * MutationObserver liga a instância quando ela aparece. `/busca` fica de fora:
 * é a lista completa, paginada, compartilhável e funcional sem JavaScript.
 */
import { GRUPOS, diversificar, iconeDe, montarItem } from './busca-rapida';
import { guardarRecente, montarSecaoRecentes } from './recentes';

const ATRASO = 200;
const LIMITE = 8;
const LIMITE_API = 20;
const MINIMO = 2;

const VIVOS = new Set();
let escutandoFora = false;

function vigiarCliqueFora() {
    if (escutandoFora) {
        return;
    }

    escutandoFora = true;

    document.addEventListener('click', (evento) => {
        for (const controle of VIVOS) {
            if (!controle.embrulho.isConnected) {
                VIVOS.delete(controle);

                continue;
            }

            if (controle.aberta() && !controle.embrulho.contains(evento.target)) {
                controle.fechar();
            }
        }
    });
}

function basesDe(embrulho) {
    const painel = document.querySelector('[data-paleta]');
    const dados = painel?.dataset ?? {};

    return {
        busca: dados.urlBusca ?? '/api/v1/busca',
        buscaTela: embrulho.dataset.sugestoesUrl ?? '/busca',
        comarca: dados.urlComarca ?? '/comarca',
        local: dados.urlLocal ?? '/local',
        contato: dados.urlContato ?? '/contato',
        uteis: dados.urlUteis ?? '/uteis',
    };
}

function montarRodape(escopo, texto, url) {
    const link = document.createElement('a');
    link.className = 'paleta-item paleta-todos sugestoes-todos';
    link.href = url;
    link.setAttribute('role', 'option');
    link.setAttribute('aria-selected', 'false');

    const caixaIcone = document.createElement('span');
    caixaIcone.className = 'paleta-item-icone';
    caixaIcone.setAttribute('aria-hidden', 'true');
    caixaIcone.append(iconeDe(escopo, 'busca'));

    const textoCaixa = document.createElement('span');
    textoCaixa.className = 'paleta-item-texto';

    const titulo = document.createElement('span');
    titulo.className = 'paleta-item-titulo';
    titulo.textContent = texto;
    textoCaixa.append(titulo);

    const seta = document.createElement('span');
    seta.className = 'paleta-item-seta';
    seta.setAttribute('aria-hidden', 'true');
    seta.append(iconeDe(escopo, 'chevron'));

    link.append(caixaIcone, textoCaixa, seta);

    return link;
}

function ligarUma(embrulho) {
    if (embrulho.dataset.sugestoesLigado === '1') {
        return;
    }

    const campo = embrulho.querySelector('input[data-busca-campo]');
    const lista = embrulho.querySelector('[data-sugestoes-lista]');
    const aviso = embrulho.querySelector('[data-sugestoes-aviso]');

    if (!(campo instanceof HTMLInputElement) || !(lista instanceof HTMLElement)) {
        return;
    }

    embrulho.dataset.sugestoesLigado = '1';

    const escopo = document;
    const bases = basesDe(embrulho);
    const prefixo = (lista.id || 'sugestoes').replace(/[^a-zA-Z0-9_-]/g, '');
    const formulario = embrulho.matches('form') ? embrulho : embrulho.querySelector('form');

    let timer = 0;
    let controlador = null;
    let sequencia = 0;

    const itens = () => Array.from(lista.querySelectorAll('a.paleta-item'));
    const aberta = () => !lista.hidden;

    const anunciar = (texto) => {
        if (aviso) {
            aviso.textContent = texto;
        }
    };

    const cancelar = () => {
        window.clearTimeout(timer);
        controlador?.abort();
        controlador = null;
        sequencia++;
    };

    const abrir = () => {
        lista.hidden = false;
        campo.setAttribute('aria-expanded', 'true');
    };

    const fechar = () => {
        cancelar();
        lista.hidden = true;
        lista.replaceChildren();
        lista.removeAttribute('aria-busy');
        delete lista.dataset.termo;
        campo.setAttribute('aria-expanded', 'false');
    };

    const mostrarAviso = (texto) => {
        const paragrafo = document.createElement('p');
        paragrafo.className = 'paleta-vazio';
        paragrafo.textContent = texto;
        lista.replaceChildren(paragrafo);
        lista.removeAttribute('aria-busy');
        abrir();
    };

    const mostrarRecentes = (filtro = '') => {
        cancelar();
        const secao = montarSecaoRecentes(escopo, bases, prefixo, {
            opcoes: true,
            filtro,
            aoLimpar: () => {
                fechar();
                campo.focus();
                anunciar('Buscas recentes apagadas.');
            },
        });

        lista.removeAttribute('aria-busy');
        delete lista.dataset.termo;

        if (!secao) {
            fechar();

            return false;
        }

        lista.replaceChildren(secao);
        abrir();
        anunciar('Buscas recentes.');

        return true;
    };

    const renderizar = (dados, termo) => {
        const todos = Array.isArray(dados?.resultados) ? dados.resultados : [];
        const resultados = diversificar(todos, LIMITE);
        const urlCompleta = `${bases.buscaTela}?q=${encodeURIComponent(termo)}`;

        lista.replaceChildren();
        lista.dataset.termo = termo;

        if (resultados.length === 0) {
            mostrarAviso(`Nada encontrado para “${dados?.termo ?? termo}”.`);
            anunciar(`Nada encontrado para “${termo}”.`);

            return;
        }

        const porTipo = new Map(GRUPOS.map((grupo) => [grupo.tipo, []]));

        for (const item of resultados) {
            if (porTipo.has(item.tipo)) {
                porTipo.get(item.tipo).push(item);
            }
        }

        for (const grupo of GRUPOS) {
            const achados = porTipo.get(grupo.tipo);

            if (achados.length === 0) {
                continue;
            }

            const secao = document.createElement('div');
            secao.className = 'paleta-grupo';
            secao.setAttribute('role', 'group');

            const id = `${prefixo}-${grupo.tipo}`;
            secao.setAttribute('aria-labelledby', id);

            const titulo = document.createElement('h3');
            titulo.className = 'paleta-grupo-titulo';
            titulo.id = id;
            titulo.textContent = achados.length === 1 ? grupo.um : grupo.muitos;

            const itensLista = document.createElement('ul');
            itensLista.className = 'paleta-lista';
            itensLista.setAttribute('role', 'presentation');

            for (const item of achados) {
                const link = montarItem(escopo, item, bases, termo);

                if (!link) {
                    continue;
                }

                link.setAttribute('role', 'option');
                link.setAttribute('aria-selected', 'false');

                const linha = document.createElement('li');
                linha.setAttribute('role', 'presentation');
                linha.append(link);
                itensLista.append(linha);
            }

            if (itensLista.children.length === 0) {
                continue;
            }

            secao.append(titulo, itensLista);
            lista.append(secao);
        }

        const total = Number.isFinite(dados?.total) ? Number(dados.total) : resultados.length;
        const sobram = total - resultados.length;
        const textoRodape = sobram > 0
            ? `Ver todos os ${total} resultados`
            : 'Ver busca completa';

        lista.append(montarRodape(escopo, textoRodape, urlCompleta));
        lista.removeAttribute('aria-busy');
        abrir();
        anunciar(`${resultados.length} ${resultados.length === 1 ? 'resultado' : 'resultados'} para “${termo}”.`);
    };

    const buscar = async (termo) => {
        const minha = ++sequencia;
        controlador?.abort();
        controlador = new AbortController();

        if (aberta()) {
            lista.setAttribute('aria-busy', 'true');
        }

        try {
            const resposta = await fetch(
                `${bases.busca}?q=${encodeURIComponent(termo)}&limite=${LIMITE_API}`,
                {
                    headers: { Accept: 'application/json' },
                    signal: controlador.signal,
                },
            );

            if (!resposta.ok) {
                throw new Error(`HTTP ${resposta.status}`);
            }

            const dados = await resposta.json();

            if (minha !== sequencia) {
                return;
            }

            renderizar(dados, termo);
        } catch (erro) {
            if (erro?.name === 'AbortError' || minha !== sequencia) {
                return;
            }

            mostrarAviso('A busca não respondeu agora. Tente de novo ou use a busca completa.');
            anunciar('A busca não respondeu agora.');
        } finally {
            if (minha === sequencia) {
                lista.removeAttribute('aria-busy');
            }
        }
    };

    campo.addEventListener('input', () => {
        const termo = campo.value.trim();
        cancelar();

        if (termo.length === 0) {
            fechar();
            anunciar('');

            return;
        }

        if (termo.length < MINIMO) {
            mostrarRecentes(termo);

            return;
        }

        if (aberta()) {
            lista.setAttribute('aria-busy', 'true');
        }

        timer = window.setTimeout(() => buscar(termo), ATRASO);
    });

    campo.addEventListener('focus', () => {
        if (campo.value.trim() === '' && !aberta()) {
            mostrarRecentes();
        }
    });

    campo.addEventListener('keydown', (evento) => {
        if (evento.isComposing) {
            return;
        }

        if (evento.key === 'Escape') {
            if (aberta()) {
                evento.preventDefault();
                evento.stopPropagation();
                fechar();
                anunciar('');

                return;
            }

            if (campo.value !== '') {
                evento.preventDefault();
                evento.stopPropagation();
                campo.value = '';
                campo.dispatchEvent(new Event('input', { bubbles: true }));
            }

            return;
        }

        if (!aberta() || !['ArrowDown', 'ArrowUp'].includes(evento.key)) {
            return;
        }

        const opcoes = itens();

        if (opcoes.length === 0) {
            return;
        }

        evento.preventDefault();
        (evento.key === 'ArrowDown' ? opcoes[0] : opcoes[opcoes.length - 1]).focus();
    });

    lista.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') {
            evento.preventDefault();
            evento.stopPropagation();
            fechar();
            campo.focus();
            anunciar('');

            return;
        }

        const opcoes = itens();
        const atual = opcoes.indexOf(document.activeElement);

        if (atual === -1) {
            return;
        }

        if (evento.key === 'ArrowDown') {
            evento.preventDefault();

            if (atual + 1 < opcoes.length) {
                opcoes[atual + 1].focus();
            }
        } else if (evento.key === 'ArrowUp') {
            evento.preventDefault();

            if (atual > 0) {
                opcoes[atual - 1].focus();
            } else {
                campo.focus();
            }
        } else if (evento.key === 'Home') {
            evento.preventDefault();
            opcoes[0].focus();
        } else if (evento.key === 'End') {
            evento.preventDefault();
            opcoes[opcoes.length - 1].focus();
        }
    });

    // O foco anda pelas opções (o campo mantém `aria-expanded`); marcar a
    // opção focada com `aria-selected` é o que o leitor de tela anuncia como
    // seleção corrente na lista.
    lista.addEventListener('focusin', (evento) => {
        if (!(evento.target instanceof Element)) {
            return;
        }

        const opcao = evento.target.closest('a.paleta-item');

        if (!opcao) {
            return;
        }

        for (const item of itens()) {
            item.setAttribute('aria-selected', item === opcao ? 'true' : 'false');
        }
    });

    lista.addEventListener('focusout', (evento) => {
        if (evento.target instanceof Element) {
            evento.target.closest('a.paleta-item')?.setAttribute('aria-selected', 'false');
        }
    });

    formulario?.addEventListener('submit', () => {
        guardarRecente(campo.value);
    });

    lista.addEventListener('click', (evento) => {
        if (evento.target instanceof Element && evento.target.closest('a.paleta-item')) {
            if (lista.dataset.termo) {
                guardarRecente(lista.dataset.termo);
            }

            // Deixa a navegação padrão do link acontecer antes de desmontar a
            // lista; em mailto:/tel: a página fica e o menu fecha em seguida.
            window.setTimeout(fechar, 0);
        }
    });

    embrulho.addEventListener('focusout', () => {
        window.setTimeout(() => {
            if (aberta() && !embrulho.contains(document.activeElement)) {
                fechar();
            }
        }, 0);
    });

    VIVOS.add({ embrulho, aberta, fechar });
    vigiarCliqueFora();
}

export function ligarSugestoesBusca() {
    const ligarTodos = () => {
        document.querySelectorAll('[data-sugestoes-busca]:not([data-sugestoes-ligado="1"])')
            .forEach(ligarUma);
    };

    ligarTodos();

    if (typeof MutationObserver !== 'undefined' && document.body) {
        new MutationObserver(ligarTodos).observe(document.body, {
            childList: true,
            subtree: true,
        });
    }
}
