/**
 * Cartão social do v3 (`apps/web/public/og.png`, 1200×630).
 *
 * O mockup à direita é a home de verdade: a captura de 1440×900 gerada por
 * `tests/capturas/capturar.mjs` (01-inicio-1440.png). Fontes auto-hospedadas
 * (Fontsource), embutidas em base64 para o cartão não depender de rede.
 *
 * Uso: node tests/capturas/gerar-og.mjs
 *   (rode capturar.mjs antes se 01-inicio-1440.png mudou)
 */
import { chromium } from '../acessibilidade/node_modules/playwright/index.mjs';
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const WEB = resolve(RAIZ, 'apps/web');
const FONTES = resolve(WEB, 'node_modules/@fontsource');
const SHOT = resolve(RAIZ, 'docs/capturas/01-inicio-1440.png');
const SAIDA = resolve(WEB, 'public/og.png');

const b64 = (caminho, tipo) => `data:${tipo};base64,${readFileSync(caminho).toString('base64')}`;

const fonte = (pacote, arquivo, familia, peso) =>
    `@font-face{font-family:"${familia}";font-style:normal;font-weight:${peso};src:url(${b64(resolve(FONTES, pacote, 'files', arquivo), 'font/woff2')}) format("woff2");}`;

const cssFontes = [
    fonte('space-grotesk', 'space-grotesk-latin-400-normal.woff2', 'Space Grotesk', 400),
    fonte('space-grotesk', 'space-grotesk-latin-500-normal.woff2', 'Space Grotesk', 500),
    fonte('space-grotesk', 'space-grotesk-latin-600-normal.woff2', 'Space Grotesk', 600),
    fonte('space-grotesk', 'space-grotesk-latin-700-normal.woff2', 'Space Grotesk', 700),
    fonte('jetbrains-mono', 'jetbrains-mono-latin-400-normal.woff2', 'JetBrains Mono', 400),
    fonte('jetbrains-mono', 'jetbrains-mono-latin-500-normal.woff2', 'JetBrains Mono', 500),
].join('\n');

const screenshot = b64(SHOT, 'image/png');

