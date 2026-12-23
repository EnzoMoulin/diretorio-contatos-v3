import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import urlMalha from '../malha/uf32-municipios.geojson?url';

/*
 * Mapa da consulta — fatia 2 da #75.
 *
 * A malha do IBGE (passo 1) é desenhada vetorialmente, sem tiles: o "oceano" é
 * o fundo do app. O enquadramento procura o maior múltiplo de 0,25 que caiba no
 * retângulo livre — a área do mapa menos o rail, o painel e as folgas —, porque
 * deixar o fitBounds arredondar para cima corta o sul do estado. O centro sai do
 * meio do retângulo livre, não do meio do container.
 *
 * Contrato de medição: tests/medicoes/enquadramento.mjs lê window.__malha
 * ({ poligonos, semComarca, caixa }) e window.__mapa (getZoom, getBounds,
 * _animandoNoPrimeiroQuadro). Não renomeie sem atualizar a régua.
 *
 * `#malha-dados` traz `{ comarcas, pinos, foco, focoPonto, destaque, destaques,
 * destaqueSede, municipios, rotaComarca, rotaLocal, rotaMunicipio }`: uma linha
 * por comarca com polígono (`chave`, `nome`, `ibge`, `contatos`), uma por local
 * com coordenada (`chave`, `nome`, `tipo`, `comarca`, `lat`, `lon`, `aprox` —
 * fórum ou Sede, e o `tipo` decide o marcador), o código do município a
 * enquadrar e destacar (na página da comarca), o ponto a enquadrar quando não
 * há polígono (a Sede, #104), o código a só destacar (município sem comarca),
 * os IBGE que a busca acende (sem pino e sem zoom), a Sede no resultado da
 * busca, os nomes dos 78 municípios (para a dica) e as bases das rotas. O JS
 * conta os "sem comarca" cruzando `ibge` com a malha — a verdade é do servidor,
 * não do navegador.
 *
 * Espelho painel ↔ mapa (#104): a linha da comarca na capa carrega `data-ibge`,
 * o mesmo número que a malha usa. Um IBGE aceso acende os três desenhos — o
 * polígono grande, o município do recorte e a linha do painel.
 */

const ZOOM_INSET = 9.5;

/** Sede enquadrada (#104): zoom de bairro, acima do zoom de pino. */
const ZOOM_SEDE = 11.25;

/** Fórum só vira pino no zoom de comarca: no estado inteiro, 70 losangos sobre os discos são ruído. */
const ZOOM_PINOS = 10.25;
const PASSO_ZOOM = 0.25;
const MARGEM = { desktop: 28, movel: 10 };

/** Folga entre o recorte do estado e a legenda/inset — a mesma da régua. */
const FOLGA_OBSTACULO = 12;
const OBSTACULOS = '[data-mapa="inset"], [data-mapa="legenda"]';

/** Municípios da Grande Vitória, na ordem do IBGE — o recorte do inset. */
const RMGV = ['3201308', '3202207', '3202405', '3205002', '3205101', '3205200', '3205309'];

/** Cor do tema com reserva: o mapa e a amostra da legenda não podem divergir. */
const cor = (nome, reserva) => getComputedStyle(document.documentElement).getPropertyValue(nome).trim() || reserva;

const ESTILO_MALHA = {
    color: cor('--malha-contorno', '#8aa7c2'),
    weight: 0.85,
    fillColor: cor('--malha-fill', '#5e7794'),
    fillOpacity: 0.3,
    lineJoin: 'round',
};

const ESTILO_ATIVO = {
    color: cor('--accent-hover', '#5eead4'),
    weight: 1.6,
    fillColor: cor('--malha-fill', '#5e7794'),
    // 0.40: o hover fica entre a malha (0.30) e o foco (0.46) e é visível no
    // claro, onde 0.32 sobre o fundo quase não mudava a mancha.
    fillOpacity: 0.4,
};

/**
 * Comarca aberta (passo 4): o município do painel fica destacado o tempo todo,
 * e o hover dele não apaga o destaque — só reforça.
 */
const ESTILO_FOCO = {
    color: cor('--accent', '#2dd4bf'),
    weight: 1.6,
    fillColor: cor('--malha-fill', '#5e7794'),
    // 0.46 contra 0.3 da malha: o preenchimento sozinho já separa a comarca.
    // Mais que isso e o estado vira duas cores em vez de um destaque.
    fillOpacity: 0.46,
};

const ESTILO_FOCO_ATIVO = { ...ESTILO_FOCO, weight: 2.2, fillOpacity: 0.56 };

/**
 * Com uma comarca aberta, o resto do estado recua: mesma malha, mais apagada.
 * Sem isso o destaque fica só no contorno de 1,6 px, e o preenchimento de
 * 0,46 sozinho não separa a comarca do resto.
 */
const ESTILO_MALHA_RECUADA = { ...ESTILO_MALHA, weight: 0.7, fillOpacity: 0.12 };

/**
 * Município sem comarca (passo 5): hachura no lugar do preenchimento, em
 * qualquer estado — repouso, hover e foco. Cor sozinha não comunica "aqui não
 * há comarca"; o tracejado do contorno já dizia metade da frase.
 */
const ESTILO_SEM_COMARCA = {
    color: cor('--malha-contorno', '#8aa7c2'),
    weight: 0.85,
    fillColor: 'url(#hachura)',
    fillOpacity: 1,
    dashArray: '3 5',
    lineJoin: 'round',
};

/** O hover do sem comarca acende o contorno e mantém a hachura. */
const ESTILO_SEM_COMARCA_ATIVO = {
    ...ESTILO_SEM_COMARCA,
    color: cor('--accent-hover', '#5eead4'),
    weight: 1.6,
};

/**
 * Município aberto em `/municipio/{ibge}` (fatia 3, passo 5): continua
 * hachurado, porque continua sem comarca, mas ganha o contorno tracejado em
 * accent que a legenda chama de "município encontrado". Sem zoom: a página
 * precisa da vizinhança para dizer que a ausência é local.
 */
const ESTILO_SEM_COMARCA_FOCO = {
    ...ESTILO_SEM_COMARCA,
    color: cor('--accent', '#2dd4bf'),
    weight: 2,
    dashArray: '6 4',
};

const ESTILO_SEM_COMARCA_FOCO_ATIVO = { ...ESTILO_SEM_COMARCA_FOCO, weight: 2.4 };

/**
 * O sem comarca durante a busca que acende comarcas (item 2 da #97): ele nunca
 * é resultado — resultado sem posição é a Sede, que tem faixa própria —, então
 * recua junto com o resto do estado. A hachura continua lá, mais apagada: a
 * identidade do "sem comarca" não pode depender de a busca estar aberta.
 */
const ESTILO_SEM_COMARCA_RECUADA = { ...ESTILO_SEM_COMARCA, weight: 0.7, fillOpacity: 0.35, opacity: 0.5 };

/**
 * O recorte do inset acende a comarca com resultado (item 2 da #97): o anel é o
 * mesmo do disco aceso no mapa grande, na escala da miniatura.
 */
const ESTILO_INSET_REALCE = {
    color: cor('--mapa-ink', '#eafbff'),
    weight: 2,
    fillColor: cor('--malha-fill', '#5e7794'),
    fillOpacity: 0.5,
};

/** Disco de densidade: as cores e o teto de raio do passo 5. */
const DISCO = {
    contorno: cor('--mapa-disco-contorno', 'rgba(94, 234, 212, 0.7)'),
    preenchimento: cor('--mapa-disco', '#2dd4bf'),
    tinta: cor('--mapa-ink', '#eafbff'),
};

/**
 * Relê as cores do tema — fatia 4.
 *
 * Os estilos nascem do `getComputedStyle` no primeiro quadro; quando o tema
 * troca, os tokens mudam e as camadas já desenhadas ficam com a cor do boot.
 * Aqui os objetos são atualizados no lugar — inclusive as cópias feitas com
 * spread —, e quem desenhou reaplica. Sem isto o mapa continuaria escuro no
 * tema claro.
 */
function lerCores() {
    ESTILO_MALHA.color = cor('--malha-contorno', '#8aa7c2');
    ESTILO_MALHA.fillColor = cor('--malha-fill', '#5e7794');
    ESTILO_MALHA_RECUADA.color = ESTILO_MALHA.color;
    ESTILO_MALHA_RECUADA.fillColor = ESTILO_MALHA.fillColor;

    ESTILO_ATIVO.color = cor('--accent-hover', '#5eead4');
    ESTILO_ATIVO.fillColor = ESTILO_MALHA.fillColor;

    ESTILO_FOCO.color = cor('--accent', '#2dd4bf');
    ESTILO_FOCO.fillColor = ESTILO_MALHA.fillColor;
    ESTILO_FOCO_ATIVO.color = ESTILO_FOCO.color;
    ESTILO_FOCO_ATIVO.fillColor = ESTILO_FOCO.fillColor;

    ESTILO_SEM_COMARCA.color = ESTILO_MALHA.color;
    ESTILO_SEM_COMARCA_ATIVO.color = ESTILO_ATIVO.color;
    ESTILO_SEM_COMARCA_FOCO.color = ESTILO_FOCO.color;
    ESTILO_SEM_COMARCA_FOCO_ATIVO.color = ESTILO_FOCO.color;
    ESTILO_SEM_COMARCA_RECUADA.color = ESTILO_MALHA.color;

    ESTILO_INSET_REALCE.color = cor('--mapa-ink', '#eafbff');
    ESTILO_INSET_REALCE.fillColor = ESTILO_MALHA.fillColor;

    DISCO.contorno = cor('--mapa-disco-contorno', 'rgba(94, 234, 212, 0.7)');
    DISCO.preenchimento = cor('--mapa-disco', '#2dd4bf');
    DISCO.tinta = cor('--mapa-ink', '#eafbff');

    document.querySelector('#hachura line')?.setAttribute('stroke', ESTILO_MALHA.fillColor);
}

