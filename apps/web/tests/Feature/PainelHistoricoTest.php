<?php

use App\Actions\ConferirContato;
use App\Filament\Pages\Historico;
use App\Filament\Resources\Comarcas\Pages\EditComarca;
use App\Filament\Resources\Contatos\Pages\EditContato;
use App\Filament\Resources\Locais\Pages\EditLocal;
use App\Filament\Resources\Nos\Pages\EditNo;
use App\Filament\Resources\Uteis\Pages\EditUtil;
use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Historico as RegistroHistorico;
use App\Models\Local;
use App\Models\No;
use App\Models\TelefoneUtil;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('abre o Histórico com a trilha das edições do painel', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $contato = Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'tipo' => 'Telefone',
        'valor' => '(27) 3333-0001',
        'fonte' => 'oficio-2024-03.pdf',
        'vigente_desde' => '2024-03-15',
    ]);
    $admin = Usuario::factory()->admin()->create(['nome' => 'Ana Gestora']);

    $this->actingAs($admin);

    Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->fillForm(['valor' => '(27) 3333-0002'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/admin/historico')
        ->assertOk()
        ->assertSee('Histórico')
        ->assertSee('Contato')
        ->assertSee('Atualizar')
        ->assertSee('C000001')
        ->assertSee('Ana Gestora (admin)')
        ->assertSee('valor: (27) 3333-0001 → (27) 3333-0002');
});

it('guarda só os campos que mudaram, com o antes e o depois', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $contato = Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'tipo' => 'Telefone',
        'valor' => '(27) 3333-0001',
        'fonte' => 'oficio-2024-03.pdf',
        'vigente_desde' => '2024-03-15',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->fillForm(['valor' => '(27) 3333-0002'])
        ->call('save')
        ->assertHasNoFormErrors();

    $registro = RegistroHistorico::query()->where('acao', 'atualizar')->sole();

    expect($registro->entidade)->toBe('contato')
        ->and($registro->entidade_chave)->toBe('C000001')
        ->and($registro->autor)->toBe(sprintf('usr_%05d:admin', $admin->id))
        ->and($registro->antes)->toBe([
            'fonte' => 'oficio-2024-03.pdf',
            'valor' => '(27) 3333-0001',
            'vigente_desde' => '2024-03-15',
        ])
        ->and($registro->depois)->toBe([
            'fonte' => 'edição manual',
            'valor' => '(27) 3333-0002',
            'vigente_desde' => now()->toDateString(),
        ]);
});

it('salvar sem mexer em nada não grava histórico', function () {
    $comarca = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória', 'codigo_ibge' => '3205309']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditComarca::class, ['record' => $comarca->getRouteKey()])
        ->fillForm(['nome' => 'Vitória'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(RegistroHistorico::query()->count())->toBe(0);
});

it('cada Resource grava a própria entidade no histórico', function () {
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    $comarca = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória', 'codigo_ibge' => '3205309']);
    Livewire::test(EditComarca::class, ['record' => $comarca->getRouteKey()])
        ->fillForm(['nome' => 'Vitória do Espírito Santo'])
        ->call('save')
        ->assertHasNoFormErrors();

    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    Livewire::test(EditLocal::class, ['record' => $local->getRouteKey()])
        ->fillForm(['nome' => 'Fórum de Vitória Nova'])
        ->call('save')
        ->assertHasNoFormErrors();

    $no = No::factory()->for($local)->create(['chave' => 'UNI0001', 'nome' => 'Secretaria Unificada']);
    Livewire::test(EditNo::class, ['record' => $no->getRouteKey()])
        ->fillForm(['nome' => 'Secretaria Única'])
        ->call('save')
        ->assertHasNoFormErrors();

    $util = TelefoneUtil::factory()->create(['chave' => 'UTL0001', 'nome' => 'Central de ajuda']);
    Livewire::test(EditUtil::class, ['record' => $util->getRouteKey()])
        ->fillForm(['nome' => 'Ouvidoria'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(RegistroHistorico::query()->orderBy('id')->get(['entidade', 'entidade_chave', 'acao'])->map->only(['entidade', 'entidade_chave', 'acao'])->all())
        ->toBe([
            ['entidade' => 'comarca', 'entidade_chave' => 'MUN0001', 'acao' => 'atualizar'],
            ['entidade' => 'local', 'entidade_chave' => 'FOR0001', 'acao' => 'atualizar'],
            ['entidade' => 'no', 'entidade_chave' => 'UNI0001', 'acao' => 'atualizar'],
            ['entidade' => 'util', 'entidade_chave' => 'UTL0001', 'acao' => 'atualizar'],
        ]);
});

it('filtra o histórico por entidade e por ação', function () {
    $admin = Usuario::factory()->admin()->create();
    $comarca = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória', 'codigo_ibge' => '3205309']);
    $local = Local::factory()->for($comarca)->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $contato = Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'valor' => '(27) 3333-0001',
        'vigente_desde' => '2024-03-15',
    ]);

    $this->actingAs($admin);

    Livewire::test(EditComarca::class, ['record' => $comarca->getRouteKey()])
        ->fillForm(['nome' => 'Vitória Nova'])
        ->call('save')
        ->assertHasNoFormErrors();

    app(ConferirContato::class)->executar($contato, $admin);

    $daComarca = RegistroHistorico::query()->where('entidade', 'comarca')->sole();
    $daConferencia = RegistroHistorico::query()->where('acao', 'conferir')->sole();

    Livewire::test(Historico::class)
        ->assertCanSeeTableRecords([$daComarca, $daConferencia])
        ->filterTable('entidade', 'comarca')
        ->assertCanSeeTableRecords([$daComarca])
        ->assertCanNotSeeTableRecords([$daConferencia]);

    Livewire::test(Historico::class)
        ->filterTable('acao', 'conferir')
        ->assertCanSeeTableRecords([$daConferencia])
        ->assertCanNotSeeTableRecords([$daComarca]);
});

it('deixa o demo ler o histórico, com a trilha do conferir e do editar', function () {
    $admin = Usuario::factory()->admin()->create(['nome' => 'Ana Gestora']);
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $contato = Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'valor' => '(27) 3333-0001',
        'vigente_desde' => '2024-03-15',
    ]);
    app(ConferirContato::class)->executar($contato, $admin);
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo)
        ->get('/admin/historico')
        ->assertOk()
        ->assertSee('Conferir')
        ->assertSee('Ana Gestora (admin)')
        ->assertSee('conferido_por: (vazio) → Ana Gestora');
});

it('exige sessão para o Histórico', function () {
    $this->get('/admin/historico')->assertRedirect('/admin/login');
});
