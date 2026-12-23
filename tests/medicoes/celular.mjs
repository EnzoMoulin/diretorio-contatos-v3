/**
 * Celular (390×844): legenda pelo botão ⓘ e o primeiro toque no pino.
 *
 * Mede o que as regras da fatia 4 não provavam:
 *   1. o botão de legenda (44 px, abaixo do zoom) abre o cartão, o cartão cabe
 *      na área livre acima da folha e o Escape fecha devolvendo o foco;
 *   2. pino a 20 px do pé do mapa, com a folha em `meia`: o primeiro toque abre
 *      a dica e o mapa desliza o suficiente para ela caber acima da folha;
 *   3. folha `cheia`: o primeiro toque no pino recolhe a folha para `meia` e a
 *      dica aparece na área livre (antes o toque selecionava sem mostrar dica).
 *
 * Uso: node tests/medicoes/celular.mjs [http://127.0.0.1:8000]
 */
import { chromium } from '../acessibilidade/node_modules/playwright/index.mjs';

const BASE = process.argv[2] || 'http://127.0.0.1:8000';
const COMARCA = 'MUN0001';

const falhas = [];
const falha = (m) => { falhas.push(m); console.log(`  FALHA ${m}`); };
const ok = (m) => console.log(`  ok    ${m}`);

const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
const page = await ctx.newPage();
const erros = [];
page.on('pageerror', (e) => erros.push(e.message));

const abrir = async (rota) => {
    await page.goto(BASE + rota, { waitUntil: 'networkidle' });
    await page.waitForFunction(() => !!window.__mapa);
    await page.waitForTimeout(400);
};

const areaLivre = () => page.evaluate(() => {
    const c = window.__mapa.getContainer().getBoundingClientRect();
    const p = document.querySelector('.painel-mapa')?.getBoundingClientRect();
    return { topo: c.top, base: c.bottom, esquerda: c.left, direita: c.right, folha: p ? p.top : c.bottom };
});

// ── 1. Legenda pelo botão ────────────────────────────────────────────────────
console.log('\nlegenda · botão ⓘ');
await abrir('/');
const botao = await page.evaluate(() => {
    const b = document.querySelector('[data-mapa="legenda-botao"]');
    const l = document.querySelector('[data-mapa="legenda"]');
    if (!b || !l) return null;
    const r = b.getBoundingClientRect();
    const z = document.querySelector('[data-mapa="zoom"]').getBoundingClientRect();
    return {
        x: r.x, y: r.y, w: r.width, h: r.height, direita: r.right,
        zoomDireita: z.right, zoomBase: z.bottom,
        hidden: b.hidden, expanded: b.getAttribute('aria-expanded'),
        controla: b.getAttribute('aria-controls'), legendaId: l.id,
        visivelAntes: l.getClientRects().length > 0,
    };
});

if (!botao) {
    falha('botão ou legenda ausente no DOM');
} else {
    if (botao.hidden) falha('botão ainda hidden depois do JS (ligarLegendaMovel não rodou)');
    if (Math.round(botao.w) !== 44 || Math.round(botao.h) !== 44) falha(`alvo do botão ${botao.w}×${botao.h}, esperado 44×44`);
    if (Math.abs(botao.direita - botao.zoomDireita) > 1) falha(`botão desalinhado do zoom (${botao.direita} vs ${botao.zoomDireita})`);
    if (botao.y < botao.zoomBase) falha('botão em cima do zoom');
    if (botao.controla !== botao.legendaId) falha(`aria-controls "${botao.controla}" não aponta para #${botao.legendaId}`);
    if (botao.expanded !== 'false') falha(`aria-expanded inicial "${botao.expanded}"`);
    if (botao.visivelAntes) falha('legenda visível antes do toque');
    ok(`botão 44×44 alinhado ao zoom (right ${Math.round(botao.direita)}), legenda fechada`);
}

await page.click('[data-mapa="legenda-botao"]');
await page.waitForTimeout(250);
const aberta = await page.evaluate(() => {
    const l = document.querySelector('[data-mapa="legenda"]');
    const b = document.querySelector('[data-mapa="legenda-botao"]');
    const r = l.getBoundingClientRect();
    return {
        x: r.x, y: r.y, w: r.width, h: r.height, base: r.bottom,
        itens: l.querySelectorAll('.legenda-item').length,
        expanded: b.getAttribute('aria-expanded'), classe: l.classList.contains('legenda-aberta'),
        rotulo: b.getAttribute('aria-label'),
    };
});
{
    const a = await areaLivre();
    if (!aberta.classe || aberta.expanded !== 'true') falha('toque no botão não abriu (classe/aria)');
    if (aberta.itens === 0) falha('legenda aberta sem itens');
    if (aberta.base > a.folha - 8) falha(`legenda passa do topo da folha (${aberta.base} > ${a.folha})`);
    if (aberta.x < 8 || aberta.x + aberta.w > 390 - 8) falha(`legenda fora da largura (${aberta.x}..${aberta.x + aberta.w})`);
    if (!/ocultar/i.test(aberta.rotulo)) falha(`aria-label não anuncia o fechar ("${aberta.rotulo}")`);
    ok(`legenda aberta ${Math.round(aberta.w)}×${Math.round(aberta.h)} (${aberta.itens} itens), base ${Math.round(aberta.base)} < folha ${Math.round(a.folha)}`);
}