const html = `<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<style>
${cssFontes}
*{box-sizing:border-box;margin:0;padding:0}
html,body{width:1200px;height:630px;overflow:hidden;background:#0b1220}
body{font-family:"Space Grotesk",sans-serif;color:#eafbff;-webkit-font-smoothing:antialiased}
.cartao{position:relative;width:1200px;height:630px;overflow:hidden;
  background:
    radial-gradient(560px 440px at 92% 16%, rgba(45,212,191,.26), transparent 66%),
    radial-gradient(520px 430px at 2% 104%, rgba(45,212,191,.11), transparent 70%),
    radial-gradient(900px 560px at 58% 46%, rgba(22,49,74,.62), transparent 72%),
    #0b1220;
}
.grade{position:absolute;inset:0;
  background-image:linear-gradient(rgba(138,167,194,.065) 1px, transparent 1px), linear-gradient(90deg, rgba(138,167,194,.065) 1px, transparent 1px);
  background-size:48px 48px;
  -webkit-mask-image:radial-gradient(780px 520px at 72% 42%, #000 0%, transparent 78%);
  mask-image:radial-gradient(780px 520px at 72% 42%, #000 0%, transparent 78%);
}
.aro{position:absolute;right:-190px;top:-210px;width:640px;height:640px;border-radius:50%;
  border:1px solid rgba(45,212,191,.20);}
.aro::before{content:"";position:absolute;inset:70px;border-radius:50%;border:1px dashed rgba(45,212,191,.16);}
.aro::after{content:"";position:absolute;inset:160px;border-radius:50%;border:1px solid rgba(45,212,191,.10);}

.esquerda{position:absolute;left:68px;top:56px;width:500px;z-index:2}
.marca{display:flex;align-items:center;gap:14px}
.bloco{width:54px;height:54px;border-radius:14px;background:#2dd4bf;display:flex;align-items:center;justify-content:center;
  box-shadow:0 12px 30px -12px rgba(45,212,191,.65), inset 0 0 0 1px rgba(11,18,32,.08)}
.bloco svg{width:32px;height:32px;color:#0b1220}
.marca h1{font-size:30px;font-weight:700;letter-spacing:-.015em;line-height:1}
.marca p{margin-top:7px;font-family:"JetBrains Mono",monospace;font-size:10.5px;letter-spacing:.125em;color:#9db2c4;text-transform:uppercase}

.headline{margin-top:46px;font-size:54px;line-height:1.035;font-weight:700;letter-spacing:-.028em;color:#eafbff}
.headline em{font-style:normal;color:#2dd4bf}
.sub{margin-top:22px;font-size:18px;line-height:1.6;color:#a3b8c9;font-weight:400}
.sub b{color:#eafbff;font-weight:500}

.pills{margin-top:28px;display:flex;gap:8px;flex-wrap:wrap}
.pill{display:inline-flex;align-items:center;gap:7px;height:31px;padding:0 13px;border-radius:999px;
  border:1px solid rgba(138,167,194,.28);background:rgba(17,28,46,.72);
  font-family:"JetBrains Mono",monospace;font-size:11.5px;color:#cfe0ee;letter-spacing:.01em}
.pill i{width:5px;height:5px;border-radius:50%;background:#2dd4bf;display:block}

.rodape{position:absolute;left:68px;bottom:46px;display:flex;align-items:center;gap:12px;z-index:2}
.rodape .url{font-size:19px;font-weight:600;color:#5eead4;letter-spacing:-.005em}
.rodape .sep{width:4px;height:4px;border-radius:50%;background:#55708a}
.rodape .nota{font-size:15px;color:#9db2c4}

.janela{position:absolute;left:604px;top:118px;width:556px;z-index:3;
  border-radius:14px;overflow:hidden;border:1px solid rgba(138,167,194,.34);background:#0e1828;
  box-shadow:0 46px 100px -36px rgba(0,0,0,.9), 0 0 0 1px rgba(45,212,191,.10), 0 0 90px -28px rgba(45,212,191,.30);
}
.janela::before{content:"";position:absolute;left:0;right:0;top:0;height:2px;z-index:4;
  background:linear-gradient(90deg,#2dd4bf, rgba(45,212,191,.15) 55%, transparent)}
.barra{height:36px;background:#0d1727;display:flex;align-items:center;gap:8px;padding:0 14px;border-bottom:1px solid rgba(138,167,194,.20)}
.bolinhas{display:flex;gap:6px}
.bolinhas i{width:9px;height:9px;border-radius:50%;background:#2a3e56;display:block}
.endereco{margin-left:12px;flex:1;height:20px;border-radius:6px;background:#0a1320;border:1px solid rgba(138,167,194,.16);
  display:flex;align-items:center;justify-content:center;font-family:"JetBrains Mono",monospace;font-size:9.5px;color:#8ca3b6}
.janela img{display:block;width:100%;height:auto}
.janela .brilho{position:absolute;inset:0;pointer-events:none;
  box-shadow:inset 0 0 0 1px rgba(234,251,255,.04), inset 0 26px 40px -30px rgba(45,212,191,.25)}
</style>
</head>
<body>
<div class="cartao">
  <div class="grade"></div>
  <div class="aro"></div>

  <div class="esquerda">
    <div class="marca">
      <div class="bloco">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M6.4 19V4.2h4.4a4.35 4.35 0 0 1 0 8.7H6.4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M10.7 12.9 17 19" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
          <circle cx="17.5" cy="19.5" r="2.1" fill="currentColor"/>
        </svg>
      </div>
      <div>
        <h1>Ramal</h1>
        <p>Diretório de contatos · Espírito Santo</p>
      </div>
    </div>

    <div class="headline">O contato certo,<br><em>na comarca certa.</em></div>
    <div class="sub"><b>69 comarcas, 72 fóruns e a Sede</b> — 1.802 contatos:<br>1.516 nas comarcas e 286 na Sede.<br>Busca por nome, número, CEP e mapa vetorial.<br>Demo somente leitura, com dados fictícios.</div>

    <div class="pills">
      <span class="pill"><i></i>Laravel 13</span>
      <span class="pill"><i></i>PostgreSQL</span>
      <span class="pill"><i></i>Blade + Alpine</span>
      <span class="pill"><i></i>432 testes</span>
    </div>
  </div>

  <div class="janela">
    <div class="barra">
      <div class="bolinhas"><i></i><i></i><i></i></div>
      <div class="endereco">diretorio-contatos-v3.onrender.com</div>
    </div>
    <img src="${screenshot}" alt="Home do Ramal com o mapa do Espírito Santo e a lista de comarcas">
    <div class="brilho"></div>
  </div>

  <div class="rodape">
    <span class="url">diretorio-contatos-v3.onrender.com</span>
    <span class="sep"></span>
    <span class="nota">abrir demo →</span>
  </div>
</div>
</body>
</html>`;

const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1200, height: 630 }, deviceScaleFactor: 1 });
await page.setContent(html, { waitUntil: 'load' });
await page.evaluate(() => document.fonts.ready);
await page.waitForTimeout(250);
const png = await page.screenshot({ type: 'png' });
writeFileSync(SAIDA, png);
console.log(`og.png ${png.length} bytes → ${SAIDA}`);
await browser.close();
