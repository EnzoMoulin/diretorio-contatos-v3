// "Voltar ao topo" no fim de cada painel com rolagem (e da página de
// favoritos). O link já funciona sem JS pelo `href="#painel-mapa"`: aqui a
// rolagem vira suave, o foco vai para o título (mesmo destino do leitor de
// tela) e o botão só aparece quando o conteúdo realmente transborda — em um
// painel curto ele prometeria um topo que já está à vista.
export function ligarVoltarTopo() {
    const botoes = [...document.querySelectorAll('[data-voltar-topo]')];
    if (!botoes.length) return;

    const reduzir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    for (const botao of botoes) {
        const painel = botao.closest('.painel-mapa');

        const medir = () => {
            botao.hidden = true;

            const transborda = painel
                ? painel.scrollHeight > painel.clientHeight + 2
                : document.documentElement.scrollHeight > window.innerHeight + 2;

            botao.hidden = !transborda;
            return transborda;
        };

        let agendado = false;
        const agendar = () => {
            if (agendado) return;
            agendado = true;

            // `setTimeout` e não `requestAnimationFrame`: a aba em segundo
            // plano (e o navegador sem pintura) não entrega quadros, e o
            // botão ficaria com a visibilidade do primeiro layout.
            setTimeout(() => {
                agendado = false;
                medir();
            }, 60);
        };

        botao.addEventListener('click', (evento) => {
            evento.preventDefault();

            if (painel) {
                painel.scrollTo({ top: 0, behavior: reduzir ? 'auto' : 'smooth' });
            } else {
                window.scrollTo({ top: 0, behavior: reduzir ? 'auto' : 'smooth' });
            }

            const titulo = (painel || document).querySelector('#painel-titulo, .favoritos-cabeca h1, h1');
            if (titulo) {
                if (!titulo.hasAttribute('tabindex') && titulo !== document.activeElement) {
                    titulo.setAttribute('tabindex', '-1');
                }
                titulo.focus({ preventScroll: true });
            }
        });

        medir();
        agendar();

        if (painel) {
            // A altura da folha muda no mobile (três alturas) e o conteúdo
            // muda ao abrir "todos os setores": os dois observadores mantêm
            // a visibilidade do botão correta.
            new ResizeObserver(agendar).observe(painel);
            new MutationObserver(agendar).observe(painel, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['style', 'class', 'aria-expanded'],
            });
        } else {
            // Favoritos não tem painel de altura fixa: quem rola é a página.
            // A lista de favoritos chega depois pelo Alpine, e a fonte web
            // muda a altura — por isso o observador do documento e o `load`.
            new ResizeObserver(agendar).observe(document.documentElement);
            new MutationObserver(agendar).observe(document.body, {
                childList: true,
                subtree: true,
            });
            window.addEventListener('load', agendar);
            document.fonts?.ready.then(agendar);
        }

        window.addEventListener('resize', agendar);
    }
}
