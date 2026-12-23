import Alpine from 'alpinejs';
import { ligarPaleta } from './paleta';
import { navegacao } from './navegacao';
import { ligarBuscaTeclado } from './busca';
import { ligarBalcao } from './balcao';
import { ligarCopiar } from './copiar';
import { ligarCompartilhar } from './compartilhar';
import { ligarFavoritos, listaFavoritos } from './favoritos';
import { ligarTema } from './tema';
import { ligarFolha } from './folha';
import { ligarMenuImpressao } from './impressao';
import { ligarPerto } from './perto';
import { ligarLimparCampos } from './limpar';
import { ligarSugestoesBusca } from './sugestoes-busca';
import { guardarRecente } from './recentes';
import { ligarVoltarTopo } from './voltar-topo';

// Tipografia do produto: Space Grotesk (texto e títulos) e JetBrains Mono
// (números, ramais e rótulos). Auto-hospedadas via Fontsource — sem CDN, OFL 1.1.
import '@fontsource/space-grotesk/latin-400.css';
import '@fontsource/space-grotesk/latin-500.css';
import '@fontsource/space-grotesk/latin-600.css';
import '@fontsource/jetbrains-mono/latin-400.css';
import '@fontsource/jetbrains-mono/latin-500.css';

window.Alpine = Alpine;

// Cópia delegada: vale para a listagem por canal e para a página do local.
ligarCopiar();

// Compartilhar da ficha do contato: `navigator.share` ou cópia do link.
ligarCompartilhar();

// Ctrl/⌘ K abre a paleta de busca rápida (item 10). Atalho conveniente,
// nunca o único caminho: o campo do topo e a busca completa continuam lá.
ligarPaleta();

// ↑/↓ percorrem os resultados da busca; Esc limpa/volta ao campo.
ligarBuscaTeclado();

// Modo balcão: o campo nasce focado e com o termo selecionado.
ligarBalcao();

// Favoritos (fatia 3, passo 4): estrela delegada em toda página e a lista
// que resolve os códigos guardados no navegador.
Alpine.data('listaFavoritos', listaFavoritos);
ligarFavoritos();

// Gaveta de navegação (celular): o diálogo prende o foco e o devolve ao
// botão de menu ao fechar.
Alpine.data('navegacao', navegacao);

// Fatia 4: alternador de tema, folha de três alturas no celular e o atalho
// "Perto de mim" pelo GPS. Os três são progressivos: sem JS, o tema é o
// escuro, a folha é a de 56 dvh e o CEP continua no painel.
ligarTema();
ligarFolha();
ligarMenuImpressao();
ligarPerto();
ligarLimparCampos();
ligarSugestoesBusca();

const buscaDaPagina = document.getElementById('busca-q');
if (buscaDaPagina instanceof HTMLInputElement) {
    guardarRecente(buscaDaPagina.value);
}

ligarVoltarTopo();

Alpine.start();