/** Raio pela raiz da contagem: 4 px no piso, 17 px na comarca que mais tem. */
const raioDe = (contatos, maximo) => (4 + 13 * Math.sqrt(contatos / Math.max(maximo, 1))) * (movel() ? 0.74 : 1);

const elMapa = document.getElementById('mapa');
const elInset = document.getElementById('inset');
const elInsetMapa = document.getElementById('inset-mapa');
const elZoom = document.querySelector('[data-mapa="zoom"]');
const elPainel = document.querySelector('.painel-mapa');
const elDados = document.getElementById('malha-dados');

const movel = () => window.matchMedia('(max-width: 767px)').matches;

/**
 * Legenda no celular (refinamento da fatia 2): abaixo de 768 px o canto da
 * legenda é da folha. O botão de 44 px abaixo do zoom a alterna; `hidden`
 * nasce no Blade para o botão não aparecer sem JS. Escape fecha e devolve o
 * foco ao botão — o cartão não é modal, o mapa continua legível ao lado.
 */
function fecharLegendaMovel() {
    const legenda = document.querySelector('[data-mapa="legenda"]');
    const botao = document.querySelector('[data-mapa="legenda-botao"]');

    if (!legenda || !botao) {
        return;
    }

    legenda.classList.remove('legenda-aberta');
    botao.setAttribute('aria-expanded', 'false');
    botao.setAttribute('aria-label', 'Mostrar legenda do mapa');
}

function ligarLegendaMovel() {
    const legenda = document.querySelector('[data-mapa="legenda"]');
    const botao = document.querySelector('[data-mapa="legenda-botao"]');

    if (!legenda || !botao) {
        return;
    }

    botao.hidden = false;

    botao.addEventListener('click', () => {
        const aberta = legenda.classList.toggle('legenda-aberta');
        botao.setAttribute('aria-expanded', String(aberta));
        botao.setAttribute('aria-label', aberta ? 'Ocultar legenda do mapa' : 'Mostrar legenda do mapa');
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape' || !legenda.classList.contains('legenda-aberta')) {
            return;
        }

        fecharLegendaMovel();
        botao.focus();
    });
}

/**
 * No celular o primeiro toque abre a dica do pino acima dele (16 px). Com a
 * folha em `meia`, um pino colado no pé do mapa deixa a dica inteira debaixo
 * da folha — o toque parecia selecionar sem mostrá-la. Depois de abrir, mede a
 * caixa contra a área livre (a folha é o limite de baixo) e desloca o mapa só
 * o necessário: para cima se a dica passa do pé, para os lados se encosta na
 * borda. `panBy` soma no deslocamento do conteúdo no mesmo sentido do
 * excesso (positivo em y sobe o conteúdo).
 */
function manterDicaVisivel(mapa, alvo) {
    const dica = alvo.getTooltip()?.getElement();

    if (!dica) {
        return;
    }

    const caixa = mapa.getContainer().getBoundingClientRect();
    const painel = document.querySelector('.painel-mapa');
    const limiteBaixo = painel
        ? Math.min(caixa.bottom, painel.getBoundingClientRect().top)
        : caixa.bottom;
    const folga = 10;
    const r = dica.getBoundingClientRect();
    let dx = 0;
    let dy = 0;

    if (r.bottom > limiteBaixo - folga) {
        dy = r.bottom - (limiteBaixo - folga);
    }

    if (r.top - dy < caixa.top + folga) {
        dy = r.top - (caixa.top + folga);
    }

    if (r.right > caixa.right - folga) {
        dx = r.right - (caixa.right - folga);
    }

    if (r.left - dx < caixa.left + folga) {
        dx = r.left - (caixa.left + folga);
    }

    if (dx !== 0 || dy !== 0) {
        mapa.panBy([dx, dy], { animate: true, duration: 0.25 });
    }
}

/**
 * O IBGE inclui Trindade e Martim Vaz (lng ≈ -29,3, a 1.100 km da costa) no
 * MultiPolygon de Vitória. A janela do litoral descarta a geometria fora do
 * estado — mesma janela e mesmo critério do protótipo. O GeoJSON versionado
 * continua íntegro: quem corta é o desenho.
 */
const JANELA = { sul: -21.7, norte: -17.4, oeste: -42.4, leste: -39.2 };

const dentro = ([lng, lat]) => lat >= JANELA.sul && lat <= JANELA.norte && lng >= JANELA.oeste && lng <= JANELA.leste;

function semIlhasLonge(geo) {
    const features = [];

    for (const f of geo.features) {
        const g = f.geometry;

        if (g.type === 'Polygon') {
            if (g.coordinates[0].every(dentro)) {
                features.push(f);
            }
            continue;
        }

        const partes = g.coordinates.filter((poli) => poli[0].every(dentro));
        if (partes.length) {
            features.push({ ...f, geometry: { ...g, coordinates: partes } });
        }
    }

    return { type: 'FeatureCollection', features };
}

/**
 * Área útil do recorte, em pixels do container: [esquerda, topo] e
 * [direita, baixo]. No celular o painel é uma folha no pé; no desktop, coluna.
 */
function areaLivre() {
    const margem = movel() ? MARGEM.movel : MARGEM.desktop;
    const painel = elPainel?.getBoundingClientRect();
    if (movel()) {
        return { tl: [margem, margem], br: [margem, (painel?.height ?? 0) + margem] };
    }
    return { tl: [margem, margem], br: [(painel?.width ?? 0) + margem, margem] };
}

/**
 * Caixas de legenda e inset em pixels do container. Elemento escondido
 * (`hidden`, `display:none`) não conta: no celular não há obstáculo nenhum.
 */
function caixasObstaculo() {
    const container = elMapa.getBoundingClientRect();

    return [...document.querySelectorAll(OBSTACULOS)]
        .filter((el) => el.getClientRects().length > 0)
        .map((el) => {
            const r = el.getBoundingClientRect();
            return {
                esquerda: r.left - container.left,
                topo: r.top - container.top,
                direita: r.right - container.left,
                base: r.bottom - container.top,
            };
        });
}

const obstrui = (caixa, obstaculo) =>
    caixa.direita + FOLGA_OBSTACULO > obstaculo.esquerda &&
    caixa.esquerda - FOLGA_OBSTACULO < obstaculo.direita &&
    caixa.base + FOLGA_OBSTACULO > obstaculo.topo &&
    caixa.topo - FOLGA_OBSTACULO < obstaculo.base;

/** Tangente ao retângulo livre: o centro nunca arrasta o recorte para fora. */
function limites(tamanho, livre, meia) {
    const x = [livre.tl[0] + meia.x, tamanho.x - livre.br[0] - meia.x];
    const y = [livre.tl[1] + meia.y, tamanho.y - livre.br[1] - meia.y];

    return {
        x: x[0] <= x[1] ? x : [tamanho.x / 2, tamanho.x / 2],
        y: y[0] <= y[1] ? y : [tamanho.y / 2, tamanho.y / 2],
    };
}

/**
 * Desvia o recorte da legenda e do inset: primeiro no eixo horizontal — a
 * regra do plano —, e só então no vertical, sempre com 12 px de folga. Vence o
 * deslocamento menor que caiba no retângulo livre; sem candidato livre (estado
 * maior que o espaço entre os obstáculos), fica o centro, que é o melhor
 * esforço.
 */
function desviar(cx, cy, meia, tamanho, livre) {
    const caixa = (x, y) => ({
        esquerda: x - meia.x,
        direita: x + meia.x,
        topo: y - meia.y,
        base: y + meia.y,
    });

    const limite = limites(tamanho, livre, meia);
    const limitarX = (x) => Math.min(Math.max(x, limite.x[0]), limite.x[1]);
    const limitarY = (y) => Math.min(Math.max(y, limite.y[0]), limite.y[1]);

    const x0 = limitarX(cx);
    const y0 = limitarY(cy);
    const obstaculos = caixasObstaculo();

    if (!obstaculos.some((o) => obstrui(caixa(x0, y0), o))) {
        return [x0, y0];
    }

    const xs = [x0, ...obstaculos.flatMap((o) => [o.direita + FOLGA_OBSTACULO + meia.x, o.esquerda - FOLGA_OBSTACULO - meia.x])].map(limitarX);
    const ys = [y0, ...obstaculos.flatMap((o) => [o.topo - FOLGA_OBSTACULO - meia.y, o.base + FOLGA_OBSTACULO + meia.y])].map(limitarY);

    let melhor = null;
    for (const x of xs) {
        for (const y of ys) {
            if (obstaculos.some((o) => obstrui(caixa(x, y), o))) {
                continue;
            }
            const custo = Math.abs(x - x0) + Math.abs(y - y0);
            if (!melhor || custo < melhor.custo) {
                melhor = { x, y, custo };
            }
        }
    }

    return melhor ? [melhor.x, melhor.y] : [x0, y0];
}

/**
 * Enquadra `camada` no retângulo livre do `mapa`, sem animação.
 * Estado pequeno (extensão < 0,6°) ganha 14% de respiro para não colar nas bordas.
 * `zoomFixo` ignora a conta do `getBoundsZoom`: é o caso do ponto (a Sede não é
 * extensão, é um lugar — o zoom de bairro é decisão, não resultado).
 */
