<?php

namespace App\Policies;

use App\Escopo\EscopoResolvido;
use App\Escopo\ResolvedorDeEscopo;
use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use App\Models\Pedido;
use App\Models\TelefoneUtil;
use App\Models\Usuario;

/**
 * Uma regra, dois usos: a mesma `EscopoResolvido` que responde `editar`
 * alimenta `Contato::editaveisPor()`. O papel decide se escreve; o escopo
 * decide onde.
 */
final class DiretorioPolicy
{
    public function __construct(private readonly ResolvedorDeEscopo $escopos)
    {
    }

    /**
     * Entrada no painel (`/admin`): usuário ativo, de qualquer papel. O que
     * cada papel enxerga e escreve continua nas regras abaixo e no escopo.
     */
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->ativo && in_array($usuario->papel, Usuario::PAPEIS, true);
    }

    /**
     * O catálogo de estrutura (comarca, local, nó) nasce do seed; o painel
     * edita e arquiva, não cria nem apaga. Contato e útil têm regra própria
     * (criarContato / criarUtil) e são os únicos recursos com página de criar.
     */
    public function create(Usuario $usuario): bool
    {
        return false;
    }

    /**
     * Criar contato: quem escreve e tem onde — o ADMIN (escopo total) ou o
     * gestor/editor com pelo menos um local ou nó. Sem esboço (o `canCreate`
     * do Resource) a pergunta é "pode criar em algum lugar"; com o esboço
     * (local/nó escolhidos no formulário) é a mesma regra de editar: o local
     * ou o nó tem de estar no escopo — o editor de nó só cria sob um nó que
     * cobre, nunca no contato do local.
     */
    public function criarContato(Usuario $usuario, ?Contato $esboco = null): bool
    {
        $escopo = $this->escopos->para($usuario);

        if (! $escopo->escreve) {
            return false;
        }

        if ($esboco === null) {
            return $escopo->tudo || $escopo->locais !== [] || $escopo->nos !== [];
        }

        return $this->cobre($escopo, $esboco);
    }

    /**
     * Criar telefone útil: o catálogo é global e sem dono no escopo, então só
     * o escopo total cria (ADMIN ativo), como o `admin_ids` do v2. O demo lê
     * e não escreve.
     */
    public function criarUtil(Usuario $usuario): bool
    {
        $escopo = $this->escopos->para($usuario);

        return $escopo->escreve && $escopo->tudo;
    }

    public function update(Usuario $usuario, Comarca|Local|No|Contato|TelefoneUtil $alvo): bool
    {
        return $this->editar($usuario, $alvo);
    }

    /**
     * Excluir pelo painel vale só para contato e útil: a linha sai do
     * diretório e deixa retrato no `historico`. Mesma regra da edição — quem
     * escreve no escopo que cobre a linha. Comarca, local e nó não se apagam.
     */
    public function delete(Usuario $usuario, Comarca|Local|No|Contato|TelefoneUtil $alvo): bool
    {
        if ($alvo instanceof Contato || $alvo instanceof TelefoneUtil) {
            return $this->editar($usuario, $alvo);
        }

        return false;
    }

    public function editar(Usuario $usuario, Comarca|Local|No|Contato|TelefoneUtil $alvo): bool
    {
        $escopo = $this->escopos->para($usuario);

        return $escopo->escreve && $this->cobre($escopo, $alvo);
    }

    /**
     * "✓ Conferi" usa a mesma regra da edição: papel que escreve e escopo que
     * cobre o contato. O demo lê tudo, mas não escreve — então não confere.
     */
    public function conferir(Usuario $usuario, Contato $alvo): bool
    {
        return $this->editar($usuario, $alvo);
    }

    /**
     * Decidir pedido (aprovar ou recusar) é do ADMIN ativo, e só dele: o
     * gestor e o editor vivem do escopo dado, não concedem escopo; o demo lê
     * a fila e não decide.
     */
    public function decidir(Usuario $usuario, Pedido $pedido): bool
    {
        return $usuario->ativo && $usuario->ehAdmin();
    }

    public function ver(Usuario $usuario, Comarca|Local|No|Contato|TelefoneUtil $alvo): bool
    {
        $escopo = $this->escopos->para($usuario);

        if ($escopo->vazio() && ! $escopo->tudo) {
            return false;
        }

        return $this->cobre($escopo, $alvo);
    }

    private function cobre(EscopoResolvido $escopo, Comarca|Local|No|Contato|TelefoneUtil $alvo): bool
    {
        if ($alvo instanceof TelefoneUtil) {
            return $escopo->tudo;
        }

        if ($alvo instanceof Comarca) {
            return $escopo->cobreComarca((int) $alvo->id);
        }

        if ($alvo instanceof Local) {
            return $escopo->cobreLocal((int) $alvo->id);
        }

        if ($alvo instanceof No) {
            return $escopo->cobreNo((int) $alvo->id);
        }

        return $escopo->cobreContato($alvo);
    }
}
