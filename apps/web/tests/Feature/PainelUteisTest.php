<?php

use App\Actions\ConcederAcesso;
use App\Filament\Resources\Uteis\Pages\EditUtil;
use App\Filament\Resources\Uteis\Pages\ListUteis;
use App\Filament\Resources\Uteis\UtilResource;
use App\Models\Comarca;
use App\Models\Local;
use App\Models\No;
use App\Models\TelefoneUtil;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('abre a listagem de telefones úteis para o admin', function () {
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0001',
        'nome' => 'Central de ajuda',
        'valor' => '(27) 3232-XXXX',
        'ordem_idx' => 1,
    ]);
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0002',
        'nome' => 'Banco (SAC)',
        'valor' => '0800 727  XXXX',
        'ordem_idx' => 2,
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/uteis')
        ->assertOk()
        ->assertSee('Telefones úteis')
        ->assertSee('Central de ajuda')
        ->assertSee('(27) 3232-XXXX')
        ->assertSee('Banco (SAC)')
        ->assertSee('0800 727  XXXX');
});

it('limita os telefones úteis ao escopo total: editor com acesso de comarca não vê a lista', function () {
    $vitoria = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $util = TelefoneUtil::factory()->create(['nome' => 'Central de ajuda', 'valor' => '(27) 3232-XXXX']);
    $editor = Usuario::factory()->create();

    app(ConcederAcesso::class)->executar($editor, 'comarca', $vitoria->chave, $editor);

    $this->actingAs($editor);

    expect(UtilResource::getEloquentQuery()->count())->toBe(0)
        ->and(UtilResource::canViewAny())->toBeTrue()
        ->and(UtilResource::canEdit($util))->toBeFalse();

    $this->get('/admin/uteis')
        ->assertOk()
        ->assertSee('Nenhum telefone útil no seu escopo')
        ->assertDontSee('Central de ajuda');

    $this->get('/admin/uteis/'.$util->id.'/edit')->assertNotFound();
});

it('limita os telefones úteis ao escopo total: editor de nó também não vê a lista', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $unidade = No::factory()->for($local)->create(['chave' => 'UNI0001', 'nome' => 'Secretaria Unificada']);
    $util = TelefoneUtil::factory()->create(['nome' => 'Central de ajuda', 'valor' => '(27) 3232-XXXX']);
    $editor = Usuario::factory()->create();

    app(ConcederAcesso::class)->executar($editor, 'no', $unidade->chave, $editor);

    $this->actingAs($editor);

    expect(UtilResource::getEloquentQuery()->count())->toBe(0)
        ->and(UtilResource::canEdit($util))->toBeFalse();

    $this->get('/admin/uteis')
        ->assertOk()
        ->assertDontSee('Central de ajuda');

    $this->get('/admin/uteis/'.$util->id.'/edit')->assertNotFound();
});

it('deixa o demo ver os telefones úteis sem editar nem criar', function () {
    $util = TelefoneUtil::factory()->create(['nome' => 'Central de ajuda', 'valor' => '(27) 3232-XXXX']);
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo);

    expect(UtilResource::canViewAny())->toBeTrue()
        ->and(UtilResource::canEdit($util))->toBeFalse()
        ->and(UtilResource::canCreate())->toBeFalse()
        ->and(UtilResource::canDelete($util))->toBeFalse();

    $this->get('/admin/uteis')
        ->assertOk()
        ->assertSee('Central de ajuda');

    $this->get('/admin/uteis/'.$util->id.'/edit')->assertForbidden();
});

