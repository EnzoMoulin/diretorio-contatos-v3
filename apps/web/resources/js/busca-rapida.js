/**
 * Peças comuns da busca rápida: agrupamento, destinos e montagem dos itens de
 * resultado. Usadas pela paleta Ctrl/⌘ K (`paleta.js`) e pelas sugestões ao
 * vivo da barra do topo e da gaveta (`sugestoes-busca.js`) para as duas cascas
 * mostrarem o mesmo item, o mesmo ícone e o mesmo destino.
 */

export const GRUPOS = [
    { tipo: 'comarca', um: 'comarca', muitos: 'comarcas' },
    { tipo: 'local', um: 'local', muitos: 'locais' },
    { tipo: 'no', um: 'unidade ou setor', muitos: 'unidades e setores' },
    { tipo: 'contato', um: 'contato', muitos: 'contatos' },
    { tipo: 'util', um: 'telefone útil', muitos: 'telefones úteis' },
];

const somenteDigitos = (valor) => String(valor ?? '').replace(/\D/g, '');
const somenteTelefone = (valor) => String(valor ?? '').replace(/[^0-9+]/g, '');

const CLASSES_ACENTO = {
    a: '[aáàâãä]', e: '[eéèêë]', i: '[iíìîï]', o: '[oóòôõö]',
    u: '[uúùûü]', c: '[cç]', n: '[nñ]',
};

export const normalizar = (texto) => String(texto ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, ' ')
    .trim();

/** Mesma régua de `Buscar::termos`: palavras de conteúdo, sem acento, >= 3 letras. */
export const termosDe = (termo) => [...new Set(
    normalizar(termo).split(/\s+/).filter((palavra) => palavra.length >= 3),
)].sort((a, b) => b.length - a.length);

const escaparRegex = (letra) => letra.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

const padroesDe = (termos) => termos.map(
    (palavra) => [...palavra].map((letra) => CLASSES_ACENTO[letra] ?? escaparRegex(letra)).join(''),
);

export function casa(texto, termo) {
    const alvo = normalizar(texto);

    return termosDe(termo).some((palavra) => alvo.includes(palavra));
}

/** Devolve um DocumentFragment com o texto escapado e `<mark class="realce">`. */
export function realcar(texto, termo) {
    const alvo = String(texto ?? '');
    const fragmento = document.createDocumentFragment();
    const padroes = padroesDe(termosDe(termo));

    if (padroes.length === 0 || alvo === '') {
        fragmento.append(document.createTextNode(alvo));

        return fragmento;
    }

    const regex = new RegExp(`(${padroes.join('|')})`, 'giu');
    let ultimo = 0;

    for (const achado of alvo.matchAll(regex)) {
        const indice = achado.index ?? 0;

        if (indice > ultimo) {
            fragmento.append(document.createTextNode(alvo.slice(ultimo, indice)));
        }

        const marca = document.createElement('mark');
        marca.className = 'realce';
        marca.textContent = achado[0];
        fragmento.append(marca);
        ultimo = indice + achado[0].length;
    }

    if (ultimo < alvo.length) {
        fragmento.append(document.createTextNode(alvo.slice(ultimo)));
    }

    return fragmento;
}

/**
 * As sugestões têm 8 lugares e o resultado da API já vem ordenado por
 * pontuação; em vez de cortar em 8 (o que poderia mostrar só um tipo), pega
 * uma rodada de cada grupo e só repete quando ainda sobra espaço, mantendo a
 * ordem de pontuação dentro de cada grupo.
 */
export function diversificar(resultados, limite) {
    const listas = new Map(GRUPOS.map((grupo) => [grupo.tipo, []]));

    for (const item of resultados) {
        if (listas.has(item.tipo)) {
            listas.get(item.tipo).push(item);
        }
    }

    const indices = new Map(GRUPOS.map((grupo) => [grupo.tipo, 0]));
    const escolhidos = [];
    let avancou = true;

    while (escolhidos.length < limite && avancou) {
        avancou = false;

        for (const grupo of GRUPOS) {
            const lista = listas.get(grupo.tipo) ?? [];
            const indice = indices.get(grupo.tipo) ?? 0;

            if (indice < lista.length) {
                escolhidos.push(lista[indice]);
                indices.set(grupo.tipo, indice + 1);
                avancou = true;

                if (escolhidos.length >= limite) {
                    break;
                }
            }
        }
    }

    return escolhidos;
}

export function iconeDe(dialogo, nome) {
    const molde = dialogo.querySelector(`template[data-paleta-icone="${nome}"]`);
    const clone = molde?.content.firstElementChild?.cloneNode(true);

    if (clone) {
        return clone;
    }

    const vazio = document.createElement('span');
    vazio.setAttribute('aria-hidden', 'true');

    return vazio;
}

export function nomeDoIcone(tipo, canal) {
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

    if (tipo === 'recente') {
        return 'busca';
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
export function destinoDe(item, bases) {
    const tipo = String(item.tipo ?? '');
    const chave = encodeURIComponent(String(item.chave ?? ''));
    const valor = item.valor !== null && item.valor !== undefined ? String(item.valor) : '';
    const canal = String(item.canal ?? '').toLowerCase();
    const mascarado = valor.includes('X');

    switch (tipo) {
        case 'recente':
            return `${bases.buscaTela}?q=${encodeURIComponent(String(item.rotulo ?? ''))}`;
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

export function montarItem(dialogo, item, bases, termo = '') {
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
    } else if (tipo === 'local') {
        const endereco = item.endereco !== null && item.endereco !== undefined ? String(item.endereco) : '';
        const mostrarEndereco = termo !== '' && endereco !== '' && casa(endereco, termo);

        meta = [contexto, mostrarEndereco ? endereco : ''].filter(Boolean).join(' · ');
    } else if (tipo === 'recente') {
        meta = '';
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
    caixaTitulo.append(realcar(titulo, termo));
    texto.append(caixaTitulo);

    if (meta !== '') {
        const caixaMeta = document.createElement('span');
        caixaMeta.className = 'paleta-item-meta';
        caixaMeta.append(realcar(meta, termo));
        texto.append(caixaMeta);
    }

    const seta = document.createElement('span');
    seta.className = 'paleta-item-seta';
    seta.setAttribute('aria-hidden', 'true');
    seta.append(iconeDe(dialogo, externo ? 'externo' : 'chevron'));

    link.append(caixaIcone, texto, seta);

    return link;
}

