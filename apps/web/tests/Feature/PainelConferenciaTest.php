<?php

use App\Actions\ConcederAcesso;
use App\Actions\ConferirContato;
use App\Filament\Pages\Conferencia;
use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Historico;
use App\Models\Local;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('abre a Conferência para o admin com a fila e o progresso', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'valor' => '(27) 3333-0001',
        'vigente_desde' => '2024-03-15',
        'conferido_em' => now()->subDay(),
        'conferido_por' => 'Admin',
    ]);
    Contato::factory()->for($local)->create([
        'chave' => 'C000002',
        'valor' => '(27) 3333-0002',
        'vigente_desde' => '2024-03-15',
    ]);
    Contato::factory()->for($local)->create([
        'chave' => 'C000003',
        'valor' => '(27) 3333-0003',
        'vigente_desde' => null,
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/conferencia')
        ->assertOk()
        ->assertSee('Conferência')
        ->assertSee('1 de 2 com documento conferidos · 1 sem documento')
        ->assertSee('(27) 3333-0001')
        ->assertSee('(27) 3333-0002')
        ->assertDontSee('(27) 3333-0003');
});

it('ordena a fila como o v2: nunca conferidos, conferido há mais tempo, documento mais antigo', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'valor' => '(27) 3333-0001',
        'vigente_desde' => '2024-01-01',
    ]);
    Contato::factory()->for($local)->create([
        'chave' => 'C000002',
        'valor' => '(27) 3333-0002',
        'vigente_desde' => '2025-01-01',
    ]);
    Contato::factory()->for($local)->create([
        'chave' => 'C000003',
        'valor' => '(27) 3333-0003',
        'vigente_desde' => '2023-01-01',
        'conferido_em' => '2026-01-10 10:00:00',
        'conferido_por' => 'Admin',
    ]);
    Contato::factory()->for($local)->create([
        'chave' => 'C000004',
        'valor' => '(27) 3333-0004',
        'vigente_desde' => '2020-01-01',
        'conferido_em' => '2026-06-10 10:00:00',
        'conferido_por' => 'Admin',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(Conferencia::class)
        ->assertSeeInOrder(['(27) 3333-0001', '(27) 3333-0002', '(27) 3333-0003', '(27) 3333-0004']);
});

it('confere gravando quem e quando, sem mexer no valor nem na procedência', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $contato = Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'valor' => '(27) 3333-0001',
        'fonte' => 'oficio-2024-03.pdf',
        'vigente_desde' => '2024-03-15',
    ]);
    $admin = Usuario::factory()->admin()->create(['nome' => 'Ana Gestora']);

    $this->actingAs($admin);

    Livewire::test(Conferencia::class)
        ->callTableAction('conferir', $contato)
        ->assertNotified('Conferido hoje');

    $contato->refresh();

    expect($contato->conferido_em)->not->toBeNull()
        ->and($contato->conferido_por)->toBe('Ana Gestora')
        ->and($contato->valor)->toBe('(27) 3333-0001')
        ->and($contato->fonte)->toBe('oficio-2024-03.pdf')
        ->and($contato->vigente_desde?->toDateString())->toBe('2024-03-15');
});

it('registra a conferência no histórico com autor opaco e retratos antes/depois', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $contato = Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'valor' => '(27) 3333-0001',
        'vigente_desde' => '2024-03-15',
    ]);
    $admin = Usuario::factory()->admin()->create(['nome' => 'Ana Gestora']);

    $this->actingAs($admin);

    Livewire::test(Conferencia::class)->callTableAction('conferir', $contato);

    $linha = Historico::query()->where('acao', 'conferir')->sole();

    expect($linha->entidade)->toBe('contato')
        ->and($linha->entidade_chave)->toBe('C000001')
        ->and($linha->autor)->toBe(sprintf('usr_%05d:admin', $admin->id))
        ->and($linha->antes['conferido_em'])->toBeNull()
        ->and($linha->antes['conferido_por'])->toBe('')
        ->and($linha->depois['conferido_por'])->toBe('Ana Gestora')
        ->and($linha->depois['conferido_em'])->toBeString();
});

