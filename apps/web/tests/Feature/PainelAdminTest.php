<?php

use App\Actions\ConcederAcesso;
use App\Filament\Auth\Login;
use App\Filament\Resources\Comarcas\ComarcaResource;
use App\Filament\Resources\Uteis\UtilResource;
use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use App\Models\TelefoneUtil;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Livewire\Livewire;

/**
 * A sidebar que o Filament monta para o usuário autenticado: cada grupo
 * (`null` = bloco sem rótulo) com os rótulos dos itens, na ordem.
 *
 * @return list<array{grupo: ?string, itens: list<?string>}>
 */
function sidebarDoPainel(): array
{
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $texto = fn (string|Htmlable|null $rotulo): ?string => $rotulo instanceof Htmlable ? $rotulo->toHtml() : $rotulo;

    return collect(Filament::getPanel('admin')->getNavigation())
        ->map(fn ($grupo) => [
            'grupo' => $texto($grupo->getLabel()),
            'itens' => collect($grupo->getItems())
                ->map(fn ($item) => $texto($item->getLabel()))
                ->values()
                ->all(),
        ])
        ->values()
        ->all();
}

it('manda visitante para o login do painel', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/login')->assertOk();
});

it('só deixa entrar no painel quem está ativo', function () {
    $painel = Filament::getPanel('admin');
    $ativo = Usuario::factory()->admin()->create();
    $inativo = Usuario::factory()->admin()->inativo()->create();

    expect($ativo->canAccessPanel($painel))->toBeTrue()
        ->and($inativo->canAccessPanel($painel))->toBeFalse();
});

it('nega o painel ao usuário inativo mesmo com sessão aberta', function () {
    $inativo = Usuario::factory()->admin()->inativo()->create();

    $this->actingAs($inativo)->get('/admin')->assertForbidden();
});

it('entra no painel com e-mail e senha do Usuario', function () {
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

it('não entra no painel com usuário inativo', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $inativo = Usuario::factory()->admin()->inativo()->create();

    Livewire::test(Login::class)
        ->fillForm([
            'email' => $inativo->email,
            'password' => 'password',
        ])
        ->call('authenticate')
        ->assertHasFormErrors();

    $this->assertGuest();
});

it('abre a listagem de comarcas para o admin', function () {
    $vitoria = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/comarcas')
        ->assertOk()
        ->assertSee($vitoria->nome);
});

it('mostra na consulta o atalho de volta ao painel só para quem entra nele', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('rail-pe', false);

    $inativo = Usuario::factory()->admin()->inativo()->create();
    $this->actingAs($inativo)
        ->get('/')
        ->assertOk()
        ->assertDontSee('rail-pe', false);

    $admin = Usuario::factory()->admin()->create();
    $html = $this->actingAs($admin)
        ->get('/')
        ->assertOk()
        ->assertSee('class="rail-item rail-pe"', false)
        ->assertSee('href="'.url('/admin').'"', false)
        ->assertDontSee('topo-acoes--gestao', false)
        ->getContent();

    expect(substr_count($html, 'class="rail-item rail-pe"'))->toBe(2);

    $demo = Usuario::factory()->demo()->create();
    $this->actingAs($demo)
        ->get('/')
        ->assertOk()
        ->assertSee('class="rail-item rail-pe"', false);
});

it('usa a marca da consulta no painel, com o descritor e o selo gestão no canto direito', function () {
    $this->actingAs(Usuario::factory()->admin()->create());

    $html = $this->get('/admin')->assertOk()->getContent();

    // Topbar e cabeçalho da gaveta repetem o mesmo lockup (o da gaveta fica
    // no DOM mesmo escondido no desktop); o descritor é o da consulta.
    expect(substr_count($html, '<span class="ramal-logo-nome">Ramal</span><span class="ramal-logo-desc">Contatos do Judiciário do Espírito Santo</span>'))->toBe(2)
        ->and(substr_count($html, 'style="height: 1.625rem;"'))->toBe(2)
        ->and($html)->not->toContain('ramal-logo-selo')
        ->and($html)->toContain('Ramal · gestão'); // o <title> mantém o nome da área

    // O selo "gestão" mora no canto direito, dentro do `.fi-topbar-end`, no
    // mesmo lugar do "Demonstração" na consulta — depois do logo, não no lockup.
    $topbarEnd = strpos($html, 'class="fi-topbar-end"');
    $selo = strpos($html, 'class="selo ramal-selo"');

    expect($topbarEnd)->not->toBeFalse()
        ->and($selo)->not->toBeFalse()
        ->and($selo)->toBeGreaterThan($topbarEnd)
        ->and(substr_count($html, 'class="selo ramal-selo"'))->toBe(1);
});

