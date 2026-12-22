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

export function montarItem(dialogo, item, bases) {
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

