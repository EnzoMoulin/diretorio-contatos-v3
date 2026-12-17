<?php

use App\Models\Local;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('diz no botão de tema o estado atual e o que o clique faz', function () {
    Local::factory()->sede()->create();

    $this->get('/')
        ->assertOk()
        ->assertSee('class="botao-tema"', false)
        ->assertSee('data-tema-botao', false)
        // O rótulo acessível nomeia a opção e o `aria-pressed` diz se está
        // ligada; a dica (::after) mostra o estado em uso e a ação do clique.
        ->assertSee('aria-label="Tema claro"', false)
        ->assertSee('aria-pressed="false"', false)
        ->assertSee('data-dica="Tema escuro&#10;Clique para mudar para o tema claro"', false);
});
