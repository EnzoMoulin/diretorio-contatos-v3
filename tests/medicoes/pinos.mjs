/**
 * Régua dos pinos de fórum e do clique no inset (itens 1 e 2 dos mapas da #97).
 *
 * Mede o que o dono vê e a #97 fixou, sem depender do banco cheio: o número de
 * pinos vem do próprio payload (`window.__malha.pinos`), e a régua cobra a
 * **regra** — nenhum pino no estado inteiro, pino no zoom de comarca (10,25),
 * losango de 13 px num alvo de 44 px, dica com nome e comarca, clique abrindo o
 * fórum, e o clique no município do inset levando à comarca.
 *
 * Uso:
 *   node tests/medicoes/pinos.mjs http://127.0.0.1:8000
 *
 * Playwright vem do harness de acessibilidade.
 */
import { chromium } from '../acessibilidade/node_modules/playwright/index.mjs';

const ARG_URL = process.argv.slice(2).find((a) => a.startsWith('http'));
const BASE = (ARG_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');

const falhas = [];
const falha = (m) => {
    falhas.push(m);
    console.log(`  FALHA ${m}`);
};
const ok = (m) => console.log(`  ok    ${m}`);

const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await ctx.newPage();
const erros = [];
page.on('pageerror', (e) => erros.push(e.message));

const esperarMapa = () =>
    page.waitForFunction(() => window.__mapa && window.__malha && window.__malha.caixa !== null);

console.log('\npinos de fórum · 1440×900 · /');
await page.goto(BASE + '/', { waitUntil: 'networkidle' });
await esperarMapa();

const inicial = await page.evaluate(() => ({
    zoom: window.__mapa.getZoom(),
    pinos: window.__malha.pinos,
    naTela: window.__malha.pinosNaTela,
    dom: document.querySelectorAll('#mapa .pino').length,
}));

if (inicial.zoom >= 10.25) {
    falha(`a capa abriu em ${inicial.zoom}, acima do zoom de pino`);
} else if (inicial.naTela !== 0 || inicial.dom !== 0) {
    falha(`pino visível no estado inteiro (${inicial.dom} no DOM, ${inicial.naTela} na camada)`);
} else {
    ok(`sem pino no estado inteiro (zoom ${inicial.zoom})`);
}

if (inicial.pinos < 1) {
    falha('o payload não trouxe pino nenhum — sem seed de coordenadas a régua não mede o resto');
} else {
    ok(`${inicial.pinos} pinos no payload`);
}

// Zoom de comarca: quatro passos de 0,5 levam 8,25 a 10,25.
for (let i = 0; i < 4; i++) {
    await page.locator('[data-zoom="mais"]').click();
    await page.waitForTimeout(220);
}
await page.waitForTimeout(300);

const noZoom = await page.evaluate(() => {
    const alvos = [...document.querySelectorAll('#mapa .pino:not(.pino-sede) .pino-alvo')];
    const losangos = alvos.map((a) => getComputedStyle(a.querySelector('span')));
    const caixa = alvos[0]?.getBoundingClientRect();

    return {
        zoom: window.__mapa.getZoom(),
        naTela: window.__malha.pinosNaTela,
        dom: alvos.length,
        alvo: caixa ? { w: Math.round(caixa.width), h: Math.round(caixa.height) } : null,
        losango: losangos[0] ? { w: losangos[0].width, h: losangos[0].height } : null,
        aproximados: document.querySelectorAll('#mapa .pino-aprox').length,
    };
});

if (noZoom.zoom < 10.25) {
    falha(`o controle de zoom não chegou a 10,25 (parou em ${noZoom.zoom})`);
} else {
    ok(`zoom ${noZoom.zoom} mostra pino`);
}

if (noZoom.dom === 0 || noZoom.naTela === 0) {
    falha('nenhum pino desenhado no zoom de comarca');
} else {
    ok(`${noZoom.dom} pinos no DOM (${noZoom.naTela} na camada)`);
}

if (!noZoom.alvo || noZoom.alvo.w !== 44 || noZoom.alvo.h !== 44) {
    falha(`alvo do pino mede ${noZoom.alvo ? `${noZoom.alvo.w}×${noZoom.alvo.h}` : 'nada'}, não 44×44`);
} else {
    ok('alvo de toque 44×44');
}

if (!noZoom.losango || noZoom.losango.w !== '13px' || noZoom.losango.h !== '13px') {
    falha(`losango mede ${noZoom.losango ? `${noZoom.losango.w}×${noZoom.losango.h}` : 'nada'}, não 13×13`);
} else {
    ok(`losango de 13 px (${noZoom.aproximados} vazados na tela)`);
}

// Dica: nome do fórum e comarca, sem inventar exatidão quando aproximada.
const dica = await page.evaluate(() => {
    const alvo = document.querySelector('#mapa .pino:not(.pino-sede) .pino-alvo');

    if (!alvo) return null;
    alvo.closest('.pino').dispatchEvent(new MouseEvent('mouseover', { bubbles: true }));
    // O Leaflet abre a dica no mouseover; alguns quadros depois ela existe.
    return new Promise((resolve) =>
        setTimeout(() => {
            const t = document.querySelector('#mapa .leaflet-tooltip.dica-disco');
            resolve(t ? t.textContent.replace(/\s+/g, ' ').trim() : '');
        }, 250),
    );
});

if (!dica) {
    falha('a dica do pino não abriu');
} else if (!/Fórum|Juizado|Vara|Posto|Sede/.test(dica)) {
    falha(`a dica não traz o nome do fórum: "${dica}"`);
} else {
    ok(`dica: "${dica}"`);
}

// Clique no pino: abre o fórum. Dispatch direto no alvo — o centro do alvo pode
// estar debaixo do painel e o clique de coordenada seria interceptado.
await page.evaluate(() => {
    document.querySelector('#mapa .pino:not(.pino-sede) .pino-alvo').dispatchEvent(new MouseEvent('click', { bubbles: true }));
});
await page.waitForURL(/\/local\/[A-Za-z]{3}\d{4}/, { timeout: 5000 }).catch(() => {});

if (/\/local\/[A-Za-z]{3}\d{4}/.test(page.url())) {
    ok(`clique no pino abriu ${page.url().replace(BASE, '')}`);
} else {
    falha(`clique no pino não navegou (parou em ${page.url().replace(BASE, '') || '/'})`);
}

// A página do fórum abre já no zoom de comarca e tem de nascer COM pino — foi
// aqui que a primeira versão falhou: o enquadramento inicial acontecia antes de
// o `zoomend` existir, e a camada só entrava no primeiro zoom manual.
await esperarMapa();
await page.waitForTimeout(400);

const noLocal = await page.evaluate(() => ({
    zoom: window.__mapa.getZoom(),
    naTela: window.__malha.pinosNaTela,
    dom: document.querySelectorAll('#mapa .pino').length,
    ativos: document.querySelectorAll('#mapa .pino-ativo').length,
}));

if (noLocal.zoom < 10.25) {
    falha(`a página do fórum abriu em ${noLocal.zoom}, abaixo do zoom de pino`);
} else if (noLocal.dom === 0 || noLocal.naTela === 0) {
    falha('a página do fórum abriu sem pino (o enquadramento inicial não ligou a camada)');
} else {
    ok(`${noLocal.dom} pinos já no primeiro quadro do fórum (zoom ${noLocal.zoom})`);
}

if (noLocal.ativos === 1) {
    ok('o pino do fórum aberto nasce aceso');
} else {
    falha(`${noLocal.ativos} pinos acesos na página do fórum, esperado 1`);
}

// Clique no município do inset: comarca quando tem, estado vazio quando não.
console.log('\ninset · 1440×900 · /');
await page.goto(BASE + '/', { waitUntil: 'networkidle' });
await esperarMapa();

const inset = await page.evaluate(() => {
    const caixa = document.getElementById('inset');
    const paths = [...document.querySelectorAll('#inset-mapa path.leaflet-interactive')];

    return {
        visivel: caixa ? !caixa.hidden : false,
        paths: paths.length,
        cursor: paths[0] ? getComputedStyle(paths[0]).cursor : null,
    };
});

if (!inset.visivel) {
    falha('o inset não está visível na capa em 1440×900 — a régua não mediu o clique');
} else if (inset.paths < 7) {
    falha(`o inset desenhou ${inset.paths} municípios, não os 7 da Grande Vitória`);
} else {
    ok(`inset com ${inset.paths} municípios`);
}

if (inset.cursor !== 'pointer') {
    falha(`o município do inset não se anuncia clicável (cursor ${inset.cursor})`);
} else {
    ok('cursor pointer no município do inset');
}

await page.evaluate(() => {
    document.querySelector('#inset-mapa path.leaflet-interactive').dispatchEvent(new MouseEvent('click', { bubbles: true }));
});
await page
    .waitForURL(/\/(comarca\/MUN\d{4}|municipio\/\d{7})/, { timeout: 5000 })
    .catch(() => {});

if (/\/(comarca\/MUN\d{4}|municipio\/\d{7})/.test(page.url())) {
    ok(`clique no inset abriu ${page.url().replace(BASE, '')}`);
} else {
    falha(`clique no município do inset não navegou (parou em ${page.url().replace(BASE, '') || '/'})`);
}

await esperarMapa();
await page.waitForTimeout(400);

const naComarca = await page.evaluate(() => ({
    zoom: window.__mapa.getZoom(),
    naTela: window.__malha.pinosNaTela,
    dom: document.querySelectorAll('#mapa .pino').length,
}));

if (naComarca.dom === 0 || naComarca.naTela === 0) {
    falha(`a página aberta pelo inset (zoom ${naComarca.zoom}) não desenhou pino`);
} else {
    ok(`${naComarca.dom} pinos na página aberta pelo inset (zoom ${naComarca.zoom})`);
}

// §5.5: o fórum e o losango são o mesmo objeto visto duas vezes. Nesta página a
// lista de fóruns existe; o par tem de acender junto nos dois sentidos.
const espelho = await page.evaluate(() => {
    const cartao = document.querySelector('.cartao-forum[data-forum]');
    const chave = cartao?.dataset.forum;
    const pino = chave ? document.querySelector(`#mapa .pino-alvo[data-chave="${chave}"]`) : null;

    return { chave: chave || null, cartoes: document.querySelectorAll('.cartao-forum[data-forum]').length, temPino: !!pino };
});

if (!espelho.chave || !espelho.temPino) {
    falha(`o cartão (${espelho.chave}) e o pino não se encontraram: ${espelho.cartoes} cartões`);
} else {
    await page.locator(`.cartao-forum[data-forum="${espelho.chave}"]`).hover();
    await page.waitForTimeout(300);

    const peloCartao = await page.evaluate((chave) => ({
        pino: document.querySelectorAll(`#mapa .pino-alvo[data-chave="${chave}"]`).length
            && document.querySelector(`#mapa .pino-alvo[data-chave="${chave}"]`).closest('.pino').classList.contains('pino-espelho'),
        dica: !!document.querySelector('#mapa .leaflet-tooltip.dica-disco'),
    }), espelho.chave);

    if (peloCartao.pino && peloCartao.dica) {
        ok(`cartão ${espelho.chave} acende o pino e abre a dica`);
    } else {
        falha(`cartão ${espelho.chave} não acendeu o pino (pino ${peloCartao.pino}, dica ${peloCartao.dica})`);
    }

    await page.mouse.move(4, 300);
    await page.waitForTimeout(250);

    const peloPino = await page.evaluate((chave) => {
        const alvo = document.querySelector(`#mapa .pino-alvo[data-chave="${chave}"]`);
        alvo.closest('.pino').dispatchEvent(new MouseEvent('mouseover', { bubbles: true }));

        return new Promise((resolve) =>
            setTimeout(
                () => resolve(document.querySelector(`.cartao-forum[data-forum="${chave}"]`).classList.contains('espelho')),
                200,
            ),
        );
    }, espelho.chave);

    if (peloPino) {
        ok(`pino ${espelho.chave} acende o cartão`);
    } else {
        falha(`pino ${espelho.chave} não acendeu o cartão`);
    }
}

if (erros.length) {
    falha(`erros de página: ${erros.join(' | ')}`);
} else {
    ok('nenhum erro de página');
}

await browser.close();

console.log(falhas.length ? `\n${falhas.length} FALHA(S)` : '\nOK');
process.exit(falhas.length ? 1 : 0);
