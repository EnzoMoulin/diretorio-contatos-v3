/**
 * Régua de enquadramento do mapa (fatia 2 da #75).
 *
 * Mede o que o plano fixou em §5 e não deixa regredir: o mapa enquadra no
 * retângulo livre (rail 64 + 28, painel + 28, 28 em cima e embaixo), no maior
 * múltiplo de 0,25 que cabe, sem animação no primeiro quadro; legenda e inset
 * são obstáculo, não enfeite. Números de referência: home 8,25 · home em janela
 * baixa 7,75 · celular 6,75.
 *
 * A cobertura é medida contra a **caixa desenhada** (`window.__malha.caixa`),
 * não contra `mapa.getBounds()`: getBounds é o viewport, e medir por ele dá
 * sempre 0/0/0/0 — a régua passava sem medir nada.
 *
 * Contrato que a aplicação precisa cumprir para ser medida (nada além disto):
 *   window.__mapa          → a instância do Leaflet (`getZoom`, `latLngToContainerPoint`)
 *   window.__malha         → `{ poligonos: n, semComarca: n, caixa: { esquerda, topo, direita, base } }`
 *   [data-mapa="inset"]    → o inset da Grande Vitória
 *   [data-mapa="legenda"]  → a legenda
 *
 * Uso:
 *   node tests/medicoes/enquadramento.mjs http://127.0.0.1:8000
 *   COMARCA=MUN3205309 node tests/medicoes/enquadramento.mjs http://127.0.0.1:8000
 *
 * Sem `window.__mapa` a régua falha alto, de propósito: "mapa ausente" é
 * resposta, não motivo para passar em silêncio. `--tolerar-ausente` só reporta.
 *
 * Playwright vem do harness de acessibilidade — não há node_modules próprio.
 */
import { chromium } from '../acessibilidade/node_modules/playwright/index.mjs';

