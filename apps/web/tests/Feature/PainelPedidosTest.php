<?php

use App\Actions\AprovarPedido;
use App\Actions\RecusarPedido;
use App\Filament\Pages\Pedidos;
use App\Models\Acesso;
use App\Models\Auditoria;
use App\Models\Comarca;
use App\Models\Pedido;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('abre os Pedidos para o admin com os pendentes e o progresso no topo', function () {
    Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    Pedido::factory()->create([
        'nome' => 'Marina Alves',
        'email' => 'marina.alves@exemplo.jus.br',
        'nivel' => 'comarca',
        'alvo_chave' => 'MUN0001',
    ]);
    Pedido::factory()->recusado('Fora do escopo')->create([
        'nome' => 'Rafael Gomes',
        'email' => 'rafael.gomes@exemplo.jus.br',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/pedidos')
        ->assertOk()
        ->assertSee('Pedidos de acesso')
        ->assertSee('1 aguardando decisão · 2 no total')
        ->assertSee('Marina Alves')
        ->assertDontSee('Rafael Gomes');
});

it('mostra o motivo inteiro na aba Pedidos, sem cortar no limite da coluna', function () {
    $motivo = 'Preciso acompanhar os mutirões da comarca e o motivo termina aqui.';
    Pedido::factory()->create([
        'nome' => 'Pessoa com motivo longo',
        'email' => 'motivo.longo@exemplo.jus.br',
        'motivo' => $motivo,
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/pedidos')
        ->assertOk()
        ->assertSee($motivo);
});

it('explica no hover o efeito de cada botão: aprovar e recusar têm dicas próprias', function () {
    Pedido::factory()->create(['nome' => 'Pessoa Pendente', 'email' => 'pendente@exemplo.jus.br']);
    $admin = Usuario::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/admin/pedidos')->assertOk()->getContent();

    expect($html)
        ->toContain("content: 'Vincula o usuário e concede o acesso pedido'")
        ->toContain("content: 'Marca o pedido como recusado e guarda o motivo'");
});

it('filtra por situação e por nível', function () {
    $pendente = Pedido::factory()->create(['nome' => 'Pessoa Pendente', 'email' => 'pendente@exemplo.jus.br']);
    $recusado = Pedido::factory()->recusado()->create([
        'nome' => 'Pessoa Recusada',
        'email' => 'recusada@exemplo.jus.br',
        'nivel' => 'local',
        'alvo_chave' => 'FOR0001',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(Pedidos::class)
        ->assertCanSeeTableRecords([$pendente])
        ->assertCanNotSeeTableRecords([$recusado])
        ->filterTable('status', 'recusado')
        ->assertCanSeeTableRecords([$recusado])
        ->assertCanNotSeeTableRecords([$pendente])
        ->filterTable('nivel', 'local')
        ->assertCanSeeTableRecords([$recusado]);
});

it('aprova concedendo o escopo ao usuário do pedido e registra o rastro', function () {
    Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $usuario = Usuario::factory()->gestor()->create(['email' => 'gestor@exemplo.jus.br']);
    $pedido = Pedido::factory()->create([
        'nome' => 'Gestor Já Cadastrado',
        'email' => 'gestor@exemplo.jus.br',
        'nivel' => 'comarca',
        'alvo_chave' => 'MUN0001',
        'usuario_id' => $usuario->id,
    ]);
    $admin = Usuario::factory()->admin()->create(['nome' => 'Ana Gestora']);

    $this->actingAs($admin);

    Livewire::test(Pedidos::class)
        ->callTableAction('aprovar', $pedido)
        ->assertNotified('Pedido aprovado');

    $pedido->refresh();

    expect($pedido->status)->toBe('aprovado')
        ->and($pedido->decidido_por)->toBe($admin->id)
        ->and($pedido->decidido_em)->not->toBeNull()
        ->and($pedido->usuario_id)->toBe($usuario->id)
        ->and($pedido->motivo_recusa)->toBe('')
        ->and(Acesso::query()
            ->where('usuario_id', $usuario->id)
            ->where('nivel', 'comarca')
            ->where('alvo_chave', 'MUN0001')
            ->where('concedido_por', $admin->id)
            ->exists())->toBeTrue()
        ->and(Auditoria::query()
            ->where('acao', 'pedido.aprovado')
            ->where('entidade', 'pedido')
            ->where('entidade_chave', (string) $pedido->id)
            ->where('ator_id', $admin->id)
            ->exists())->toBeTrue()
        ->and(Auditoria::query()->where('acao', 'acesso.concedido')->exists())->toBeTrue()
        ->and(Usuario::query()->count())->toBe(2);

    Livewire::test(Pedidos::class)
        ->removeTableFilter('status')
        ->assertTableActionDisabled('aprovar', $pedido)
        ->assertTableActionDisabled('recusar', $pedido);
});

it('aprova pedido de e-mail sem conta criando um EDITOR ativo e o acesso', function () {
    Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $pedido = Pedido::factory()->create([
        'nome' => 'Marina Alves',
        'email' => 'Marina.Alves@Exemplo.jus.br',
        'nivel' => 'comarca',
        'alvo_chave' => 'MUN0001',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(Pedidos::class)
        ->callTableAction('aprovar', $pedido)
        ->assertNotified('Pedido aprovado');

    $pedido->refresh();
    $criado = Usuario::query()->where('email', 'marina.alves@exemplo.jus.br')->sole();

    expect($pedido->status)->toBe('aprovado')
        ->and($pedido->usuario_id)->toBe($criado->id)
        ->and($criado->nome)->toBe('Marina Alves')
        ->and($criado->papel)->toBe('EDITOR')
        ->and($criado->ativo)->toBeTrue()
        ->and(Acesso::query()
            ->where('usuario_id', $criado->id)
            ->where('nivel', 'comarca')
            ->where('alvo_chave', 'MUN0001')
            ->exists())->toBeTrue()
        ->and(Auditoria::query()->where('acao', 'usuario.criado')->where('entidade_chave', 'marina.alves@exemplo.jus.br')->exists())->toBeTrue();
});

it('aprova pedido sem alvo como acesso amplo sem conceder escopo', function () {
    $pedido = Pedido::factory()->create([
        'nome' => 'Pessoa Ampla',
        'email' => 'ampla@exemplo.jus.br',
        'nivel' => 'comarca',
        'alvo_chave' => null,
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(Pedidos::class)
        ->callTableAction('aprovar', $pedido)
        ->assertNotified('Pedido aprovado');

    expect($pedido->refresh()->status)->toBe('aprovado')
        ->and(Acesso::query()->count())->toBe(0)
        ->and(Usuario::query()->where('email', 'ampla@exemplo.jus.br')->exists())->toBeTrue();
});

it('não aprova pedido com alvo inexistente e não deixa usuário criado pela metade', function () {
    $pedido = Pedido::factory()->create([
        'nome' => 'Pessoa Órfã',
        'email' => 'orfa@exemplo.jus.br',
        'nivel' => 'comarca',
        'alvo_chave' => 'MUN9999',
    ]);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(Pedidos::class)
        ->callTableAction('aprovar', $pedido)
        ->assertNotified('Pedido não aprovado');

    expect($pedido->refresh()->status)->toBe('pendente')
        ->and(Usuario::query()->where('email', 'orfa@exemplo.jus.br')->exists())->toBeFalse()
        ->and(Acesso::query()->count())->toBe(0)
        ->and(Auditoria::query()->count())->toBe(0);
});

it('recusa exigindo motivo pela tela e grava pedido, autor e auditoria', function () {
    $pedido = Pedido::factory()->create(['nome' => 'Pessoa Recusada', 'email' => 'recusada@exemplo.jus.br']);
    $admin = Usuario::factory()->admin()->create(['nome' => 'Ana Gestora']);

    $this->actingAs($admin);

    Livewire::test(Pedidos::class)
        ->callTableAction('recusar', $pedido, data: ['motivo_recusa' => ''])
        ->assertHasTableActionErrors(['motivo_recusa' => 'required']);

    expect($pedido->refresh()->status)->toBe('pendente');

    Livewire::test(Pedidos::class)
        ->callTableAction('recusar', $pedido, data: ['motivo_recusa' => '  Escopo   errado  '])
        ->assertNotified('Pedido recusado');

    $pedido->refresh();

    expect($pedido->status)->toBe('recusado')
        ->and($pedido->motivo_recusa)->toBe('Escopo errado')
        ->and($pedido->decidido_por)->toBe($admin->id)
        ->and($pedido->decidido_em)->not->toBeNull()
        ->and(Auditoria::query()
            ->where('acao', 'pedido.recusado')
            ->where('entidade_chave', (string) $pedido->id)
            ->where('ator_id', $admin->id)
            ->exists())->toBeTrue();
});

it('deixa o demo e o gestor verem a fila sem decidir', function () {
    $pedido = Pedido::factory()->create(['nome' => 'Pessoa Pendente', 'email' => 'pendente@exemplo.jus.br']);
    $demo = Usuario::factory()->demo()->create();
    $gestor = Usuario::factory()->gestor()->create();

    $this->actingAs($demo);

    Livewire::test(Pedidos::class)
        ->assertCanSeeTableRecords([$pedido])
        ->assertTableActionDisabled('aprovar', $pedido)
        ->assertTableActionDisabled('recusar', $pedido);

    expect(fn () => app(AprovarPedido::class)->executar($pedido, $demo))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(RecusarPedido::class)->executar($pedido, 'Sem permissão', $demo))
        ->toThrow(AuthorizationException::class);

    $this->actingAs($gestor);

    Livewire::test(Pedidos::class)
        ->assertTableActionDisabled('aprovar', $pedido)
        ->assertTableActionDisabled('recusar', $pedido);

    expect(fn () => app(AprovarPedido::class)->executar($pedido, $gestor))
        ->toThrow(AuthorizationException::class);

    expect($pedido->refresh()->status)->toBe('pendente')
        ->and(Acesso::query()->count())->toBe(0);
});

it('não decide duas vezes o mesmo pedido e exige motivo na Action', function () {
    Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Vitória']);
    $pedido = Pedido::factory()->create(['alvo_chave' => 'MUN0001']);
    $aprovado = Pedido::factory()->aprovado()->create(['alvo_chave' => 'MUN0001']);
    $admin = Usuario::factory()->admin()->create();

    expect(fn () => app(AprovarPedido::class)->executar($aprovado, $admin))
        ->toThrow(DomainException::class, 'já foi decidido');
    expect(fn () => app(RecusarPedido::class)->executar($pedido, '   ', $admin))
        ->toThrow(DomainException::class, 'Informe o motivo');
    expect(fn () => app(RecusarPedido::class)->executar($pedido, str_repeat('a', 501), $admin))
        ->toThrow(DomainException::class, '500');

    expect($pedido->refresh()->status)->toBe('pendente')
        ->and($aprovado->refresh()->status)->toBe('aprovado');
});

it('exige sessão para os Pedidos', function () {
    $this->get('/admin/pedidos')->assertRedirect('/admin/login');

    $inativo = Usuario::factory()->inativo()->create();

    $this->actingAs($inativo)->get('/admin/pedidos')->assertForbidden();
});
