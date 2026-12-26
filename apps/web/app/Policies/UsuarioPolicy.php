<?php

namespace App\Policies;

use App\Models\Usuario;

/**
 * Tela de Usuários (`/admin/usuarios`): qualquer usuário ativo do painel vê a
 * lista — o demo lê, como em todo o Controle —, mas criar, alterar papel e
 * situação e definir senha é só do ADMIN ativo. Não há excluir: conta se
 * desativa (`DefinirAtivo`), nunca se apaga, porque a auditoria aponta para ela.
 */
final class UsuarioPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->ativo && in_array($usuario->papel, Usuario::PAPEIS, true);
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->ativo && $usuario->ehAdmin();
    }

    public function update(Usuario $usuario, Usuario $alvo): bool
    {
        return $usuario->ativo && $usuario->ehAdmin();
    }
}
