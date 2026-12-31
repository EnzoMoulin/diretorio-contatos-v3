<?php

namespace App\Actions;

use App\Models\Auditoria;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\Gate;

/**
 * Ativar ou desativar um usuário. Conta inativa não entra no painel; a guarda
 * impede desativar o último ADMIN ativo, o que deixaria o painel sem quem
 * decide pedidos e define senhas. A autorização (só ADMIN ativo) é da própria
 * Action (B-05).
 */
final class DefinirAtivo
{
    public function executar(Usuario $usuario, bool $ativo, Usuario $ator): Usuario
    {
        Gate::forUser($ator)->authorize('update', $usuario);

        $anterior = $usuario->ativo;

        if ($anterior === $ativo) {
            return $usuario;
        }

        if (! $ativo && $usuario->papel === 'ADMIN' && ! $this->haOutroAdminAtivo($usuario)) {
            throw new DomainException('O último administrador ativo não pode ser desativado.');
        }

        $usuario->ativo = $ativo;
        $usuario->save();

        Auditoria::registrar(
            $ator->id,
            'usuario.ativo_alterado',
            'usuario',
            $usuario->email,
            ['ativo' => $anterior],
            ['ativo' => $ativo],
        );

        return $usuario;
    }

    private function haOutroAdminAtivo(Usuario $usuario): bool
    {
        return Usuario::query()
            ->whereKeyNot($usuario->getKey())
            ->where('ativo', true)
            ->where('papel', 'ADMIN')
            ->exists();
    }
}