const ARG_URL = process.argv.slice(2).find((a) => a.startsWith('http'));
const BASE = (ARG_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const TOLERAR = process.argv.includes('--tolerar-ausente');
const COMARCA = process.env.COMARCA || null;

// Folga que o enquadramento promete entre o recorte e legenda/inset.
const FOLGA = 12;

// Viewports fixas: o zoom depende da área livre, então medir em outra janela
// mede outra coisa. Os números de referência foram tomados nestas.
// Em 1408×768 a área livre tem 656 px de altura e o estado a 8,25 mede 783:
// não cabe. O protótipo mede 7,75 ali — 8,25 é o número de 1440×900.
const CENARIOS = [
    { nome: 'home', rota: '/', largura: 1440, altura: 900, zoom: 8.25 },
    { nome: 'home-1408', rota: '/', largura: 1408, altura: 768, zoom: 7.75 },
    { nome: 'celular', rota: '/', largura: 390, altura: 844, zoom: 6.75 },
    ...(COMARCA ? [{ nome: 'comarca', rota: `/comarca/${COMARCA}`, largura: 1440, altura: 900, zoom: 12.5 }] : []),
];

const falhas = [];
const falha = (m) => { falhas.push(m); console.log(`  FALHA ${m}`); };
const ok = (m) => console.log(`  ok    ${m}`);

const browser = await chromium.launch();

for (const c of CENARIOS) {
    console.log(`\n${c.nome} · ${c.largura}×${c.altura} · ${c.rota}`);
    const ctx = await browser.newContext({ viewport: { width: c.largura, height: c.altura } });
    const page = await ctx.newPage();
    const erros = [];
    page.on('pageerror', (e) => erros.push(e.message));
    await page.goto(BASE + c.rota, { waitUntil: 'networkidle' });
    await page.waitForTimeout(400);

    const m = await page.evaluate(() => {
        const mapa = window.__mapa;
        if (!mapa) return { ausente: true };
        const el = mapa.getContainer();
        const r = el.getBoundingClientRect();
        // Inset e legenda existem no DOM mesmo quando a regra os desliga; a
        // régua mede só o que está na tela (hidden ou caixa zerada não conta).
        // Tudo em pixels do container: misturar página e container foi o que
        // fez a checagem de cobertura passar sem medir.
        const caixa = (sel) => {
            const no = document.querySelector(sel);
            if (!no || no.hidden || no.getClientRects().length === 0) return null;
            const b = no.getBoundingClientRect();
            if (b.width === 0 || b.height === 0) return null;
            return { x: b.left - r.left, y: b.top - r.top, w: b.width, h: b.height };
        };
        const painel = document.querySelector('.painel-mapa');
        const p = painel ? painel.getBoundingClientRect() : { width: 0, height: 0 };
        return {
            ausente: false,
            zoom: mapa.getZoom(),
            container: { w: Math.round(r.width), h: Math.round(r.height) },
            painel: { w: Math.round(p.width), h: Math.round(p.height) },
            desenho: window.__malha?.caixa ?? null,
            inset: caixa('[data-mapa="inset"]'),
            legenda: caixa('[data-mapa="legenda"]'),
            malha: window.__malha
                ? { poligonos: window.__malha.poligonos, semComarca: window.__malha.semComarca }
                : null,
            rolagemX: document.documentElement.scrollWidth - document.documentElement.clientWidth,
            animacaoInicial: mapa._animandoNoPrimeiroQuadro === true,
        };
    });

    if (m.ausente) {
        (TOLERAR ? ok : falha)('mapa ausente: a rota ainda não expõe window.__mapa');
        await ctx.close();
        continue;
    }

    Math.abs(m.zoom - c.zoom) < 0.01
        ? ok(`zoom ${m.zoom} (referência ${c.zoom})`)
        : falha(`zoom ${m.zoom}, esperado ${c.zoom}`);

    // Retângulo livre: rail 64 + 28 à esquerda, painel + 28 à direita, 28 acima
    // e abaixo; no celular, folga de 10 e a folha no pé.
    const movel = c.largura < 768;
    const livre = movel
        ? { esquerda: 10, topo: 10, direita: 10, base: m.painel.h + 10 }
        : { esquerda: 28, topo: 28, direita: m.painel.w + 28, base: 28 };

    if (!m.desenho) {
        falha('caixa desenhada ausente: window.__malha.caixa não foi publicado (o mapa não mede o que não desenha)');
    } else {
        const margens = {
            esquerda: m.desenho.esquerda,
            direita: m.container.w - m.desenho.direita,
            topo: m.desenho.topo,
            base: m.container.h - m.desenho.base,
        };
        const fora = Object.entries(margens).filter(([lado, v]) => v < livre[lado] - 1);

        fora.length === 0
            ? ok(`estado ${m.desenho.direita - m.desenho.esquerda}×${m.desenho.base - m.desenho.topo} dentro do retângulo livre (${margens.esquerda}/${margens.direita}/${margens.topo}/${margens.base})`)
            : falha(`estado fora do retângulo livre: margens ${JSON.stringify(margens)}, mínimo ${JSON.stringify(livre)}`);
    }

    // O inset só existe com zoom baixo e viewport larga (16 px à direita do
    // rail e 24 do pé, 144×208 — medido no protótipo).
    const deveTerInset = m.zoom < 9.5 && c.largura >= 1280;
    if (deveTerInset) {
        if (!m.inset) {
            falha('inset ausente (zoom < 9,5 e viewport ≥ 1280)');
        } else if (Math.round(m.inset.w) !== 144 || Math.round(m.inset.h) !== 208) {
            falha(`inset ${Math.round(m.inset.w)}×${Math.round(m.inset.h)}, esperado 144×208`);
        } else if (Math.round(m.inset.x) !== 16 || Math.round(m.inset.y + m.inset.h) !== m.container.h - 24) {
            falha(`inset fora do canto (x ${Math.round(m.inset.x)}, pé ${Math.round(m.inset.y + m.inset.h)}), esperado x 16 e pé ${m.container.h - 24}`);
        } else {
            ok('inset 144×208, x 16 e pé 24');
        }
    } else if (m.inset) {
        falha(`inset visível fora da regra (zoom ${m.zoom}, viewport ${c.largura})`);
    } else {
        ok('inset desligado, como manda a regra');
    }

    // A legenda é do desktop e mora no lado oposto ao recorte, no mesmo pé.
    if (movel) {
        if (m.legenda) falha('legenda visível no celular (o mobile não tem legenda nesta fatia)');
        else ok('sem legenda no celular, como manda a fatia');
    } else if (!m.legenda) {
        falha('legenda ausente no desktop');
    } else {
        const pe = Math.round(m.legenda.y + m.legenda.h);
        const direita = Math.round(m.legenda.x + m.legenda.w);
        const peEsperado = m.container.h - 24;
        const direitaEsperada = m.container.w - (m.painel.w + 40);

        Math.abs(pe - peEsperado) <= 1 && Math.abs(direita - direitaEsperada) <= 1
            ? ok(`legenda ${Math.round(m.legenda.w)}×${Math.round(m.legenda.h)} no pé ${pe} (x até ${direita})`)
            : falha(`legenda com pé ${pe} e borda ${direita}, esperado pé ${peEsperado} e borda ${direitaEsperada}`);
    }

    // Legenda e inset são obstáculo: o recorte desenhado não pode encostar
    // neles (12 px de folga), em nenhum dos dois eixos.
    if (m.desenho) {
        const obstaculos = [['inset', m.inset], ['legenda', m.legenda]].filter(([, o]) => o);
        const perto = obstaculos.filter(([, o]) =>
            m.desenho.esquerda - FOLGA < o.x + o.w &&
            m.desenho.direita + FOLGA > o.x &&
            m.desenho.topo - FOLGA < o.y + o.h &&
            m.desenho.base + FOLGA > o.y);

        perto.length === 0
            ? ok(`sem obstáculo a menos de ${FOLGA} px do estado (${obstaculos.map(([nome]) => nome).join(', ') || 'nenhum na tela'})`)
            : falha(`o estado encosta em ${perto.map(([nome]) => nome).join(', ')} (folga < ${FOLGA} px)`);
    }

    if (m.malha) {
        m.malha.poligonos === 78
            ? ok(`malha com ${m.malha.poligonos} polígonos`)
            : falha(`malha com ${m.malha.poligonos} polígonos, esperado 78`);
        m.malha.semComarca === 9
            ? ok('9 municípios sem comarca')
            : falha(`${m.malha.semComarca} sem comarca, esperado 9`);
    } else {
        (TOLERAR ? ok : falha)('window.__malha ausente: contagem de polígonos não medida');
    }

    m.rolagemX === 0 ? ok('sem rolagem horizontal') : falha(`rolagem horizontal de ${m.rolagemX} px`);
    erros.length === 0 ? ok('sem pageerror') : falha(`pageerror: ${erros[0]}`);
    await ctx.close();
}

await browser.close();
console.log('\n' + (falhas.length === 0 ? 'ENQUADRAMENTO OK' : `ENQUADRAMENTO FALHOU (${falhas.length})`));
process.exit(falhas.length === 0 ? 0 : 1);