it('salva a edição de um telefone útil pelo admin', function () {
    $util = TelefoneUtil::factory()->create([
        'chave' => 'UTL0001',
        'nome' => 'Central de ajuda',
        'tipo' => 'Telefone',
        'valor' => '(27) 3232-XXXX',
        'ordem_idx' => 0,
        'fonte' => 'base mascarada',
        'vigente_desde' => '2026-06-01',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditUtil::class, ['record' => $util->getRouteKey()])
        ->fillForm([
            'nome' => 'Ouvidoria',
            'tipo' => 'WhatsApp',
            'valor' => '(27) 99999-0001',
            'ordem_idx' => 3,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $util->refresh();

    expect($util->nome)->toBe('Ouvidoria')
        ->and($util->tipo)->toBe('WhatsApp')
        ->and($util->valor)->toBe('(27) 99999-0001')
        ->and($util->ordem_idx)->toBe(3)
        ->and($util->fonte)->toBe('edição manual')
        ->and($util->vigente_desde?->toDateString())->toBe(now()->toDateString());
});

it('regrava a procedência só quando o valor ou o tipo muda', function () {
    $util = TelefoneUtil::factory()->create([
        'tipo' => 'Telefone',
        'valor' => '(27) 3232-XXXX',
        'fonte' => 'base mascarada',
        'vigente_desde' => '2026-06-01',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditUtil::class, ['record' => $util->getRouteKey()])
        ->fillForm(['nome' => 'Outro serviço', 'ordem_idx' => 5])
        ->call('save')
        ->assertHasNoFormErrors();

    $util->refresh();

    expect($util->nome)->toBe('Outro serviço')
        ->and($util->ordem_idx)->toBe(5)
        ->and($util->fonte)->toBe('base mascarada')
        ->and($util->vigente_desde?->toDateString())->toBe('2026-06-01');

    Livewire::test(EditUtil::class, ['record' => $util->getRouteKey()])
        ->fillForm(['tipo' => 'WhatsApp'])
        ->call('save')
        ->assertHasNoFormErrors();

    $util->refresh();

    expect($util->tipo)->toBe('WhatsApp')
        ->and($util->fonte)->toBe('edição manual')
        ->and($util->vigente_desde?->toDateString())->toBe(now()->toDateString());
});

it('aceita número mascarado do catálogo sem tocar no valor', function () {
    $util = TelefoneUtil::factory()->create([
        'tipo' => 'Telefone',
        'valor' => '(27) 3232-XXXX',
        'fonte' => 'teste',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditUtil::class, ['record' => $util->getRouteKey()])
        ->fillForm(['nome' => 'Atendimento'])
        ->call('save')
        ->assertHasNoFormErrors();

    $util->refresh();

    expect($util->nome)->toBe('Atendimento')
        ->and($util->valor)->toBe('(27) 3232-XXXX')
        ->and($util->fonte)->toBe('teste');
});

it('recusa valor fora do formato', function () {
    $util = TelefoneUtil::factory()->create(['tipo' => 'Telefone', 'valor' => '(27) 3232-0000']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(EditUtil::class, ['record' => $util->getRouteKey()])
        ->fillForm(['valor' => 'abc'])
        ->call('save')
        ->assertHasFormErrors(['valor']);

    expect($util->refresh()->valor)->toBe('(27) 3232-0000');
});

it('mostra chave, serviço e procedência na edição do telefone útil', function () {
    $util = TelefoneUtil::factory()->create([
        'chave' => 'UTL0001',
        'nome' => 'Central de ajuda',
        'tipo' => 'Telefone',
        'valor' => '0800 727  XXXX',
        'fonte' => 'base mascarada',
        'vigente_desde' => '2026-06-01',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/uteis/'.$util->id.'/edit')
        ->assertOk()
        ->assertSee('UTL0001')
        ->assertSee('Central de ajuda')
        ->assertSee('base mascarada')
        ->assertSee('01/06/2026');
});

it('filtra os telefones úteis por tipo na listagem', function () {
    $telefone = TelefoneUtil::factory()->create(['tipo' => 'Telefone', 'valor' => '(27) 3232-0000']);
    $whats = TelefoneUtil::factory()->create(['tipo' => 'WhatsApp', 'valor' => '(27) 99999-0002']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(ListUteis::class)
        ->filterTable('tipo', 'WhatsApp')
        ->assertCanSeeTableRecords([$whats])
        ->assertCanNotSeeTableRecords([$telefone]);
});

it('busca telefones úteis pelo valor na listagem', function () {
    $achado = TelefoneUtil::factory()->create(['valor' => '(27) 3333-0001']);
    $outro = TelefoneUtil::factory()->create(['valor' => '(27) 3333-0002']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(ListUteis::class)
        ->searchTable('3333-0001')
        ->assertCanSeeTableRecords([$achado])
        ->assertCanNotSeeTableRecords([$outro]);
});

it('abre a rota de criar telefone útil para o admin', function () {
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/uteis/create')->assertOk();
});

it('nega a rota de criar telefone útil ao demo', function () {
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo)->get('/admin/uteis/create')->assertForbidden();
});
