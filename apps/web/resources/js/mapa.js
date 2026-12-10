import urlMalha from '../malha/uf32-municipios.geojson?url';

/**
 * Malha municipal do IBGE (UF 32) — passo 1 da fatia 2 (#75).
 *
 * O GeoJSON mora em `resources/malha/` e chega ao navegador como asset do Vite
 * (`?url`): não entra no bundle e ganha hash no nome, então o cache é por
 * conteúdo. Neste passo o módulo só carrega e publica a contagem; desenhar é o
 * passo 2, e ele importa `malhaPronta()` daqui.
 *
 * Contrato de medição (`docs/medicao-do-mapa.md`, `tests/medicoes/malha.mjs`):
 *   window.__malha = { poligonos: 78, semComarca: 9 }
 *
 * `semComarca` sai do cruzamento com os códigos IBGE que o Blade injeta em
 * `#malha-dados`, vindos de `comarcas.codigo_ibge` — o banco é a verdade, não
 * uma constante no JS. Lista vazia é estado legítimo (base sem comarca com
 * código); **chave ausente** é erro de montagem da página e falha alto.
 */

const CONFIG = document.getElementById('malha-dados');

async function carregar() {
    if (!CONFIG) {
        throw new Error('malha: #malha-dados ausente na página');
    }

    const { comarcas } = JSON.parse(CONFIG.textContent);

    if (!Array.isArray(comarcas)) {
        throw new Error('malha: #malha-dados sem a lista de códigos IBGE das comarcas');
    }

    const resposta = await fetch(urlMalha);

    if (!resposta.ok) {
        throw new Error(`malha: HTTP ${resposta.status} em ${urlMalha}`);
    }

    const geo = await resposta.json();
    const comCodigo = new Set(comarcas);

    window.__malha = {
        poligonos: geo.features.length,
        semComarca: geo.features.filter((f) => !comCodigo.has(f.properties.codarea)).length,
    };

    return geo;
}

let promessa = null;

/** Carrega a malha uma vez por página e devolve o GeoJSON. */
export function malhaPronta() {
    promessa ??= carregar();

    return promessa;
}

malhaPronta().catch((erro) => {
    // Sem `window.__malha` a régua acusa "malha ausente"; aqui fica o motivo.
    console.error(erro);
});