it('fecha a gaveta do painel pelo botão do cabeçalho, no mesmo desenho da consulta', function () {
    $this->actingAs(Usuario::factory()->admin()->create());

    $html = $this->get('/admin')->assertOk()->getContent();

    // O botão mora no cabeçalho da gaveta (render hook SIDEBAR_LOGO_AFTER),
    // depois do logo; o CSS o esconde a partir de 1024 px.
    $logo = strpos($html, 'fi-sidebar-header-logo-ctn');
    $fechar = strpos($html, 'class="ramal-fechar-gaveta"');

    expect(substr_count($html, 'class="ramal-fechar-gaveta"'))->toBe(1)
        ->and($logo)->not->toBeFalse()
        ->and($fechar)->not->toBeFalse()
        ->and($fechar)->toBeGreaterThan($logo)
        ->and($html)->toContain('aria-label="Fechar navegação"')
        ->and($html)->toContain('x-on:click="$store.sidebar.close()"');
});

it('abre o painel com dois temas e o escuro como padrão', function () {
    $admin = Usuario::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

    expect($html)->toContain('--default-theme-mode: dark')
        ->and(substr_count($html, 'fi-theme-switcher-btn'))->toBe(2)
        ->and($html)->not->toContain('theme="system"');
});

it('limita comarca visível e editável ao escopo do editor', function () {
    $vitoria = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $vilaVelha = Comarca::factory()->create(['chave' => 'MUN0002', 'nome' => 'Vila Velha']);
    $editor = Usuario::factory()->create();

    app(ConcederAcesso::class)->executar($editor, 'comarca', 'MUN0001', $editor);

    $this->actingAs($editor);

    expect(ComarcaResource::getEloquentQuery()->pluck('chave')->all())->toBe(['MUN0001'])
        ->and(ComarcaResource::canEdit($vitoria))->toBeTrue()
        ->and(ComarcaResource::canEdit($vilaVelha))->toBeFalse();

    $this->get('/admin/comarcas')
        ->assertOk()
        ->assertSee('Vitória')
        ->assertDontSee('Vila Velha')
        ->assertSee('1 comarca · divisão territorial do estado');
});

it('deixa o demo ver o painel sem editar nem criar', function () {
    $comarca = Comarca::factory()->create();
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo);

    expect(ComarcaResource::canViewAny())->toBeTrue()
        ->and(ComarcaResource::canEdit($comarca))->toBeFalse()
        ->and(ComarcaResource::canCreate())->toBeFalse()
        ->and(ComarcaResource::canDelete($comarca))->toBeFalse();
});

it('mostra a sidebar do painel com os três grupos e os itens na ordem do plano', function () {
    $this->actingAs(Usuario::factory()->admin()->create());

    expect(sidebarDoPainel())->toBe([
        ['grupo' => null, 'itens' => ['Visão geral', 'Voltar para a consulta']],
        ['grupo' => 'Estrutura', 'itens' => ['Comarcas', 'Locais', 'Unidades']],
        ['grupo' => 'Canais', 'itens' => ['Contatos', 'Telefones úteis']],
        ['grupo' => 'Controle', 'itens' => ['Conferência', 'Histórico', 'Pedidos de acesso', 'Usuários']],
    ]);
});

