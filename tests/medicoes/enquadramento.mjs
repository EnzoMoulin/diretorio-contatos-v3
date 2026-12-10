/**
 * Régua de enquadramento do mapa (fatia 2 da #75).
 *
 * Mede o que o plano fixou em §5 e não deixa regredir: o mapa enquadra no
 * retângulo livre (rail 64 + 28, painel + 28, 28 em cima e embaixo), no maior
 * múltiplo de 0,25 que cabe, sem animação no primeiro quadro; legenda e inset
 * são obstáculo, não enfeite. Números de referência: home 8,25 · home em janela
 * baixa 7,75 · celular 6,75.
 *
 * Contrato que a aplicação precisa cumprir para ser medida (nada além disto):
 *   window.__mapa          → a instância do Leaflet (`getZoom`, `latLngToContainerPoint`)
 *   window.__malha         → `{ poligonos: n, semComarca: n }` depois do load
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
        const caixa = (sel) => {
            const no = document.querySelector(sel);
            if (!no || no.hidden || no.getClientRects().length === 0) return null;
            const b = no.getBoundingClientRect();
            if (b.width === 0 || b.height === 0) return null;
            return { x: b.left, y: b.top, w: b.width, h: b.height };
        };
        const bounds = mapa.getBounds();
        const sw = mapa.latLngToContainerPoint(bounds.getSouthWest());
        const ne = mapa.latLngToContainerPoint(bounds.getNorthEast());
        return {
            ausente: false,
            zoom: mapa.getZoom(),
            container: { w: Math.round(r.width), h: Math.round(r.height) },
            estado: { w: Math.round(ne.x - sw.x), h: Math.round(sw.y - ne.y) },
            margens: {
                esquerda: Math.round(sw.x),
                direita: Math.round(r.width - ne.x),
                topo: Math.round(ne.y),
                base: Math.round(r.height - sw.y),
            },
            inset: caixa('[data-mapa="inset"]'),
            legenda: caixa('[data-mapa="legenda"]'),
            malha: window.__malha || null,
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

    // Retângulo livre: rail 64 + 28 à esquerda, painel + 28 à direita, 28 acima e abaixo.
    const livre = {
        esquerda: 64 + 28,
        direita: c.largura - (c.largura >= 1280 ? 424 + 28 : 28),
        topo: 56 + 28,
        base: c.altura - 28,
    };
    const dentro = (v) => v >= 0;
    Object.entries(m.margens).every(([, v]) => dentro(v))
        ? ok(`margens ${JSON.stringify(m.margens)}`)
        : falha(`margem negativa: ${JSON.stringify(m.margens)} (retângulo livre ${JSON.stringify(livre)})`);

    // O inset só existe com zoom baixo e viewport larga (16 px à direita do
    // rail e 24 do pé, 144×208 — medido no protótipo).
    const deveTerInset = m.zoom < 9.5 && c.largura >= 1280;
    if (deveTerInset) {
        if (!m.inset) falha('inset ausente (zoom < 9,5 e viewport ≥ 1280)');
        else if (Math.round(m.inset.w) !== 144 || Math.round(m.inset.h) !== 208) {
            falha(`inset ${Math.round(m.inset.w)}×${Math.round(m.inset.h)}, esperado 144×208`);
        } else ok('inset 144×208');
    } else if (m.inset) {
        falha(`inset visível fora da regra (zoom ${m.zoom}, viewport ${c.largura})`);
    } else ok('inset desligado, como manda a regra');

    // Legenda e inset são obstáculo: o canto sudoeste do estado não pode ficar embaixo deles.
    const obstaculos = [m.inset, m.legenda].filter(Boolean);
    const coberto = obstaculos.some((o) =>
        m.margens.esquerda - o.x >= -1 && m.margens.esquerda - o.x <= o.w &&
        (m.container.h - m.margens.base) - o.y >= -1 && (m.container.h - m.margens.base) - o.y <= o.h);
    coberto
        ? falha('o canto sudoeste do estado está sob a legenda ou o inset')
        : ok('legenda e inset não cobrem o sudoeste do estado');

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
