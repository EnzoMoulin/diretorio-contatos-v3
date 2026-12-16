// Gaveta de navegação (celular): modal com foco preso e devolvido.
//
// Abrir move o foco para o próprio diálogo (`tabindex="-1"`), não para o
// campo de busca — no celular o teclado subiria junto com o menu. Tab e
// Shift+Tab circulam só pelos controles da gaveta, e fechar devolve o foco
// ao botão que abriu. Sem JS o botão não abre: o Alpine controla a
// visibilidade, então não há estado a preservar além do menu fechado.
export function navegacao() {
    return {
        menu: false,
        gatilho: null,

        abrir(evento) {
            this.gatilho = evento?.currentTarget ?? document.activeElement;
            this.menu = true;
            this.$nextTick(() => document.getElementById('gaveta')?.focus());
        },

        fechar() {
            this.menu = false;
            this.$nextTick(() => this.gatilho?.focus?.());
        },

        prender(evento) {
            const focaveis = [...this.$el.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
            )].filter((el) => el.offsetParent !== null);

            if (focaveis.length === 0) {
                evento.preventDefault();
                return;
            }

            const primeiro = focaveis[0];
            const ultimo = focaveis[focaveis.length - 1];

            if (evento.shiftKey && (document.activeElement === primeiro || document.activeElement === this.$el)) {
                evento.preventDefault();
                ultimo.focus();
            } else if (!evento.shiftKey && document.activeElement === ultimo) {
                evento.preventDefault();
                primeiro.focus();
            }
        },
    };
}
