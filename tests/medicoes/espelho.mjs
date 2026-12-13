/**
 * Régua do espelho painel ↔ mapa (#104).
 *
 * A linha da comarca na capa carrega `data-ibge` — o mesmo código da malha.
 * Passar o mouse (ou focar pelo teclado) nela acende o polígono do município no
 * mapa **e** a parte dele no recorte; o caminho de volta vale também: o
 * polígono aceso marca a linha com `.espelho`. A régua cobra os dois sentidos,
 * a dica do município em todo polígono (antes só o hachurado tinha) e a dica
 * compacta do recorte.
 *
 * Uso:
 *   node tests/medicoes/espelho.mjs http://127.0.0.1:8000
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

console.log('\nespelho painel ↔ mapa · 1440×900 · /');
await page.goto(BASE + '/', { waitUntil: 'networkidle' });
await esperarMapa();

const malha = await page.evaluate(() => ({
    detalhe: window.__malha.poligonos,
    linhas: document.querySelectorAll('.linha-comarca[data-ibge]').length,
    semIbge: [...document.querySelectorAll('.linha-comarca')].filter((l) => !l.dataset.ibge).length,
    sedeSemIbge: document.querySelector('.linha-comarca[data-comarca="MUN0000"]')?.dataset.ibge === undefined,
}));

if (malha.linhas < 1) {
    falha('nenhuma linha da capa tem data-ibge — o espelho não tem por onde começar');
} else {
    ok(`${malha.linhas} linhas de comarca com data-ibge`);
}

if (!malha.sedeSemIbge) {
    falha('a linha da Sede ganhou data-ibge — ela não tem polígono para acender');
} else {
    ok(`linha da Sede sem data-ibge (${malha.semIbge} linhas sem polígono)`);
}

// Cada linha tem de encontrar o polígono no mapa: o código é o mesmo contrato.
const pares = await page.evaluate(() =>
    [...document.querySelectorAll('.linha-comarca[data-ibge]')].map((linha) => ({
        ibge: linha.dataset.ibge,
        nome: linha.querySelector('.linha-nome')?.textContent.trim() ?? '',
        poligono: window.__malha.poligono(linha.dataset.ibge) !== null,
    })),
);

const semPar = pares.filter((p) => !p.poligono);

if (semPar.length) {
    falha(`${semPar.length} linha(s) com IBGE sem polígono na malha: ${semPar.map((p) => p.ibge).join(', ')}`);
} else {
    ok(`${pares.length} linhas com o polígono correspondente na malha`);
}

/**
 * Mede o polígono de um código: traço e preenchimento que o estilo ativo usa.
 * O Leaflet escreve o estilo no atributo do `<path>`.
 */
const estiloDoPoligono = (ibge) =>
    page.evaluate((codigo) => {
        const el = window.__malha.poligono(codigo);

        return el
            ? {
                traco: el.getAttribute('stroke-width'),
                cor: el.getAttribute('stroke'),
            }
            : null;
    }, ibge);

// 1. Painel → mapa: o hover da linha acende o polígono e a própria linha.
const alvo = pares.find((p) => p.ibge === '3205309') ?? pares[0];
const linha = page.locator(`.linha-comarca[data-ibge="${alvo.ibge}"]`).first();

await linha.hover();
await page.waitForTimeout(150);

const peloPainel = await page.evaluate((codigo) => {
    const el = window.__malha.poligono(codigo);
    const linha = document.querySelector(`.linha-comarca[data-ibge="${codigo}"]`);

    return {
        traco: el?.getAttribute('stroke-width') ?? null,
        marca: linha?.classList.contains('espelho') ?? false,
    };
}, alvo.ibge);

if (peloPainel.traco !== '1.6') {
    falha(`hover na linha "${alvo.nome}": o polígono ficou com traço ${peloPainel.traco}, não 1.6`);
} else {
    ok(`hover na linha "${alvo.nome}" acendeu o polígono (traço 1.6)`);
}

if (!peloPainel.marca) {
    falha('a linha não recebeu .espelho no hover — o par não se lê como um objeto');
} else {
    ok('linha marcada com .espelho');
}

// 2. Foco por teclado: o caminho de quem não usa mouse passa pela lista.
await page.evaluate((codigo) => {
    document.querySelector(`.linha-comarca[data-ibge="${codigo}"]`)?.focus();
}, alvo.ibge);
await page.waitForTimeout(120);

const peloFoco = await page.evaluate((codigo) => ({
    traco: window.__malha.poligono(codigo)?.getAttribute('stroke-width') ?? null,
    focado: document.activeElement?.dataset?.ibge === codigo,
}), alvo.ibge);

if (!peloFoco.focado || peloFoco.traco !== '1.6') {
    falha(`foco na linha não acendeu o polígono (traço ${peloFoco.traco})`);
} else {
    ok('foco por teclado acende o mesmo polígono');
}

await page.evaluate((codigo) => {
    document.querySelector(`.linha-comarca[data-ibge="${codigo}"]`)?.blur();
}, alvo.ibge);
await page.waitForTimeout(120);

