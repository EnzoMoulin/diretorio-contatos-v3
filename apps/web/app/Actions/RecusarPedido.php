<?php

namespace App\Actions;

use App\Models\Auditoria;
use App\Models\Pedido;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Recusar um pedido exige motivo — o mesmo que o CHECK `pedidos_recusa_motivo`
 * cobra do banco. O motivo fica no pedido para quem consultar depois; o v3.0
 * ainda não tem canal de saída de e-mail, então nada é enviado à pessoa.
 * Quem decide é o ADMIN ativo (Policy `decidir`).
 */
final class RecusarPedido
{
    public function executar(Pedido $pedido, string $motivo, Usuario $ator): Pedido
    {
        Gate::forUser($ator)->authorize('decidir', $pedido);

        $motivo = trim((string) preg_replace('/\s+/u', ' ', $motivo));

        if ($motivo === '') {
            throw new DomainException('Informe o motivo da recusa.');
        }

        if (mb_strlen($motivo) > 500) {
            throw new DomainException('O motivo da recusa tem no máximo 500 caracteres.');
        }

        return DB::transaction(function () use ($pedido, $motivo, $ator): Pedido {
            if ($pedido->status !== 'pendente') {
                throw new DomainException("O pedido #{$pedido->id} já foi decidido ({$pedido->status}).");
            }

            $pedido->forceFill([
                'status' => 'recusado',
                'motivo_recusa' => $motivo,
                'decidido_por' => $ator->id,
                'decidido_em' => now(),
            ])->save();

            Auditoria::registrar(
                $ator->id,
                'pedido.recusado',
                'pedido',
                (string) $pedido->id,
                ['status' => 'pendente', 'motivo_recusa' => ''],
                ['status' => 'recusado', 'motivo_recusa' => $motivo],
            );

            return $pedido->refresh();
        });
    }
}
