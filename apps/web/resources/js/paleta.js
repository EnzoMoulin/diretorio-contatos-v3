/**
 * Paleta de busca rápida (item 10 do backlog, 22/12/2026).
 *
 * Ctrl/⌘ K abre um `<dialog>` nativo em qualquer página: o foco vai para o
 * campo, a busca consulta a mesma API pública de `/api/v1/busca`, os
 * resultados são agrupados por tipo e o Enter abre o primeiro. Com o campo
 * vazio a paleta mostra atalhos (comarcas, Sede, telefones úteis, favoritos)
 * e o ↑/↓ percorre tudo. O campo do topo e a busca completa continuam sendo
 * os caminhos sem atalho — a paleta é atalho, nunca a única porta.
 */

const GRUPOS = [
    { tipo: 'comarca', um: 'comarca', muitos: 'comarcas' },
    { tipo: 'local', um: 'local', muitos: 'locais' },
    { tipo: 'no', um: 'unidade ou setor', muitos: 'unidades e setores' },
    { tipo: 'contato', um: 'contato', muitos: 'contatos' },
    { tipo: 'util', um: 'telefone útil', muitos: 'telefones úteis' },
];

const somenteDigitos = (valor) => String(valor ?? '').replace(/\D/g, '');
const somenteTelefone = (valor) => String(valor ?? '').replace(/[^0-9+]/g, '');

function iconeDe(dialogo, nome) {
    const molde = dialogo.querySelector(`template[data-paleta-icone="${nome}"]`);
    const clone = molde?.content.firstElementChild?.cloneNode(true);

    if (clone) {
        return clone;
    }

    const vazio = document.createElement('span');
    vazio.setAttribute('aria-hidden', 'true');

    return vazio;
}

function nomeDoIcone(tipo, canal) {
    if (tipo === 'comarca') {
        return 'comarca';
    }

    if (tipo === 'local') {
        return 'local';
    }

    if (tipo === 'no') {
        return 'no';
    }

    if (tipo === 'util') {
        return 'util';
    }

    const nomeCanal = String(canal ?? '').toLowerCase();

    if (nomeCanal === 'ramal') {
        return 'ramal';
    }

    if (nomeCanal === 'e-mail' || nomeCanal === 'email') {
        return 'email';
    }

    if (nomeCanal === 'whatsapp') {
        return 'whatsapp';
    }

    return 'telefone';
}

/**
 * Mesma montagem de destino de `linha-busca.blade.php`: o valor mascarado da
 * demonstração nunca vira discagem; telefone útil real continua acionando o
 * canal, e o que não disca abre a lista na âncora do número.
 */
function destinoDe(item, bases) {
    const tipo = String(item.tipo ?? '');
    const chave = encodeURIComponent(String(item.chave ?? ''));
    const valor = item.valor !== null && item.valor !== undefined ? String(item.valor) : '';
    const canal = String(item.canal ?? '').toLowerCase();
    const mascarado = valor.includes('X');

    switch (tipo) {
        case 'comarca':
            return `${bases.comarca}/${chave}`;
        case 'local':
        case 'no':
            return `${bases.local}/${chave}`;
        case 'contato':
            return `${bases.contato}/${chave}`;
        case 'util':
            if (mascarado) {
                return `${bases.uteis}#${chave}`;
            }

            if (canal === 'e-mail') {
                return `mailto:${valor}`;
            }

            if (canal === 'whatsapp' && somenteDigitos(valor).length >= 10) {
                return `https://wa.me/55${somenteDigitos(valor)}`;
            }

            if (somenteTelefone(valor).length >= 8) {
                return `tel:${somenteTelefone(valor)}`;
            }

            return `${bases.uteis}#${chave}`;
        default:
            return null;
    }
}