function enquadrar(camada, mapa, zoomFixo = null) {
    const bruto = camada.getBounds();
    const extensao = Math.max(
        Math.abs(bruto.getNorthEast().lat - bruto.getSouthWest().lat),
        Math.abs(bruto.getNorthEast().lng - bruto.getSouthWest().lng),
    );
    const alvo = extensao < 0.6 ? bruto.pad(0.14) : bruto;

    const livre = areaLivre();
    const tamanho = mapa.getSize();
    const folga = L.point(livre.tl[0] + livre.br[0], livre.tl[1] + livre.br[1]);

    const brutoZoom = mapa.getBoundsZoom(alvo, false, folga);
    const zoom = zoomFixo ?? Math.floor(brutoZoom / PASSO_ZOOM) * PASSO_ZOOM;

    const nw = mapa.project(alvo.getNorthWest(), zoom);
    const se = mapa.project(alvo.getSouthEast(), zoom);
    const meia = L.point((se.x - nw.x) / 2, (se.y - nw.y) / 2);

    // Centro do retângulo livre (não do container, que inclui painel e rail),
    // desviado de legenda e inset.
    const [cx, cy] = desviar(
        livre.tl[0] + (tamanho.x - folga.x) / 2,
        livre.tl[1] + (tamanho.y - folga.y) / 2,
        meia,
        tamanho,
        livre,
    );

    const centro = L.point((nw.x + se.x) / 2, (nw.y + se.y) / 2)
        .add(L.point(tamanho.x / 2 - cx, tamanho.y / 2 - cy));

    mapa.setView(mapa.unproject(centro, zoom), zoom, { animate: false });
    mapa._animandoNoPrimeiroQuadro = false;
}

/**
 * Estilo de um município do recorte: a busca acesa (item 2 da #97) dá o anel
 * ao que tem resultado e recua o resto — a mesma leitura do mapa grande, na
 * escala da miniatura.
 */
function estiloInset(feature, estado) {
    if (!estado.temDestaque) {
        return ESTILO_MALHA;
    }

    return estado.acesa(feature) ? ESTILO_INSET_REALCE : ESTILO_MALHA_RECUADA;
}

/**
 * Direção da dica dentro do quadro: a primeira que cabe inteira.
 *
 * A caixa medida em "Cariacica · 137 contatos" tem 91×34 px, não os 76 que a
 * conta anterior supunha — com a estimativa curta a dica saía do recorte em
 * Guarapari (25 px) e Fundão (6 px). `folga` é o `tooltipOffset` do Leaflet
 * entre a caixa e o ponto. `dica` é a caixa real, medida no DOM.
 */
const direcaoDaDica = (ponto, tamanho, dica) => {
    const folga = 6;
    const cabe = (dir) => {
        if (dir === 'top' || dir === 'bottom') {
            return ponto.x - dica.width / 2 >= 0 && ponto.x + dica.width / 2 <= tamanho.x
                && (dir === 'top' ? ponto.y - folga - dica.height >= 0 : ponto.y + folga + dica.height <= tamanho.y);
        }
        return ponto.y - dica.height / 2 >= 0 && ponto.y + dica.height / 2 <= tamanho.y
            && (dir === 'right' ? ponto.x + folga + dica.width <= tamanho.x : ponto.x - folga - dica.width >= 0);
    };

    return ['top', 'bottom', 'right', 'left'].find(cabe) ?? 'top';
};

/**
 * Miniatura da Grande Vitória — só nasce quando o inset fica visível.
 *
 * O recorte é atalho de seleção, não lupa: o município responde ao mesmo gesto
 * do polígono grande — comarca quando tem, `/municipio/{ibge}` quando não —,
 * e o hover acende o polígono correspondente no mapa principal.
 */
function criarInset(geo, estado) {
    if (!elInsetMapa) {
        return null;
    }
    const recorte = {
        type: 'FeatureCollection',
        features: geo.features.filter((f) => RMGV.includes(String(f.properties.codarea))),
    };
    if (recorte.features.length === 0) {
        return null;
    }
    const mini = L.map(elInsetMapa, {
        zoomSnap: 0,
        zoomControl: false,
        attributionControl: false,
        dragging: false,
        scrollWheelZoom: false,
        doubleClickZoom: false,
        boxZoom: false,
        keyboard: false,
        touchZoom: false,
        inertia: false,
    });
    const camada = L.geoJSON(recorte, {
        style: (feature) => estiloInset(feature, estado),
    }).addTo(mini);

    camada.eachLayer((parte) => {
        const codigo = String(parte.feature.properties.codarea);
        const nome = estado.municipios?.[codigo];
        const comarca = estado.comarcaPorIbge?.(codigo) ?? null;

        // O recorte não tem disco (o nome vem do IBGE, não do banco) e a
        // miniatura tem 144 px de largura: a dica é compacta e o hover acende
        // os três desenhos por `realcar` — o polígono grande, este município e
        // a linha da comarca no painel.
        //
        // A frase é a mesma do disco e do polígono grande (13/12): nome e
        // contagem. A miniatura era o único desenho que respondia só o nome —
        // e é justamente onde os sete municípios da Grande Vitória ficam
        // pequenos e colados, o lugar em que o número mais ajuda a escolher.
        if (nome) {
            const dica = document.createElement('span');
            const forte = document.createElement('strong');
            const meta = document.createElement('span');

            forte.textContent = nome;
            dica.append(forte);

            if (comarca) {
                meta.className = 'dica-meta';
                meta.textContent = `${comarca.contatos} ${comarca.contatos === 1 ? 'contato' : 'contatos'}`;
            } else if (estado.semComarca?.(codigo)) {
                meta.className = 'dica-meta';
                meta.textContent = 'sem comarca';
            }

            if (meta.textContent) {
                dica.append(meta);
            }

            parte.bindTooltip(dica, {
                className: 'dica-disco dica-inset',
                direction: 'top',
                // Ancorada no centro do município, não no cursor: o recorte tem
                // 144 px e a dica fica a poucos pixels da borda — seguindo o
                // mouse ela sairia da miniatura sem aviso.
                sticky: false,
                opacity: 1,
            });
        }

        estado.insetPorCodigo.set(codigo, parte);

        parte.on('mouseover', () => estado.realcar(codigo, true));
        parte.on('mouseout', () => estado.realcar(codigo, false));
        parte.on('click', () => estado.navegar(codigo));
    });

    mini.fitBounds(camada.getBounds(), { animate: false, padding: [3, 3] });

    // A caixa da dica tem 91 px de largura ("Cariacica · 137 contatos") e o
    // quadro, 146: centrada, ela sai pela borda em Guarapari e Fundão. O
    // `auto` do Leaflet só olha o quadrante do ponto, não o tamanho da caixa —
    // então a direção é escolhida aqui, com o centro de cada município já
    // projetado no quadro e a caixa real da dica. Abrir e fechar no mesmo
    // quadro não pinta nada na tela e devolve a largura de verdade: a
    // estimativa de 76 px que a conta antiga usava errava por 15 px.
    const tamanho = mini.getSize();

    camada.eachLayer((parte) => {
        const dica = parte.getTooltip();

        if (!dica) {
            return;
        }

        // O Leaflet ancora a dica no centroide do polígono (`getCenter()` de
        // um Polygon), não no centro da caixa — o mesmo ponto tem de ser o daqui.
        const ponto = mini.latLngToContainerPoint(parte.getCenter());

        // Abrir e fechar no mesmo quadro não pinta nada na tela e devolve a
        // caixa real da dica (DOMRect: largura e altura, não `.x`/`.y`, que são
        // a posição lida).
        parte.openTooltip();
        const caixa = dica.getElement().getBoundingClientRect();
        parte.closeTooltip();

        dica.options.direction = direcaoDaDica(ponto, tamanho, caixa);
    });

    return mini;
}

/**
 * Controle de zoom visível (13/12/2026). O Leaflet já respondia a roda, pinça,
 * duplo toque e caixa — o que faltava era alvo na tela: sem botão, o recurso
 * não se descobre, e foi o que o dono cobrou no mapa da capa. Dois botões de
 * 44 px (a régua de toque da moldura), passo de 0,5 encaixado no `zoomSnap` de
 * 0,25, desabilitados nos limites do mapa. Clicar marca o mapa como "mexido",
 * senão o `resize` devolveria o recorte por cima da escolha da pessoa.
 */
function ligarZoom(mapa, aoMexer) {
    if (!elZoom) {
        return null;
    }

    const mais = elZoom.querySelector('[data-zoom="mais"]');
    const menos = elZoom.querySelector('[data-zoom="menos"]');
    const minimo = mapa.getMinZoom();
    const maximo = mapa.getMaxZoom();
    const passo = 0.5;

    const atualizar = () => {
        const zoom = mapa.getZoom();
        if (mais) {
            mais.disabled = zoom >= maximo - 0.001;
        }
        if (menos) {
            menos.disabled = zoom <= minimo + 0.001;
        }
    };

    mais?.addEventListener('click', () => {
        aoMexer();
        mapa.zoomIn(passo);
    });
    menos?.addEventListener('click', () => {
        aoMexer();
        mapa.zoomOut(passo);
    });

    atualizar();
    return atualizar;
}

/**
 * O recorte cabe na tela? A regra é uma só: o desenho do recorte e o chip leem
 * daqui, para o chip não depender da ordem dos ouvintes de `zoomend`.
 */
const recorteCabe = (mapa) => Boolean(elInset) && mapa.getZoom() < ZOOM_INSET && window.innerWidth >= 1280;

/**
 * O inset só vale quando o estado não está legível (zoom < 9,5) e há largura
 * para ele ao lado do rail. A regra é a mesma da régua.
 */
function atualizarInset(mapa, geo, estado) {
    if (!elInset) {
        return;
    }
    const deve = recorteCabe(mapa);
    elInset.hidden = !deve;
    if (!deve) {
        return;
    }
    if (!estado.mini) {
        estado.mini = criarInset(geo, estado);
    } else {
        estado.mini.invalidateSize();
    }
}

