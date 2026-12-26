<?php

use App\Actions\ConcederAcesso;
use App\Filament\Resources\Contatos\ContatoResource;
use App\Filament\Resources\Contatos\Pages\EditContato;
use App\Filament\Resources\Contatos\Pages\ListContatos;
use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('abre a listagem de contatos para o admin', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $no = No::factory()->for($local)->create(['chave' => 'UNI0001', 'nome' => 'Secretaria Unificada']);
    Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'no_id' => $no->id,
        'tipo' => 'Telefone',
        'descricao' => 'Geral',
        'valor' => '(27) 3333-0001',
    ]);
    Contato::factory()->for($local)->create([
        'chave' => 'C000002',
        'no_id' => null,
        'tipo' => 'Ramal',
        'descricao' => 'Recepção',
        'valor' => 'XXXX',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/contatos')
        ->assertOk()
        ->assertSee('(27) 3333-0001')
        ->assertSee('Recepção')
        ->assertSee('Secretaria Unificada')
        ->assertSee('Fórum de Vitória');
});

it('limita o contato visível e editável ao escopo do gestor', function () {
    $vitoria = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $vilaVelha = Comarca::factory()->create(['chave' => 'MUN0002', 'nome' => 'Vila Velha']);
    $localVitoria = Local::factory()->for($vitoria)->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $localVilaVelha = Local::factory()->for($vilaVelha)->create(['chave' => 'FOR0002', 'nome' => 'Fórum de Vila Velha']);
    $dentro = Contato::factory()->for($localVitoria)->create(['chave' => 'C000001', 'valor' => '(27) 3333-0001']);
    $fora = Contato::factory()->for($localVilaVelha)->create(['chave' => 'C000002', 'valor' => '(27) 3333-0002']);
    $gestor = Usuario::factory()->gestor()->create();

    app(ConcederAcesso::class)->executar($gestor, 'comarca', 'MUN0001', $gestor);

    $this->actingAs($gestor);

    expect(ContatoResource::getEloquentQuery()->pluck('chave')->all())->toBe(['C000001'])
        ->and(ContatoResource::canEdit($dentro))->toBeTrue()
        ->and(ContatoResource::canEdit($fora))->toBeFalse();

    $this->get('/admin/contatos')
        ->assertOk()
        ->assertSee('(27) 3333-0001')
        ->assertDontSee('(27) 3333-0002');

    $this->get('/admin/contatos/'.$fora->id.'/edit')->assertNotFound();
});

it('restringe o contato ao nó concedido no escopo do editor', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $unidade = No::factory()->for($local)->create(['chave' => 'UNI0001', 'nome' => 'Secretaria Unificada']);
    $outroNo = No::factory()->for($local)->create(['chave' => 'UNI0002', 'nome' => 'Protocolo']);
    $doNo = Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'no_id' => $unidade->id,
        'valor' => '(27) 3333-0001',
    ]);
    $doLocal = Contato::factory()->for($local)->create([
        'chave' => 'C000002',
        'no_id' => null,
        'valor' => '(27) 3333-0002',
    ]);
    $deOutroNo = Contato::factory()->for($local)->create([
        'chave' => 'C000003',
        'no_id' => $outroNo->id,
        'valor' => '(27) 3333-0003',
    ]);
    $editor = Usuario::factory()->create();

    app(ConcederAcesso::class)->executar($editor, 'no', 'UNI0001', $editor);

    $this->actingAs($editor);

    expect(ContatoResource::getEloquentQuery()->pluck('chave')->all())->toBe(['C000001'])
        ->and(ContatoResource::canEdit($doNo))->toBeTrue()
        ->and(ContatoResource::canEdit($doLocal))->toBeFalse()
        ->and(ContatoResource::canEdit($deOutroNo))->toBeFalse();

    $this->get('/admin/contatos')
        ->assertOk()
        ->assertSee('(27) 3333-0001')
        ->assertDontSee('(27) 3333-0002')
        ->assertDontSee('(27) 3333-0003');

    $this->get('/admin/contatos/'.$doLocal->id.'/edit')->assertNotFound();
});

