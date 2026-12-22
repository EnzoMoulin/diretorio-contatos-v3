/**
 * Menu da ficha A4 (19/12/2026; folha da comarca em 22/12/2026): o botão
 * "Imprimir/Salvar PDF" do local (e o da comarca) continua imprimindo a folha
 * inteira num clique; a seta ao lado abre um `<details>` com "Todos os canais"
 * e um item por canal existente.
 *
 * O elemento é nativo — abre e fecha com teclado e sem JavaScript. Aqui ficam
 * o clique fora, o Esc e o posicionamento do painel: na gaveta do celular o
 * menu abriria cortado pela borda de baixo, então o painel vira `position:
 * fixed` preso à seta e escolhe o lado (abaixo ou acima) com mais espaço.
 */
const DISTANCIA = 6;
const MARGEM = 8;

function posicionar(menu) {
    const painel = menu.querySelector('.menu-impressao-painel');
    const gatilho = menu.querySelector('summary');

    if (!painel || !gatilho) {
        return;
    }

    painel.classList.add('menu-impressao-painel--fixo');
    painel.style.maxHeight = '';
    painel.style.overflowY = '';

    const largura = painel.offsetWidth;
    const altura = painel.offsetHeight;
    const alvo = gatilho.getBoundingClientRect();
    const abaixo = window.innerHeight - alvo.bottom - DISTANCIA - MARGEM;
    const acima = alvo.top - DISTANCIA - MARGEM;
    const abreAbaixo = altura <= abaixo || abaixo >= acima;
    const disponivel = Math.max(0, abreAbaixo ? abaixo : acima);
    const visivel = Math.min(altura, disponivel);
    const cabe = altura <= disponivel;
    const esquerda = Math.min(
        Math.max(MARGEM, alvo.right - largura),
        Math.max(MARGEM, window.innerWidth - largura - MARGEM),
    );

    painel.style.left = `${Math.round(esquerda)}px`;
    painel.style.top = `${Math.round(
        abreAbaixo ? alvo.bottom + DISTANCIA : Math.max(MARGEM, alvo.top - DISTANCIA - visivel),
    )}px`;
    painel.style.maxHeight = cabe ? '' : `${Math.max(80, Math.round(disponivel - 2))}px`;
    painel.style.overflowY = cabe ? '' : 'auto';
}

function soltar(menu) {
    const painel = menu.querySelector('.menu-impressao-painel');

    if (!painel) {
        return;
    }

    painel.classList.remove('menu-impressao-painel--fixo');
    painel.style.left = '';
    painel.style.top = '';
    painel.style.maxHeight = '';
    painel.style.overflowY = '';
}

export function ligarMenuImpressao() {
    const menus = document.querySelectorAll('details[data-menu-impressao]');

    if (!menus.length) {
        return;
    }

    menus.forEach((menu) => {
        menu.addEventListener('toggle', () => {
            if (menu.open) {
                posicionar(menu);
            } else {
                soltar(menu);
            }
        });
    });

    const reposicionar = () => {
        menus.forEach((menu) => {
            if (menu.open) {
                posicionar(menu);
            }
        });
    };

    window.addEventListener('resize', reposicionar);
    window.addEventListener('scroll', reposicionar, true);

    document.addEventListener('click', (evento) => {
        menus.forEach((menu) => {
            if (menu.open && !menu.contains(evento.target)) {
                menu.open = false;
            }
        });
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') {
            return;
        }

        menus.forEach((menu) => {
            if (!menu.open) {
                return;
            }

            menu.open = false;
            menu.querySelector('summary')?.focus();
        });
    });
}
