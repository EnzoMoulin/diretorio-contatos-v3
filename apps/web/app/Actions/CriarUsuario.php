<?php

namespace App\Actions;

use App\Models\Auditoria;
use App\Models\Usuario;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Criar usuário é Action porque `papel` e `ativo` não são fillable. A senha
 * entra em texto e é hasheada pelo cast do model; o e-mail é normalizado em
 * minúsculas. `ativo` nasce verdadeiro, a menos que a tela de Usuários peça
 * criar já inativo.
 *
 * Quem cria é o ADMIN ativo: a autorização vive aqui (B-05), não só na tela,
 * e roda depois das validações de dados — quem chama fora do painel recebe
 * `AuthorizationException`, não um erro de formulário.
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
        $nome = trim($nome);
        $email = mb_strtolower(trim($email));

        if (! in_array($papel, Usuario::PAPEIS, true)) {
            throw new DomainException("Papel inválido: {$papel}.");
        }

        if ($nome === '' || mb_strlen($nome) > 120) {
            throw new DomainException('Informe um nome de até 120 caracteres.');
        }

        if ($email === '' || mb_strlen($email) > 180 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException('Informe um e-mail válido.');
        }

        if (Usuario::query()->whereRaw('lower(email) = ?', [$email])->exists()) {
            throw new DomainException("Já existe um usuário com o e-mail {$email}.");
        }

        if ($ator === null) {
            throw new AuthorizationException('Esta ação exige um usuário administrador.');
        }

        Gate::forUser($ator)->authorize('create', Usuario::class);

        $usuario = new Usuario();
        $usuario->fill([
            'nome' => $nome,
            'email' => $email,
            'senha' => $senha,
        ]);
        $usuario->papel = $papel;
        $usuario->ativo = $ativo;
        $usuario->save();

        Auditoria::registrar(
            $ator->id,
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
