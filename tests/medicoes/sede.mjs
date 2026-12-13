/**
 * Régua da Sede no mapa (#104).
 *
 * A Sede é local (`MUN0000`), não comarca: não tem polígono. A #104 deu a ela
 * **pino próprio** — brasão com frontão e colunas, no mesmo alvo de 44 px —
 * porque o losango de 13 px continua querendo dizer "prédio do fórum".
 * E o mapa passa a abrir no **ponto** dela, no zoom de bairro (11,25), quando
 * `locais_geo` tem a coordenada; a busca que cai só na Sede acende esse pino em
 * vez de mostrar a faixa "sem posição no mapa".
 *
 * A régua exige o banco de medição com a coordenada da Sede. Sem ela, falha
 * dizendo o que falta — é o único dado que o seed mascarado não traz. O ponto é
 * o do Palácio da Justiça (Rua Desembargador Homero Mafra, 60 — Enseada do Suá,
 * CEP 29050-906), o endereço oficial do cabeçalho dos atos do tribunal:
 *
 *   insert into locais_geo (local_id, lat, lon, precisao, fonte, obtido_em)
 *   select id, -20.3139988, -40.2922971, 'endereco', 'nominatim', current_date
 *     from locais where chave = 'MUN0000';
 *
 * Uso:
 *   node tests/medicoes/sede.mjs http://127.0.0.1:8000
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

/** A Sede desenhada: marca, alvo, glifo, posição e estado. */
const medirSede = () =>
    page.evaluate(() => {
        const malha = window.__malha;
        const pino = document.querySelector('#mapa .pino-sede');
        const marca = pino?.querySelector('.pino-alvo > span');
        const alvo = pino?.querySelector('.pino-alvo');
        const r = marca?.getBoundingClientRect();
        const a = alvo?.getBoundingClientRect();
        const mapa = document.getElementById('mapa')?.getBoundingClientRect();
        const estilo = marca ? getComputedStyle(marca) : null;

        return {
            ponto: malha.focoPonto,
            zoom: window.__mapa.getZoom(),
            caixa: malha.caixa,
            livre: malha.livre,
            total: malha.pinos,
            sede: pino
                ? {
                    // Tamanho do estilo, não do rect: o estado aceso aplica
                    // `scale(1.12)` e o rect mediria 20 px.
                    marca: estilo ? { w: parseFloat(estilo.width), h: parseFloat(estilo.height) } : null,
                    noMapa: r && mapa
                        ? { x: Math.round(r.x + r.width / 2 - mapa.x), y: Math.round(r.y + r.height / 2 - mapa.y) }
                        : null,
                    alvo: a ? { w: Math.round(a.width), h: Math.round(a.height) } : null,
                    raio: marca ? getComputedStyle(marca).borderRadius : null,
                    transform: marca ? getComputedStyle(marca).transform : null,
                    glifos: pino.querySelectorAll('svg path').length,
                    aceso: pino.classList.contains('pino-ativo'),
                }
                : null,
        };
    });

/** Abre a dica do pino da Sede e devolve o texto. */
const dicaDaSede = () =>
    page.evaluate(() => {
        const pino = document.querySelector('#mapa .pino-sede');

        if (!pino) {
            return '';
        }

        pino.dispatchEvent(new MouseEvent('mouseover', { bubbles: true }));

        return new Promise((resolve) =>
            setTimeout(() => {
                const t = document.querySelector('#mapa .leaflet-tooltip.dica-disco');
                resolve(t ? t.textContent.replace(/\s+/g, ' ').trim() : '');
            }, 300),
        );
    });

// 1. A página da Sede: o mapa abre no ponto, no zoom de bairro, com o brasão.
console.log('\nSede · 1440×900 · /comarca/MUN0000');
await page.goto(BASE + '/comarca/MUN0000', { waitUntil: 'networkidle' });
await esperarMapa();

const naSede = await medirSede();

if (naSede.ponto === null) {
    falha('a Sede não tem coordenada no banco de medição — rode o insert do cabeçalho');
} else {
    ok(`payload com o ponto (${naSede.ponto.lat}, ${naSede.ponto.lon})`);
}

if (naSede.zoom !== 11.25) {
    falha(`a página da Sede abriu em ${naSede.zoom}, não no zoom de bairro (11,25)`);
} else {
    ok('zoom 11,25 no enquadramento da Sede');
}