it('deixa o demo ver os contatos sem editar nem criar', function () {
    $contato = Contato::factory()->create(['valor' => '(27) 3333-0001']);
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo);

    expect(ContatoResource::canViewAny())->toBeTrue()
        ->and(ContatoResource::canEdit($contato))->toBeFalse()
        ->and(ContatoResource::canCreate())->toBeFalse()
        ->and(ContatoResource::canDelete($contato))->toBeFalse();

    $this->get('/admin/contatos')
        ->assertOk()
        ->assertSee('(27) 3333-0001');

    $this->get('/admin/contatos/'.$contato->id.'/edit')->assertForbidden();
});

it('salva a edição de um contato pelo admin', function () {
    $contato = Contato::factory()->create([
        'chave' => 'C000001',
        'tipo' => 'Telefone',
        'descricao' => 'Geral',
        'valor' => '(27) 3333-0000',
        'ordem_num' => 1,
        'ordem_idx' => 0,
        'fonte' => 'base mascarada',
        'vigente_desde' => '2026-06-01',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->fillForm([
            'tipo' => 'WhatsApp',
            'descricao' => 'Gabinete',
            'valor' => '(27) 99999-0001',
            'ordem_num' => 2,
            'ordem_idx' => 3,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $contato->refresh();

    expect($contato->tipo)->toBe('WhatsApp')
        ->and($contato->descricao)->toBe('Gabinete')
        ->and($contato->valor)->toBe('(27) 99999-0001')
        ->and($contato->ordem_num)->toBe(2.0)
        ->and($contato->ordem_idx)->toBe(3)
        ->and($contato->fonte)->toBe('edição manual')
        ->and($contato->vigente_desde?->toDateString())->toBe(now()->toDateString());
});

it('grava vazio, não nulo, ao limpar a descrição', function () {
    $contato = Contato::factory()->create(['descricao' => 'Geral', 'valor' => '(27) 3333-0000']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->fillForm(['descricao' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($contato->refresh()->descricao)->toBe('');
});

it('regrava a procedência só quando o valor ou o tipo muda', function () {
    $contato = Contato::factory()->create([
        'tipo' => 'Telefone',
        'descricao' => 'Geral',
        'valor' => '(27) 3333-0000',
        'fonte' => 'base mascarada',
        'vigente_desde' => '2026-06-01',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->fillForm(['descricao' => 'Recepção'])
        ->call('save')
        ->assertHasNoFormErrors();

    $contato->refresh();

    expect($contato->descricao)->toBe('Recepção')
        ->and($contato->fonte)->toBe('base mascarada')
        ->and($contato->vigente_desde?->toDateString())->toBe('2026-06-01');

    Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->fillForm(['tipo' => 'Ramal'])
        ->call('save')
        ->assertHasNoFormErrors();

    $contato->refresh();

    expect($contato->tipo)->toBe('Ramal')
        ->and($contato->fonte)->toBe('edição manual')
        ->and($contato->vigente_desde?->toDateString())->toBe(now()->toDateString());
});

it('aceita número mascarado do catálogo sem tocar no valor', function () {
    $contato = Contato::factory()->create([
        'tipo' => 'Telefone',
        'descricao' => 'Geral',
        'valor' => '(27) 3333-XXXX',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->fillForm(['descricao' => 'Atendimento'])
        ->call('save')
        ->assertHasNoFormErrors();

    $contato->refresh();

    expect($contato->descricao)->toBe('Atendimento')
        ->and($contato->valor)->toBe('(27) 3333-XXXX')
        ->and($contato->fonte)->toBe('teste');
});

it('recusa número fora do formato e e-mail inválido', function () {
    $contato = Contato::factory()->create(['tipo' => 'Telefone', 'valor' => '(27) 3333-0000']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->fillForm(['valor' => 'abc'])
        ->call('save')
        ->assertHasFormErrors(['valor']);

    expect($contato->refresh()->valor)->toBe('(27) 3333-0000');

    Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->fillForm(['tipo' => 'E-mail', 'valor' => 'sem-arroba'])
        ->call('save')
        ->assertHasFormErrors(['valor']);

    expect($contato->refresh()->tipo)->toBe('Telefone')
        ->and($contato->valor)->toBe('(27) 3333-0000');
});

it('aceita e-mail válido no tipo E-mail', function () {
    $contato = Contato::factory()->create(['tipo' => 'Telefone', 'valor' => '(27) 3333-0000']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditContato::class, ['record' => $contato->getRouteKey()])
        ->fillForm(['tipo' => 'E-mail', 'valor' => 'gabinete@exemplo.jus.br'])
        ->call('save')
        ->assertHasNoFormErrors();

    $contato->refresh();

    expect($contato->tipo)->toBe('E-mail')
        ->and($contato->valor)->toBe('gabinete@exemplo.jus.br')
        ->and($contato->fonte)->toBe('edição manual');
});

it('mostra local e nó na edição do contato', function () {
    $local = Local::factory()->create(['nome' => 'Fórum de Vitória']);
    $no = No::factory()->for($local)->create(['nome' => 'Secretaria Unificada']);
    $noNo = Contato::factory()->for($local)->create(['no_id' => $no->id, 'valor' => '(27) 3333-0001']);
    $doLocal = Contato::factory()->for($local)->create(['no_id' => null, 'valor' => '(27) 3333-0002']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    $this->get('/admin/contatos/'.$noNo->id.'/edit')
        ->assertOk()
        ->assertSee('Fórum de Vitória')
        ->assertSee('Secretaria Unificada');

    $this->get('/admin/contatos/'.$doLocal->id.'/edit')
        ->assertOk()
        ->assertSee('contato do local');
});

it('filtra os contatos por local na listagem', function () {
    $vitoria = Local::factory()->create(['nome' => 'Fórum de Vitória']);
    $vilaVelha = Local::factory()->create(['nome' => 'Fórum de Vila Velha']);
    $contatoVitoria = Contato::factory()->for($vitoria)->create(['valor' => '(27) 3333-0001']);
    $contatoVilaVelha = Contato::factory()->for($vilaVelha)->create(['valor' => '(27) 3333-0002']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(ListContatos::class)
        ->filterTable('local_id', $vitoria->id)
        ->assertCanSeeTableRecords([$contatoVitoria])
        ->assertCanNotSeeTableRecords([$contatoVilaVelha]);
});

it('filtra os contatos por tipo na listagem', function () {
    $local = Local::factory()->create();
    $telefone = Contato::factory()->for($local)->create(['tipo' => 'Telefone', 'valor' => '(27) 3333-0001']);
    $email = Contato::factory()->for($local)->create([
        'tipo' => 'E-mail',
        'valor' => 'gabinete@exemplo.jus.br',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(ListContatos::class)
        ->filterTable('tipo', 'E-mail')
        ->assertCanSeeTableRecords([$email])
        ->assertCanNotSeeTableRecords([$telefone]);
});

it('busca contatos pelo valor na listagem', function () {
    $local = Local::factory()->create();
    $achado = Contato::factory()->for($local)->create(['valor' => '(27) 3333-0001']);
    $outro = Contato::factory()->for($local)->create(['valor' => '(27) 3333-0002']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(ListContatos::class)
        ->searchTable('3333-0001')
        ->assertCanSeeTableRecords([$achado])
        ->assertCanNotSeeTableRecords([$outro]);
});

it('abre a rota de criar contato para o admin', function () {
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/contatos/create')->assertOk();
});

it('nega a rota de criar contato ao demo', function () {
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo)->get('/admin/contatos/create')->assertForbidden();
});