it('leva a contagem das listas e o progresso das filas para a legenda da tabela e tira o subtítulo da Visão geral', function () {
    $this->actingAs(Usuario::factory()->admin()->create());

    $comarca = Comarca::factory()->create();
    $local = Local::factory()->create(['comarca_id' => $comarca->id]);
    No::factory()->create(['local_id' => $local->id]);
    Contato::factory()->create(['local_id' => $local->id, 'no_id' => null]);
    TelefoneUtil::factory()->count(2)->create(['nome' => 'OAB']);
    TelefoneUtil::factory()->create(['nome' => 'Defensoria']);

    // A Visão geral não repete os títulos das três seções abaixo (29/12/2026).
    $this->get('/admin')
        ->assertOk()
        ->assertDontSee('Resumo da base, fila de trabalho e últimas mudanças');

    $this->get('/admin/comarcas')
        ->assertOk()
        ->assertSeeHtml('<p class="ramal-legenda-tabela">1 comarca · divisão territorial do estado</p>');

    $this->get('/admin/locais')
        ->assertOk()
        ->assertSeeHtml('<p class="ramal-legenda-tabela">1 local · Sede e fóruns, por comarca</p>');

    $this->get('/admin/nos')
        ->assertOk()
        ->assertSeeHtml('<p class="ramal-legenda-tabela">1 unidade · divisão de cada local</p>');

    $this->get('/admin/contatos')
        ->assertOk()
        ->assertSeeHtml('<p class="ramal-legenda-tabela">1 contato · telefone, WhatsApp, ramal e e-mail</p>');

    $this->get('/admin/uteis')
        ->assertOk()
        ->assertSeeHtml('<p class="ramal-legenda-tabela">3 números em 2 serviços</p>');

    $this->get('/admin/usuarios')
        ->assertOk()
        ->assertSeeHtml('<p class="ramal-legenda-tabela">1 usuário no total · 1 ativo</p>');

    // Conferência, Histórico e Pedidos de acesso: o progresso da base também
    // vira legenda na toolbar, não subtítulo sob o título (29/12/2026).
    $this->get('/admin/conferencia')
        ->assertOk()
        ->assertSeeHtml('<p class="ramal-legenda-tabela">0 de 0 com documento conferidos · 1 sem documento</p>');

    $this->get('/admin/historico')
        ->assertOk()
        ->assertSeeHtml('<p class="ramal-legenda-tabela">0 mudanças registradas · expurgo de 180 dias</p>');

    $this->get('/admin/pedidos')
        ->assertOk()
        ->assertSeeHtml('<p class="ramal-legenda-tabela">0 aguardando decisão · 0 no total</p>');
});

it('tira a trilha Recurso › Listar e o subtítulo do cabeçalho das nove abas', function () {
    $this->actingAs(Usuario::factory()->admin()->create());

    $rotas = [
        '/admin/comarcas', '/admin/locais', '/admin/nos', '/admin/contatos', '/admin/uteis',
        '/admin/usuarios', '/admin/conferencia', '/admin/historico', '/admin/pedidos',
    ];

    foreach ($rotas as $url) {
        $this->get($url)
            ->assertOk()
            ->assertDontSee('fi-breadcrumbs', false)
            ->assertDontSee('fi-header-subheading', false);
    }
});

it('usa o SVG próprio de Unidades no menu, no lugar de um Heroicon', function () {
    $this->actingAs(Usuario::factory()->admin()->create());

    $this->get('/admin')
        ->assertOk()
        ->assertSee('M12 7.75v3.25M6 11h12M6 11v3.25M18 11v3.25', false)
        ->assertSeeHtml('<rect x="8.25" y="3.25" width="7.5" height="4.5" rx="1.5"/>');
});

it('mostra o fone com ondas de Telefones úteis no menu e no cartão, no lugar do Heroicon', function () {
    $this->actingAs(Usuario::factory()->admin()->create());

    expect(UtilResource::getNavigationIcon())->toBeInstanceOf(HtmlString::class);

    $this->get('/admin')
        ->assertOk()
        ->assertSee('M13.832 16.568a1 1 0 0 0 1.213-.303', false)
        ->assertSee('translate(12 12) scale(0.975) translate(-12 -12)', false);
});

it('mostra ao editor só as abas do escopo dele, sem Telefones úteis', function () {
    Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $editor = Usuario::factory()->create();
    app(ConcederAcesso::class)->executar($editor, 'comarca', 'MUN0001', $editor);

    $this->actingAs($editor);

    expect(sidebarDoPainel())->toBe([
        ['grupo' => null, 'itens' => ['Visão geral', 'Voltar para a consulta']],
        ['grupo' => 'Estrutura', 'itens' => ['Comarcas', 'Locais', 'Unidades']],
        ['grupo' => 'Canais', 'itens' => ['Contatos']],
        ['grupo' => 'Controle', 'itens' => ['Conferência', 'Histórico', 'Pedidos de acesso', 'Usuários']],
    ]);
});

it('esconde Telefones úteis do editor de nó também', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $unidade = No::factory()->for($local)->create(['chave' => 'UNI0001', 'nome' => 'Secretaria Unificada']);
    $editor = Usuario::factory()->create();
    app(ConcederAcesso::class)->executar($editor, 'no', $unidade->chave, $editor);

    $this->actingAs($editor);

    expect(sidebarDoPainel()[2])->toBe(['grupo' => 'Canais', 'itens' => ['Contatos']]);
});
