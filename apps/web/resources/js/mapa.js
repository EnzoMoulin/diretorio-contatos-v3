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
 * `#malha-dados` traz `{ comarcas, foco }`: os códigos IBGE com comarca (o JS
 * conta os "sem comarca" cruzando com a malha) e, na página da comarca, o
 * código do município a enquadrar e destacar. `foco` nulo — capa e estrutura
 * central — enquadra o estado inteiro.
 */

const ZOOM_INSET = 9.5;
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
    fillOpacity: 0.32,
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

const elMapa = document.getElementById('mapa');
const elInset = document.getElementById('inset');
const elInsetMapa = document.getElementById('inset-mapa');
const elPainel = document.querySelector('.painel-mapa');
const elDados = document.getElementById('malha-dados');

const movel = () => window.matchMedia('(max-width: 767px)').matches;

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
 */
function enquadrar(camada, mapa) {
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
    const zoom = Math.floor(brutoZoom / PASSO_ZOOM) * PASSO_ZOOM;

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

function aoPassarMouse(camada) {
    camada.on('mouseover', () => camada.setStyle(ESTILO_ATIVO));
    camada.on('mouseout', () => camada.setStyle(ESTILO_MALHA));
}

/** Miniatura da Grande Vitória — só nasce quando o inset fica visível. */
function criarInset(geo) {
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
    const camada = L.geoJSON(recorte, { style: ESTILO_MALHA }).addTo(mini);
    camada.eachLayer(aoPassarMouse);
    mini.fitBounds(camada.getBounds(), { animate: false, padding: [3, 3] });
    return mini;
}

/**
 * O inset só vale quando o estado não está legível (zoom < 9,5) e há largura
 * para ele ao lado do rail. A regra é a mesma da régua.
 */
function atualizarInset(mapa, geo, estado) {
    if (!elInset) {
        return;
    }
    const deve = mapa.getZoom() < ZOOM_INSET && window.innerWidth >= 1280;
    elInset.hidden = !deve;
    if (!deve) {
        return;
    }
    if (!estado.mini) {
        estado.mini = criarInset(geo);
    } else {
        estado.mini.invalidateSize();
    }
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

async function iniciar() {
    if (!elMapa || !elDados) {
        throw new Error('mapa: faltou #mapa ou #malha-dados na página');
    }

    const { comarcas, foco } = JSON.parse(elDados.textContent);
    if (!Array.isArray(comarcas)) {
        throw new Error('mapa: #malha-dados sem a lista de códigos IBGE das comarcas');
    }

    const resposta = await fetch(urlMalha);
    if (!resposta.ok) {
        throw new Error(`mapa: HTTP ${resposta.status} em ${urlMalha}`);
    }
    const geo = await resposta.json();
    const desenho = semIlhasLonge(geo);

    const conhecidos = new Set(comarcas.map(String));
    window.__malha = {
        poligonos: geo.features.length,
        semComarca: geo.features.filter((f) => !conhecidos.has(String(f.properties.codarea))).length,
        caixa: null,
    };

    const mapa = L.map(elMapa, {
        zoomSnap: PASSO_ZOOM,
        zoomDelta: 0.5,
        minZoom: 6,
        maxZoom: 13,
        zoomControl: false,
        attributionControl: false,
        keyboard: false,
        scrollWheelZoom: false,
    });

    const base = foco ? ESTILO_MALHA_RECUADA : ESTILO_MALHA;
    const camada = L.geoJSON(desenho, { style: base }).addTo(mapa);

    // Uma camada por município: o foco (comarca aberta) chega como código IBGE
    // no render; sem foco — capa e estrutura central —, o alvo é o estado.
    const porCodigo = new Map();
    let camadaFoco = null;

    const pintar = (parte, ativo) => {
        if (parte === camadaFoco) {
            parte.setStyle(ativo ? ESTILO_FOCO_ATIVO : ESTILO_FOCO);
            return;
        }
        parte.setStyle(ativo ? ESTILO_ATIVO : base);
    };

    camada.eachLayer((parte) => {
        const codigo = parte.feature ? String(parte.feature.properties.codarea) : '';
        if (codigo) {
            porCodigo.set(codigo, parte);
        }
        parte.on('mouseover', () => pintar(parte, true));
        parte.on('mouseout', () => pintar(parte, false));
    });

    camadaFoco = foco ? porCodigo.get(String(foco)) ?? null : null;
    camadaFoco?.setStyle(ESTILO_FOCO);

    const alvo = camadaFoco ?? camada;

    // Enquadra, decide o inset e enquadra de novo se ele apareceu: a primeira
    // passada não pode ver um obstáculo que ainda está `hidden`.
    enquadrar(alvo, mapa);

    const estado = { mini: null, mexido: false };
    const visivelAntes = elInset ? !elInset.hidden : false;
    atualizarInset(mapa, desenho, estado);
    if ((elInset ? !elInset.hidden : false) !== visivelAntes) {
        enquadrar(alvo, mapa);
    }
    publicarCaixa(mapa, alvo);
    preencherLegenda(window.__malha.poligonos, window.__malha.semComarca);

    // A largura da legenda depende do webfont: enquadrar antes dele mede uma
    // caixa menor e o estado acaba encostando nela. Refaz quando a fonte chega,
    // desde que a pessoa ainda não tenha mexido no mapa.
    document.fonts?.ready.then(() => {
        if (!estado.mexido) {
            enquadrar(alvo, mapa);
            publicarCaixa(mapa, alvo);
        }
    });

    mapa.on('zoomend moveend', () => {
        atualizarInset(mapa, desenho, estado);
        publicarCaixa(mapa, alvo);
    });

    // Uma vez que a pessoa mexe no mapa, o resize não rouba mais o recorte.
    const marcarMexido = () => {
        estado.mexido = true;
    };
    elMapa.addEventListener('pointerdown', marcarMexido, { once: true });
    elMapa.addEventListener('wheel', marcarMexido, { once: true, passive: true });

    let espera = null;
    window.addEventListener('resize', () => {
        clearTimeout(espera);
        espera = setTimeout(() => {
            if (!estado.mexido) {
                enquadrar(alvo, mapa);
            }
            atualizarInset(mapa, desenho, estado);
            publicarCaixa(mapa, alvo);
        }, 160);
    });

    window.__mapa = mapa;
}

iniciar().catch((erro) => {
    // Sem `window.__mapa` a régua acusa "mapa ausente"; aqui fica o motivo.
    console.error(erro);
});