/**
 * Chip da Grande Vitória (item 3 da #97).
 *
 * O recorte (`#inset`) só existe com zoom < 9,5 e tela larga; quando ele some,
 * o único atalho para o enquadramento da região ia junto. O chip é o mesmo
 * atalho em outra forma: ocupa o lugar do recorte no desktop e, no celular —
 * onde o recorte nunca cabe —, fica acima da folha. Enquadra os sete
 * municípios e troca o rótulo para "Todo o estado": o mesmo botão desfaz.
 *
 * Acima de `ZOOM_PINOS` o chip não tem função e sai da frente — salvo quando
 * foi ele que enquadrou a região, porque aí a função é justamente voltar. A
 * volta ao estado também devolve o rótulo: se a pessoa afasta até o
 * enquadramento do estado, o chip volta a oferecer a região.
 */
function ligarChip(mapa, porCodigo, camadaEstado, estado) {
    const botao = document.querySelector('[data-mapa="chip"]');
    const rotulo = botao?.querySelector('[data-mapa="chip-rotulo"]');

    if (!botao) {
        return null;
    }

    const regiao = L.latLngBounds([]);

    for (const codigo of RMGV) {
        const parte = porCodigo.get(codigo);

        if (parte) {
            regiao.extend(parte.getBounds());
        }
    }

    if (!regiao.isValid()) {
        return null;
    }

    let emRegiao = false;

    const rotular = () => {
        if (rotulo) {
            rotulo.textContent = emRegiao ? 'Todo o estado' : 'Grande Vitória';
        }
        botao.setAttribute(
            'aria-label',
            emRegiao ? 'Ver todo o estado do Espírito Santo no mapa' : 'Enquadrar a Grande Vitória no mapa',
        );
    };

    const atualizar = () => {
        const zoom = mapa.getZoom();

        if (zoom <= estado.zoomEstado + 0.001) {
            emRegiao = false;
        }

        // O chip existe onde o recorte não está: com o recorte na tela, o
        // atalho já está lá (e os dois dividem o mesmo canto).
        botao.hidden = recorteCabe(mapa) || (zoom >= ZOOM_PINOS && !emRegiao);
        rotular();
    };

    botao.addEventListener('click', () => {
        emRegiao = !emRegiao;
        enquadrar(emRegiao ? { getBounds: () => regiao } : camadaEstado, mapa);
        estado.mexido = true;
        atualizar();
    });

    mapa.on('zoomend', atualizar);

    return { atualizar, medirEstado: () => { estado.zoomEstado = mapa.getZoom(); } };
}

/**
 * Retrato do recorte desenhado, em pixels do container — é o que a régua usa
 * para saber onde o estado está na tela. `mapa.getBounds()` devolve o viewport,
 * não o desenho: medir por ele dá sempre 0/0/0/0.
 */
function publicarCaixa(mapa, camada) {
    const caixa = camada.getBounds();
    const nw = mapa.latLngToContainerPoint(caixa.getNorthWest());
    const se = mapa.latLngToContainerPoint(caixa.getSouthEast());

    if (window.__malha) {
        window.__malha.caixa = {
            esquerda: Math.round(nw.x),
            topo: Math.round(nw.y),
            direita: Math.round(se.x),
            base: Math.round(se.y),
        };
    }
}

/** A nota da legenda conta o mesmo dado que desenha a malha. */
function preencherLegenda(total, semComarca) {
    const nota = document.querySelector('[data-legenda-nota]');

    if (nota) {
        nota.textContent = `${total} municípios · ${semComarca} sem comarca`;
        nota.hidden = false;
    }
}

/**
 * Padrão da hachura no SVG do mapa (passo 5). O `fill` de cada polígono aponta
 * para ele, então o padrão precisa estar no mesmo `<svg>` dos caminhos — e o
 * SVG só nasce no primeiro `setView`, depois do enquadramento inicial.
 */
function criarHachura(mapa) {
    const svg = mapa.getPane('overlayPane')?.querySelector('svg');

    if (!svg || svg.querySelector('#hachura')) {
        return;
    }

    const ns = 'http://www.w3.org/2000/svg';
    const defs = document.createElementNS(ns, 'defs');
    const padrao = document.createElementNS(ns, 'pattern');

    padrao.setAttribute('id', 'hachura');
    padrao.setAttribute('width', '6');
    padrao.setAttribute('height', '6');
    padrao.setAttribute('patternUnits', 'userSpaceOnUse');
    padrao.setAttribute('patternTransform', 'rotate(45)');

    const linha = document.createElementNS(ns, 'line');
    linha.setAttribute('x1', '0');
    linha.setAttribute('y1', '0');
    linha.setAttribute('x2', '0');
    linha.setAttribute('y2', '6');
    linha.setAttribute('stroke', cor('--malha-fill', '#5e7794'));
    linha.setAttribute('stroke-width', '1.6');
    linha.setAttribute('opacity', '.85');

    padrao.append(linha);
    defs.append(padrao);
    svg.prepend(defs);
}

/** Área assinada (shoelace) e centroide de um anel — [x, y] em lng/lat. */
function medirAnel(anel) {
    let dobro = 0;
    let x = 0;
    let y = 0;

    for (let i = 0, j = anel.length - 1; i < anel.length; j = i++) {
        const [x1, y1] = anel[j];
        const [x2, y2] = anel[i];
        const cruz = x1 * y2 - x2 * y1;
        dobro += cruz;
        x += (x1 + x2) * cruz;
        y += (y1 + y2) * cruz;
    }

    if (Math.abs(dobro) < 1e-12) {
        const soma = anel.reduce((acc, [lng, lat]) => [acc[0] + lng, acc[1] + lat], [0, 0]);
        return { area: 0, x: soma[0] / anel.length, y: soma[1] / anel.length };
    }

    return { area: Math.abs(dobro / 2), x: x / (3 * dobro), y: y / (3 * dobro) };
}

function dentroDoAnel(x, y, anel) {
    let dentro = false;

    for (let i = 0, j = anel.length - 1; i < anel.length; j = i++) {
        const [xi, yi] = anel[i];
        const [xj, yj] = anel[j];

        if ((yi > y) !== (yj > y) && x < ((xj - xi) * (y - yi)) / (yj - yi) + xi) {
            dentro = !dentro;
        }
    }

    return dentro;
}

function distanciaAoAnel(x, y, anel, escalaX) {
    let menor = Infinity;

    for (let i = 0, j = anel.length - 1; i < anel.length; j = i++) {
        const ax = anel[j][0] * escalaX;
        const ay = anel[j][1];
        const bx = anel[i][0] * escalaX;
        const by = anel[i][1];
        const px = x * escalaX;
        const dx = bx - ax;
        const dy = by - ay;
        const t = dx === 0 && dy === 0
            ? 0
            : Math.max(0, Math.min(1, ((px - ax) * dx + (y - ay) * dy) / (dx * dx + dy * dy)));

        menor = Math.min(menor, Math.hypot(px - (ax + t * dx), y - (ay + t * dy)));
    }

    return menor;
}

/**
 * Ponto mais folgado dentro do anel, para quando o centroide cai fora de um
 * município côncavo (Iúna, Nova Venécia): o disco não pode nascer no vizinho.
 */
function pontoInterior(anel) {
    let minX = Infinity;
    let maxX = -Infinity;
    let minY = Infinity;
    let maxY = -Infinity;

    for (const [x, y] of anel) {
        minX = Math.min(minX, x);
        maxX = Math.max(maxX, x);
        minY = Math.min(minY, y);
        maxY = Math.max(maxY, y);
    }

    const escalaX = Math.cos((((minY + maxY) / 2) * Math.PI) / 180);
    const passos = 40;
    let melhor = null;
    let folga = -1;

    for (let i = 0; i <= passos; i++) {
        for (let j = 0; j <= passos; j++) {
            const x = minX + ((maxX - minX) * i) / passos;
            const y = minY + ((maxY - minY) * j) / passos;

            if (!dentroDoAnel(x, y, anel)) {
                continue;
            }

            const d = distanciaAoAnel(x, y, anel, escalaX);

            if (d > folga) {
                folga = d;
                melhor = [x, y];
            }
        }
    }

    if (melhor) {
        return melhor;
    }

    const soma = anel.reduce((acc, [lng, lat]) => [acc[0] + lng, acc[1] + lat], [0, 0]);
    return [soma[0] / anel.length, soma[1] / anel.length];
}

/**
 * Centro do maior anel de cada município — a âncora do disco. É o centroide de
 * área (o do polígono, não a média dos vértices, que puxa para o lado denso);
 * quando côncavo o centroide cai fora, usa o ponto interior mais folgado.
 */
function centroidesDe(geo) {
    const centros = new Map();

    for (const f of geo.features) {
        const g = f.geometry;
        const aneis = g.type === 'Polygon' ? [g.coordinates[0]] : g.coordinates.map((parte) => parte[0]);
        let anel = aneis[0];
        let maior = -1;

        for (const candidato of aneis) {
            const { area } = medirAnel(candidato);

            if (area > maior) {
                maior = area;
                anel = candidato;
            }
        }

        const centro = medirAnel(anel);
        const [x, y] = dentroDoAnel(centro.x, centro.y, anel)
            ? [centro.x, centro.y]
            : pontoInterior(anel);

        centros.set(String(f.properties.codarea), [y, x]);
    }

    return centros;
}

/**
 * Discos de densidade (passo 5): um por comarca com polígono, raio pela
 * contagem de contatos. Desenha do menor para o maior — na Grande Vitória os
 * centros ficam a 20–30 px uns dos outros, e quem é desenhado por cima some.
 *
 * O disco é o único lugar do mapa em que a comarca se abre: o nome e a
 * contagem da dica são a mesma frase do painel.
 */