function montarItem(dialogo, item, bases) {
    const tipo = String(item.tipo ?? '');
    const valor = item.valor !== null && item.valor !== undefined ? String(item.valor) : null;
    const canal = item.canal !== null && item.canal !== undefined ? String(item.canal) : null;
    const contexto = item.contexto !== null && item.contexto !== undefined ? String(item.contexto) : null;
    const rotulo = String(item.rotulo ?? '');
    const destino = destinoDe(item, bases);

    if (!destino) {
        return null;
    }

    const externo = tipo === 'util' && !destino.startsWith(`${bases.uteis}#`);
    const titulo = tipo === 'contato' ? (valor ?? rotulo) : rotulo;
    const mono = tipo === 'contato' || tipo === 'util';

    let meta;

    if (tipo === 'contato') {
        meta = [canal, contexto].filter(Boolean).join(' · ');
    } else if (tipo === 'util') {
        meta = [canal, valor].filter(Boolean).join(' · ');
    } else {
        meta = contexto ?? '';
    }

    const link = document.createElement('a');
    link.className = 'paleta-item';
    link.href = destino;

    if (/^(https?:|mailto:|tel:)/.test(destino)) {
        link.rel = 'noopener';
    }

    const caixaIcone = document.createElement('span');
    caixaIcone.className = 'paleta-item-icone';
    caixaIcone.setAttribute('aria-hidden', 'true');
    caixaIcone.append(iconeDe(dialogo, nomeDoIcone(tipo, canal)));

    const texto = document.createElement('span');
    texto.className = 'paleta-item-texto';

    const caixaTitulo = document.createElement('span');
    caixaTitulo.className = `paleta-item-titulo${mono ? ' paleta-item-titulo--mono' : ''}`;
    caixaTitulo.textContent = titulo;
    texto.append(caixaTitulo);

    if (meta !== '') {
        const caixaMeta = document.createElement('span');
        caixaMeta.className = 'paleta-item-meta';
        caixaMeta.textContent = meta;
        texto.append(caixaMeta);
    }

    const seta = document.createElement('span');
    seta.className = 'paleta-item-seta';
    seta.setAttribute('aria-hidden', 'true');
    seta.append(iconeDe(dialogo, externo ? 'externo' : 'chevron'));

    link.append(caixaIcone, texto, seta);

    return link;
}