await page.keyboard.press('Escape');
await page.waitForTimeout(150);
const fechada = await page.evaluate(() => ({
    visivel: document.querySelector('[data-mapa="legenda"]').getClientRects().length > 0,
    expanded: document.querySelector('[data-mapa="legenda-botao"]').getAttribute('aria-expanded'),
    foco: document.activeElement === document.querySelector('[data-mapa="legenda-botao"]'),
}));
if (fechada.visivel || fechada.expanded !== 'false') falha('Escape não fechou a legenda');
else if (!fechada.foco) falha('Escape não devolveu o foco ao botão');
else ok('Escape fecha e devolve o foco ao botão');

// ── Ajuda para posicionar um pino e tocar nele ───────────────────────────────
const posicionarPino = (alvoY, indice = 0, alvoX = null) => page.evaluate(({ alvoY, indice, alvoX }) => {
    const mapa = window.__mapa;
    const pinos = [...document.querySelectorAll('.pino-alvo')].filter((el) => {
        const r = el.getBoundingClientRect();
        return r.width > 0 && r.height > 0;
    });
    if (!pinos.length) return null;
    const el = pinos[indice % pinos.length];
    const r = el.getBoundingClientRect();
    const atualY = r.top + r.height / 2;
    const atualX = r.left + r.width / 2;
    const caixa = mapa.getContainer().getBoundingClientRect();
    // Sem `alvoX`, mantém o pino longe das bordas horizontais para o toque não
    // cair no vazio; com `alvoX`, prende o pino à borda pedida de propósito.
    const dx = alvoX !== null
        ? atualX - alvoX
        : atualX < caixa.left + 60 ? -(caixa.left + 60 - atualX) : atualX > caixa.right - 60 ? atualX - (caixa.right - 60) : 0;
    mapa.panBy([dx, atualY - alvoY], { animate: false });
    const d = el.getBoundingClientRect();
    return { x: d.left + d.width / 2, y: d.top + d.height / 2, chave: el.dataset.chave };
}, { alvoY, indice, alvoX });

const medirDica = () => page.evaluate(() => {
    const d = document.querySelector('.leaflet-tooltip');
    if (!d || d.getClientRects().length === 0) return null;
    const r = d.getBoundingClientRect();
    const c = window.__mapa.getContainer().getBoundingClientRect();
    const p = document.querySelector('.painel-mapa')?.getBoundingClientRect();
    return {
        topo: r.top, base: r.bottom, esquerda: r.left, direita: r.right,
        caixaTopo: c.top, caixaEsquerda: c.left, caixaDireita: c.right,
        folha: p ? p.top : c.bottom,
        texto: d.textContent.trim().slice(0, 60),
    };
});

// ── 2. Toque no pino com a folha em `meia` ──────────────────────────────────
console.log('\ntoque no pino · folha meia · pino colado no pé');
await abrir(`/comarca/${COMARCA}`);
await page.waitForTimeout(500);
let area = await areaLivre();
const pinoMeia = await posicionarPino(area.folha - 20, 0);
if (!pinoMeia) {
    falha('nenhum pino visível na comarca em 390×844');
} else {
    // Toque de verdade, não mouse: o mouse fica "pairando" no ponto e, depois
    // do deslize, outro pino passa debaixo do cursor e abre a dica dele.
    await page.touchscreen.tap(pinoMeia.x, pinoMeia.y);
    await page.waitForTimeout(650);
    const dica = await medirDica();
    const ativo = await page.evaluate(() => document.querySelectorAll('.pino-ativo').length);
    if (!dica) {
        falha('primeiro toque no pino não abriu a dica');
    } else {
        if (dica.base > dica.folha - 8) falha(`dica passa do topo da folha (${Math.round(dica.base)} > ${Math.round(dica.folha)})`);
        if (dica.topo < dica.caixaTopo + 8) falha(`dica acima do mapa (${Math.round(dica.topo)} < ${Math.round(dica.caixaTopo)})`);
        if (dica.esquerda < 8 || dica.direita > dica.caixaDireita - 8) falha(`dica encostada na borda (${Math.round(dica.esquerda)}..${Math.round(dica.direita)})`);
        if (!ativo) falha('pino sem classe pino-ativo no primeiro toque');
        else ok(`dica "${dica.texto}…" cou acima da folha (base ${Math.round(dica.base)} ≤ ${Math.round(dica.folha - 8)})`);
    }
}