function criarDiscos(mapa, comarcas, centros, porCodigo, foco, rota, maximo, restaurar, comResultado = new Set(), espelhar = () => {}) {
    const camada = new Map();
    const baseRota = String(rota || '/comarca').replace(/\/$/, '');

    [...comarcas]
        .filter((c) => centros.has(String(c.ibge)))
        .sort((a, b) => a.contatos - b.contatos)
        .forEach((comarca) => {
            const [lat, lon] = centros.get(String(comarca.ibge));
            const raio = raioDe(comarca.contatos, maximo);
            const ativo = foco !== null && String(foco) === String(comarca.ibge);

            // Busca acesa (item 2 da #97): o disco da comarca com resultado
            // ganha o anel claro e o resto recua — o polígono sozinho não
            // segura a leitura no estado inteiro.
            const apagado = comResultado.size > 0 && !comResultado.has(String(comarca.ibge));
            const destacado = comResultado.size > 0 && !apagado;

            const ponto = L.circleMarker([lat, lon], {
                pane: 'discos',
                radius: raio,
                bubblingMouseEvents: false,
                color: ativo || destacado ? DISCO.tinta : DISCO.contorno,
                weight: ativo || destacado ? 2 : 1,
                fillColor: DISCO.preenchimento,
                fillOpacity: apagado ? 0.2 : 0.72,
                opacity: apagado ? 0.4 : 1,
            }).addTo(mapa);

            // O mapa não é o caminho de teclado (a lista do painel é): o disco
            // responde a mouse e toque, não a Tab.
            ponto.getElement()?.setAttribute('tabindex', '-1');
            ponto.getElement()?.setAttribute('focusable', 'false');

            // Dica montada em nós, não em string: o nome vem do banco e um "<"
            // no meio viraria marcação.
            const dica = document.createElement('span');
            const nome = document.createElement('strong');
            const meta = document.createElement('span');

            nome.textContent = comarca.nome;
            meta.className = 'dica-meta';
            meta.textContent = `${comarca.contatos} ${comarca.contatos === 1 ? 'contato' : 'contatos'}`;
            dica.append(nome, meta);

            ponto.bindTooltip(dica, {
                className: 'dica-disco',
                direction: 'top',
                offset: [0, -Math.round(raio) - 2],
                opacity: 1,
            });

            ponto.on('click', () => {
                window.location.href = `${baseRota}/${encodeURIComponent(comarca.chave)}`;
            });

            const municipio = porCodigo.get(String(comarca.ibge));

            ponto.on('mouseover', () => {
                // A linha da comarca acende no painel (§5.5) sem rolar a lista:
                // o hover não move o painel (17/12/2026 — rolar no hover fazia
                // a lista pular toda vez que o ponteiro cruzava uma comarca).
                espelhar(comarca.ibge, true);
                municipio?.setStyle(apagado ? ESTILO_MALHA_RECUADA : ESTILO_ATIVO);
                ponto.setStyle({ fillOpacity: apagado ? 0.32 : 0.95 });
            });
            ponto.on('mouseout', () => {
                espelhar(comarca.ibge, false);
                if (municipio) {
                    municipio.setStyle(restaurar(municipio.feature));
                }
                ponto.setStyle({ fillOpacity: apagado ? 0.2 : (ativo ? 0.85 : 0.72) });
            });

            camada.set(String(comarca.ibge), ponto);
        });

    return camada;
}

/**
 * Pinos dos locais (item 1 da #97; Sede na #104): losango de 13 px num alvo de
 * 44 px, a partir de `ZOOM_PINOS` — no estado inteiro, 70 losangos sobre os
 * discos viram ruído. A coordenada é a de `locais_geo`; `aprox` (precisão de
 * município ou CEP) desenha o losango vazado, e a dica diz o motivo.
 *
 * A Sede não usa losango: é um `divIcon` de brasão (18 px, canto arredondado,
 * glifo de colunas) no mesmo alvo de 44 px. O desenho é outro porque o objeto é
 * outro — a Sede é a porta de entrada do diretório, não mais um fórum; e o
 * losango continua querendo dizer "prédio do fórum". `sedeAcesa` marca o pino
 * quando a busca inteira caiu nela.
 *
 * O pino abre o local (`/local/{chave}`) e acende o polígono da comarca no
 * hover. No celular vale a gramática do resto do mapa: o primeiro toque abre a
 * dica, o segundo navega.
 */

/**
 * Glifo da Sede: o frontão do Palácio da Justiça sobre três colunas e o
 * embasamento — a leitura de tribunal que as três barras soltas não davam.
 */
const GLIFO_SEDE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.6 9.1 12 3.9l8.4 5.2"/><path d="M2.4 9.1h19.2"/><path d="M6.2 12.1v5.7M12 12.1v5.7M17.8 12.1v5.7"/><path d="M3.6 20.2h16.8"/></svg>';

