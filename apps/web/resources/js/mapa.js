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
 * ({ poligonos, semComarca }) e window.__mapa (getZoom, getBounds,
 * _animandoNoPrimeiroQuadro). Não renomeie sem atualizar a régua.
 */

const ZOOM_INSET = 9.5;
const PASSO_ZOOM = 0.25;
const MARGEM = { desktop: 28, movel: 10 };

/** Municípios da Grande Vitória, na ordem do IBGE — o recorte do inset. */
const RMGV = ['3201308', '3202207', '3202405', '3205002', '3205101', '3205200', '3205309'];

const ESTILO_MALHA = {
    color: '#8aa7c2',
    weight: 0.85,
    fillColor: '#5e7794',
    fillOpacity: 0.3,
    lineJoin: 'round',
};

const ESTILO_ATIVO = {
    color: '#5eead4',
    weight: 1.6,
    fillColor: '#5e7794',
    fillOpacity: 0.32,
};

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

    // Centro do retângulo livre (não do container, que inclui painel e rail).
    let cx = livre.tl[0] + (tamanho.x - folga.x) / 2;
    let cy = livre.tl[1] + (tamanho.y - folga.y) / 2;

    // O inset ocupa o canto inferior esquerdo: se o recorte encostar nele,
    // desliza até 12 px para a direita — sem mexer no zoom já decidido.
    if (!movel() && elInset && !elInset.hidden) {
        const caixa = mapa.getContainer().getBoundingClientRect();
        const recorte = elInset.getBoundingClientRect();
        const direita = recorte.right - caixa.left;
        const topo = recorte.top - caixa.top;
        if (cy + meia.y > topo - 12 && cx - meia.x < direita + 12) {
            cx = Math.min(direita + 12 + meia.x, tamanho.x - livre.br[0] - meia.x);
        }
    }

    // Nunca sair do retângulo livre; se o estado for maior que ele, centraliza.
    const minX = livre.tl[0] + meia.x;
    const maxX = tamanho.x - livre.br[0] - meia.x;
    if (minX <= maxX) {
        cx = Math.min(Math.max(cx, minX), maxX);
    } else {
        cx = tamanho.x / 2;
    }
    const minY = livre.tl[1] + meia.y;
    const maxY = tamanho.y - livre.br[1] - meia.y;
    if (minY <= maxY) {
        cy = Math.min(Math.max(cy, minY), maxY);
    } else {
        cy = tamanho.y / 2;
    }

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

async function iniciar() {
    if (!elMapa || !elDados) {
        throw new Error('mapa: faltou #mapa ou #malha-dados na página');
    }

    const { comarcas } = JSON.parse(elDados.textContent);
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

    const camada = L.geoJSON(desenho, { style: ESTILO_MALHA }).addTo(mapa);
    camada.eachLayer(aoPassarMouse);

    enquadrar(camada, mapa);

    const estado = { mini: null, mexido: false };
    mapa.on('zoomend moveend', () => atualizarInset(mapa, desenho, estado));
    atualizarInset(mapa, desenho, estado);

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
                enquadrar(camada, mapa);
            }
            atualizarInset(mapa, geo, estado);
        }, 160);
    });

    window.__mapa = mapa;
}

iniciar().catch((erro) => {
    // Sem `window.__mapa` a régua acusa "mapa ausente"; aqui fica o motivo.
    console.error(erro);
});