// ── 3. Pino colado no topo (a dica subiria para debaixo da topbar) ───────────
console.log('\ntoque no pino · folha meia · pino colado no topo');
await abrir(`/comarca/${COMARCA}`);
await page.waitForTimeout(500);
area = await areaLivre();
const pinoTopo = await posicionarPino(area.topo + 15, 0);
if (!pinoTopo) {
    falha('nenhum pino para o cenário de topo');
} else {
    await page.touchscreen.tap(pinoTopo.x, pinoTopo.y);
    await page.waitForTimeout(650);
    const dicaTopo = await medirDica();
    if (!dicaTopo) {
        falha('dica não abriu com pino no topo');
    } else if (dicaTopo.topo < dicaTopo.caixaTopo + 8) {
        falha(`dica cortada no topo (${Math.round(dicaTopo.topo)} < ${Math.round(dicaTopo.caixaTopo)})`);
    } else if (dicaTopo.base > dicaTopo.folha - 8) {
        falha(`dica passa da folha depois de descer (${Math.round(dicaTopo.base)} > ${Math.round(dicaTopo.folha)})`);
    } else {
        ok(`mapa desceu e a dica ficou inteira (topo ${Math.round(dicaTopo.topo)} ≥ ${Math.round(dicaTopo.caixaTopo + 8)})`);
    }
}

// ── 4. Pino colado na borda direita (a dica sairia da tela) ──────────────────
console.log('\ntoque no pino · folha meia · pino colado na borda direita');
await abrir(`/comarca/${COMARCA}`);
await page.waitForTimeout(500);
area = await areaLivre();
// y livre entre o zoom/botão (até ~210) e o chip "Grande Vitória" (~293).
const pinoDireita = await posicionarPino(area.topo + 170, 0, area.direita - 14);
if (!pinoDireita) {
    falha('nenhum pino para o cenário de borda direita');
} else {
    await page.touchscreen.tap(pinoDireita.x, pinoDireita.y);
    await page.waitForTimeout(650);
    const dicaDireita = await medirDica();
    if (!dicaDireita) {
        falha('dica não abriu com pino na borda direita');
    } else if (dicaDireita.direita > dicaDireita.caixaDireita - 8) {
        falha(`dica cortada à direita (${Math.round(dicaDireita.direita)} > ${Math.round(dicaDireita.caixaDireita)})`);
    } else if (dicaDireita.base > dicaDireita.folha - 8 || dicaDireita.topo < dicaDireita.caixaTopo + 8) {
        falha('dica fora da área livre depois de deslizar');
    } else {
        ok(`mapa deslizou para a esquerda; dica termina em ${Math.round(dicaDireita.direita)} ≤ ${Math.round(dicaDireita.caixaDireita - 8)}`);
    }
}

// ── 5. Toque no pino com a folha em `cheia` ─────────────────────────────────
console.log('\ntoque no pino · folha cheia');
await abrir(`/comarca/${COMARCA}`);
await page.waitForTimeout(500);
await page.evaluate(() => document.dispatchEvent(new CustomEvent('folha:definir', { detail: 'cheia' })));
await page.waitForTimeout(350);
area = await areaLivre();
const pinoCheia = await posicionarPino(area.topo + 34, 1);
if (!pinoCheia) {
    falha('nenhum pino para o cenário de folha cheia');
} else {
    await page.touchscreen.tap(pinoCheia.x, pinoCheia.y);
    await page.waitForTimeout(650);
    const estado = await page.evaluate(() => ({
        folha: document.documentElement.dataset.folha,
        attrs: document.querySelector('.puxador')?.getAttribute('aria-expanded'),
        ativo: document.querySelectorAll('.pino-ativo').length,
    }));
    const dica = await medirDica();
    if (estado.folha !== 'meia') falha(`toque com folha cheia não recolheu para meia (folha "${estado.folha}")`);
    else if (!dica) falha('dica não abriu depois de recolher');
    else if (!estado.ativo) falha('pino sem classe pino-ativo com folha cheia');
    else if (dica.base > dica.folha - 8) falha(`dica atrás da folha depois de recolher (${Math.round(dica.base)} > ${Math.round(dica.folha)})`);
    else ok(`folha cheia → meia; dica "${dica.texto}…" visível (base ${Math.round(dica.base)} ≤ ${Math.round(dica.folha - 8)})`);
}

if (erros.length) falha(`erros de página: ${erros.join(' | ')}`);
else ok('sem erros de página');

await browser.close();
console.log(`\n${falhas.length ? `${falhas.length} FALHA(S)` : 'TUDO OK'}`);
process.exitCode = falhas.length ? 1 : 0;
