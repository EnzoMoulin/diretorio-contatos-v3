<?php

use App\Actions\ConcederAcesso;
use App\Actions\CriarContato;
use App\Filament\Resources\Contatos\ContatoResource;
use App\Filament\Resources\Contatos\Pages\CreateContato;
use App\Filament\Resources\Contatos\Pages\EditContato;
use App\Filament\Resources\Contatos\Pages\ListContatos;
use App\Filament\Resources\Uteis\UtilResource;
use App\Filament\Resources\Uteis\Pages\CreateUtil;
use App\Filament\Resources\Uteis\Pages\EditUtil;
use App\Filament\Resources\Uteis\Pages\ListUteis;
use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Historico;
use App\Models\Local;
use App\Models\No;
use App\Models\TelefoneUtil;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('cria contato pelo painel com chave sequencial, procedência de criação manual e histórico', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $no = No::factory()->for($local)->create(['chave' => 'UNI0001', 'nome' => 'Secretaria Unificada']);
    Contato::factory()->for($local)->create(['chave' => 'C000007', 'valor' => '(27) 3333-0001']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(CreateContato::class)
        ->fillForm([
            'local_id' => $local->id,
            'no_id' => $no->id,
            'tipo' => 'Ramal',
            'descricao' => 'Gabinete',
            'valor' => '3333-0008',
            'ordem_idx' => 3,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $novo = Contato::query()->where('chave', 'C000008')->firstOrFail();

    expect($novo->local_id)->toBe($local->id)
        ->and($novo->no_id)->toBe($no->id)
        ->and($novo->tipo)->toBe('Ramal')
        ->and($novo->descricao)->toBe('Gabinete')
        ->and($novo->valor)->toBe('3333-0008')
        ->and($novo->ordem_idx)->toBe(3)
        ->and($novo->fonte)->toBe('criação manual')
        ->and($novo->vigente_desde->toDateString())->toBe(now()->toDateString())
        ->and($novo->conferido_em)->toBeNull();

    $historico = Historico::query()->where('entidade', 'contato')->where('acao', 'criar')->firstOrFail();

    expect($historico->entidade_chave)->toBe('C000008')
        ->and($historico->antes)->toBeNull()
        ->and($historico->depois['valor'])->toBe('3333-0008')
        ->and($historico->depois)->not->toHaveKey('id');
});

it('abre a página de criar contato para o admin', function () {
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/contatos/create')->assertOk();
});

// Um usuário por teste: o guard do Laravel guarda o primeiro usuário resolvido
// no teste e a segunda troca de actingAs cai no login (302).
it('nega a página de criar contato ao demo', function () {
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo)->get('/admin/contatos/create')->assertForbidden();
});

it('nega a página de criar contato ao gestor sem escopo', function () {
    $gestor = Usuario::factory()->gestor()->create();

    $this->actingAs($gestor)->get('/admin/contatos/create')->assertForbidden();
});

it('deixa o gestor criar contato só no local do seu escopo', function () {
    $vitoria = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $vilaVelha = Comarca::factory()->create(['chave' => 'MUN0002', 'nome' => 'Vila Velha']);
    $localVitoria = Local::factory()->for($vitoria)->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $localVilaVelha = Local::factory()->for($vilaVelha)->create(['chave' => 'FOR0002', 'nome' => 'Fórum de Vila Velha']);
    $gestor = Usuario::factory()->gestor()->create();

    app(ConcederAcesso::class)->executar($gestor, 'comarca', 'MUN0001', $gestor);

    $this->actingAs($gestor);

    expect(ContatoResource::canCreate())->toBeTrue();

    Livewire::test(ListContatos::class)->assertActionExists('novo');

    Livewire::test(CreateContato::class)
        ->fillForm([
            'local_id' => $localVitoria->id,
            'tipo' => 'Telefone',
            'valor' => '3333-0010',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Contato::query()->where('valor', '3333-0010')->value('chave'))->toBe('C000001')
        ->and(Contato::query()->where('chave', 'C000001')->value('local_id'))->toBe($localVitoria->id);

    expect(fn () => app(CriarContato::class)->executar([
        'local_id' => $localVilaVelha->id,
        'tipo' => 'Telefone',
        'valor' => '3333-0011',
    ], $gestor))->toThrow(AuthorizationException::class);
});

it('obriga o editor de nó a escolher um nó que ele cobre', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $unidade = No::factory()->for($local)->create(['chave' => 'UNI0001', 'nome' => 'Secretaria Unificada']);
    $editor = Usuario::factory()->create();

    app(ConcederAcesso::class)->executar($editor, 'no', 'UNI0001', $editor);

    $this->actingAs($editor);

    Livewire::test(CreateContato::class)
        ->fillForm([
            'local_id' => $local->id,
            'tipo' => 'Telefone',
            'valor' => '3333-0020',
        ])
        ->call('create')
        ->assertHasFormErrors(['no_id' => 'required']);

    Livewire::test(CreateContato::class)
        ->fillForm([
            'local_id' => $local->id,
            'no_id' => $unidade->id,
            'tipo' => 'Telefone',
            'valor' => '3333-0020',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Contato::query()->where('valor', '3333-0020')->value('no_id'))->toBe($unidade->id);
});

it('remove contato pelo painel e guarda o retrato do apagado no histórico', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $contato = Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'descricao' => 'Geral',
        'valor' => '(27) 3333-0001',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->assertActionVisible('delete')
        ->callAction('delete');

    expect(Contato::query()->whereKey($contato->id)->exists())->toBeFalse();

    $historico = Historico::query()->where('entidade', 'contato')->where('acao', 'remover')->firstOrFail();

    expect($historico->entidade_chave)->toBe('C000001')
        ->and($historico->depois)->toBeNull()
        ->and($historico->antes['valor'])->toBe('(27) 3333-0001')
        ->and($historico->antes)->not->toHaveKey('id');
});

it('cria e remove telefone útil pelo painel com escopo total', function () {
    TelefoneUtil::factory()->create(['chave' => 'UTL0001']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(ListUteis::class)->assertActionExists('novo');

    Livewire::test(CreateUtil::class)
        ->fillForm([
            'nome' => 'Defensoria Pública',
            'tipo' => 'Telefone',
            'valor' => '3333-0030',
            'ordem_idx' => 5,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $util = TelefoneUtil::query()->where('chave', 'UTL0002')->firstOrFail();

    expect($util->nome)->toBe('Defensoria Pública')
        ->and($util->fonte)->toBe('criação manual')
        ->and($util->vigente_desde->toDateString())->toBe(now()->toDateString());

    expect(Historico::query()->where('entidade', 'util')->where('acao', 'criar')->value('entidade_chave'))->toBe('UTL0002');

    Livewire::test(EditUtil::class, ['record' => $util->getRouteKey()])
        ->assertActionVisible('delete')
        ->callAction('delete');

    expect(TelefoneUtil::query()->whereKey($util->id)->exists())->toBeFalse()
        ->and(Historico::query()->where('entidade', 'util')->where('acao', 'remover')->value('entidade_chave'))->toBe('UTL0002');
});

it('nega ao demo criar ou apagar telefone útil', function () {
    $util = TelefoneUtil::factory()->create(['chave' => 'UTL0001']);
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo);

    expect(UtilResource::canCreate())->toBeFalse()
        ->and(UtilResource::canDelete($util))->toBeFalse();

    $this->get('/admin/uteis/create')->assertForbidden();
});

it('nega ao gestor criar telefone útil', function () {
    $gestor = Usuario::factory()->gestor()->create();

    $this->actingAs($gestor);

    expect(UtilResource::canCreate())->toBeFalse();

    $this->get('/admin/uteis/create')->assertForbidden();
});

it('salva pelo botão do topo e prende o rodapé à janela em formulário longo', function () {
    $contato = Contato::factory()->create(['chave' => 'C000001', 'descricao' => 'Geral']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    $pagina = Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->assertActionVisible('salvar')
        ->fillForm(['descricao' => 'Atendimento'])
        ->callAction('salvar')
        ->assertHasNoFormErrors();

    expect($pagina->instance()->areFormActionsSticky())->toBeTrue()
        ->and($contato->fresh()->descricao)->toBe('Atendimento');

    expect(Historico::query()->where('entidade', 'contato')->where('acao', 'atualizar')->exists())->toBeTrue();
});
