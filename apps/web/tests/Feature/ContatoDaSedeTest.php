<?php

use App\Escopo\ResolvedorDeEscopo;
use App\Filament\Resources\Contatos\Schemas\ContatoForm;
use App\Models\Local;
use App\Models\Usuario;
use ReflectionMethod;

it('monta as opções de local com a Sede, que não tem comarca', function () {
    $sede = Local::factory()->sede()->create(['nome' => 'Estrutura Central']);
    $admin = Usuario::factory()->admin()->create();

    $metodo = new ReflectionMethod(ContatoForm::class, 'opcoesDeLocal');
    $metodo->setAccessible(true);

    $opcoes = $metodo->invoke(null, app(ResolvedorDeEscopo::class)->para($admin));

    expect($opcoes)->toHaveKey($sede->id)
        ->and($opcoes[$sede->id])->toBe('Sede — Estrutura Central');

    $this->actingAs($admin)
        ->get('/admin/contatos/create')
        ->assertOk();
});
