/**
 * "Perto de mim" pelo GPS do navegador — fatia 4 da #75.
 *
 * O CEP continua sendo o caminho principal: funciona sem permissão, no desktop,
 * e é o que se compartilha num link. A pílula no mapa é o atalho do celular —
 * um toque em vez de oito dígitos. Ela não calcula nada: manda `lat` e `lon`
 * (três casas, ~110 m, o bastante para ordenar comarcas) para a mesma ação que
 * o CEP usa, e o servidor responde com a mesma página. Nada de posição vai para
 * fora: o destino é o nosso próprio processo, e o `Referer` não leva caminho.
 */
export function ligarPerto() {
    const caixa = document.querySelector('[data-perto-mapa]');

    if (!caixa) {
        return;
    }

    if (!('geolocation' in navigator)) {
        caixa.remove();

        return;
    }

    // Nasceu `hidden` no Blade: sem JavaScript a pílula não aparece e o CEP
    // segue sendo o caminho. Com o GPS já aplicado, a caixa só mostra o estado
    // e o "limpar" — não há botão para pedir de novo.
    caixa.hidden = false;

    const botao = caixa.querySelector('[data-perto]');
    const nota = caixa.querySelector('[data-perto-nota]');

    if (!botao) {
        return;
    }

    const rotulo = botao.querySelector('[data-perto-rotulo]') ?? botao;
    const original = rotulo.textContent.trim();

    const avisar = (html) => {
        if (!nota) {
            return;
        }

        nota.innerHTML = html;
        nota.hidden = html === '';
    };

    botao.addEventListener('click', () => {
        botao.disabled = true;
        rotulo.textContent = 'Localizando…';
        avisar('');

        navigator.geolocation.getCurrentPosition(
            (posicao) => {
                const url = new URL(window.location.href);
                url.search = '';
                url.hash = '';
                url.searchParams.set('lat', posicao.coords.latitude.toFixed(3));
                url.searchParams.set('lon', posicao.coords.longitude.toFixed(3));
                window.location.assign(url.toString());
            },
            () => {
                botao.disabled = false;
                rotulo.textContent = original;
                avisar('Não consegui pegar sua localização. <a href="#cep">Use o CEP no painel</a>.');
            },
            // Sem alta precisão: a rede resolve mais rápido e três casas bastam
            // para ordenar comarcas. O cache de 5 min evita novo prompt.
            { enableHighAccuracy: false, timeout: 8000, maximumAge: 300000 }
        );
    });
}
