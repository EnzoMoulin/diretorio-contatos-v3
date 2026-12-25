<?php

use App\Models\Comarca;
use App\Models\Local;
use App\Models\Pedido;
use Database\Seeders\PedidoSeeder;

it('semeia dois pedidos pendentes sintéticos e não duplica na segunda passada', function () {
    $comarca = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    Local::factory()->create(['chave' => 'FOR0001', 'comarca_id' => $comarca->id]);

    $this->seed(PedidoSeeder::class);

    $pedidos = Pedido::query()->orderBy('id')->get();

    expect($pedidos)->toHaveCount(2)
        ->and($pedidos->pluck('status')->unique()->all())->toBe(['pendente'])
        ->and($pedidos->pluck('email')->all())->toBe([
            'marina.alves@exemplo.jus.br',
            'rafael.gomes@exemplo.jus.br',
        ])
        ->and($pedidos->pluck('nivel')->all())->toBe(['comarca', 'local'])
        ->and($pedidos->pluck('alvo_chave')->all())->toBe(['MUN0001', 'FOR0001']);

    $this->seed(PedidoSeeder::class);

    expect(Pedido::query()->count())->toBe(2);
});

it('não semeia nada com o banco vazio e não mexe em pedido real', function () {
    $this->seed(PedidoSeeder::class);

    expect(Pedido::query()->count())->toBe(0);

    Comarca::factory()->create(['chave' => 'MUN0002']);

    $real = Pedido::factory()->create(['email' => 'real@exemplo.jus.br', 'alvo_chave' => 'MUN0002']);

    $this->seed(PedidoSeeder::class);

    expect(Pedido::query()->pluck('id')->all())->toBe([$real->id]);
});
