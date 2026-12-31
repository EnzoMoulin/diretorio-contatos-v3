<?php

namespace App\Actions;

use App\Models\Auditoria;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\Gate;

/**
 * Papel decide o que o usuário faz no painel. Trocar papel é ação de ADMIN na
 * tela de Usuários; a guarda daqui impede que o último ADMIN ativo seja
 * rebaixado — sem ele, ninguém mais abre Usuários nem decide pedidos. A
 * autorização é da Action (B-05): papel inválido continua rejeitado pelo
 * domínio antes de qualquer consulta de permissão.
 */
final class AlterarPapel
{
    public function executar(Usuario $usuario, string $papel, Usuario $ator): Usuario
    {
        $papel = strtoupper(trim($papel));

        if (! in_array($papel, Usuario::PAPEIS, true)) {
            throw new DomainException("Papel inválido: {$papel}.");
        }

        Gate::forUser($ator)->authorize('update', $usuario);

        $anterior = $usuario->papel;

        if ($anterior === $papel) {
            return $usuario;
        }

        if ($anterior === 'ADMIN' && $usuario->ativo && ! $this->haOutroAdminAtivo($usuario)) {
            throw new DomainException('O último administrador ativo não pode ser rebaixado.');
        }

        $usuario->papel = $papel;
        $usuario->save();

        Auditoria::registrar(
            $ator->id,
            'usuario.papel_alterado',
            'usuario',
            $usuario->email,
            ['papel' => $anterior],
            ['papel' => $papel],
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
