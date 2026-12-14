/**
 * "Perto de mim" pelo GPS do navegador — fatia 4 da #75.
 *
 * O CEP continua sendo o caminho principal: funciona sem permissão, no desktop,
 * e é o que se compartilha num link. O botão de alvo ao lado do campo é o
 * atalho do celular — um toque em vez de oito dígitos. Ele não calcula nada:
 * manda `lat` e `lon` (três casas, ~110 m, o bastante para ordenar comarcas e
 * fóruns) para a mesma ação que o CEP usa, e o servidor responde com a mesma
 * página. Nada de posição vai para fora: o destino é o nosso próprio processo,
 * e o `Referer` não leva caminho.
 */
export function ligarPerto() {
    const botao = document.querySelector('[data-perto-gps]');

    if (!botao) {
        return;
    }

    if (!('geolocation' in navigator)) {
        botao.remove();

        return;
    }

    // Nasceu `hidden` no Blade: sem JavaScript o botão do GPS não aparece e o
    // CEP segue sendo o caminho. Com o GPS já aplicado, o Blade não desenha o
    // botão — no lugar dele vem a linha de estado + "limpar".
    botao.hidden = false;

    const nota = document.querySelector('[data-perto-nota]');

    // `buscando` é espera (neutro); o resto é erro, no vermelho da nota.
    const avisar = (html, tipo = 'erro') => {
        if (!nota) {
            return;
        }

        nota.innerHTML = html;
        nota.dataset.tipo = tipo;
        nota.hidden = html === '';
    };

    botao.addEventListener('click', () => {
        botao.disabled = true;
        botao.setAttribute('aria-busy', 'true');
        avisar('Localizando…', 'buscando');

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
                botao.removeAttribute('aria-busy');
                avisar('Não consegui pegar sua localização. <a href="#cep">Use o CEP no painel</a>.');
            },
            // Sem alta precisão: a rede resolve mais rápido e três casas bastam
            // para ordenar comarcas. O cache de 5 min evita novo prompt.
            { enableHighAccuracy: false, timeout: 8000, maximumAge: 300000 }
        );
    });
}