function criarPinos(mapa, pinos, ibgePorChave, porCodigo, restaurar, rota, sedeAcesa = false) {
    if (!Array.isArray(pinos) || pinos.length === 0) {
        return { atualizar: () => {}, porChave: new Map(), cartoes: new Map() };
    }

    const baseRota = String(rota || '/local').replace(/\/$/, '');
    const grupo = L.layerGroup();
    const porChave = new Map();
    let escolhido = null;

    // O cartão do fórum no painel (§5.5): o mesmo objeto visto duas vezes. O
    // mapa guarda o cartão pela chave e acende os dois juntos.
    const cartoes = new Map(
        [...document.querySelectorAll('[data-forum]')].map((el) => [String(el.dataset.forum), el]),
    );

    // Acima dos discos (450) e abaixo do ponto do CEP (460): o fórum é alvo de
    // clique e não pode ficar debaixo do círculo de densidade.
    mapa.createPane('pinos');
    mapa.getPane('pinos').style.zIndex = 455;

    // O fórum aberto marca o próprio pino: no zoom da comarca, saber qual dos
    // losangos é a página atual. O `add` é onde o elemento do marcador existe.
    const aberto = window.location.pathname.match(/\/local\/([A-Za-z]{3}[0-9]{4})\/?$/)?.[1];
    const destacarAberto = (chave) => {
        porChave.get(String(chave ?? ''))?.on('add', function () {
            this.getElement()?.classList.add('pino-ativo');
        });
    };

    for (const p of pinos) {
        const ibge = ibgePorChave.get(String(p.comarca ?? ''));
        const parte = porCodigo.get(String(ibge ?? '')) ?? null;
        const sede = String(p.tipo ?? 'FORUM') === 'SEDE';

        const alvo = L.marker([p.lat, p.lon], {
            pane: 'pinos',
            // O brasão da Sede fica acima dos losangos: o Palácio e o Fórum Cível
            // de Vitória estão a 240 m um do outro, e o losango cobria metade do
            // brasão. `zIndexOffset` ordena dentro do mesmo pane.
            zIndexOffset: sede ? 500 : 0,
            keyboard: false,
            bubblingMouseEvents: false,
            icon: L.divIcon({
                className: ['pino', sede ? 'pino-sede' : null, p.aprox ? 'pino-aprox' : null].filter(Boolean).join(' '),
                html: `<span class="pino-alvo" aria-hidden="true" data-chave="${p.chave}"><span>${sede ? GLIFO_SEDE : ''}</span></span>`,
                iconSize: [44, 44],
                iconAnchor: [22, 22],
            }),
        });

        if (sede && sedeAcesa) {
            alvo.on('add', function () {
                this.getElement()?.classList.add('pino-ativo');
            });
        }

        const dica = document.createElement('span');
        const nome = document.createElement('strong');
        const meta = document.createElement('span');
        const toque = document.createElement('span');

        nome.textContent = p.nome;
        meta.className = 'dica-meta';
        meta.textContent = [
            sede ? 'sede' : p.comarca_nome,
            p.aprox ? 'posição aproximada' : null,
        ].filter(Boolean).join(' · ');

        // No celular, o primeiro toque abre a dica e o segundo navega: sem esta
        // linha o pino parece quebrado no primeiro toque.
        toque.className = 'pino-toque';
        toque.innerHTML = 'Toque de novo <span class="pino-abrir">Abrir ›</span>';

        dica.append(nome, meta, toque);
        alvo.bindTooltip(dica, { className: 'dica-disco', direction: 'top', offset: [0, -16], opacity: 1 });

        alvo.on('mouseover', () => {
            parte?.setStyle(ESTILO_ATIVO);
            cartoes.get(String(p.chave))?.classList.add('espelho');
        });
        alvo.on('mouseout', () => {
            if (parte) {
                parte.setStyle(restaurar(parte.feature));
            }
            cartoes.get(String(p.chave))?.classList.remove('espelho');
        });
        alvo.on('click', () => {
            if (movel() && escolhido !== alvo) {
                escolhido?.closeTooltip();
                escolhido?.getElement()?.classList.remove('pino-ativo');
                escolhido = alvo;
                alvo.getElement()?.classList.add('pino-ativo');
                fecharLegendaMovel();

                // Folha `cheia` cobre o mapa quase todo: o primeiro toque recolhe
                // para `meia` para a dica do pino caber acima dela.
                if (document.documentElement.dataset.folha === 'cheia') {
                    document.dispatchEvent(new CustomEvent('folha:definir', { detail: 'meia' }));
                }

                alvo.openTooltip();
                manterDicaVisivel(mapa, alvo);
                return;
            }

            window.location.href = `${baseRota}/${encodeURIComponent(p.chave)}`;
        });

        porChave.set(String(p.chave), alvo);
        grupo.addLayer(alvo);
    }

    // Ideia 20 (14/12): com `?cep=` (ou GPS), o painel lista até cinco FÓRUNS
    // numerados e o mapa numera os mesmos cinco. A lista manda o número
    // (`data-local` + `data-numero`); aqui o pino de mesma chave ganha o mesmo
    // número, e os dois acendem juntos no hover. Roda dentro de `atualizar()`
    // porque antes de o grupo entrar no mapa `getElement()` é nulo — os pinos
    // só existem a partir de `ZOOM_PINOS`.
    const linhasPerto = [...document.querySelectorAll('[data-perto-foruns] [data-local]')];
    let popupsLigados = false;

    const numerar = () => {
        linhasPerto.forEach((linha) => {
            const pino = porChave.get(String(linha.dataset.local));
            const elemento = pino?.getElement();

            if (!elemento) {
                return;
            }

            elemento.dataset.numero = linha.dataset.numero;

            if (elemento.dataset.pertoLigado === '1') {
                return;
            }

            elemento.dataset.pertoLigado = '1';

            const acenderLinha = (estado) => linha.classList.toggle('espelho', estado);
            const acenderPino = (estado) => {
                elemento.classList.toggle('pino-espelho', estado);

                // Nada de `bringToFront()`: não existe em `L.Marker` (é método
                // de vetor) e a exceção matava o `openTooltip` abaixo — a linha
                // acendia e a dica não abria (defeito medido em 14/12). A dica
                // vive no pane de tooltip (650), acima dos pinos (455).
                if (estado) {
                    pino.openTooltip();
                } else {
                    pino.closeTooltip();
                }
            };

            linha.addEventListener('mouseenter', () => acenderPino(true));
            linha.addEventListener('mouseleave', () => acenderPino(false));
            linha.addEventListener('focus', () => acenderPino(true));
            linha.addEventListener('blur', () => acenderPino(false));

            elemento.addEventListener('mouseenter', () => acenderLinha(true));
            elemento.addEventListener('mouseleave', () => acenderLinha(false));
        });

        // O pino aberto por clique também acende a linha, mesmo sem hover.
        if (!popupsLigados && linhasPerto.length > 0) {
            popupsLigados = true;
            porChave.forEach((pino, chave) => {
                pino.on('popupopen', () => document.querySelector(`[data-local="${chave}"]`)?.classList.add('espelho'));
            });
        }
    };

    // Declutter da Sede (13/12): o Palácio e o Fórum Cível de Vitória estão a
    // 240 m um do outro — uns 4 px no zoom de abertura, e menos de 26 px até o
    // zoom de bairro. O `zIndexOffset` só decidia quem ficava por cima; o
    // brasão continuava tapando metade do losango. Aqui o brasão sai do ponto
    // para o primeiro canto livre: os dois pinos aparecem e o lugar da Sede
    // continua legível (o desvio é menor que o próprio ícone). Acima do zoom 14
    // a distância já passa de 34 px e o desvio some sozinho.
    const sedePino = pinos.find((p) => String(p.tipo ?? 'FORUM') === 'SEDE') ?? null;
    const outrosPinos = sedePino ? pinos.filter((p) => p !== sedePino) : [];
    const CANTOS = [[-17, -17], [17, -17], [-17, 17], [17, 17]];

    const desviarSede = () => {
        const marcador = sedePino ? porChave.get(String(sedePino.chave)) : null;
        const el = marcador?.getElement() ?? null;

        if (!el) {
            return;
        }

        // A dica segue o brasão, não o ponto: deslocado 24 px, o balão ancorado
        // na coordenada ficava em cima do próprio ícone. O `offset` é lido no
        // `tooltipopen`, então basta trocá-lo aqui — e reposicionar se estiver
        // aberta (o zoom pode mudar com a dica na tela).
        const dica = marcador.getTooltip?.() ?? null;
        const apontarDica = (desvio) => {
            if (!dica) {
                return;
            }
            dica.options.offset = desvio;
            if (marcador.isTooltipOpen()) {
                dica.updatePosition();
            }
        };

        const ponto = mapa.latLngToContainerPoint([sedePino.lat, sedePino.lon]);
        const outros = outrosPinos.map((o) => mapa.latLngToContainerPoint([o.lat, o.lon]));
        const perto = outros.some((b) => Math.hypot(b.x - ponto.x, b.y - ponto.y) < 34);

        if (!perto) {
            el.classList.remove('pino-desviado');
            apontarDica([0, -16]);
            return;
        }

        const livre = CANTOS.find(([dx, dy]) =>
            outros.every((b) => Math.hypot(b.x - (ponto.x + dx), b.y - (ponto.y + dy)) >= 20),
        ) ?? CANTOS[0];

        el.classList.add('pino-desviado');
        el.style.setProperty('--desvio-x', `${livre[0]}px`);
        el.style.setProperty('--desvio-y', `${livre[1]}px`);
        apontarDica([livre[0], -16 + livre[1]]);
    };

    if (aberto) {
        destacarAberto(aberto);
    }

    // Toque no mapa fecha a dica do primeiro toque.
    mapa.on('click', () => {
        escolhido?.closeTooltip();
        escolhido?.getElement()?.classList.remove('pino-ativo');
        escolhido = null;
    });

    // Alvo de cada pino (14/12): sozinho, 44 px; encostado em outro, encolhe até
    // caber entre os dois — o quadrado grande de um cobria o losango do vizinho,
    // e o ponteiro abria a dica de quem estava por cima. O raio mínimo (11 px)
    // ainda cobre o losango de 13 px com folga.
    const ajustarAlvos = () => {
        const pontos = pinos.map((p) => [String(p.chave), mapa.latLngToContainerPoint([p.lat, p.lon])]);

        for (const [chave, ponto] of pontos) {
            const el = porChave.get(chave)?.getElement();

            if (!el) {
                continue;
            }

            let menor = Infinity;

            for (const [outra, outro] of pontos) {
                if (outra !== chave) {
                    menor = Math.min(menor, Math.hypot(outro.x - ponto.x, outro.y - ponto.y));
                }
            }

            const raio = Math.min(22, Math.max(11, Math.round(menor / 2)));
            el.classList.toggle('pino-encostado', raio < 22);
            el.style.setProperty('--alvo-raio', `${raio}px`);
        }
    };

    const atualizar = () => {
        const visivel = mapa.getZoom() >= ZOOM_PINOS;

        if (visivel && !mapa.hasLayer(grupo)) {
            grupo.addTo(mapa);
        } else if (!visivel && mapa.hasLayer(grupo)) {
            mapa.removeLayer(grupo);
        }

        desviarSede();
        ajustarAlvos();
        numerar();

        // A régua lê a pane, mas o número é a resposta para "os pinos estão na
        // tela?" sem depender de contar DOM no meio de animação.
        if (window.__malha) {
            window.__malha.pinosNaTela = visivel ? porChave.size : 0;
        }
    };

    return { atualizar, porChave, cartoes };
}

/**
 * Painel → mapa: hover ou foco no cartão do fórum acende o losango e abre a
 * dica dele. O caminho de teclado do mapa é o painel (o mapa é `role="img"`),
 * então o foco do cartão é o que substitui o hover de quem não usa mouse.
 */
function ligarEspelho({ porChave, cartoes }) {
    for (const [chave, cartao] of cartoes) {
        const pino = porChave.get(chave);

        if (!pino) {
            continue;
        }

        const aceso = (valor) => {
            const elemento = pino.getElement();

            cartao.classList.toggle('espelho', valor);

            if (!elemento) {
                return; // fora do zoom de pino: só o cartão responde
            }
            elemento.classList.toggle('pino-espelho', valor);

            if (valor) {
                pino.openTooltip();
            } else {
                pino.closeTooltip();
            }
        };

        cartao.addEventListener('mouseenter', () => aceso(true));
        cartao.addEventListener('mouseleave', () => aceso(false));
        cartao.addEventListener('focus', () => aceso(true));
        cartao.addEventListener('blur', () => aceso(false));
    }
}

/**
 * Quantos polígonos receberam a hachura — o número que a régua cobra. */
function contarHachurados(mapa) {
    const svg = mapa.getPane('overlayPane')?.querySelector('svg');

    // Sem o padrão no DOM, `fill="url(#hachura)"` desenha vazio: contar só a
    // referência daria 9 hachurados que ninguém vê.
    if (!svg || !document.getElementById('hachura')) {
        return 0;
    }

    return [...svg.querySelectorAll('path')].filter((p) => (p.getAttribute('fill') || '').startsWith('url(#hachura)')).length;
}

/**
 * A amostra da legenda usa a mesma fórmula do disco: 4–17 px de raio, 8–34 de
 * diâmetro. Sem isso a legenda prometeria um tamanho que o mapa não desenha.
 */
function ajustarLegenda(maximo) {
    document.querySelectorAll('[data-legenda-disco]').forEach((amostra) => {
        const lado = Math.round(raioDe(Number(amostra.dataset.legendaDisco), maximo) * 2);
        amostra.style.width = `${lado}px`;
        amostra.style.height = `${lado}px`;
    });
}