const apagado = await page.evaluate((codigo) => ({
    traco: window.__malha.poligono(codigo)?.getAttribute('stroke-width') ?? null,
    marca: document.querySelector(`.linha-comarca[data-ibge="${codigo}"]`)?.classList.contains('espelho') ?? false,
}), alvo.ibge);

if (apagado.traco === '1.6' || apagado.marca) {
    falha(`o realce não saiu ao perder o foco (traço ${apagado.traco})`);
} else {
    ok('realce sai com o foco');
}

// 3. Mapa → painel: o polígono aceso marca a linha. Evento sintético porque o
//    centro do polígono pode estar debaixo do disco, e o disco tem dica própria.
const peloMapa = await page.evaluate((codigo) => {
    const el = window.__malha.poligono(codigo);

    if (!el) {
        return null;
    }

    const r = el.getBoundingClientRect();
    const x = Math.round(r.x + r.width * 0.25);
    const y = Math.round(r.y + r.height * 0.25);

    el.dispatchEvent(new MouseEvent('mouseover', { bubbles: true, clientX: x, clientY: y }));

    return new Promise((resolve) =>
        setTimeout(() => {
            const linha = document.querySelector(`.linha-comarca[data-ibge="${codigo}"]`);
            const dica = document.querySelector('#mapa .leaflet-tooltip.dica-disco');

            resolve({
                marca: linha?.classList.contains('espelho') ?? false,
                dica: dica ? dica.textContent.replace(/\s+/g, ' ').trim() : '',
            });
        }, 300),
    );
}, alvo.ibge);

if (!peloMapa?.marca) {
    falha('o polígono aceso não marcou a linha do painel');
} else {
    ok('polígono aceso marcou a linha do painel');
}

const nomeDoMunicipio = await page.evaluate((codigo) => {
    const dados = JSON.parse(document.getElementById('malha-dados').textContent);

    return dados.municipios?.[codigo] ?? '';
}, alvo.ibge);

if (!peloMapa?.dica) {
    falha('a dica do município não abriu no polígono');
} else if (nomeDoMunicipio && !peloMapa.dica.includes(nomeDoMunicipio)) {
    falha(`a dica abriu "${peloMapa.dica}", esperado "${nomeDoMunicipio}"`);
} else {
    ok(`dica do município: "${peloMapa.dica}"`);
}

// 4. Recorte: a parte do município no inset acende o grande e a linha, e tem
//    dica própria e compacta.
const noRecorte = await page.evaluate((codigo) => {
    const el = window.__malha.recorte(codigo);

    if (!el) {
        return null;
    }

    const r = el.getBoundingClientRect();
    const x = Math.round(r.x + r.width / 2);
    const y = Math.round(r.y + r.height / 2);

    el.dispatchEvent(new MouseEvent('mouseover', { bubbles: true, clientX: x, clientY: y }));

    return new Promise((resolve) =>
        setTimeout(() => {
            const dica = document.querySelector('#inset .leaflet-tooltip');
            const classe = dica ? dica.className : '';

            resolve({
                traco: window.__malha.poligono(codigo)?.getAttribute('stroke-width') ?? null,
                linha: document.querySelector(`.linha-comarca[data-ibge="${codigo}"]`)?.classList.contains('espelho') ?? false,
                dica: dica ? dica.textContent.replace(/\s+/g, ' ').trim() : '',
                compacta: classe.includes('dica-inset'),
                tamanho: classe ? getComputedStyle(dica).fontSize : null,
            });
        }, 300),
    );
}, alvo.ibge);

if (noRecorte === null) {
    ok('o município escolhido não está no recorte — nada a medir aqui');
} else {
    if (noRecorte.traco !== '1.6' || !noRecorte.linha) {
        falha(`hover no recorte não acendeu o par (traço ${noRecorte.traco}, linha ${noRecorte.linha})`);
    } else {
        ok('hover no recorte acende o polígono grande e a linha');
    }

    if (!noRecorte.dica) {
        falha('o município do recorte não tem dica');
    } else if (!noRecorte.compacta) {
        falha(`a dica do recorte não é a compacta: "${noRecorte.dica}"`);
    } else {
        ok(`dica do recorte: "${noRecorte.dica}" em ${noRecorte.tamanho}`);
    }
}

// 5. O destaque da busca continua intocado: na capa, nada aceso por padrão.
//    Antes, solta o realce que o evento sintético do recorte deixou preso.
await page.evaluate((codigo) => {
    window.__malha.recorte(codigo)?.dispatchEvent(new MouseEvent('mouseout', { bubbles: true }));
    window.__malha.poligono(codigo)?.dispatchEvent(new MouseEvent('mouseout', { bubbles: true }));
}, alvo.ibge);
await page.waitForTimeout(200);

const quieto = await page.evaluate(() => document.querySelectorAll('#mapa path[stroke-width="1.6"]').length);

if (quieto !== 0) {
    falha(`${quieto} polígono(s) aceso(s) sem hover`);
} else {
    ok('nenhum polígono aceso sem hover');
}

if (erros.length) {
    falha(`erro de console: ${erros.join(' | ')}`);
}

await browser.close();

console.log('');
if (falhas.length) {
    console.log(`${falhas.length} falha(s):`);
    falhas.forEach((f) => console.log(`  - ${f}`));
    process.exit(1);
}
console.log('tudo medido, nada regrediu');
