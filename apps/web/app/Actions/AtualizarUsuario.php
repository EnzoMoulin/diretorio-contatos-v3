<?php

namespace App\Actions;

use App\Models\Auditoria;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\Gate;

/**
 * Corrigir nome e e-mail de um usuário existente. É por aqui que o admin
 * conserta um e-mail antes do primeiro login; papel, situação e senha têm
 * Actions próprias. O e-mail é normalizado em minúsculas, como no `AprovarPedido`.
 *
 * A autorização (só ADMIN ativo) é da Action (B-05), depois das validações —
 * assim a mensagem de domínio chega a quem chama como antes.
 */
final class AtualizarUsuario
{
    public function executar(Usuario $usuario, string $nome, string $email, Usuario $ator): Usuario
    {
        $nome = trim($nome);
        $email = mb_strtolower(trim($email));

        if ($nome === '' || mb_strlen($nome) > 120) {
            throw new DomainException('Informe um nome de até 120 caracteres.');
        }

        if ($email === '' || mb_strlen($email) > 180 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException('Informe um e-mail válido.');
        }

        $repetido = Usuario::query()
            ->whereRaw('lower(email) = ?', [$email])
            ->whereKeyNot($usuario->getKey())
            ->exists();

        if ($repetido) {
            throw new DomainException("Já existe um usuário com o e-mail {$email}.");
        }

        Gate::forUser($ator)->authorize('update', $usuario);

        $antes = ['nome' => $usuario->nome, 'email' => $usuario->email];

        if ($antes['nome'] === $nome && $antes['email'] === $email) {
            return $usuario;
        }

        $usuario->fill(['nome' => $nome, 'email' => $email])->save();

        Auditoria::registrar(
            $ator->id,
            'usuario.atualizado',
            'usuario',
            $usuario->email,
            $antes,
            ['nome' => $usuario->nome, 'email' => $usuario->email],
        );

        return $usuario;
    }
}
