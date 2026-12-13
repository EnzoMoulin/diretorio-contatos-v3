/**
 * Régua do destaque da busca e do chip da Grande Vitória (itens 2 e 3 da #97).
 *
 * O item 2 é o mapa respondendo à busca: as comarcas do resultado acendem, o
 * resto do estado recua, o recorte repete a leitura e a legenda ganha a amostra
 * "com resultado". Quando o resultado inteiro cai na Sede — que é local, sem
 * polígono —, a faixa "resultado na Sede" é a única resposta possível.
 *
 * O item 3 é o atalho que sumia: o recorte só existe com zoom < 9,5 e tela
 * larga; o chip devolve o enquadramento da região onde o recorte não está, e o
 * mesmo botão desfaz (rótulo "Todo o estado").
 *
 * Contrato que a aplicação precisa cumprir para ser medida:
 *   window.__malha          → { destaques: n, destaqueSede: bool, poligonos, semComarca }
 *   window.__mapa           → a instância do Leaflet
 *   [data-mapa="chip"]      → o chip (44 px, `hidden` quando não tem função)
 *   [data-mapa="chip-rotulo"] → o texto do chip
 *   [data-mapa="inset"]     → o recorte
 *   .aviso-sede             → a faixa da Sede (só na busca, só quando é o caso)
 *
 * Uso:
 *   node tests/medicoes/destaque.mjs http://127.0.0.1:8000
 */

import { chromium } from '../acessibilidade/node_modules/playwright/index.mjs';

