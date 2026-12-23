/**
 * Folha de três alturas do celular — fatia 4 da #75.
 *
 * No desktop o painel é uma coluna fixa à direita e nada disto existe. Até
 * 767 px ele vira folha inferior: `recolhida` (16 dvh), `meia` (56 dvh, o
 * estado de entrada — o mesmo da régua de enquadramento) e `cheia` (88 dvh).
 *
 * O puxador nasce aqui, e não no Blade, por dois motivos: sem JavaScript a
 * folha continua exatamente a de antes, e o mesmo componente serve à capa, à
 * comarca e ao local sem repetir marcação em três views. A altura vive em
 * `--altura-folha`, no `<html>`, para o crédito do mapa e a pílula do "Perto
 * de mim" acompanharem sem conta própria.
 */
const ALTURAS = ['recolhida', 'meia', 'cheia'];

/** Altura de cada degrau, em fração da janela — a mesma dos dvh do CSS. */
const FRACAO = { recolhida: 0.16, meia: 0.56, cheia: 0.88 };

const ROTULO = {
    recolhida: 'recolhida',
    meia: 'média',
    cheia: 'cheia',
};

export function ligarFolha() {
    const painel = document.querySelector('.painel-mapa');
    const media = window.matchMedia('(max-width: 767px)');

    if (!painel || !media.matches) {
        return;
    }

    const raiz = document.documentElement;

    if (!painel.id) {
        painel.id = 'painel-mapa';
    }

    const puxador = document.createElement('button');
    puxador.type = 'button';
    puxador.className = 'puxador';
    puxador.setAttribute('aria-controls', painel.id);
    puxador.innerHTML = '<span class="puxador-traco"></span>';
    painel.prepend(puxador);

    let altura = 'meia';

    const anunciar = () => {
        puxador.setAttribute('aria-expanded', altura === 'recolhida' ? 'false' : 'true');
        puxador.setAttribute(
            'aria-label',
            `Altura do painel: ${ROTULO[altura]}. Use as setas para mudar.`
        );
    };

    const definir = (valor) => {
        altura = valor;
        raiz.dataset.folha = valor;
        raiz.style.removeProperty('--altura-folha');
        anunciar();
    };

    // O mapa (outro bundle) pede a folha em `meia` pelo evento quando o primeiro
    // toque no pino acontece com a folha `cheia` — a dica não cabe nos 12 dvh
    // que sobram do mapa. O estado continua aqui, com o mesmo `definir`.
    document.addEventListener('folha:definir', (evento) => {
        if (ALTURAS.includes(evento.detail)) {
            definir(evento.detail);
        }
    });

    // Toque/clique: sobe um degrau; no topo, volta para a recolhida.
    puxador.addEventListener('click', () => {
        const proxima = ALTURAS[(ALTURAS.indexOf(altura) + 1) % ALTURAS.length];
        definir(proxima);
    });

    puxador.addEventListener('keydown', (evento) => {
        if (evento.key !== 'ArrowUp' && evento.key !== 'ArrowDown') {
            return;
        }

        evento.preventDefault();
        const passo = evento.key === 'ArrowUp' ? 1 : -1;
        const indice = Math.min(ALTURAS.length - 1, Math.max(0, ALTURAS.indexOf(altura) + passo));
        definir(ALTURAS[indice]);
    });

    // Arrasto: a altura segue o dedo em px (sem transição) e, ao soltar, encaixa
    // no degrau mais próximo. `pointercancel` volta para o degrau de origem.
    let inicioY = 0;
    let inicioAltura = 0;
    let arrastando = false;

    const px = (degrau) => Math.round(window.innerHeight * FRACAO[degrau]);

    puxador.addEventListener('pointerdown', (evento) => {
        if (evento.button !== undefined && evento.button !== 0) {
            return;
        }

        arrastando = true;
        inicioY = evento.clientY;
        inicioAltura = painel.getBoundingClientRect().height;
        painel.dataset.arrastando = 'true';
        puxador.setPointerCapture(evento.pointerId);
    });

    puxador.addEventListener('pointermove', (evento) => {
        if (!arrastando) {
            return;
        }

        const delta = inicioY - evento.clientY;
        const livre = Math.min(window.innerHeight * 0.88, Math.max(window.innerHeight * 0.12, inicioAltura + delta));
        raiz.style.setProperty('--altura-folha', `${Math.round(livre)}px`);
    });

    const soltar = (evento) => {
        if (!arrastando) {
            return;
        }

        arrastando = false;
        delete painel.dataset.arrastando;

        if (puxador.hasPointerCapture?.(evento.pointerId)) {
            puxador.releasePointerCapture(evento.pointerId);
        }

        const atual = painel.getBoundingClientRect().height;
        const maisPerto = ALTURAS.reduce((melhor, degrau) =>
            Math.abs(px(degrau) - atual) < Math.abs(px(melhor) - atual) ? degrau : melhor
        );

        definir(maisPerto);
    };

    puxador.addEventListener('pointerup', soltar);
    puxador.addEventListener('pointercancel', (evento) => {
        arrastando = false;
        delete painel.dataset.arrastando;
        if (puxador.hasPointerCapture?.(evento.pointerId)) {
            puxador.releasePointerCapture(evento.pointerId);
        }
        definir(altura);
    });

    definir('meia');
}
