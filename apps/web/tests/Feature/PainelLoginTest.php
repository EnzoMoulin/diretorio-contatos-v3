<?php

use App\Filament\Auth\Login;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('abre a entrada do painel com a identidade do Ramal', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('class="ramal-login"', false)
        ->assertSee('Acesso à gestão')
        ->assertSee('Entrar no painel')
        ->assertSee('O contato certo,')
        ->assertSee('na comarca certa.')
        ->assertSee('malha-es.svg', false)
        ->assertSee('Fonte: IBGE — malha municipal do Espírito Santo (ES)')
        ->assertSee('Voltar para a consulta')
        ->assertSee('href="'.url('/').'"', false)
        ->assertSee('Acesso restrito')
        ->assertSee('Mudar para o tema claro')
        ->assertSee('aria-label="Mostrar senha"', false)
        ->assertSee('wire:submit="authenticate"', false)
        ->assertSee('wire:model="data.email"', false)
        ->assertSee('wire:model="data.password"', false);
});

it('entra no painel pelo login do Ramal', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = Usuario::factory()->admin()->create();

    Livewire::test(Login::class)
        ->fillForm([
            'email' => $admin->email,
            'password' => 'password',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticated();
});

it('avisa no topo do formulário quando as credenciais não conferem', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $admin = Usuario::factory()->admin()->create();

    Livewire::test(Login::class)
        ->fillForm([
            'email' => $admin->email,
            'password' => 'outra-senha',
        ])
        ->call('authenticate')
        ->assertHasErrors('credenciais')
        ->assertSee('E-mail ou senha incorretos. Confira os dados e tente novamente.');

    $this->assertGuest();
});

it('pede e-mail e senha em português quando os campos ficam vazios', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(Login::class)
        ->call('authenticate')
        ->assertHasFormErrors(['email', 'password'])
        ->assertSee('Informe seu e-mail.')
        ->assertSee('Informe sua senha.');

    $this->assertGuest();
});