export function ligarPaleta() {
    const dialogo = document.querySelector('[data-paleta]');

    if (!(dialogo instanceof HTMLDialogElement) || typeof dialogo.showModal !== 'function') {
        return;
    }

    const campo = dialogo.querySelector('[data-paleta-campo]');
    const saida = dialogo.querySelector('[data-paleta-resultados]');
    const aviso = dialogo.querySelector('[data-paleta-aviso]');
    const formulario = dialogo.querySelector('[data-paleta-form]');
    const fechar = dialogo.querySelector('[data-paleta-fechar]');
    const completa = dialogo.querySelector('[data-paleta-completa]');

    if (!(campo instanceof HTMLInputElement) || !saida || !(formulario instanceof HTMLFormElement)) {
        return;
    }

    const bases = {
        busca: dialogo.dataset.urlBusca ?? '/api/v1/busca',
        buscaTela: dialogo.dataset.urlBuscaTela ?? '/busca',
        comarca: dialogo.dataset.urlComarca ?? '/comarca',
        local: dialogo.dataset.urlLocal ?? '/local',
        contato: dialogo.dataset.urlContato ?? '/contato',
        uteis: dialogo.dataset.urlUteis ?? '/uteis',
    };
    const inicio = saida.innerHTML;

    let timer = 0;
    let controlador = null;
    let sequencia = 0;

    const anunciar = (texto) => {
        if (aviso) {
            aviso.textContent = texto;
        }
    };

    const itens = () => Array.from(saida.querySelectorAll('a.paleta-item'));

    const cancelar = () => {
        window.clearTimeout(timer);
        controlador?.abort();
        controlador = null;
        sequencia++;
    };

    const limpar = () => {
        cancelar();
        saida.innerHTML = inicio;
        saida.removeAttribute('aria-busy');
        delete saida.dataset.termo;

        if (completa) {
            completa.href = bases.buscaTela;
        }
    };

    // Limpa já no fechamento: o evento `close` do `<dialog>` não é garantido
    // em todo navegador/automação, e a classe no body precisa sair na hora.
    const fecharPaleta = () => {
        if (dialogo.open) {
            dialogo.close();
        }

        document.body.classList.remove('paleta-aberta');
        campo.value = '';
        limpar();
        anunciar('');
    };

    const mostrarAviso = (texto) => {
        saida.replaceChildren();

        const paragrafo = document.createElement('p');
        paragrafo.className = 'paleta-vazio';
        paragrafo.textContent = texto;
        saida.append(paragrafo);
    };

    const renderizar = (dados, termo) => {
        const resultados = Array.isArray(dados?.resultados) ? dados.resultados : [];

        saida.replaceChildren();

        const urlCompleta = `${bases.buscaTela}?q=${encodeURIComponent(termo)}`;

        if (completa) {
            completa.href = urlCompleta;
        }

        saida.dataset.termo = termo;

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

            const secao = document.createElement('section');
            secao.className = 'paleta-grupo';

            const id = `paleta-grupo-${grupo.tipo}`;
            secao.setAttribute('aria-labelledby', id);

            const titulo = document.createElement('h3');
            titulo.className = 'paleta-grupo-titulo';
            titulo.id = id;
            titulo.textContent = achados.length === 1 ? grupo.um : grupo.muitos;

            const lista = document.createElement('ul');
            lista.className = 'paleta-lista';

            for (const item of achados) {
                const link = montarItem(dialogo, item, bases);

                if (!link) {
                    continue;
                }

                const linha = document.createElement('li');
                linha.append(link);
                lista.append(linha);
            }

            if (lista.children.length === 0) {
                continue;
            }

            secao.append(titulo, lista);
            saida.append(secao);
        }

        const total = Number.isFinite(dados?.total) ? Number(dados.total) : resultados.length;
        const sobram = total - resultados.length;

        if (sobram > 0) {
            const todos = document.createElement('a');
            todos.className = 'paleta-item paleta-todos';
            todos.href = urlCompleta;

            const caixaIcone = document.createElement('span');
            caixaIcone.className = 'paleta-item-icone';
            caixaIcone.setAttribute('aria-hidden', 'true');
            caixaIcone.append(iconeDe(dialogo, 'busca'));

            const texto = document.createElement('span');
            texto.className = 'paleta-item-texto';

            const titulo = document.createElement('span');
            titulo.className = 'paleta-item-titulo';
            titulo.textContent = `Ver todos os ${total} resultados`;

            texto.append(titulo);

            const seta = document.createElement('span');
            seta.className = 'paleta-item-seta';
            seta.setAttribute('aria-hidden', 'true');
            seta.append(iconeDe(dialogo, 'chevron'));

            todos.append(caixaIcone, texto, seta);
            saida.append(todos);
        }

        anunciar(`${resultados.length} ${resultados.length === 1 ? 'resultado' : 'resultados'} para “${termo}”.`);
    };

    const buscar = async (termo) => {
        const minha = ++sequencia;
        controlador?.abort();
        controlador = new AbortController();

        saida.setAttribute('aria-busy', 'true');
        anunciar('Buscando…');

        try {
            const resposta = await fetch(
                `${bases.busca}?q=${encodeURIComponent(termo)}&limite=20`,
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
            saida.dataset.termo = termo;
            anunciar('A busca não respondeu agora.');
        } finally {
            if (minha === sequencia) {
                saida.removeAttribute('aria-busy');
            }
        }
    };

    campo.addEventListener('input', () => {
        const termo = campo.value.trim();
        cancelar();

        if (completa) {
            completa.href = termo === ''
                ? bases.buscaTela
                : `${bases.buscaTela}?q=${encodeURIComponent(termo)}`;
        }

        if (termo === '') {
            saida.innerHTML = inicio;
            delete saida.dataset.termo;
            saida.removeAttribute('aria-busy');
            anunciar('');

            return;
        }

        if (termo.length < 2) {
            mostrarAviso('Digite pelo menos 2 letras para buscar.');
            delete saida.dataset.termo;
            saida.removeAttribute('aria-busy');
            anunciar('Digite pelo menos 2 letras para buscar.');

            return;
        }

        timer = window.setTimeout(() => buscar(termo), 160);
    });

    const enviar = () => {
        const termo = campo.value.trim();
        const primeiro = termo !== '' && saida.dataset.termo === termo
            ? itens().find((item) => !item.classList.contains('paleta-todos'))
            : null;
        const destino = primeiro
            ? primeiro.href
            : `${bases.buscaTela}${termo === '' ? '' : `?q=${encodeURIComponent(termo)}`}`;

        fecharPaleta();
        window.location.href = destino;
    };

    campo.addEventListener('keydown', (evento) => {
        if (evento.isComposing) {
            return;
        }

        if (evento.key === 'Enter') {
            evento.preventDefault();
            enviar();

            return;
        }

        if (!['ArrowDown', 'ArrowUp'].includes(evento.key)) {
            return;
        }

        const lista = itens();

        if (lista.length === 0) {
            return;
        }

        evento.preventDefault();
        (evento.key === 'ArrowDown' ? lista[0] : lista[lista.length - 1]).focus();
    });

    saida.addEventListener('keydown', (evento) => {
        const lista = itens();
        const atual = lista.indexOf(document.activeElement);

        if (atual === -1) {
            return;
        }

        if (evento.key === 'ArrowDown') {
            evento.preventDefault();

            if (atual + 1 < lista.length) {
                lista[atual + 1].focus();
            }
        } else if (evento.key === 'ArrowUp') {
            evento.preventDefault();

            if (atual > 0) {
                lista[atual - 1].focus();
            } else {
                campo.focus();
            }
        } else if (evento.key === 'Home') {
            evento.preventDefault();
            lista[0].focus();
        } else if (evento.key === 'End') {
            evento.preventDefault();
            lista[lista.length - 1].focus();
        }
    });

    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        enviar();
    });

    saida.addEventListener('click', (evento) => {
        if (evento.target instanceof Element && evento.target.closest('a.paleta-item')) {
            fecharPaleta();
        }
    });

    dialogo.addEventListener('click', (evento) => {
        if (evento.target === dialogo) {
            fecharPaleta();
        }
    });

    // O Esc nativo do `<dialog>` já fecha; fechar explicitamente garante o
    // mesmo comportamento em navegadores/automação em que o cancel nativo
    // não dispara, e mantém o foco de volta ao gatilho anterior.
    dialogo.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && !evento.shiftKey && !evento.ctrlKey && !evento.altKey && !evento.metaKey) {
            evento.preventDefault();
            fecharPaleta();
        }
    });

    if (fechar) {
        fechar.addEventListener('click', fecharPaleta);
    }

    // Rede de segurança para fechamentos nativos (cancel/close): se o
    // diálogo já não está aberto, a classe do body não pode ficar para trás.
    dialogo.addEventListener('close', () => {
        if (!dialogo.open) {
            document.body.classList.remove('paleta-aberta');
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.isComposing || !(evento.ctrlKey || evento.metaKey) || evento.altKey) {
            return;
        }

        if (String(evento.key).toLowerCase() !== 'k') {
            return;
        }

        evento.preventDefault();

        if (!dialogo.open) {
            dialogo.showModal();
            document.body.classList.add('paleta-aberta');
            campo.value = '';
            limpar();
            anunciar('');
            campo.focus();
        } else {
            campo.focus();
            campo.select();
        }
    });
}