async function iniciar() {
    if (!elMapa || !elDados) {
        throw new Error('mapa: faltou #mapa ou #malha-dados na página');
    }

    ligarLegendaMovel();

    const { comarcas, pinos = [], foco, focoPonto = null, destaque, destaques = [], destaqueSede = false, origem, municipios, rotaComarca, rotaLocal, rotaMunicipio } = JSON.parse(elDados.textContent);
    if (!Array.isArray(comarcas)) {
        throw new Error('mapa: #malha-dados sem a lista de comarcas do mapa');
    }

    const resposta = await fetch(urlMalha);
    if (!resposta.ok) {
        throw new Error(`mapa: HTTP ${resposta.status} em ${urlMalha}`);
    }
    const geo = await resposta.json();
    const desenho = semIlhasLonge(geo);

    const conhecidos = new Set(comarcas.map((c) => String(c.ibge)));
    const maximo = Math.max(...comarcas.map((c) => c.contatos), 1);

    window.__malha = {
        poligonos: geo.features.length,
        semComarca: geo.features.filter((f) => !conhecidos.has(String(f.properties.codarea))).length,
        discos: 0,
        pinos: pinos.length,
        pinosNaTela: 0,
        hachurados: 0,
        caixa: null,
        destaques: 0,
        destaqueSede: false,
    };

    // A amostra da legenda muda a largura da caixa, que é obstáculo do
    // enquadramento: dimensionar antes de enquadrar, nunca depois.
    ajustarLegenda(maximo);

    const mapa = L.map(elMapa, {
        zoomSnap: PASSO_ZOOM,
        zoomDelta: 0.5,
        minZoom: 6,
        maxZoom: 13,
        zoomControl: false,
        attributionControl: false,
        keyboard: false,
        // A roda, o duplo toque, a pinça e a caixa (shift+arrastar) ficam
        // ligados no Leaflet; a roda é a forma mais direta de chegar perto de
        // uma comarca, e o controle visível (`ligarZoom`) dá o caminho de um
        // clique. O teclado fica fora: role="img" não deve virar região
        // focável — os botões cobrem o caminho por teclado.
        scrollWheelZoom: true,
    });

    // Discos numa pane acima dos polígonos: o hover do município não pode
    // cobrir o disco, e o disco não pode roubar o clique do polígono.
    mapa.createPane('discos');
    mapa.getPane('discos').style.zIndex = 450;

    const base = foco ? ESTILO_MALHA_RECUADA : ESTILO_MALHA;
    const semComarca = (feature) => !conhecidos.has(String(feature?.properties?.codarea));
    const focado = (feature) =>
        destaque !== null && destaque !== undefined && String(feature?.properties?.codarea) === String(destaque);

    // Busca acesa (item 2 da #97): a lista de IBGE das comarcas com resultado.
    // Vazia — capa, comarca, local e as páginas de município —, o mapa desenha
    // o de sempre; cheia, o que não está nela recua. Sem pino e sem zoom: o
    // destaque é resposta, não navegação.
    const comResultado = new Set((Array.isArray(destaques) ? destaques : []).map(String));
    const temDestaque = comResultado.size > 0;
    const acesa = (feature) => !temDestaque || comResultado.has(String(feature?.properties?.codarea));
    const recuada = (feature) => temDestaque && !acesa(feature);

    window.__malha.destaques = comResultado.size;
    window.__malha.destaqueSede = destaqueSede === true;

    const camada = L.geoJSON(desenho, { style: base }).addTo(mapa);

    // A hachura entra depois do primeiro quadro: o SVG do renderer só nasce no
    // primeiro `setView`, e criar o padrão antes disso não acha onde pendurar.
    camada.setStyle((feature) => {
        if (semComarca(feature)) {
            if (focado(feature)) {
                return ESTILO_SEM_COMARCA_FOCO;
            }
            return recuada(feature) ? ESTILO_SEM_COMARCA_RECUADA : ESTILO_SEM_COMARCA;
        }
        return acesa(feature) ? base : ESTILO_MALHA_RECUADA;
    });

    // Uma camada por município: o foco (comarca aberta) chega como código IBGE
    // no render; sem foco — capa e estrutura central —, o alvo é o estado.
    const porCodigo = new Map();
    let camadaFoco = null;

    const pintar = (parte, ativo) => {
        if (parte === camadaFoco) {
            parte.setStyle(ativo ? ESTILO_FOCO_ATIVO : ESTILO_FOCO);
            return;
        }
        if (semComarca(parte.feature)) {
            if (focado(parte.feature)) {
                parte.setStyle(ativo ? ESTILO_SEM_COMARCA_FOCO_ATIVO : ESTILO_SEM_COMARCA_FOCO);
                return;
            }
            if (recuada(parte.feature)) {
                parte.setStyle(ESTILO_SEM_COMARCA_RECUADA);
                return;
            }
            parte.setStyle(ativo ? ESTILO_SEM_COMARCA_ATIVO : ESTILO_SEM_COMARCA);
            return;
        }
        // Comarca sem resultado na busca não acende no hover: o hover do mapa é
        // "esta é a comarca X", e quem responde o resultado é o disco aceso.
        if (recuada(parte.feature)) {
            parte.setStyle(ESTILO_MALHA_RECUADA);
            return;
        }
        parte.setStyle(ativo ? ESTILO_ATIVO : base);
    };

    // O polígono é a única forma de abrir os 9 municípios sem disco: o que tem
    // comarca vai direto para ela; o que não tem abre `/municipio/{ibge}` e
    // recebe a resposta (302 ou a página do estado vazio). `codigo` é o
    // `codarea` da malha, não uma chave do banco.
    const baseComarca = String(rotaComarca || '/comarca').replace(/\/$/, '');
    const baseMunicipio = String(rotaMunicipio || '/municipio').replace(/\/$/, '');
    const comarcaPorIbge = new Map(
        comarcas.filter((comarca) => comarca.ibge).map((comarca) => [String(comarca.ibge), comarca]),
    );
    const ibgePorChave = new Map(comarcas.map((comarca) => [String(comarca.chave), String(comarca.ibge)]));

    // O mesmo gesto no polígono grande e no recorte do inset: comarca quando o
    // município tem uma, `/municipio/{ibge}` quando não tem.
    const irParaMunicipio = (codigo) => {
        const comarca = comarcaPorIbge.get(String(codigo));

        window.location.href = comarca
            ? `${baseComarca}/${encodeURIComponent(comarca.chave)}`
            : `${baseMunicipio}/${codigo}`;
    };

    // Espelho painel ↔ mapa (#104): as linhas da capa carregam `data-ibge`, o
    // mesmo código da malha. Um dicionário só — a lista por distância e a do
    // catálogo são excludentes, então não há duas linhas para o mesmo IBGE.
    const linhasPorIbge = new Map(
        [...document.querySelectorAll('[data-ibge]')].map((el) => [String(el.dataset.ibge), el]),
    );

    // O estado do realce existe antes das camadas: o recorte nasce depois, mas
    // os ouvintes do polígono já podem chamar a função.
    const estado = {
        mini: null,
        insetPorCodigo: new Map(),
        municipios,
        // O recorte usa as mesmas duas perguntas do mapa grande na dica do
        // município: a comarca daquele IBGE (para a contagem) e se ele não tem
        // comarca. Ficam no `estado` porque o `criarInset` monta a dica antes
        // destes mapas existirem no escopo de `iniciar`.
        comarcaPorIbge: (codigo) => comarcaPorIbge.get(String(codigo)) ?? null,
        semComarca: (codigo) => !conhecidos.has(String(codigo)),
        mexido: false,
        navegar: irParaMunicipio,
        realcar: null,
        temDestaque,
        acesa,
        zoomEstado: 0,
    };

    /**
     * Um IBGE aceso acende os três desenhos: o polígono do mapa grande, o
     * município do recorte e a linha da comarca no painel. É o contrato da
     * #104 nos dois sentidos — o hover (ou o foco, no painel) de qualquer um
     * dos três chama daqui. Polígono recuado pela busca continua recuado: o
     * realce não afirma resultado que a lista não mostrou.
     */
    const realcar = (codigo, ativo) => {
        const chave = String(codigo);
        const parte = porCodigo.get(chave);

        if (parte) {
            pintar(parte, ativo);
        }

        const noRecorte = estado.insetPorCodigo.get(chave);

        if (noRecorte) {
            noRecorte.setStyle(ativo ? ESTILO_ATIVO : estiloInset(noRecorte.feature, estado));
        }

        linhasPorIbge.get(chave)?.classList.toggle('espelho', ativo);
    };

    estado.realcar = realcar;

    camada.eachLayer((parte) => {
        const codigo = parte.feature ? String(parte.feature.properties.codarea) : '';
        if (codigo) {
            porCodigo.set(codigo, parte);
        }
        parte.on('mouseover', () => realcar(codigo, true));
        parte.on('mouseout', () => realcar(codigo, false));

        if (codigo) {
            parte.on('click', () => irParaMunicipio(codigo));
        }

        // A dica do município existe em todo polígono — o recorte já tinha e o
        // mapa grande só tinha no hachurado. O nome vem do IBGE; no município
        // com disco, a dica do disco (comarca e contagem) é a que aparece por
        // cima, e esta responde no resto do polígono. A contagem entra aqui
        // também: a área do município é a maior parte do alvo do ponteiro, e
        // antes só o disco — 18 px no meio dela — dizia o número.
        const nome = municipios?.[codigo];

        if (nome) {
            const dica = document.createElement('span');
            const forte = document.createElement('strong');
            const comarca = comarcaPorIbge.get(String(codigo));

            forte.textContent = nome;
            dica.append(forte);

            if (comarca) {
                const meta = document.createElement('span');

                meta.className = 'dica-meta';
                meta.textContent = `${comarca.contatos} ${comarca.contatos === 1 ? 'contato' : 'contatos'}`;
                dica.append(meta);
            } else if (semComarca(parte.feature)) {
                const meta = document.createElement('span');

                meta.className = 'dica-meta';
                meta.textContent = 'sem comarca';
                dica.append(meta);
            }

            parte.bindTooltip(dica, {
                className: 'dica-disco',
                direction: 'top',
                sticky: true,
                opacity: 1,
            });
        }
    });

    // Painel → mapa (#104): a linha da comarca acende o polígono e o município
    // do recorte. O foco entra junto com o hover porque o mapa é `role="img"` —
    // quem navega por teclado passa pela lista do painel, não pelos polígonos.
    // Comarca sem polígono no desenho não tem o que acender.
    for (const [codigo, linha] of linhasPorIbge) {
        if (!porCodigo.has(codigo)) {
            continue;
        }

        linha.addEventListener('mouseenter', () => realcar(codigo, true));
        linha.addEventListener('mouseleave', () => realcar(codigo, false));
        linha.addEventListener('focus', () => realcar(codigo, true));
        linha.addEventListener('blur', () => realcar(codigo, false));
    }

    camadaFoco = foco ? porCodigo.get(String(foco)) ?? null : null;
    camadaFoco?.setStyle(ESTILO_FOCO);

    const restaurar = (feature) => {
        if (camadaFoco && feature === camadaFoco.feature) {
            return ESTILO_FOCO;
        }
        if (semComarca(feature)) {
            if (focado(feature)) {
                return ESTILO_SEM_COMARCA_FOCO;
            }
            return recuada(feature) ? ESTILO_SEM_COMARCA_RECUADA : ESTILO_SEM_COMARCA;
        }
        return acesa(feature) ? base : ESTILO_MALHA_RECUADA;
    };

    const discos = criarDiscos(mapa, comarcas, centroidesDe(desenho), porCodigo, foco, rotaComarca, maximo, restaurar, comResultado, realcar);

    window.__malha.discos = discos.size;

    const camadaPinos = criarPinos(mapa, pinos, ibgePorChave, porCodigo, restaurar, rotaLocal, destaqueSede === true);
    ligarEspelho(camadaPinos);

    // A Sede não tem polígono: o foco dela é um ponto, e o zoom é decisão (de
    // bairro), não conta do `getBoundsZoom` — um retângulo de lado zero daria o
    // zoom máximo. `alvoPonto` cumpre o mesmo contrato de camada (`getBounds`),
    // para `enquadrar` e `publicarCaixa` não precisarem de dois caminhos.
    const pontoFoco = focoPonto && Number.isFinite(Number(focoPonto.lat)) && Number.isFinite(Number(focoPonto.lon))
        ? L.latLng(Number(focoPonto.lat), Number(focoPonto.lon))
        : null;
    const alvoPonto = pontoFoco ? { getBounds: () => L.latLngBounds(pontoFoco, pontoFoco) } : null;

    // "Perto de mim" por fórum (ideia 20, 14/12): com `?cep=`/GPS o mapa abre no
    // ponto e nos cinco fóruns listados, não no estado inteiro. Sem isso o
    // número nunca aparecia: os pinos só existem a partir de `ZOOM_PINOS` e o
    // enquadramento do estado fica em 7,75.
    const origemPerto = origem && Number.isFinite(Number(origem.lat)) && Number.isFinite(Number(origem.lon)) ? origem : null;
    const chavesPerto = [...document.querySelectorAll('[data-perto-foruns] [data-local]')].map((el) => el.dataset.local);
    const pontosPerto = [];

    if (origemPerto && chavesPerto.length > 0) {
        if (Number.isFinite(Number(origemPerto.lat)) && Number.isFinite(Number(origemPerto.lon))) {
            pontosPerto.push(L.latLng(Number(origemPerto.lat), Number(origemPerto.lon)));
        }

        chavesPerto.forEach((chave) => {
            const pino = pinos.find((p) => String(p.chave) === String(chave));

            if (pino) {
                pontosPerto.push(L.latLng(pino.lat, pino.lon));
            }
        });
    }

    // Cinco fóruns da Grande Vitória dão ~0,1°; um CEP no ponto de um fórum dá
    // caixa de lado zero, e `getBoundsZoom` de zero é o zoom máximo — daí o piso
    // de 0,04° (~4 km), que já fica acima de `ZOOM_PINOS`.
    const caixaPerto = () => {
        const caixa = L.latLngBounds(pontosPerto);

        if (!caixa.isValid()) {
            return null;
        }

        if (caixa.getEast() - caixa.getWest() > 0.005 || caixa.getNorth() - caixa.getSouth() > 0.005) {
            return caixa;
        }

        const centro = pontosPerto[0];

        return L.latLngBounds([centro.lat - 0.02, centro.lng - 0.02], [centro.lat + 0.02, centro.lng + 0.02]);
    };

    const alvoPerto = pontosPerto.length > 0 ? { getBounds: caixaPerto } : null;
    const alvo = camadaFoco ?? alvoPonto ?? alvoPerto ?? camada;
    const zoomAlvo = !camadaFoco && pontoFoco ? ZOOM_SEDE : null;
    const enquadrarAlvo = () => enquadrar(alvo, mapa, zoomAlvo);

    // Contrato das réguas (`tests/medicoes`), do mesmo tipo de `caixa` e
    // `pinos`: o ponto enquadrado e os elementos do polígono e do recorte por
    // código. Não é API do site — é o que o navegador não deixa medir de fora.
    if (window.__malha) {
        const livre = areaLivre();
        const tamanho = mapa.getSize();

        window.__malha.focoPonto = pontoFoco ? { lat: pontoFoco.lat, lon: pontoFoco.lng } : null;
        window.__malha.poligono = (codigo) => porCodigo.get(String(codigo))?.getElement() ?? null;
        window.__malha.recorte = (codigo) => estado.insetPorCodigo.get(String(codigo))?.getElement() ?? null;
        // Retângulo livre do mapa em pixels do container (o que sobra do lado do
        // painel). É o que diz se o pino da Sede caiu fora do visível.
        window.__malha.livre = {
            esquerda: livre.tl[0],
            topo: livre.tl[1],
            direita: tamanho.x - livre.br[0],
            base: tamanho.y - livre.br[1],
        };
    }

    // Enquadra, decide o inset e enquadra de novo se ele apareceu: a primeira
    // passada não pode ver um obstáculo que ainda está `hidden`.
    enquadrarAlvo();
    criarHachura(mapa);

    const visivelAntes = elInset ? !elInset.hidden : false;
    atualizarInset(mapa, desenho, estado);
    if ((elInset ? !elInset.hidden : false) !== visivelAntes) {
        enquadrarAlvo();
    }
    const chip = ligarChip(mapa, porCodigo, camada, estado);
    chip?.medirEstado();
    chip?.atualizar();
    publicarCaixa(mapa, alvo);
    preencherLegenda(window.__malha.poligonos, window.__malha.semComarca);

    // Só agora o zoom é o do enquadramento: na comarca e no local ele já nasce
    // acima de `ZOOM_PINOS`, e a primeira passada de `enquadrar` aconteceu antes
    // do `zoomend` existir. Sem esta linha, as páginas que abrem com zoom de
    // comarca ficariam sem pino nenhum.
    camadaPinos.atualizar();

    // A largura da legenda depende do webfont: enquadrar antes dele mede uma
    // caixa menor e o estado acaba encostando nela. Refaz quando a fonte chega,
    // desde que a pessoa ainda não tenha mexido no mapa.
    document.fonts?.ready.then(() => {
        if (!estado.mexido) {
            enquadrarAlvo();
            chip?.medirEstado();
            chip?.atualizar();
            publicarCaixa(mapa, alvo);
        }
    });

    mapa.on('zoomend moveend', () => {
        atualizarInset(mapa, desenho, estado);
        publicarCaixa(mapa, alvo);
    });

    // Pino entra e sai com o zoom: no estado inteiro, só disco; do zoom de
    // comarca em diante, o fórum fica no mapa.
    mapa.on('zoomend', () => camadaPinos.atualizar());

    // Uma vez que a pessoa mexe no mapa, o resize não rouba mais o recorte.
    const marcarMexido = () => {
        estado.mexido = true;
    };
    elMapa.addEventListener('pointerdown', marcarMexido, { once: true });
    elMapa.addEventListener('wheel', marcarMexido, { once: true, passive: true });

    // Zoom visível: clicar marca "mexido" e os botões se desabilitam nos
    // limites (6 e 13) a cada zoomend.
    const atualizarZoom = ligarZoom(mapa, marcarMexido);
    mapa.on('zoomend', () => atualizarZoom?.());

    let espera = null;
    window.addEventListener('resize', () => {
        clearTimeout(espera);
        espera = setTimeout(() => {
            if (!estado.mexido) {
                enquadrarAlvo();
                chip?.medirEstado();
            }
            atualizarInset(mapa, desenho, estado);
            chip?.atualizar();
            publicarCaixa(mapa, alvo);
        }, 160);
    });

    window.__mapa = mapa;

    // Toque no mapa fecha a legenda do celular; o primeiro toque no pino faz o
    // mesmo dentro de `criarPinos` (o pino não borbulha clique para o mapa).
    mapa.on('click', fecharLegendaMovel);

    // Ideia 01 (#5): o ponto de partida do CEP. Fica numa pane própria, acima
    // dos discos, porque não é comarca nem contagem — é de onde a distância foi
    // medida. Sem tooltip e sem clique: quem explica é a nota do painel.
    // (Os dois marcadores são guardados para a troca de tema repintá-los.)
    let anelOrigem = null;
    let mioloOrigem = null;

    if (origem && Number.isFinite(origem.lat) && Number.isFinite(origem.lon)) {
        mapa.createPane('origem');
        mapa.getPane('origem').style.zIndex = 460;
        const centro = [origem.lat, origem.lon];
        anelOrigem = L.circleMarker(centro, {
            pane: 'origem', radius: 11, color: cor('--accent', '#e8b64c'),
            weight: 1, opacity: 0.4, fill: false, interactive: false,
        }).addTo(mapa);
        mioloOrigem = L.circleMarker(centro, {
            pane: 'origem', radius: 4.5, color: cor('--bg', '#0b0e11'), weight: 2,
            fillColor: cor('--accent', '#e8b64c'), fillOpacity: 1, interactive: false,
        }).addTo(mapa);
    }

    // Troca de tema: o mapa redesenha com os tokens novos, sem recriar nada.
    document.addEventListener('tema:mudou', () => {
        lerCores();
        camada.eachLayer((parte) => pintar(parte, false));
        discos.forEach((ponto) => {
            const ativo = ponto.options.weight === 2;
            ponto.setStyle({ color: ativo ? DISCO.tinta : DISCO.contorno, fillColor: DISCO.preenchimento });
        });
        anelOrigem?.setStyle({ color: cor('--accent', '#e8b64c') });
        mioloOrigem?.setStyle({ color: cor('--bg', '#0b0e11'), fillColor: cor('--accent', '#e8b64c') });
    });

    // Contado no fim: o enquadramento redesenha os polígonos, e o `fill` da
    // hachura só aparece no desenho final.
    window.__malha.hachurados = contarHachurados(mapa);
}

iniciar().catch((erro) => {
    // Sem `window.__mapa` a régua acusa "mapa ausente"; aqui fica o motivo.
    console.error(erro);
});
