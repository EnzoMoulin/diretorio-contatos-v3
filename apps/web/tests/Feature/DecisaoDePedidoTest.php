<?php

use App\Actions\AprovarPedido;
use App\Actions\ConcederAcesso;
use App\Models\Acesso;
use App\Models\Auditoria;
use App\Models\Comarca;
use App\Models\Pedido;
use App\Models\Usuario;
use DomainException;

it('não aprova duas vezes o mesmo pedido e mantém uma única auditoria', function () {
    Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Serra']);
    $admin = Usuario::factory()->admin()->create();
    $pedido = Pedido::factory()->create([
        'nome' => 'Beltrana',
        'email' => 'beltrana@exemplo.com',
    ]);

    $acao = app(AprovarPedido::class);
    $aprovado = $acao->executar($pedido, $admin);

    expect($aprovado->status)->toBe('aprovado');

    expect(fn () => $acao->executar($pedido, $admin))
        ->toThrow(DomainException::class);

    expect(Auditoria::query()
        ->where('acao', 'pedido.aprovado')
        ->where('entidade_chave', (string) $pedido->id)
        ->count())->toBe(1);
    expect(Usuario::query()->where('email', 'beltrana@exemplo.com')->count())->toBe(1);
});

it('concede o mesmo acesso uma vez só e permanece idempotente', function () {
    Comarca::factory()->create(['chave' => 'MUN0001']);
    $admin = Usuario::factory()->admin()->create();
    $usuario = Usuario::factory()->create();

    $acao = app(ConcederAcesso::class);
    $primeiro = $acao->executar($usuario, 'comarca', 'MUN0001', $admin);
    $segundo = $acao->executar($usuario, 'comarca', 'MUN0001', $admin);

    expect($segundo->id)->toBe($primeiro->id);
    expect(Acesso::query()->where('usuario_id', $usuario->id)->count())->toBe(1);
    expect(Auditoria::query()
        ->where('acao', 'acesso.concedido')
        ->where('entidade_chave', 'comarca:MUN0001')
        ->count())->toBe(1);
});
