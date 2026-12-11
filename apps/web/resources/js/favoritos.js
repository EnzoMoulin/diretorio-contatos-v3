// Favoritos de nó no navegador (fatia 3, passo 4 da #75).
//
// Chave única `ramal:favoritos`, valor `{v: 1, chaves: [...]}`. O que se guarda
// é a chave lógica (`FOR0001`, `UNI0027`), nunca id: é o código que a tela
// resolve em `/favoritos/dados`. A leitura aceita a lista crua que o protótipo
// gravava (`[]`) para não perder favorito de quem já usava o demo.
//
// O favorito é sempre de lugar, nunca de contato: contato muda de número, o
// nó permanece (plano §5.8).

const CHAVE = 'ramal:favoritos';
const VERSAO = 1;

export function lerFavoritos() {
    try {
        const bruto = JSON.parse(localStorage.getItem(CHAVE) || '[]');
        const lista = Array.isArray(bruto) ? bruto : bruto?.chaves;

        return Array.isArray(lista)
            ? lista.filter((chave) => typeof chave === 'string' && chave !== '')
            : [];
    } catch {
        return [];
    }
}

export function temFavorito(chave) {
    return lerFavoritos().includes(chave);
}

function gravar(chaves) {
    try {
        localStorage.setItem(CHAVE, JSON.stringify({ v: VERSAO, chaves }));
    } catch {
        // Navegador sem storage: a estrela não guarda. A tela já diz que a
        // lista vive no navegador; não fingimos que gravou.
    }

    window.dispatchEvent(new CustomEvent('favoritos:mudou'));
}

function alternar(chave) {
    const atuais = lerFavoritos();
    const tinha = atuais.includes(chave);

    gravar(tinha ? atuais.filter((item) => item !== chave) : [...atuais, chave]);

    return !tinha;
}

function pintar(botao, ativo) {
    const nome = botao.dataset.favoritoNome || 'este lugar';

    botao.setAttribute('aria-pressed', ativo ? 'true' : 'false');
    botao.setAttribute('aria-label', ativo ? `Remover ${nome} dos favoritos` : `Guardar ${nome} nos favoritos`);
    botao.title = ativo ? 'Remover dos favoritos' : 'Guardar nos favoritos';
}

/**
 * Liga as estrelas da página: pinta o estado guardado e alterna no clique.
 * Delegado no documento porque a lista de setores pode ser filtrada por
 * `x-show` — o botão continua o mesmo.
 */
export function ligarFavoritos() {
    const sincronizar = () => {
        document.querySelectorAll('[data-favorito]').forEach((botao) => {
            pintar(botao, temFavorito(botao.dataset.favorito));
        });
    };

    document.addEventListener('click', (evento) => {
        const botao = evento.target.closest('[data-favorito]');

        if (!botao) {
            return;
        }

        evento.preventDefault();
        alternar(botao.dataset.favorito);
        sincronizar();
    });

    window.addEventListener('favoritos:mudou', sincronizar);
    sincronizar();
}

/**
 * Tela `/favoritos`: lê o navegador e resolve os códigos no servidor.
 * A ordem da lista é a do navegador; código que não existe mais sai calado e a
 * nota diz quantos saíram.
 */
export function listaFavoritos(url) {
    return {
        url,
        pronto: false,
        erro: false,
        itens: [],
        naoExistem: 0,

        async carregar() {
            const chaves = lerFavoritos();

            if (chaves.length === 0) {
                this.pronto = true;

                return;
            }

            try {
                const resposta = await fetch(`${url}?chaves=${encodeURIComponent(chaves.join(','))}`, {
                    headers: { Accept: 'application/json' },
                });

                const dados = resposta.ok ? await resposta.json() : { favoritos: [] };
                this.itens = Array.isArray(dados.favoritos) ? dados.favoritos : [];
                this.naoExistem = chaves.length - this.itens.length;

                if (this.naoExistem > 0) {
                    gravar(this.itens.map((item) => item.chave));
                }
            } catch {
                this.erro = true;
                this.itens = [];
            } finally {
                this.pronto = true;
            }
        },

        remover(chave) {
            this.itens = this.itens.filter((item) => item.chave !== chave);
            gravar(this.itens.map((item) => item.chave));
        },

        get vazio() {
            return this.pronto && !this.erro && this.itens.length === 0;
        },
    };
}
