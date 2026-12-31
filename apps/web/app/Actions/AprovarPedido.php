<?php

namespace App\Actions;

use App\Models\Auditoria;
use App\Models\Pedido;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Aprovar um pedido: vincula o pedido ao usuário do pedido — pelo
 * `usuario_id` quando veio de sessão e o e-mail confere, senão pelo e-mail;
 * sem conta, cria um EDITOR ativo com senha aleatória — e concede o escopo
 * pedido pela `ConcederAcesso`, a única porta para `acessos`. Pedido sem
 * `alvo_chave` (acesso amplo) só liga a conta, sem escopo.
 *
 * Quem decide é o ADMIN ativo (Policy `decidir`); o demo lê a fila, não
 * aprova. Cada escrita deixa o seu rastro em `auditoria` — usuário criado,
 * acesso concedido e o pedido aprovado.
 */
final class AprovarPedido
{
    public function __construct(
        private readonly ConcederAcesso $conceder,
        private readonly CriarUsuario $criarUsuario,
    ) {
    }

    public function executar(Pedido $pedido, Usuario $ator): Pedido
    {
        Gate::forUser($ator)->authorize('decidir', $pedido);

        return DB::transaction(function () use ($pedido, $ator): Pedido {
            // Recarrega a linha com trava: duas aprovações simultâneas do mesmo
            // pedido serializam aqui e a segunda vê o status já decidido, em vez
            // de criar outro usuário/acesso ou estourar a unicidade.
            $atual = Pedido::query()->lockForUpdate()->findOrFail($pedido->id);

            if ($atual->status !== 'pendente') {
                throw new DomainException("O pedido #{$atual->id} já foi decidido ({$atual->status}).");
            }

            $usuario = $this->usuarioExistente($atual) ?? $this->criarUsuario($atual, $ator);

            if ($atual->alvo_chave !== null) {
                $this->conceder->executar($usuario, $atual->nivel, $atual->alvo_chave, $ator);
            }

            $atual->forceFill([
                'status' => 'aprovado',
                'usuario_id' => $usuario->id,
                'motivo_recusa' => '',
                'decidido_por' => $ator->id,
                'decidido_em' => now(),
            ])->save();

            Auditoria::registrar(
                $ator->id,
                'pedido.aprovado',
                'pedido',
                (string) $atual->id,
                ['status' => 'pendente'],
                [
                    'status' => 'aprovado',
                    'usuario_id' => $usuario->id,
                    'nivel' => $atual->nivel,
                    'alvo_chave' => $atual->alvo_chave,
                ],
            );

            return $atual->refresh();
        });
    }

    private function usuarioExistente(Pedido $pedido): ?Usuario
    {
        $email = mb_strtolower(trim($pedido->email));

        if ($pedido->usuario_id !== null) {
            $usuario = Usuario::query()->find($pedido->usuario_id);

            if ($usuario !== null && mb_strtolower($usuario->email) === $email) {
                return $usuario;
            }
        }

        return Usuario::query()->whereRaw('lower(email) = ?', [$email])->first();
    }

    private function criarUsuario(Pedido $pedido, Usuario $ator): Usuario
    {
        // A conta nasce com senha aleatória e inutilizável, como no v2 (lá a
        // conta só nascia pelo OAuth): o ADMIN define a senha depois na tela de
        // Usuários, pela Action `DefinirSenha`. A criação passa pela Action
        // injetada (B-11), com validação e autorização no mesmo caminho.
        return $this->criarUsuario->executar(
            nome: $pedido->nome,
            email: mb_strtolower(trim($pedido->email)),
            senha: Str::password(64),
            papel: 'EDITOR',
            ator: $ator,
        );
    }
}
