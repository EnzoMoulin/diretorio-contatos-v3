/**
 * Buscas recentes no navegador (26/12/2026): último recurso para repetir uma
 * consulta sem redigitar. Ficam só no `localStorage`, sem servidor, no máximo
 * cinco termos; a gravação acontece quando a busca é enviada ou uma sugestão é
 * aberta, nunca a cada tecla.
 */
import { montarItem, normalizar } from './busca-rapida';

const CHAVE = 'diretorio:buscas-recentes';
const MAXIMO = 5;

export function lerRecentes() {
    try {
        const bruto = window.localStorage.getItem(CHAVE);
        const lista = bruto ? JSON.parse(bruto) : [];
        const termos = Array.isArray(lista)
            ? lista.filter((termo) => typeof termo === 'string' && termo.trim().length >= 2)
            : [];
        const vistos = new Set();

        return termos.map((termo) => termo.trim()).filter((termo) => {
            const chave = normalizar(termo);

            if (vistos.has(chave)) {
                return false;
            }

            vistos.add(chave);

            return true;
        }).slice(0, MAXIMO);
    } catch {
        return [];
    }
}

export function limparRecentes() {
    try {
        window.localStorage.removeItem(CHAVE);
    } catch {
        // armazenamento indisponível (modo privado/limite): nada a apagar
    }
}

export function guardarRecente(termo) {
    const limpo = String(termo ?? '').trim();

    if (limpo.length < 2) {
        return;
    }

    try {
        const chave = normalizar(limpo);
        const atuais = lerRecentes().filter((antigo) => normalizar(antigo) !== chave);
        window.localStorage.setItem(CHAVE, JSON.stringify([limpo, ...atuais].slice(0, MAXIMO)));
    } catch {
        // armazenamento indisponível (modo privado/limite): a busca segue normal
    }
}

export function montarSecaoRecentes(escopo, bases, prefixo = 'recentes', { opcoes = false, filtro = '', aoLimpar = null } = {}) {
    const alvo = normalizar(filtro);
    const recentes = lerRecentes().filter((termo) => alvo === '' || normalizar(termo).includes(alvo));

    if (recentes.length === 0) {
        return null;
    }

    const secao = document.createElement('div');
    secao.className = 'paleta-grupo sugestoes-recentes';
    const id = `${prefixo}-recentes`;

    if (opcoes) {
        secao.setAttribute('role', 'group');
        secao.setAttribute('aria-labelledby', id);
    }

    const titulo = document.createElement('h3');
    titulo.className = 'paleta-grupo-titulo';
    titulo.id = id;
    titulo.textContent = 'buscas recentes';

    const topo = document.createElement('div');
    topo.className = 'sugestoes-recentes-topo';

    const limpar = document.createElement('button');
    limpar.type = 'button';
    limpar.className = 'sugestoes-recentes-limpar';
    limpar.textContent = 'Limpar';
    limpar.setAttribute('aria-label', 'Limpar buscas recentes');
    limpar.title = 'Limpar buscas recentes';
    limpar.addEventListener('click', (evento) => {
        evento.preventDefault();
        evento.stopPropagation();
        limparRecentes();

        if (typeof aoLimpar === 'function') {
            aoLimpar();
        }
    });

    topo.append(titulo, limpar);

    const lista = document.createElement('ul');
    lista.className = 'paleta-lista';

    if (opcoes) {
        lista.setAttribute('role', 'presentation');
    }

    for (const termo of recentes) {
        const link = montarItem(escopo, {
            tipo: 'recente',
            chave: termo,
            rotulo: termo,
            contexto: 'busca recente',
            valor: null,
            canal: null,
        }, bases, '');

        if (!link) {
            continue;
        }

        if (opcoes) {
            link.setAttribute('role', 'option');
            link.setAttribute('aria-selected', 'false');
        }

        const linha = document.createElement('li');

        if (opcoes) {
            linha.setAttribute('role', 'presentation');
        }

        linha.append(link);
        lista.append(linha);
    }

    if (lista.children.length === 0) {
        return null;
    }

    secao.append(topo, lista);

    return secao;
}
