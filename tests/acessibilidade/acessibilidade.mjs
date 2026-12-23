#!/usr/bin/env node
/**
 * Gate de acessibilidade do Ramal — WCAG 2.1 AA medido em navegador real.
 *
 * A régua é executável, não relatório: `axe-core` roda as regras A/AA nas telas
 * públicas e três medições que o axe não cobre sozinho:
 *
 *   1. foco por teclado: Tab de verdade, comparando o estilo do elemento (e do
 *      pai, para o anel de `:focus-within`) com o estilo de repouso;
 *   2. alvo de toque ≥ 44 px num viewport de 390 px — o desenho é desktop-first,
 *      mas o celular é o aparelho de quem está no balcão;
 *   3. mapa com alternativa textual: quando a tela tiver mapa, ele precisa de
 *      `role="img"` + nome acessível ou de texto equivalente. A capa, a comarca,
 *      a página do local, os telefones úteis e o município sem comarca têm mapa;
 *      a regra confere todas.
 *
 * Qualquer violação sai com código 1. O relatório JSON (violações, paradas de
 * Tab e alvos pequenos) é gravado em `relatorio/` para virar artefato do CI.
 *
 * Uso:
 *   node acessibilidade.mjs [http://127.0.0.1:8000] [pasta-do-relatorio]
 *   PW_HEADED=1  mostra a janela
 *   PW_BROWSER=webkit|firefox  mede no motor do Safari/iOS ou do Firefox
 */

