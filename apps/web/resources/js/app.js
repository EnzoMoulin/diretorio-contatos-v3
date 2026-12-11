import Alpine from 'alpinejs';
import { ligarAtalhoBusca } from './atalho';
import { ligarCopiar } from './copiar';
import { ligarCompartilhar } from './compartilhar';
import { ligarFavoritos, listaFavoritos } from './favoritos';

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

// Ctrl/⌘ K foca a busca. Atalho conveniente, nunca o único caminho.
ligarAtalhoBusca();

// Favoritos (fatia 3, passo 4): estrela delegada em toda página e a lista
// que resolve os códigos guardados no navegador.
Alpine.data('listaFavoritos', listaFavoritos);
ligarFavoritos();

Alpine.start();
