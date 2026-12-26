<?php

namespace App\Actions;

use App\Models\Auditoria;
use App\Models\Usuario;
use DomainException;

/**
 * Criar usuário é Action porque `papel` e `ativo` não são fillable. A senha
 * entra em texto e é hasheada pelo cast do model; o e-mail é normalizado em
 * minúsculas. `ativo` nasce verdadeiro, a menos que a tela de Usuários peça
 * criar já inativo.
 */
final class CriarUsuario
{
    public function executar(
        string $nome,
        string $email,
        string $senha,
        string $papel = 'EDITOR',
        ?Usuario $ator = null,
        bool $ativo = true,
    ): Usuario {
        $papel = strtoupper(trim($papel));

        if (! in_array($papel, Usuario::PAPEIS, true)) {
            throw new DomainException("Papel inválido: {$papel}.");
        }

        $usuario = new Usuario();
        $usuario->fill([
            'nome' => trim($nome),
            'email' => mb_strtolower(trim($email)),
            'senha' => $senha,
        ]);
        $usuario->papel = $papel;
        $usuario->ativo = $ativo;
        $usuario->save();

        Auditoria::registrar(
            $ator?->id,
            'usuario.criado',
            'usuario',
            $usuario->email,
            null,
            [
                'nome' => $usuario->nome,
                'email' => $usuario->email,
                'papel' => $usuario->papel,
                'ativo' => $usuario->ativo,
            ],
        );

        return $usuario;
    }
}