it('mostra a fila inteira ao gestor e habilita Conferir só dentro do escopo', function () {
    $vitoria = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $vilaVelha = Comarca::factory()->create(['chave' => 'MUN0002', 'nome' => 'Vila Velha']);
    $localVitoria = Local::factory()->for($vitoria)->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $localVilaVelha = Local::factory()->for($vilaVelha)->create(['chave' => 'FOR0002', 'nome' => 'Fórum de Vila Velha']);
    $dentro = Contato::factory()->for($localVitoria)->create([
        'chave' => 'C000001',
        'valor' => '(27) 3333-0001',
        'vigente_desde' => '2024-03-15',
    ]);
    $fora = Contato::factory()->for($localVilaVelha)->create([
        'chave' => 'C000002',
        'valor' => '(27) 3333-0002',
        'vigente_desde' => '2024-03-15',
    ]);
    $gestor = Usuario::factory()->gestor()->create();

    app(ConcederAcesso::class)->executar($gestor, 'comarca', 'MUN0001', $gestor);

    $this->actingAs($gestor);

    expect($gestor->can('conferir', $dentro))->toBeTrue()
        ->and($gestor->can('conferir', $fora))->toBeFalse();

    Livewire::test(Conferencia::class)
        ->assertCanSeeTableRecords([$dentro, $fora])
        ->assertTableActionEnabled('conferir', $dentro)
        ->assertTableActionDisabled('conferir', $fora)
        ->callTableAction('conferir', $dentro);

    expect($dentro->refresh()->conferido_por)->toBe($gestor->nome)
        ->and($fora->refresh()->conferido_em)->toBeNull();

    expect(fn () => app(ConferirContato::class)->executar($fora, $gestor))
        ->toThrow(AuthorizationException::class);

    expect($fora->refresh()->conferido_em)->toBeNull()
        ->and(Historico::query()->where('acao', 'conferir')->where('entidade_chave', 'C000002')->exists())->toBeFalse();
});

it('deixa o demo ver a fila sem conferir', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $contato = Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'valor' => '(27) 3333-0001',
        'vigente_desde' => '2024-03-15',
    ]);
    $demo = Usuario::factory()->demo()->create();

    $this->actingAs($demo);

    Livewire::test(Conferencia::class)
        ->assertCanSeeTableRecords([$contato])
        ->assertTableActionDisabled('conferir', $contato);

    expect(fn () => app(ConferirContato::class)->executar($contato, $demo))
        ->toThrow(AuthorizationException::class);
});

it('filtra por documento e por situação', function () {
    $local = Local::factory()->create(['chave' => 'FOR0001', 'nome' => 'Fórum de Vitória']);
    $comDocumento = Contato::factory()->for($local)->create([
        'chave' => 'C000001',
        'valor' => '(27) 3333-0001',
        'vigente_desde' => '2024-03-15',
    ]);
    $nuncaConferido = Contato::factory()->for($local)->create([
        'chave' => 'C000002',
        'valor' => '(27) 3333-0002',
        'vigente_desde' => '2024-03-15',
    ]);
    $semDocumento = Contato::factory()->for($local)->create([
        'chave' => 'C000003',
        'valor' => '(27) 3333-0003',
        'vigente_desde' => null,
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(Conferencia::class)
        ->assertCanSeeTableRecords([$comDocumento, $nuncaConferido])
        ->assertCanNotSeeTableRecords([$semDocumento])
        ->filterTable('documento', 'sem')
        ->assertCanSeeTableRecords([$semDocumento])
        ->assertCanNotSeeTableRecords([$comDocumento, $nuncaConferido]);

    Livewire::test(Conferencia::class)
        ->callTableAction('conferir', $nuncaConferido)
        ->filterTable('situacao', 'conferido')
        ->assertCanSeeTableRecords([$nuncaConferido])
        ->assertCanNotSeeTableRecords([$comDocumento]);
});

it('exige sessão para a Conferência', function () {
    $this->get('/admin/conferencia')->assertRedirect('/admin/login');

    $inativo = Usuario::factory()->inativo()->create();

    $this->actingAs($inativo)->get('/admin/conferencia')->assertForbidden();
});
