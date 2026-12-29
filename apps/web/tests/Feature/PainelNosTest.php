<?php

use App\Actions\ConcederAcesso;
use App\Filament\Resources\Nos\NoResource;
use App\Filament\Resources\Nos\Pages\EditNo;
use App\Filament\Resources\Nos\Pages\ListNos;
use App\Models\Comarca;
use App\Models\Local;
use App\Models\No;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('abre a listagem de nós para o admin', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $unidade = No::factory()->for($local)->create([
        'chave' => 'UNI0001',
        'nome' => 'Secretaria Unificada',
        'tipo' => 'UNIDADE',
    ]);
    $setor = No::factory()->for($local)->create([
        'chave' => 'UNI0002',
        'pai_id' => $unidade->id,
        'nome' => 'Protocolo',
        'tipo' => 'SETOR',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/nos')
        ->assertOk()
        ->assertSee('Unidades')
        ->assertSee('Unidade pai')
        ->assertSee('Secretaria Unificada')
        ->assertSee('Protocolo')
        ->assertSee('Fórum de Vitória');
});

it('limita o nó visível e editável ao escopo do gestor', function () {
    $vitoria = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $vilaVelha = Comarca::factory()->create(['chave' => 'MUN0002', 'nome' => 'Vila Velha']);
    $localVitoria = Local::factory()->for($vitoria)->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $localVilaVelha = Local::factory()->for($vilaVelha)->create(['chave' => 'FOR0002', 'nome' => 'Fórum de Vila Velha']);
    $dentro = No::factory()->for($localVitoria)->create(['chave' => 'UNI0001', 'nome' => 'Protocolo']);
    $fora = No::factory()->for($localVilaVelha)->create(['chave' => 'UNI0002', 'nome' => 'Atendimento']);
    $gestor = Usuario::factory()->gestor()->create();

    app(ConcederAcesso::class)->executar($gestor, 'comarca', 'MUN0001', $gestor);

    $this->actingAs($gestor);

    expect(NoResource::getEloquentQuery()->pluck('chave')->all())->toBe(['UNI0001'])
        ->and(NoResource::canEdit($dentro))->toBeTrue()
        ->and(NoResource::canEdit($fora))->toBeFalse();

    $this->get('/admin/nos')
        ->assertOk()
        ->assertSee('Protocolo')
        ->assertDontSee('Atendimento');

    $this->get('/admin/nos/'.$fora->id.'/edit')->assertNotFound();
});

it('deixa o demo ver os nós sem editar nem criar', function () {
    $no = No::factory()->create(['nome' => 'Protocolo']);
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo);

    expect(NoResource::canViewAny())->toBeTrue()
        ->and(NoResource::canEdit($no))->toBeFalse()
        ->and(NoResource::canCreate())->toBeFalse()
        ->and(NoResource::canDelete($no))->toBeFalse();

    $this->get('/admin/nos')
        ->assertOk()
        ->assertSee('Protocolo');

    $this->get('/admin/nos/'.$no->id.'/edit')->assertForbidden();
});

