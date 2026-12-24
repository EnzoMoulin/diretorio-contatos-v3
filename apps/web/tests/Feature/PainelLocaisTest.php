<?php

use App\Actions\ConcederAcesso;
use App\Filament\Resources\Locais\LocalResource;
use App\Filament\Resources\Locais\Pages\EditLocal;
use App\Filament\Resources\Locais\Pages\ListLocais;
use App\Models\Comarca;
use App\Models\Local;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('abre a listagem de locais para o admin', function () {
    $forum = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/locais')
        ->assertOk()
        ->assertSee($forum->nome)
        ->assertSee('Sede')
        ->assertSee($sede->nome);
});

it('limita o local visível e editável ao escopo do gestor', function () {
    $vitoria = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $vilaVelha = Comarca::factory()->create(['chave' => 'MUN0002', 'nome' => 'Vila Velha']);
    $dentro = Local::factory()->for($vitoria)->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $fora = Local::factory()->for($vilaVelha)->create(['chave' => 'FOR0002', 'nome' => 'Fórum de Vila Velha']);
    $gestor = Usuario::factory()->gestor()->create();

    app(ConcederAcesso::class)->executar($gestor, 'comarca', 'MUN0001', $gestor);

    $this->actingAs($gestor);

    expect(LocalResource::getEloquentQuery()->pluck('chave')->all())->toBe(['FOR0001'])
        ->and(LocalResource::canEdit($dentro))->toBeTrue()
        ->and(LocalResource::canEdit($fora))->toBeFalse();

    $this->get('/admin/locais')
        ->assertOk()
        ->assertSee('Fórum de Vitória')
        ->assertDontSee('Fórum de Vila Velha');

    $this->get('/admin/locais/'.$fora->id.'/edit')->assertNotFound();
});

it('deixa o demo ver os locais sem editar nem criar', function () {
    $local = Local::factory()->create(['nome' => 'Fórum de Vitória']);
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo);

    expect(LocalResource::canViewAny())->toBeTrue()
        ->and(LocalResource::canEdit($local))->toBeFalse()
        ->and(LocalResource::canCreate())->toBeFalse()
        ->and(LocalResource::canDelete($local))->toBeFalse();

    $this->get('/admin/locais')
        ->assertOk()
        ->assertSee('Fórum de Vitória');

    $this->get('/admin/locais/'.$local->id.'/edit')->assertForbidden();
});

it('salva a edição de um local pelo admin', function () {
    $local = Local::factory()->create([
        'nome' => 'Fórum Antigo',
        'endereco' => 'Rua Antiga, 1',
        'cep' => '29000-000',
        'email' => '',
        'observacao' => '',
        'ordem_num' => 1,
        'ordem_idx' => 0,
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditLocal::class, ['record' => $local->getRouteKey()])
        ->fillForm([
            'nome' => 'Fórum Novo',
            'endereco' => 'Rua Nova, 10',
            'cep' => '29050-370',
            'email' => 'forum@exemplo.jus.br',
            'observacao' => 'Prédio anexo',
            'ordem_num' => 2,
            'ordem_idx' => 3,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $local->refresh();

    expect($local->nome)->toBe('Fórum Novo')
        ->and($local->endereco)->toBe('Rua Nova, 10')
        ->and($local->cep)->toBe('29050-370')
        ->and($local->email)->toBe('forum@exemplo.jus.br')
        ->and($local->observacao)->toBe('Prédio anexo')
        ->and($local->ordem_num)->toBe(2.0)
        ->and($local->ordem_idx)->toBe(3);
});

it('grava vazio, não nulo, ao limpar campos opcionais do local', function () {
    $local = Local::factory()->create([
        'endereco' => 'Rua Antiga, 1',
        'cep' => '29000-000',
        'email' => 'forum@exemplo.jus.br',
        'observacao' => 'Prédio anexo',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditLocal::class, ['record' => $local->getRouteKey()])
        ->fillForm([
            'endereco' => '',
            'cep' => '',
            'email' => '',
            'observacao' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $local->refresh();

    expect($local->endereco)->toBe('')
        ->and($local->cep)->toBe('')
        ->and($local->email)->toBe('')
        ->and($local->observacao)->toBe('');
});

it('recusa nome repetido na mesma comarca', function () {
    $comarca = Comarca::factory()->create();
    Local::factory()->for($comarca)->create(['nome' => 'Fórum Central']);
    $alvo = Local::factory()->for($comarca)->create(['nome' => 'Fórum Auxiliar']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditLocal::class, ['record' => $alvo->getRouteKey()])
        ->fillForm(['nome' => 'Fórum Central'])
        ->call('save')
        ->assertHasFormErrors(['nome']);

    expect($alvo->refresh()->nome)->toBe('Fórum Auxiliar');
});

it('mostra tipo e comarca na edição do local', function () {
    $comarca = Comarca::factory()->create(['nome' => 'Vitória']);
    $forum = Local::factory()->for($comarca)->create(['nome' => 'Fórum de Vitória']);
    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    $this->get('/admin/locais/'.$forum->id.'/edit')
        ->assertOk()
        ->assertSee('Fórum')
        ->assertSee('Vitória');

    $this->get('/admin/locais/'.$sede->id.'/edit')
        ->assertOk()
        ->assertSee('Sede')
        ->assertSee('Sede Administrativa');
});

it('filtra os locais por comarca na listagem', function () {
    $vitoria = Comarca::factory()->create(['nome' => 'Vitória']);
    $vilaVelha = Comarca::factory()->create(['nome' => 'Vila Velha']);
    $forumVitoria = Local::factory()->for($vitoria)->create(['nome' => 'Fórum de Vitória']);
    $forumVilaVelha = Local::factory()->for($vilaVelha)->create(['nome' => 'Fórum de Vila Velha']);
    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(ListLocais::class)
        ->filterTable('comarca_id', $vitoria->id)
        ->assertCanSeeTableRecords([$forumVitoria])
        ->assertCanNotSeeTableRecords([$forumVilaVelha, $sede]);
});

it('não expõe rota de criar nem de apagar local', function () {
    $local = Local::factory()->create();
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    $this->get('/admin/locais/create')->assertNotFound();
    $this->get('/admin/locais/'.$local->id.'/edit')->assertOk();
});