import { chromium, firefox, webkit } from 'playwright';
import { AxeBuilder } from '@axe-core/playwright';
import { mkdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const BASE = (process.argv[2] || 'http://127.0.0.1:8000').replace(/\/$/, '');
const SAIDA = process.argv[3] || 'relatorio';
const PAGINAS = [
  { rota: '/', nome: 'capa' },
  // As telas `/ramais`, `/telefones`, `/whatsapp` e `/emails` saíram do rail em
  // 18/12/2026 e as folhas globais por canal em 19/12/2026; o canal escolhido
  // agora é uma opção do botão "Imprimir/Salvar PDF" de cada local.
  // Fatia 2, passo 4: a capa agora é mapa + lista de comarcas, e cada linha
  // abre a comarca. A estrutura central (MUN0000) é local, não comarca, mas
  // usa a mesma view. A comarca comum não entra aqui com chave fixa: no CI o
  // seed é o sintético e as chaves saem da factory (MUN0001 não existe lá). A
  // rota medida é a primeira que a capa linka — descoberta em `main()`.
  { rota: '/comarca/MUN0000', nome: 'sede' },
  // Fatia 3, passo 1: a Sede e um fórum na página do local. O fórum também não
  // entra com chave fixa — no CI o seed é o sintético e as chaves saem da
  // factory. A rota medida é a primeira que a comarca descoberta linka.
  { rota: '/local/MUN0000', nome: 'local-sede' },
  // Item 5, passo 4: a busca global. A primeira é o estado de repouso; a
  // segunda tem resultado no seed sintético do CI (a descrição "Atendimento"
  // dos contatos), então os grupos e a linha de resultado também são medidos.
  { rota: '/busca', nome: 'busca' },
  { rota: '/busca?q=atendimento', nome: 'busca-resultados' },
  // Modo balcão (backlog 07, 23/12/2026): a tela de atendimento telefônico e
  // seu estado com resultado. Sem mapa e com botão de copiar em cada linha
  // copiável; a régua de 44 px vale igual.
  { rota: '/balcao', nome: 'balcao' },
  { rota: '/balcao?q=atendimento', nome: 'balcao-resultados' },
  // Fatia 3, passo 4: favoritos no navegador e a ficha A4 da unidade. A tela
  // de favoritos é medida no estado vazio — o CI não tem localStorage. A
  // ficha é oculta na tela, então a régua de 44 px não a alcança; ela é
  // provada pelo Pest (o HTML sai inteiro) e pela impressão em PDF.
  { rota: '/favoritos', nome: 'favoritos' },
  // Fatia 3, passo 5: a lista plana e o município sem comarca. O código é real
  // (Brejetuba, um dos 9 sem comarca no seed real) e também não tem comarca no
  // seed sintético do CI, onde as comarcas nascem sem IBGE.
  { rota: '/uteis', nome: 'uteis' },
  { rota: '/municipio/3201159', nome: 'municipio-sem-comarca' },
];

/** Página cujo primeiro fórum define a rota `local` da medição. */
const DESCOBERTA_LOCAL = {
  seletor: '.lista-foruns a.cartao-forum',
};

/** Páginas candidatas cujo primeiro link de contato define a rota `contato`. */
const DESCOBERTA_CONTATO = {
  // A Sede (`MUN0000`) tem chave fixa nos dois seeds e contato no banco cheio;
  // no seed sintético do CI ela não tem nenhum, e o fórum descoberto tem — daí
  // a lista de candidatas, na ordem, com a página do local descoberto no fim.
  rotas: ['/local/MUN0000'],
  seletor: '.lista-contatos a.linha-contato-alvo',
};

/** Página cujo primeiro link de comarca define a rota `comarca` da medição. */
const DESCOBERTA = {
  rota: '/',
  // A linha da Sede usa a mesma classe e a mesma view, mas a chave MUN0000 é
  // local, não comarca: a descoberta quer a primeira comarca de verdade.
  seletor: '.lista-comarcas a.linha-comarca:not([data-comarca="MUN0000"])',
};

const falhas = [];
// O padrão é o Chromium do CI; `PW_BROWSER=webkit` (ou `firefox`) roda a mesma
// régua no motor do Safari/iOS ou do Firefox, sem mexer no que o workflow mede.
const MOTOR = { chromium, firefox, webkit }[process.env.PW_BROWSER] ?? chromium;
const relatorio = { base: BASE, motor: process.env.PW_BROWSER || 'chromium', gerado_em: new Date().toISOString(), paginas: [] };

/**
 * Pares de cor com papel semântico. O axe deixa `color-contrast` em
 * "incompletos" nas telas com mapa (o elemento é sobreposto por outro ou
 * contém imagem); estes pares medem os tokens direto do CSS computado nos dois
 * temas, então a parte que o axe não consegue provar não fica sem régua.
 */
const PARES_CONTRASTE = [
  { nome: 'texto sobre fundo', frente: '--text', fundo: '--bg', minimo: 4.5 },
  { nome: 'texto sobre superfície', frente: '--text', fundo: '--surface', minimo: 4.5 },
  { nome: 'texto suave sobre fundo', frente: '--text-muted', fundo: '--bg', minimo: 4.5 },
  { nome: 'texto suave sobre superfície', frente: '--text-muted', fundo: '--surface', minimo: 4.5 },
  { nome: 'acento sobre fundo', frente: '--accent', fundo: '--bg', minimo: 4.5 },
  { nome: 'acento sobre superfície', frente: '--accent', fundo: '--surface', minimo: 4.5 },
  { nome: 'texto sobre o acento', frente: '--on-accent', fundo: '--accent', minimo: 4.5 },
  { nome: 'perigo sobre fundo', frente: '--danger', fundo: '--bg', minimo: 4.5 },
  { nome: 'perigo sobre superfície', frente: '--danger', fundo: '--surface', minimo: 4.5 },
  { nome: 'texto sobre chip', frente: '--text', fundo: '--chip-bg', minimo: 4.5 },
  { nome: 'borda de controle sobre fundo', frente: '--control-border', fundo: '--bg', minimo: 3 },
  { nome: 'borda de controle sobre superfície', frente: '--control-border', fundo: '--surface', minimo: 3 },
  { nome: 'contorno da malha sobre fundo', frente: '--malha-contorno', fundo: '--bg', minimo: 3 },
];

function falha(mensagem) {
  falhas.push(mensagem);
  console.log('  FALHA ' + mensagem);
}

function ok(mensagem) {
  console.log('  ok    ' + mensagem);
}

function conferir(condicao, mensagem) {
  condicao ? ok(mensagem) : falha(mensagem);
}

/** Medidores injetados uma vez por página. Devolvem fatos, não veredito. */
const MEDIDORES = () => {
  const SELETOR = 'a[href], button, input:not([type="hidden"]), select, textarea, summary, [role="button"], [tabindex="0"]';

  const visivel = (el) => {
    const r = el.getBoundingClientRect();
    const cs = getComputedStyle(el);
    return r.width > 0 && r.height > 0 && cs.visibility !== 'hidden' && cs.display !== 'none';
  };

  const assinatura = (el) => {
    const partes = [];
    for (let no = el, nivel = 0; no && nivel < 3; no = no.parentElement, nivel += 1) {
      const cs = getComputedStyle(no);
      partes.push([cs.outlineWidth, cs.outlineStyle, cs.outlineColor, cs.boxShadow,
        cs.borderTopColor, cs.backgroundColor, cs.color, cs.transform].join('|'));
    }
    return partes.join('||');
  };

  return {
    /** Foto do estilo de repouso, com id estável no próprio DOM. */
    instantaneos() {
      let total = 0;
      for (const el of document.querySelectorAll(SELETOR)) {
        if (!visivel(el) || el.disabled) continue;
        el.dataset.a11yId = String(total);
        el.dataset.a11yRepouso = assinatura(el);
        total += 1;
      }
      return total;
    },

    focoAtual() {
      const el = document.activeElement;
      if (!el || el === document.body || el === document.documentElement) return { vazio: true };
      const cs = getComputedStyle(el);
      const texto = (el.innerText || el.textContent || el.getAttribute('aria-label') || '')
        .replace(/\s+/g, ' ').trim().slice(0, 40);
      return {
        id: el.dataset.a11yId ?? null,
        descricao: el.tagName.toLowerCase() + (el.id ? '#' + el.id : '')
          + (texto ? ' "' + texto + '"' : ''),
        focoVisivel: el.matches(':focus-visible'),
        mudou: el.dataset.a11yRepouso ? el.dataset.a11yRepouso !== assinatura(el) : null,
        largura: Math.round(cs.outlineWidth ? parseFloat(cs.outlineWidth) : 0),
      };
    },

    /**
     * Alvos de toque. Link no meio de um parágrafo ou de uma célula é texto,
     * não botão — a régua de 44 px vale para o que se toca para agir.
     */
    alvosPequenos(minimo) {
      const pequenos = [];
      let total = 0;
      for (const el of document.querySelectorAll(SELETOR)) {
        if (!visivel(el) || el.disabled) continue;
        if (el.tagName === 'A' && el.closest('p, li, td, th, figcaption')) continue;
        const r = el.getBoundingClientRect();
        total += 1;
        if (r.width < minimo || r.height < minimo) {
          const texto = (el.innerText || el.textContent || el.getAttribute('aria-label') || '')
            .replace(/\s+/g, ' ').trim().slice(0, 30);
          pequenos.push(`${el.tagName.toLowerCase()}${el.className ? '.' + String(el.className).split(' ')[0] : ''}`
            + ` ${Math.round(r.width)}×${Math.round(r.height)} "${texto}"`);
        }
      }
      return { total, pequenos };
    },

    mapas() {
      // Mapa decorativo (aria-hidden) não é exposto à tecnologia assistiva:
      // não precisa de nome. O que fala com o leitor de tela, precisa.
      // `data-mapa` não entra na lista: é gancho de medição da régua de
      // enquadramento (a legenda também o carrega, e ela é texto — o axe já a
      // lê). Superfície de mapa é #mapa/.mapa, o inset e o container do Leaflet.
      const mapas = [...document.querySelectorAll('#mapa, .mapa, [data-mapa="inset"], .leaflet-container')]
        .filter((el) => !el.closest('[aria-hidden="true"]'));
      return mapas.map((el) => {
        const rotulo = el.getAttribute('aria-label') || '';
        const papel = el.getAttribute('role') || '';
        const descrito = el.getAttribute('aria-describedby') || '';
        const alternativa = el.querySelector('figcaption, .alternativa, .sr-apenas');
        return {
          papel,
          rotulo: rotulo.trim(),
          descrito: descrito.trim(),
          alternativa: alternativa ? (alternativa.textContent || '').trim().slice(0, 60) : '',
        };
      });
    },
  };
};

/**
 * Troca o tema de verdade e recarrega: o `<head>` lê `ramal:tema` no load, e
 * `emulateMedia({ colorScheme })` sozinho não muda `data-theme` — a v3 ignora
 * a preferência do sistema de propósito (o escuro é o padrão). Sem o reload,
 * as duas colunas do relatório mediam a mesma paleta escura.
 */
async function aplicarTema(pagina, tema) {
  await pagina.emulateMedia({ colorScheme: tema });
  await pagina.evaluate((escolhido) => {
    try {
      if (escolhido === 'light') {
        localStorage.setItem('ramal:tema', 'light');
      } else {
        localStorage.removeItem('ramal:tema');
      }
    } catch (erro) { /* storage indisponível deixa o escuro padrão */ }
  }, tema);
  await pagina.reload({ waitUntil: 'networkidle', timeout: 30000 });
  await pagina.waitForTimeout(150);
  const aplicado = await pagina.evaluate(() => document.documentElement.dataset.theme || '');
  if (aplicado !== tema) {
    falha(`tema ${tema} não aplicado no <html> (data-theme="${aplicado || 'ausente'}")`);
  }
  return aplicado;
}

async function medirParesContraste(pagina, tema) {
  const pares = await pagina.evaluate((lista) => {
    const raiz = getComputedStyle(document.documentElement);
    const paraRgb = (valor) => {
      const v = valor.trim();
      if (!v) return null;
      if (v.startsWith('#')) {
        let hex = v.slice(1);
        if (hex.length === 3) hex = hex.split('').map((c) => c + c).join('');
        if (hex.length !== 6) return null;
        return [0, 2, 4].map((i) => parseInt(hex.slice(i, i + 2), 16));
      }
      const rgb = v.match(/^rgba?\(([^)]+)\)$/i);
      if (!rgb) return null;
      const partes = rgb[1].split(/[\s,\/]+/).filter(Boolean).map(Number);
      return partes.length >= 3 && partes.slice(0, 3).every(Number.isFinite) ? partes.slice(0, 3) : null;
    };
    const luminancia = (rgb) => {
      const [r, g, b] = rgb.map((canal) => {
        const x = canal / 255;
        return x <= 0.03928 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4;
      });
      return 0.2126 * r + 0.7152 * g + 0.0722 * b;
    };
    return lista.map(({ nome, frente, fundo, minimo }) => {
      const a = paraRgb(raiz.getPropertyValue(frente));
      const b = paraRgb(raiz.getPropertyValue(fundo));
      if (!a || !b) return { nome, minimo, ratio: null, ok: false };
      const la = luminancia(a);
      const lb = luminancia(b);
      const ratio = (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
      return { nome, minimo, ratio: Math.round(ratio * 100) / 100, ok: ratio >= minimo };
    });
  }, PARES_CONTRASTE);

  if (!relatorio.contraste_tokens) relatorio.contraste_tokens = {};
  relatorio.contraste_tokens[tema] = pares;
  console.log(`\ncontraste de tokens [${tema}]`);
  for (const par of pares) {
    conferir(par.ok, `${tema} · ${par.nome}: ${par.ratio === null ? 'token ausente' : `${par.ratio}:1`} (mín. ${par.minimo}:1)`);
  }
}

async function medirAxe(pagina, nome, tema) {
  const aplicado = await aplicarTema(pagina, tema);
  if (!relatorio.contraste_tokens || !relatorio.contraste_tokens[tema]) {
    await medirParesContraste(pagina, tema);
  }

  console.log(`\n${nome} [${tema}] · axe-core (WCAG 2.1 A/AA)`);
  const axe = await new AxeBuilder({ page: pagina })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
    .analyze();

  const recorte = {
    tema_aplicado: aplicado,
    violacoes: axe.violations.map((v) => ({
      id: v.id,
      impacto: v.impact,
      ajuda: v.help,
      url: v.helpUrl,
      nos: v.nodes.map((n) => ({
        alvo: n.target.join(' '),
        resumo: (n.failureSummary || '').replace(/\s+/g, ' ').slice(0, 300),
      })),
    })),
    incompletos: axe.incomplete.map((v) => v.id),
    aprovadas: axe.passes.length,
  };

  if (axe.violations.length === 0) {
    ok(`nenhuma violação A/AA (${axe.passes.length} regras aprovadas)`);
  } else {
    for (const v of axe.violations) {
      falha(`[${tema}] ${v.id} (${v.impact}) — ${v.help}; `
        + v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | ')
        + (v.nodes.length > 3 ? ` … +${v.nodes.length - 3}` : ''));
    }
  }
  if (axe.incomplete.length) {
    console.log('  nota  incompletos (revisão manual): ' + axe.incomplete.map((v) => v.id).join(', '));
  }
  return recorte;
}

async function medirPagina(pagina, nome) {
  const resultado = { nome, url: pagina.url(), axe: {}, foco: {}, toque: {}, mapas: [] };

  // Dois temas de verdade: `aplicarTema` grava a escolha e recarrega para o
  // `<head>` aplicar `data-theme`. O loop termina no escuro (o padrão), que é
  // o estado de foco e toque medido logo abaixo.
  for (const tema of ['light', 'dark']) {
    resultado.axe[tema] = await medirAxe(pagina, nome, tema);
  }
  await pagina.emulateMedia({ colorScheme: 'dark' });

  // Foco: a foto de repouso precisa ser tirada com o foco fora de qualquer controle.
  await pagina.evaluate(() => document.activeElement?.blur?.());
  await pagina.waitForTimeout(250);
  await pagina.evaluate(fonte => { window.__a11y = (0, eval)('(' + fonte + ')')(); }, MEDIDORES.toString());
  const quantos = await pagina.evaluate(() => window.__a11y.instantaneos());
  await pagina.evaluate(() => document.body.focus());

  const paradas = [];
  const semSinal = [];
  const semReferencia = [];
  const vistos = new Set();
  for (let i = 0; i < 80; i += 1) {
    await pagina.keyboard.press('Tab');
    await pagina.waitForTimeout(120);
    const atual = await pagina.evaluate(() => window.__a11y.focoAtual());
    if (atual.vazio) continue;
    const chave = atual.id || atual.descricao;
    if (vistos.has(chave)) break;
    vistos.add(chave);
    paradas.push(atual.descricao);
    if (atual.mudou === false) semSinal.push(atual.descricao);
    if (atual.mudou === null) semReferencia.push(atual.descricao);
  }

  resultado.foco = { paradas, semSinal, semReferencia };
  console.log(`${nome} · foco pelo teclado`);
  conferir(paradas.length > 0, `${paradas.length} paradas de Tab medidas de ${quantos} controles`);
  conferir(semSinal.length === 0,
    'todo controle focado mostra sinal visível'
    + (semSinal.length ? ' — sem sinal: ' + semSinal.slice(0, 5).join(' | ') : ''));
  if (semReferencia.length) {
    console.log(`  nota  ${semReferencia.length} controle(s) sem comparação de repouso`);
  }

  // Alvo de toque: mesma página, viewport de celular.
  await pagina.setViewportSize({ width: 390, height: 844 });
  await pagina.waitForTimeout(200);
  const toque = await pagina.evaluate(() => window.__a11y.alvosPequenos(44));
  resultado.toque = toque;
  console.log(`${nome} · alvo de toque (390 px)`);
  conferir(toque.pequenos.length === 0,
    `${toque.total} controles medidos; ${toque.pequenos.length} abaixo de 44 px`
    + (toque.pequenos.length ? ' — pequenos: ' + toque.pequenos.slice(0, 5).join(' | ') : ''));
  await pagina.setViewportSize({ width: 1360, height: 900 });

  // Mapa com alternativa textual — armado para a tela que tiver mapa.
  const mapas = await pagina.evaluate(() => window.__a11y.mapas());
  resultado.mapas = mapas;
  console.log(`${nome} · mapa`);
  if (mapas.length === 0) {
    ok('sem mapa nesta tela (regra de alternativa textual não se aplica)');
  } else {
    for (const mapa of mapas) {
      const temNome = mapa.papel === 'img' && mapa.rotulo.length > 0;
      const temTexto = mapa.descrito.length > 0 || mapa.alternativa.length > 0;
      conferir(temNome || temTexto,
        'mapa com alternativa textual (role="img" + nome acessível ou texto equivalente)');
    }
  }

  return resultado;
}

async function main() {
  mkdirSync(SAIDA, { recursive: true });
  let navegador;
  try {
    navegador = await MOTOR.launch({ headless: !process.env.PW_HEADED });
    const contexto = await navegador.newContext({ viewport: { width: 1360, height: 900 } });
    const pagina = await contexto.newPage();

    const alvos = [...PAGINAS];

    // A comarca medida é a primeira que a capa linka, não uma chave fixa: no CI
    // o seed é o sintético e as chaves de comarca saem da factory — MUN0001
    // responde 404 lá. Descobrir a rota mede o que o usuário alcança.
    console.log('\ndescoberta · primeira comarca da capa');
    const capa = await pagina.goto(BASE + DESCOBERTA.rota, { waitUntil: 'networkidle', timeout: 30000 });

    if (!capa || !capa.ok()) {
      falha(`${DESCOBERTA.rota} respondeu ${capa ? capa.status() : 'sem resposta'} na descoberta da comarca`);
    } else {
      const rota = await pagina.evaluate((seletor) => {
        const el = document.querySelector(seletor);
        // `route()` no Blade emite URL absoluta; o alvo da medição é o caminho.
        return el ? new URL(el.getAttribute('href'), location.href).pathname : null;
      }, DESCOBERTA.seletor);

      if (rota) {
        ok(`rota medida: ${rota}`);
        alvos.splice(alvos.length - 1, 0, { rota, nome: 'comarca' });

        // O local medido é o primeiro fórum que a comarca linka.
        await pagina.goto(BASE + rota, { waitUntil: 'networkidle', timeout: 30000 });
        const rotaLocal = await pagina.evaluate((seletor) => {
          const el = document.querySelector(seletor);
          return el ? new URL(el.getAttribute('href'), location.href).pathname : null;
        }, DESCOBERTA_LOCAL.seletor);

        if (rotaLocal) {
          ok(`rota do local medida: ${rotaLocal}`);
          alvos.splice(alvos.length - 1, 0, { rota: rotaLocal, nome: 'local' });
        } else {
          falha('a comarca não linka nenhum fórum — a lista está vazia');
        }

        // A ficha do contato é o último nível: a rota sai do primeiro link de
        // contato de uma página do local, porque no CI as chaves são da factory.
        let rotaContato = null;

        for (const candidata of [...DESCOBERTA_CONTATO.rotas, rotaLocal]) {
          if (!candidata) {
            continue;
          }

          await pagina.goto(BASE + candidata, { waitUntil: 'networkidle', timeout: 30000 });
          rotaContato = await pagina.evaluate((seletor) => {
            const el = document.querySelector(seletor);
            return el ? new URL(el.getAttribute('href'), location.href).pathname : null;
          }, DESCOBERTA_CONTATO.seletor);

          if (rotaContato) {
            break;
          }
        }

        if (rotaContato) {
          ok(`rota do contato medida: ${rotaContato}`);
          alvos.splice(alvos.length - 1, 0, { rota: rotaContato, nome: 'contato' });
        } else {
          falha('nenhuma página do local linka contato — a ficha não foi medida');
        }
      } else {
        falha('a capa não linka nenhuma comarca — a lista está vazia');
      }
    }

    for (const alvo of alvos) {
      const resposta = await pagina.goto(BASE + alvo.rota, { waitUntil: 'networkidle', timeout: 30000 });
      if (!resposta || !resposta.ok()) {
        falha(`${alvo.rota} respondeu ${resposta ? resposta.status() : 'sem resposta'}`);
        continue;
      }
      relatorio.paginas.push(await medirPagina(pagina, alvo.nome));
    }

    // Uma página com erro de servidor pode renderizar 200 com stack trace: o
    // teste de fumaça anterior não distingue. Aqui o conteúdo é conferido.
    if (relatorio.paginas.length !== alvos.length) {
      falha('nem todas as páginas puderam ser medidas');
    }
  } catch (e) {
    falha('exceção: ' + (e && e.message ? e.message : String(e)));
  } finally {
    if (navegador) await navegador.close().catch(() => {});
  }

  writeFileSync(join(SAIDA, 'acessibilidade.json'),
    JSON.stringify({ ...relatorio, falhas }, null, 2) + '\n', 'utf8');
  console.log(`\nrelatório: ${join(SAIDA, 'acessibilidade.json')}`);
  console.log('\n' + (falhas.length === 0 ? 'ACESSIBILIDADE OK' : `ACESSIBILIDADE FALHOU (${falhas.length})`));
  process.exit(falhas.length === 0 ? 0 : 1);
}

main();
