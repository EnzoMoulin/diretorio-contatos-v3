<?php

namespace Database\Factories;

use App\Models\Pedido;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pedido> */
class PedidoFactory extends Factory
{
    protected $model = Pedido::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'motivo' => 'Atualizo os contatos do meu fórum.',
            'nivel' => 'comarca',
            'alvo_chave' => 'MUN0001',
            'status' => 'pendente',
        ];
    }

    public function aprovado(): static
    {
        return $this->state([
            'status' => 'aprovado',
            'decidido_em' => now(),
        ]);
    }

    public function recusado(string $motivo = 'Escopo errado'): static
    {
        return $this->state([
            'status' => 'recusado',
            'motivo_recusa' => $motivo,
            'decidido_em' => now(),
        ]);
    }
}
