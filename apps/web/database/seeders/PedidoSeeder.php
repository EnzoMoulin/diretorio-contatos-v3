<?php

namespace Database\Seeders;

use App\Models\Comarca;
use App\Models\Local;
use App\Models\Pedido;
use Illuminate\Database\Seeder;

/**
 * Pedidos sintéticos da demo — decisão de 11/12/2026: "as Solicitações sobem
 * com pedidos sintéticos, para a tela não nascer vazia". Só grava quando
 * `pedidos` está vazia: rodar de novo não duplica nem mexe em pedido real.
 * Sem comarca (ou sem local) no banco, o pedido do nível não é semeado.
 */
class PedidoSeeder extends Seeder
{
    public function run(): void
    {
        if (Pedido::query()->exists()) {
            return;
        }

        $comarca = Comarca::query()->where('chave', '!=', 'MUN0000')->orderBy('chave')->first();

        if ($comarca !== null) {
            Pedido::query()->create([
                'nome' => 'Marina Alves',
                'email' => 'marina.alves@exemplo.jus.br',
                'motivo' => 'Atualizo os ramais e os contatos do fórum da minha comarca.',
                'nivel' => 'comarca',
                'alvo_chave' => $comarca->chave,
            ]);
        }

        $local = Local::query()->whereNotNull('comarca_id')->orderBy('chave')->first();

        if ($local !== null) {
            Pedido::query()->create([
                'nome' => 'Rafael Gomes',
                'email' => 'rafael.gomes@exemplo.jus.br',
                'motivo' => 'Sou responsável pelo cadastro de contatos do meu local e preciso corrigir os ramais.',
                'nivel' => 'local',
                'alvo_chave' => $local->chave,
            ]);
        }
    }
}
