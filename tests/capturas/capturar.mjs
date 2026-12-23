/**
 * Capturas do README (e do cartão social) — tela real, tema escuro padrão.
 *
 * Gera em docs/capturas/:
 *   01-inicio-1440.png        home (mapa + painel de comarcas)
 *   02-comarca-1440.png       comarca de Vitória (fóruns e lista)
 *   03-local-1440.png         Fórum Cível (unidades, setores e contatos)
 *   04-busca-1440.png         busca por "ramal"
 *   05-uteis-1440.png         telefones úteis
 *   06-inicio-390.png         home no celular (folha em meia)
 *   07-comarca-legenda-390.png  comarca no celular com a legenda aberta pelo ⓘ
 *   08-inicio-claro-1440.png  home no tema claro
 *
 * Uso: node tests/capturas/capturar.mjs [http://127.0.0.1:8000] [saida]
 */
import { chromium } from '../acessibilidade/node_modules/playwright/index.mjs';
import { mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const BASE = process.argv[2] || 'http://127.0.0.1:8000';
const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const SAIDA = process.argv[3] ? resolve(process.argv[3]) : resolve(RAIZ, 'docs/capturas');
mkdirSync(SAIDA, { recursive: true });

const browser = await chromium.launch();

const capturar = async (nome, rota, { viewport = { width: 1440, height: 900 }, movel = false, claro = false, preparar } = {}) => {
    const ctx = await browser.newContext({
        viewport,
        isMobile: movel,
        hasTouch: movel,
        deviceScaleFactor: movel ? 2 : 1,
    });
    if (claro) {
        await ctx.addInitScript(() => {
            try { localStorage.setItem('ramal:tema', 'light'); } catch { /* sem storage */ }
        });
    }
    const page = await ctx.newPage();
    const erros = [];
    page.on('pageerror', (e) => erros.push(e.message));
    await page.goto(BASE + rota, { waitUntil: 'networkidle' });
    await page.waitForFunction(() => !!window.__mapa);
    await page.waitForTimeout(900);
    if (preparar) {
        await preparar(page);
        await page.waitForTimeout(450);
    }
    await page.screenshot({ path: resolve(SAIDA, nome) });
    if (erros.length) console.log(`ERROS ${nome}: ${erros.join(' | ')}`);
    console.log(`ok ${nome}`);
    await ctx.close();
};

await capturar('01-inicio-1440.png', '/');
await capturar('02-comarca-1440.png', '/comarca/MUN0001');
await capturar('03-local-1440.png', '/local/FOR0001');
await capturar('04-busca-1440.png', '/busca?q=ramal');
await capturar('05-uteis-1440.png', '/uteis');
await capturar('06-inicio-390.png', '/', { viewport: { width: 390, height: 844 }, movel: true });
await capturar('07-comarca-legenda-390.png', '/comarca/MUN0001', {
    viewport: { width: 390, height: 844 },
    movel: true,
    preparar: (page) => page.click('[data-mapa="legenda-botao"]'),
});
await capturar('08-inicio-claro-1440.png', '/', { claro: true });

await browser.close();