const ARG_URL = process.argv.slice(2).find((a) => a.startsWith('http'));
const BASE = (ARG_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');

/** Os sete da Grande Vitória, na ordem do IBGE — o mesmo array do mapa.js. */
const RMGV = ['3201308', '3202207', '3202405', '3205002', '3205101', '3205200', '3205309'];

const falhas = [];
const falha = (m) => {
    falhas.push(m);
    console.log(`  FALHA ${m}`);
};
const ok = (m) => console.log(`  ok    ${m}`);
const conferir = (condicao, mensagem) => (condicao ? ok(mensagem) : falha(mensagem));

const browser = await chromium.launch();

/** Abre a rota, espera o mapa e devolve a página pronta para medir. */
async function abrir(rota, largura, altura) {
    const ctx = await browser.newContext({ viewport: { width: largura, height: altura } });
    const pagina = await ctx.newPage();
    const erros = [];

    pagina.on('pageerror', (erro) => erros.push(String(erro)));
    pagina.on('console', (msg) => {
        if (msg.type() === 'error') {
            erros.push(msg.text());
        }
    });

    await pagina.goto(`${BASE}${rota}`, { waitUntil: 'load' });
    await pagina.waitForFunction(
        () => window.__malha && window.__mapa && window.__malha.destaques !== undefined,
        null,
        { timeout: 15000 },
    );
    // O enquadramento do webfont refaz o recorte: medir antes dele mede outro mapa.
    await pagina.evaluate(() => document.fonts.ready);
    await pagina.waitForTimeout(400);

    return { ctx, pagina, erros };
}

/** O payload do render, como o servidor mandou. */
const dados = (pagina) =>
    pagina.evaluate(() => JSON.parse(document.getElementById('malha-dados').textContent));

const rect = (pagina, seletor) =>
    pagina.evaluate((s) => {
        const el = document.querySelector(s);
        if (!el) {
            return null;
        }
        const r = el.getBoundingClientRect();
        return { x: r.x, y: r.y, largura: r.width, altura: r.height, direita: r.right, base: r.bottom };
    }, seletor);

/**
 * Desktop: a busca acende, o chip entra quando o recorte sai, e o mesmo botão
 * devolve os dois enquadramentos.
 */
{
    console.log('\ndesktop 1440×900 · /busca?q=cartorio');
    const { ctx, pagina, erros } = await abrir('/busca?q=cartorio', 1440, 900);

    const enviado = await dados(pagina);
    const malha = await pagina.evaluate(() => window.__malha);
    const contagem = await pagina.evaluate(() => {
        const paths = [...document.querySelectorAll('#mapa .leaflet-overlay-pane path')];
        return {
            acesas: paths.filter((p) => p.getAttribute('fill-opacity') === '0.3').length,
            recuadas: paths.filter((p) => p.getAttribute('fill-opacity') === '0.12').length,
            hachuradas: paths.filter((p) => (p.getAttribute('fill') || '').startsWith('url(#hachura)')).length,
            hachuradasRecuadas: paths.filter(
                (p) => (p.getAttribute('fill') || '').startsWith('url(#hachura)')
                    && p.getAttribute('fill-opacity') === '0.35',
            ).length,
        };
    });

    conferir(enviado.destaques.length > 0, `destaques no render: ${enviado.destaques.length}`);
    conferir(malha.destaques === enviado.destaques.length, `__malha.destaques = ${malha.destaques}`);
    conferir(
        contagem.acesas === enviado.destaques.length,
        `${contagem.acesas} polígonos acesos (esperado ${enviado.destaques.length})`,
    );
    conferir(
        contagem.recuadas === malha.poligonos - malha.semComarca - enviado.destaques.length,
        `${contagem.recuadas} comarcas recuadas (78 − sem comarca − acesas)`,
    );
    conferir(
        contagem.hachuradasRecuadas === malha.semComarca && contagem.hachuradas === malha.semComarca,
        `${contagem.hachuradasRecuadas} dos ${malha.semComarca} sem comarca recuados, hachura intacta`,
    );

    const legenda = await pagina.evaluate(() => {
        const grupo = document.querySelector('[data-mapa="legenda"]');
        const amostra = grupo?.querySelector('.legenda-anel');
        if (!amostra) {
            return null;
        }
        const r = amostra.getBoundingClientRect();
        return { texto: grupo.textContent.replace(/\s+/g, ' '), largura: r.width, altura: r.height };
    });
    conferir(legenda !== null && /com resultado/.test(legenda.texto), 'legenda ganhou a amostra "com resultado"');
    conferir(legenda !== null && legenda.largura === 14 && legenda.altura === 14, 'amostra do anel com 14×14');

    const inset = await pagina.evaluate(() => {
        const el = document.getElementById('inset');
        if (!el || el.hidden) {
            return null;
        }
        const aneis = [...document.querySelectorAll('#inset-mapa .leaflet-overlay-pane path')]
            .filter((p) => p.getAttribute('stroke-width') === '2').length;
        return { aneis };
    });
    const esperadosInset = enviado.destaques.filter((ibge) => RMGV.includes(String(ibge))).length;
    conferir(inset !== null, 'recorte visível no zoom do estado');
    conferir(inset !== null && inset.aneis === esperadosInset, `recorte com ${esperadosInset} anéis (resultado na região)`);

    const chipAntes = await pagina.evaluate(() => {
        const el = document.querySelector('[data-mapa="chip"]');
        return el ? { hidden: el.hidden } : null;
    });
    conferir(chipAntes !== null && chipAntes.hidden === true, 'chip escondido enquanto o recorte está na tela');

    // O passo do zoom é 0,5: 8,25 → 8,75 → 9,25 → 9,75, quando o recorte sai.
    const passos = [];
    for (let i = 0; i < 3; i += 1) {
        await pagina.click('[data-zoom="mais"]');
        await pagina.waitForTimeout(500);
        passos.push(await pagina.evaluate(() => window.__mapa.getZoom()));
    }

    const depoisDoZoom = await pagina.evaluate(() => {
        const chip = document.querySelector('[data-mapa="chip"]');
        const r = chip.getBoundingClientRect();
        const mapa = document.getElementById('mapa').getBoundingClientRect();
        return {
            zoom: window.__mapa.getZoom(),
            inset: document.getElementById('inset').hidden,
            chip: chip.hidden,
            rotulo: chip.textContent.trim(),
            caixa: { x: r.x, y: r.y, largura: r.width, altura: r.height, base: r.bottom },
            mapaX: mapa.x,
        };
    });
    conferir(passos[2] === 9.75, `três cliques levam o zoom a ${passos[2]} (9,75: ${passos.join(' → ')})`);
    conferir(depoisDoZoom.inset === true, 'recorte saiu no zoom 9,75');
    conferir(depoisDoZoom.chip === false, 'chip entrou no lugar do recorte');
    conferir(depoisDoZoom.rotulo === 'Grande Vitória', `rótulo do chip: "${depoisDoZoom.rotulo}"`);
    conferir(depoisDoZoom.caixa.altura === 44, `chip com 44 px de altura (${depoisDoZoom.caixa.altura})`);
    conferir(
        Math.abs(depoisDoZoom.caixa.x - (depoisDoZoom.mapaX + 16)) <= 1,
        `chip no x do recorte (${depoisDoZoom.caixa.x}, mapa em ${depoisDoZoom.mapaX})`,
    );
    conferir(Math.abs(900 - depoisDoZoom.caixa.base - 92) <= 1, `chip no pé do recorte (${900 - depoisDoZoom.caixa.base} px do fundo)`);

    await pagina.click('[data-mapa="chip"]');
    await pagina.waitForTimeout(300);

    const naRegiao = await pagina.evaluate(() => {
        const chip = document.querySelector('[data-mapa="chip"]');
        const centro = window.__mapa.latLngToContainerPoint([-20.32, -40.34]); // Vitória
        return {
            zoom: window.__mapa.getZoom(),
            rotulo: chip.textContent.trim(),
            hidden: chip.hidden,
            inset: document.getElementById('inset').hidden,
            centro: { x: Math.round(centro.x), y: Math.round(centro.y) },
            tamanho: window.__mapa.getSize(),
        };
    });
    conferir(naRegiao.zoom >= 9.5, `chip enquadrou a região (zoom ${naRegiao.zoom})`);
    conferir(naRegiao.rotulo === 'Todo o estado', `rótulo virou "${naRegiao.rotulo}"`);
    conferir(
        naRegiao.centro.x > 0 && naRegiao.centro.x < naRegiao.tamanho.x * 0.7
            && naRegiao.centro.y > 0 && naRegiao.centro.y < naRegiao.tamanho.y,
        `Vitória dentro do mapa em ${naRegiao.centro.x}×${naRegiao.centro.y}`,
    );
    // Enquadrada a região, o recorte sai (zoom ≥ 9,5) e o chip fica: é a volta.
    conferir(naRegiao.inset === true && naRegiao.hidden === false, 'recorte saiu e o chip ficou para a volta');

    await pagina.click('[data-mapa="chip"]');
    await pagina.waitForTimeout(300);

    const deVolta = await pagina.evaluate(() => ({
        zoom: window.__mapa.getZoom(),
        rotulo: document.querySelector('[data-mapa="chip"]').textContent.trim(),
        inset: document.getElementById('inset').hidden,
        chip: document.querySelector('[data-mapa="chip"]').hidden,
    }));
    conferir(deVolta.zoom === 8.25, `chip devolveu o enquadramento do estado (zoom ${deVolta.zoom})`);
    conferir(deVolta.inset === false, 'recorte voltou com o estado');
    conferir(deVolta.chip === true && deVolta.rotulo === 'Grande Vitória', 'com o recorte na tela, o chip sai e volta o rótulo da região');

    conferir(erros.length === 0, `sem erro de console (${erros.join(' | ')})`);
    await ctx.close();
}

/** Estado da Sede na busca: ponto enquadrado (#104) ou faixa de fallback. */
function medirSede(pagina) {
    return pagina.evaluate(() => {
        const malha = window.__malha;
        const pino = document.querySelector('#mapa .pino-sede');
        const marca = pino?.querySelector('.pino-alvo > span');
        const retangulo = (el) => {
            if (!el) {
                return null;
            }
            const r = el.getBoundingClientRect();
            return {
                x: Math.round(r.x),
                y: Math.round(r.y),
                largura: Math.round(r.width),
                altura: Math.round(r.height),
                direita: Math.round(r.right),
                base: Math.round(r.bottom),
            };
        };
        const faixa = document.querySelector('.aviso-sede');
        const mapa = document.getElementById('mapa')?.getBoundingClientRect();
        const estilo = marca ? getComputedStyle(marca) : null;

        return {
            destaques: malha.destaques,
            sede: malha.destaqueSede,
            ponto: malha.focoPonto,
            zoom: window.__mapa.getZoom(),
            caixa: malha.caixa,
            livre: malha.livre,
            pino: pino
                ? {
                    aceso: pino.classList.contains('pino-ativo'),
                    // O tamanho vem do estilo, não do rect: o estado aceso aplica
                    // `scale(1.12)` e o rect mente (18 × 1,12 = 20).
                    marca: estilo ? { w: parseFloat(estilo.width), h: parseFloat(estilo.height) } : null,
                    transform: estilo?.transform ?? null,
                    centro: marca && mapa
                        ? {
                            x: Math.round(marca.getBoundingClientRect().x + marca.getBoundingClientRect().width / 2 - mapa.x),
                            y: Math.round(marca.getBoundingClientRect().y + marca.getBoundingClientRect().height / 2 - mapa.y),
                        }
                        : null,
                    glifo: !!pino.querySelector('svg path'),
                }
                : null,
            faixa: faixa
                ? {
                    ...retangulo(faixa),
                    texto: faixa.textContent.replace(/\s+/g, ' ').trim(),
                    href: faixa.getAttribute('href'),
                }
                : null,
            zoomBox: retangulo(document.querySelector('[data-mapa="zoom"]')),
        };
    });
}

/** A Sede no mapa: com coordenada (#104), o mapa voa para o ponto e o pino
 *  próprio acende; sem coordenada, sobra a faixa "sem posição no mapa". O banco
 *  de medição tem o ponto (fonte `medicao-local`). */
{
    console.log('\ndesktop 1440×900 · /busca?q=cnj');
    const { ctx, pagina, erros } = await abrir('/busca?q=cnj', 1440, 900);

    const e = await medirSede(pagina);

    conferir(e.destaques === 0 && e.sede === true, 'resultado todo na Sede: nenhuma comarca acesa');

    if (e.ponto) {
        conferir(e.faixa === null, 'com coordenada, a faixa sai de cena');
        conferir(e.zoom === 11.25, `mapa no zoom de bairro da Sede (${e.zoom})`);
        conferir(e.pino !== null, 'pino próprio da Sede no mapa');
        conferir(e.pino?.aceso === true, 'pino da Sede aceso pelo destaque da busca');
        conferir(
            e.pino?.marca?.w === 18 && e.pino?.marca?.h === 18,
            `brasão de ${e.pino?.marca?.w}×${e.pino?.marca?.h} (o losango é 13)`,
        );
        conferir(e.pino?.glifo === true, 'brasão com o glifo de colunas');
        conferir(
            !!e.pino?.centro && !!e.livre
                && e.pino.centro.x > e.livre.esquerda && e.pino.centro.x < e.livre.direita
                && e.pino.centro.y > e.livre.topo && e.pino.centro.y < e.livre.base,
            `pino dentro do retângulo livre (${e.pino?.centro?.x}, ${e.pino?.centro?.y}; livre ${JSON.stringify(e.livre)})`,
        );
    } else {
        conferir(e.faixa !== null, 'sem coordenada, faixa da Sede presente');
        conferir(e.faixa?.altura === 44, `faixa com 44 px de altura (${e.faixa?.altura})`);
        conferir(!!e.faixa && /Sede Administrativa/.test(e.faixa.texto), `texto da faixa: "${e.faixa?.texto}"`);
        conferir(!!e.faixa && /\/local\/MUN0000$/.test(e.faixa.href), `faixa leva a ${e.faixa?.href}`);
        conferir(!!e.faixa && !!e.zoomBox && e.faixa.direita <= e.zoomBox.x - 8, 'faixa não encosta no zoom');
    }

    conferir(erros.length === 0, `sem erro de console (${erros.join(' | ')})`);
    await ctx.close();
}

/** Sem busca: nada aceso, nenhuma faixa, o chip escondido atrás do recorte. */
{
    console.log('\ndesktop 1440×900 · /busca');
    const { ctx, pagina } = await abrir('/busca', 1440, 900);

    const estado = await pagina.evaluate(() => {
        const chip = document.querySelector('[data-mapa="chip"]');
        return {
            destaques: window.__malha.destaques,
            chip: chip.hidden,
            faixa: document.querySelector('.aviso-sede') !== null,
            inset: document.getElementById('inset').hidden,
        };
    });

    conferir(estado.destaques === 0, 'sem termo, nada aceso');
    conferir(estado.faixa === false, 'sem termo, sem faixa da Sede');
    conferir(estado.inset === false && estado.chip === true, 'recorte na tela, chip fora');
    await ctx.close();
}

/** Celular: sem recorte, o chip é o único atalho — e sobe acima da folha. */
{
    console.log('\ncelular 390×844 · /busca?q=cartorio');
    const { ctx, pagina, erros } = await abrir('/busca?q=cartorio', 390, 844);

    const chip = await rect(pagina, '[data-mapa="chip"]');
    const folha = await rect(pagina, '.painel-mapa');
    const estado = await pagina.evaluate(() => ({
        zoom: window.__mapa.getZoom(),
        hidden: document.querySelector('[data-mapa="chip"]').hidden,
        rotulo: document.querySelector('[data-mapa="chip"]').textContent.trim(),
        inset: document.getElementById('inset').hidden,
    }));

    conferir(estado.inset === true, 'recorte fora no celular');
    conferir(estado.hidden === false, 'chip na tela no celular');
    conferir(chip !== null && chip.altura === 44 && chip.largura >= 44, `chip com ${chip?.largura}×${chip?.altura}`);
    conferir(chip !== null && folha !== null && chip.base <= folha.y - 8, `chip ${Math.round(folha.y - chip.base)} px acima da folha`);
    conferir(chip !== null && chip.direita <= 390, 'chip dentro da tela');
    conferir(estado.rotulo === 'Grande Vitória', `rótulo do chip: "${estado.rotulo}"`);

    await pagina.click('[data-mapa="chip"]');
    await pagina.waitForTimeout(250);

    const depois = await pagina.evaluate(() => ({
        zoom: window.__mapa.getZoom(),
        rotulo: document.querySelector('[data-mapa="chip"]').textContent.trim(),
        centro: window.__mapa.latLngToContainerPoint([-20.32, -40.34]),
        tamanho: window.__mapa.getSize(),
    }));
    conferir(depois.zoom > estado.zoom, `chip aproximou a região (${estado.zoom} → ${depois.zoom})`);
    conferir(depois.rotulo === 'Todo o estado', `rótulo virou "${depois.rotulo}"`);
    conferir(
        depois.centro.x > 0 && depois.centro.x < depois.tamanho.x && depois.centro.y > 0 && depois.centro.y < depois.tamanho.y,
        'Vitória dentro da tela depois do chip',
    );

    conferir(erros.length === 0, `sem erro de console (${erros.join(' | ')})`);
    await ctx.close();
}

/** Celular, Sede: o pino próprio no zoom de bairro, ou a faixa de fallback. */
{
    console.log('\ncelular 390×844 · /busca?q=cnj');
    const { ctx, pagina } = await abrir('/busca?q=cnj', 390, 844);

    const e = await medirSede(pagina);

    if (e.ponto) {
        conferir(e.pino !== null, 'pino da Sede presente no celular');
        conferir(
            !!e.pino?.centro && e.pino.centro.x >= 0 && e.pino.centro.x <= 390,
            `pino dentro da tela (x ${e.pino?.centro?.x})`,
        );
        conferir(e.zoom === 11.25, `zoom de bairro também no celular (${e.zoom})`);
        conferir(e.faixa === null, 'sem faixa quando o ponto já respondeu');
    } else {
        conferir(e.faixa !== null, 'faixa da Sede presente no celular');
        conferir(e.faixa?.altura === 44, `faixa com 44 px de altura (${e.faixa?.altura})`);
        conferir(e.faixa?.x === 12, `faixa a 12 px da esquerda (${e.faixa?.x})`);
        conferir(!!e.faixa && !!e.zoomBox && e.faixa.direita <= e.zoomBox.x - 8, 'faixa não encosta no zoom');
    }

    await ctx.close();
}

await browser.close();

console.log('');
if (falhas.length) {
    console.log(`${falhas.length} falha(s):`);
    falhas.forEach((f) => console.log(`  - ${f}`));
    process.exit(1);
}
console.log('tudo medido, nada regrediu');
