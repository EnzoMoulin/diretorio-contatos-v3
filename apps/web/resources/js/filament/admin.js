/* Fontes do produto no painel: as mesmas famílias e cortes do site público,
   empacotadas pelo Vite via Fontsource — nada de CDN (OFL 1.1). O tema do
   Filament (theme.css) só aponta as variáveis para estas famílias. */
import '@fontsource/space-grotesk/latin-400.css';
import '@fontsource/space-grotesk/latin-500.css';
import '@fontsource/space-grotesk/latin-600.css';
import '@fontsource/jetbrains-mono/latin-400.css';
import '@fontsource/jetbrains-mono/latin-500.css';

/* Tema compartilhado com a consulta (27/12/2026)

   A consulta guarda a escolha em `localStorage['ramal:tema']` (escuro é o
   padrão; o claro só entra pela escolha gravada). O painel guarda a dele em
   `filament:theme:mode` e só aplica a classe `.dark` quando o Alpine inicia.
   Aqui os dois viram uma coisa só: antes de o Alpine iniciar, o valor já
   resolvido entra na chave do Filament (com o escuro como padrão, o mesmo do
   site) e qualquer troca no seletor do painel grava também em `ramal:tema`.
   Assim quem escolheu claro na consulta entra no painel claro e vice-versa. */
const CHAVE_SITE = 'ramal:tema';
const CHAVE_PAINEL = 'filament:theme:mode';

const lerTema = (chave) => {
    try {
        return localStorage.getItem(chave);
    } catch (erro) {
        return null;
    }
};

const gravarTema = (chave, valor) => {
    try {
        localStorage.setItem(chave, valor);
    } catch (erro) {
        /* navegador sem storage: a escolha vale só nesta página */
    }
};

const noSite = lerTema(CHAVE_SITE);
const noPainel = lerTema(CHAVE_PAINEL);
const inicial = noSite === 'light' || noSite === 'dark'
    ? noSite
    : (noPainel === 'light' || noPainel === 'dark' ? noPainel : 'dark');

gravarTema(CHAVE_PAINEL, inicial);

const sistemaEscuro = window.matchMedia('(prefers-color-scheme: dark)');

window.addEventListener('theme-changed', (evento) => {
    const escolha = evento.detail;
    const tema = escolha === 'system'
        ? (sistemaEscuro.matches ? 'dark' : 'light')
        : escolha;

    if (tema === 'light' || tema === 'dark') {
        gravarTema(CHAVE_SITE, tema);
    }
});

sistemaEscuro.addEventListener('change', (evento) => {
    if (lerTema(CHAVE_PAINEL) === 'system') {
        gravarTema(CHAVE_SITE, evento.matches ? 'dark' : 'light');
    }
});
