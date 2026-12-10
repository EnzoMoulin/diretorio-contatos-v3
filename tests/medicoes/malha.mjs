#!/usr/bin/env node
/**
 * Régua da malha municipal (fatia 2, passo 1 da #75).
 *
 * O passo 1 é dado, não desenho: a malha do IBGE (UF 32) versionada em
 * `apps/web/resources/malha/` e o contrato `window.__malha`, que a régua de
 * enquadramento vai cobrar quando o mapa existir. Aqui a medição é a única que
 * fecha o passo hoje: a capa abre, o GeoJSON é buscado com 200 e a contagem
 * casa com o banco — 78 polígonos e 9 sem comarca no seed real.
 *
 * Uso:
 *   node tests/medicoes/malha.mjs http://127.0.0.1:8000
 *
 * O número 9 é do seed de demonstração (69 comarcas com código IBGE); numa
 * base sintética, sem códigos, a régua falha porque a base é outra — use
 * `--esperado=<n>` só quando estiver medindo outra base de propósito.
 */
import { chromium } from '../acessibilidade/node_modules/playwright/index.mjs';

const ARG_URL = process.argv.slice(2).find((a) => a.startsWith('http'));
const BASE = (ARG_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const ESPERADO = Number(
    (process.argv.slice(2).find((a) => a.startsWith('--esperado=')) || '--esperado=9').split('=')[1],
);

const falhas = [];
const falha = (m) => { falhas.push(m); console.log(`  FALHA ${m}`); };
const ok = (m) => console.log(`  ok    ${m}`);

const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await ctx.newPage();

const erros = [];
page.on('pageerror', (e) => erros.push(`pageerror: ${e.message}`));

const respostas = [];
page.on('response', (r) => {
    if (r.url().includes('.geojson')) respostas.push({ url: r.url(), status: r.status() });
});

console.log(`malha · ${BASE}/`);
await page.goto(BASE + '/', { waitUntil: 'networkidle' });
await page
    .waitForFunction(() => window.__malha !== undefined, undefined, { timeout: 15000 })
    .catch(() => {});

const m = await page.evaluate(() => window.__malha ?? null);

if (!m) {
    falha('window.__malha ausente: a malha não foi carregada');
} else {
    m.poligonos === 78
        ? ok(`malha com ${m.poligonos} polígonos`)
        : falha(`malha com ${m.poligonos} polígonos, esperado 78`);
    m.semComarca === ESPERADO
        ? ok(`${m.semComarca} municípios sem comarca (esperado ${ESPERADO})`)
        : falha(`${m.semComarca} sem comarca, esperado ${ESPERADO}`);
}

const pedido = respostas[0];

if (!pedido) {
    falha('o GeoJSON da malha não foi pedido pela página');
} else if (pedido.status !== 200) {
    falha(`GeoJSON respondeu ${pedido.status} em ${pedido.url}`);
} else {
    ok('GeoJSON servido com 200');
}

erros.length === 0 ? ok('sem pageerror') : falha(erros[0]);

await browser.close();
console.log('\n' + (falhas.length === 0 ? 'MALHA OK' : `MALHA FALHOU (${falhas.length})`));
process.exit(falhas.length === 0 ? 0 : 1);
