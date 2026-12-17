/**
 * Alternador de tema — fatia 4 da #75.
 *
 * O escuro é o padrão do produto, independente de `prefers-color-scheme`: o
 * claro só entra quando o visitante escolhe, e a escolha fica em
 * `localStorage['ramal:tema']`. O script do `<head>` aplica o valor gravado
 * antes do primeiro quadro (sem piscar); este módulo cuida do botão, do rótulo
 * acessível e do aviso para quem desenha o mapa.
 */
const CHAVE = 'ramal:tema';

const CORES = { dark: '#0B1220', light: '#F6F8FA' };

export function ligarTema() {
    const botao = document.querySelector('[data-tema-botao]');

    if (!botao) {
        return;
    }

    const meta = document.querySelector('meta[name="theme-color"]');

    const aplicar = (tema, gravar) => {
        document.documentElement.dataset.theme = tema;
        botao.setAttribute('aria-pressed', tema === 'light' ? 'true' : 'false');
        // A dica diz o tema em uso e o que o clique faz (o glifo sozinho é
        // convenção, não rótulo); o `aria-pressed` continua dizendo qual tema
        // está ligado. A quebra de linha separa as duas frases no `::after`.
        botao.dataset.dica = tema === 'light'
            ? 'Tema claro\nClique para mudar para o tema escuro'
            : 'Tema escuro\nClique para mudar para o tema claro';

        if (meta) {
            meta.setAttribute('content', CORES[tema]);
        }

        if (gravar) {
            try {
                localStorage.setItem(CHAVE, tema);
            } catch (erro) {
                /* navegador sem storage: a escolha vale só nesta página */
            }
        }

        // O mapa lê as cores dos tokens no boot; quem já desenhou escuta isto.
        document.dispatchEvent(new CustomEvent('tema:mudou', { detail: { tema } }));
    };

    botao.addEventListener('click', () => {
        const atual = document.documentElement.dataset.theme === 'light' ? 'light' : 'dark';
        aplicar(atual === 'light' ? 'dark' : 'light', true);
    });

    // Estado inicial: o `<head>` já aplicou o gravado; aqui acertamos o rótulo
    // e a cor da barra do navegador, sem regravar nada.
    aplicar(document.documentElement.dataset.theme === 'light' ? 'light' : 'dark', false);
}
