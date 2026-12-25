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
     * O catálogo nasce do seed; o painel edita e arquiva, não cria nem apaga.
     */
    public function create(Usuario $usuario): bool
    {
        return false;
    }

    public function update(Usuario $usuario, Comarca|Local|No|Contato|TelefoneUtil $alvo): bool
    {
        return $this->editar($usuario, $alvo);
    }

    public function delete(Usuario $usuario, Comarca|Local|No|Contato|TelefoneUtil $alvo): bool
    {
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
