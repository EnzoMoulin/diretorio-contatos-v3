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
        ->assertSee('class="selo rl-selo"', false)
        ->assertSee('malha-es.svg', false)
        ->assertSee('Fonte: IBGE — malha municipal do Espírito Santo (ES)')
        ->assertSee('Voltar para a consulta')
        ->assertSee('href="'.url('/').'"', false)
        ->assertSee('Acesso restrito')
        ->assertSee('Mudar para o tema claro')
        ->assertSee('aria-label="Mostrar senha"', false)
        ->assertSee('method="post"', false)
        ->assertSee('wire:submit="authenticate"', false)
        ->assertSee('wire:model="data.email"', false)
        ->assertSee('wire:model="data.password"', false);
});

it('pede o favicon do painel em caminho relativo, para não cair em conteúdo misturado', function () {
    // `asset('favicon.svg')` montava `http://.../favicon.svg` com o APP_URL de
    // produção e o Chromium bloqueava o ícone na página https.
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('<link rel="icon" href="/favicon.svg"', false)
        ->assertDontSee('http://localhost/favicon.svg', false);
});

it('entrega o JavaScript do Livewire que o login e o olho da senha usam', function () {
    // Sem este script o `wire:submit` não intercepta o formulário: vira GET
    // nativo (e-mail, senha e remember na URL) e o Alpine do olhinho não liga.
    // A falha de produção foi o nginx responder 404 à rota `.js`; aqui se
    // prende que a rota existe e sai como JavaScript, e o job da imagem em
    // `testes.yml` repete a medição atravessando o nginx.
    $html = $this->get('/admin/login')->assertOk()->getContent();
    preg_match('/<script[^>]+src="([^"]*\/livewire-[a-z0-9]+\/livewire(?:\.min)?\.js[^"]*)"/', $html, $achado);

    expect($achado[1] ?? null)->not->toBeNull('a página não referencia o JavaScript do Livewire');
    $caminho = parse_url(html_entity_decode($achado[1]), PHP_URL_PATH);

    $resposta = $this->get($caminho);
    $resposta->assertOk();
    expect($resposta->headers->get('content-type'))->toContain('javascript');
    // O Livewire devolve o dist por `response()->file()` (BinaryFileResponse):
    // o corpo não vem em `getContent()`, o tamanho sai do arquivo apontado.
    expect($resposta->baseResponse->getFile()->getSize())->toBeGreaterThan(50000);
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