it('salva a edição de um nó pelo admin', function () {
    $local = Local::factory()->create(['nome' => 'Fórum de Vitória']);
    $no = No::factory()->for($local)->create([
        'nome' => 'Setor Antigo',
        'tipo' => 'UNIDADE',
        'endereco' => 'Rua Antiga, 1',
        'cep' => '29000-000',
        'observacao' => '',
        'ordem_num' => 1,
        'ordem_idx' => 0,
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditNo::class, ['record' => $no->getRouteKey()])
        ->fillForm([
            'nome' => 'Protocolo',
            'tipo' => 'SETOR',
            'endereco' => 'Rua Nova, 10',
            'cep' => '29050-370',
            'observacao' => 'Balcão no térreo',
            'ordem_num' => 2,
            'ordem_idx' => 3,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $no->refresh();

    expect($no->nome)->toBe('Protocolo')
        ->and($no->tipo)->toBe('SETOR')
        ->and($no->endereco)->toBe('Rua Nova, 10')
        ->and($no->cep)->toBe('29050-370')
        ->and($no->observacao)->toBe('Balcão no térreo')
        ->and($no->ordem_num)->toBe(2.0)
        ->and($no->ordem_idx)->toBe(3);
});

it('grava vazio, não nulo, ao limpar campos opcionais do nó', function () {
    $no = No::factory()->create([
        'endereco' => 'Rua Antiga, 1',
        'cep' => '29000-000',
        'observacao' => 'Balcão no térreo',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditNo::class, ['record' => $no->getRouteKey()])
        ->fillForm([
            'endereco' => '',
            'cep' => '',
            'observacao' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $no->refresh();

    expect($no->endereco)->toBe('')
        ->and($no->cep)->toBe('')
        ->and($no->observacao)->toBe('');
});

it('recusa nome repetido entre irmãos do mesmo local', function () {
    $local = Local::factory()->create();
    No::factory()->for($local)->create(['nome' => 'Protocolo']);
    $alvo = No::factory()->for($local)->create(['nome' => 'Distribuição']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditNo::class, ['record' => $alvo->getRouteKey()])
        ->fillForm(['nome' => 'Protocolo'])
        ->call('save')
        ->assertHasFormErrors(['nome']);

    expect($alvo->refresh()->nome)->toBe('Distribuição');
});

it('aceita o mesmo nome em outro pai ou em outro local', function () {
    $local = Local::factory()->create();
    $outroLocal = Local::factory()->create();
    No::factory()->for($local)->create(['nome' => 'Protocolo']);
    $pai = No::factory()->for($local)->create(['nome' => 'Atendimento']);
    $filho = No::factory()->for($local)->create(['nome' => 'Setor X', 'pai_id' => $pai->id]);
    $fora = No::factory()->for($outroLocal)->create(['nome' => 'Outro']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditNo::class, ['record' => $filho->getRouteKey()])
        ->fillForm(['nome' => 'Protocolo'])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(EditNo::class, ['record' => $fora->getRouteKey()])
        ->fillForm(['nome' => 'Protocolo'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($filho->refresh()->nome)->toBe('Protocolo')
        ->and($fora->refresh()->nome)->toBe('Protocolo');
});

it('mostra local e pai na edição do nó', function () {
    $local = Local::factory()->create(['nome' => 'Fórum de Vitória']);
    $raiz = No::factory()->for($local)->create(['nome' => 'Secretaria Unificada']);
    $filho = No::factory()->for($local)->create(['nome' => 'Protocolo', 'pai_id' => $raiz->id]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    $this->get('/admin/nos/'.$raiz->id.'/edit')
        ->assertOk()
        ->assertSee('Fórum de Vitória')
        ->assertSee('raiz do local');

    $this->get('/admin/nos/'.$filho->id.'/edit')
        ->assertOk()
        ->assertSee('Secretaria Unificada');
});

it('filtra os nós por local na listagem', function () {
    $vitoria = Local::factory()->create(['nome' => 'Fórum de Vitória']);
    $vilaVelha = Local::factory()->create(['nome' => 'Fórum de Vila Velha']);
    $noVitoria = No::factory()->for($vitoria)->create(['nome' => 'Protocolo de Vitória']);
    $noVilaVelha = No::factory()->for($vilaVelha)->create(['nome' => 'Protocolo de Vila Velha']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(ListNos::class)
        ->filterTable('local_id', $vitoria->id)
        ->assertCanSeeTableRecords([$noVitoria])
        ->assertCanNotSeeTableRecords([$noVilaVelha]);
});

it('filtra os nós por tipo na listagem', function () {
    $local = Local::factory()->create();
    $unidade = No::factory()->for($local)->create(['nome' => 'Secretaria Unificada', 'tipo' => 'UNIDADE']);
    $setor = No::factory()->for($local)->create([
        'nome' => 'Protocolo',
        'tipo' => 'SETOR',
        'pai_id' => $unidade->id,
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(ListNos::class)
        ->filterTable('tipo', 'SETOR')
        ->assertCanSeeTableRecords([$setor])
        ->assertCanNotSeeTableRecords([$unidade]);
});

it('quebra os nomes longos de Unidade, Local e Unidade pai para a tabela caber', function () {
    $local = Local::factory()->create(['nome' => 'Fórum de Vitória']);
    $raiz = No::factory()->for($local)->create(['nome' => 'Secretaria Unificada']);
    $filho = No::factory()->for($local)->create(['nome' => 'Protocolo', 'pai_id' => $raiz->id]);
    $admin = Usuario::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/admin/nos')->assertOk()->getContent();

    // Duas linhas: a raiz quebra Unidade e Local; o filho quebra também a
    // Unidade pai. Sem `fi-wrapped` no texto, o maior nome da página vira
    // min-content e empurra a tabela para fora do cartão.
    expect(substr_count($html, 'fi-ta-text fi-wrapped'))->toBe(5);
});

it('não expõe rota de criar nem de apagar nó', function () {
    $no = No::factory()->create();
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    $this->get('/admin/nos/create')->assertNotFound();
    $this->get('/admin/nos/'.$no->id.'/edit')->assertOk();
});
