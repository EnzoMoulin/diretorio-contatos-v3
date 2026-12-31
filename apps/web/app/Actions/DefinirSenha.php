<?php

namespace App\Actions;

use App\Models\Auditoria;
use App\Models\Usuario;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Definir a senha de um usuário — a primeira, quando o admin cria a conta pela
 * tela de Usuários, ou uma nova, para quem esqueceu. A senha entra em texto e o
 * cast do model guarda o hash; a auditoria registra que a senha foi definida,
 * nunca o valor nem o hash.
 *
 * Só ADMIN ativo troca senha alheia; a autorização é da Action (B-05), depois
 * da validação do tamanho (um ator nulo não passa na Policy).
 */
final class DefinirSenha
{
    public function executar(Usuario $usuario, string $senha, ?Usuario $ator = null): Usuario
    {
        if (mb_strlen($senha) < 8) {
            throw new DomainException('A senha precisa de pelo menos 8 caracteres.');
        }

        // O bcrypt só usa os 72 primeiros bytes; acima disso, o resto seria ignorado.
        if (strlen($senha) > 72) {
            throw new DomainException('A senha não pode passar de 72 bytes.');
        }

        if ($ator === null) {
            throw new AuthorizationException('Esta ação exige um usuário administrador.');
        }

        Gate::forUser($ator)->authorize('update', $usuario);

        $usuario->senha = $senha;
        $usuario->save();

        Auditoria::registrar(
            $ator->id,
            'usuario.senha_definida',
            'usuario',
            $usuario->email,
            null,
            ['senha' => 'definida'],
        );

        return $usuario;
    }
}