if (!naSede.sede) {
    falha('a Sede não desenhou pino — sem coordenada ou sem o marcador próprio');
} else {
    if (naSede.sede.marca?.w !== 18 || naSede.sede.marca?.h !== 18) {
        falha(`o brasão mede ${naSede.sede.marca?.w}×${naSede.sede.marca?.h}, não 18×18`);
    } else {
        ok('brasão de 18×18 (o losango do fórum é 13×13)');
    }

    if (naSede.sede.raio !== '5px') {
        falha(`o brasão tem raio ${naSede.sede.raio}, não 5 px — o losango é girado`);
    } else {
        ok('canto arredondado, sem a rotação do losango');
    }

    if (naSede.sede.glifos < 1) {
        falha('o brasão está sem o glifo de colunas');
    } else {
        ok(`glifo de colunas (${naSede.sede.glifos} path com ${(naSede.sede.marca?.w ?? 0)} px de largura)`);
    }

    if (naSede.sede.alvo?.w !== 44 || naSede.sede.alvo?.h !== 44) {
        falha(`o alvo mede ${naSede.sede.alvo?.w}×${naSede.sede.alvo?.h}, não 44×44`);
    } else {
        ok('alvo de toque 44×44');
    }

    const livre = naSede.livre;
    const centro = naSede.sede.noMapa;
    const dentro =
        livre && centro
        && centro.x > livre.esquerda && centro.x < livre.direita
        && centro.y > livre.topo && centro.y < livre.base;

    if (!dentro) {
        falha(`o pino ficou fora do retângulo livre (${centro?.x}, ${centro?.y}; livre ${JSON.stringify(livre)})`);
    } else {
        ok('pino dentro do retângulo livre do mapa');
    }
}

const dica = await dicaDaSede();

if (!/Sede Administrativa/.test(dica)) {
    falha(`a dica do pino não traz o nome: "${dica}"`);
} else if (!/estrutura central/.test(dica)) {
    falha(`a dica não diz o tipo: "${dica}"`);
} else {
    ok(`dica: "${dica}"`);
}

// Clique: o brasão leva à página da Sede.
await page.evaluate(() => {
    document.querySelector('#mapa .pino-sede .pino-alvo')?.dispatchEvent(new MouseEvent('click', { bubbles: true }));
});
await page.waitForURL(/\/local\/MUN0000/, { timeout: 5000 }).catch(() => {});

if (/\/local\/MUN0000/.test(page.url())) {
    ok('clique no brasão abriu /local/MUN0000');
} else {
    falha(`clique no brasão não navegou (parou em ${page.url().replace(BASE, '') || '/'})`);
}

// 2. A página do local da Sede repete o enquadramento.
console.log('\nSede · 1440×900 · /local/MUN0000');
await page.goto(BASE + '/local/MUN0000', { waitUntil: 'networkidle' });
await esperarMapa();
const noLocal = await medirSede();

if (noLocal.ponto === null || noLocal.zoom !== 11.25) {
    falha(`/local/MUN0000 abriu em ${noLocal.zoom} (ponto ${noLocal.ponto ? 'sim' : 'não'})`);
} else {
    ok('página do local também abre no ponto da Sede');
}

// 3. A busca que cai só na Sede: o pino acende, a faixa sai de cena.
//    "help desk" só existe na estrutura central no banco cheio.
console.log('\nSede · 1440×900 · /busca?q=help%20desk');
await page.goto(BASE + '/busca?q=help%20desk', { waitUntil: 'networkidle' });
await esperarMapa();

const naBusca = await page.evaluate(() => ({
    destaques: window.__malha.destaques,
    sede: window.__malha.destaqueSede,
    faixa: document.querySelector('.aviso-sede') !== null,
    zoom: window.__mapa.getZoom(),
    aceso: document.querySelectorAll('#mapa .pino-sede.pino-ativo').length,
    pinosSede: document.querySelectorAll('#mapa .pino-sede').length,
}));

if (naBusca.destaques !== 0 || naBusca.sede !== true) {
    falha(`o termo não caiu só na Sede (${naBusca.destaques} comarcas, sede ${naBusca.sede}) — escolha outro termo no banco`);
} else {
    ok('resultado todo na Sede');
}

if (naBusca.faixa) {
    falha('a faixa "sem posição no mapa" apareceu mesmo com a Sede enquadrada');
} else {
    ok('sem faixa: o ponto respondeu');
}

if (naBusca.zoom !== 11.25) {
    falha(`a busca abriu em ${naBusca.zoom}, não no zoom de bairro`);
} else {
    ok('busca enquadrou o ponto da Sede');
}

if (naBusca.pinosSede !== 1 || naBusca.aceso !== 1) {
    falha(`pinos da Sede: ${naBusca.pinosSede} (${naBusca.aceso} aceso(s))`);
} else {
    ok('pino da Sede aceso pelo resultado');
}

// 4. No estado inteiro o brasão não existe: a Sede é um ponto, não um pino de
//    varredura — o mesmo contrato dos losangos.
console.log('\nSede · 1440×900 · /');
await page.goto(BASE + '/', { waitUntil: 'networkidle' });
await esperarMapa();

const naCapa = await page.evaluate(() => ({
    zoom: window.__mapa.getZoom(),
    sede: document.querySelectorAll('#mapa .pino-sede').length,
    ponto: window.__malha.focoPonto,
}));

if (naCapa.zoom >= 10.25 || naCapa.sede !== 0) {
    falha(`capa em ${naCapa.zoom} com ${naCapa.sede} brasão(ões) no DOM`);
} else {
    ok(`sem brasão no estado inteiro (zoom ${naCapa.zoom})`);
}

if (naCapa.ponto !== null) {
    falha('a capa enquadrou um ponto — só a página da Sede e a busca dela enquadram');
} else {
    ok('capa sem ponto de foco');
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
