<?php

use App\Actions\AlterarPapel;
use App\Actions\AtualizarUsuario;
use App\Actions\DefinirAtivo;
use App\Actions\DefinirSenha;
use App\Filament\Resources\Usuarios\Pages\CreateUsuario;
use App\Filament\Resources\Usuarios\Pages\EditUsuario;
use App\Filament\Resources\Usuarios\Pages\ListUsuarios;
use App\Filament\Resources\Usuarios\UsuarioResource;
use App\Models\Auditoria;
use App\Models\Usuario;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('abre a lista de usuários para o admin com papel, situação e contador', function () {
    $admin = Usuario::factory()->admin()->create(['nome' => 'Ana Administradora', 'email' => 'ana@exemplo.jus.br']);
    $gestor = Usuario::factory()->gestor()->inativo()->create(['nome' => 'Bruno Gestor', 'email' => 'bruno@exemplo.jus.br']);

    $this->actingAs($admin)
        ->get('/admin/usuarios')
        ->assertOk()
        ->assertSee('Ana Administradora')
        ->assertSee('bruno@exemplo.jus.br')
        ->assertSee('Administrador')
        ->assertSee('Gestor de comarca')
        ->assertSee('Inativo')
        ->assertSee('2 usuários no total · 1 ativo')
        ->assertSee('Novo usuário');

    Livewire::test(ListUsuarios::class)
        ->searchTable('bruno@exemplo')
        ->assertCanSeeTableRecords([$gestor])
        ->assertCanNotSeeTableRecords([$admin]);
});

it('filtra a lista por papel e situação', function () {
    $admin = Usuario::factory()->admin()->create(['nome' => 'Ana Administradora']);
    $gestor = Usuario::factory()->gestor()->create(['nome' => 'Bruno Gestor']);
    $inativo = Usuario::factory()->demo()->inativo()->create(['nome' => 'Carla Demonstração']);

    $this->actingAs($admin);

    Livewire::test(ListUsuarios::class)
        ->assertCanSeeTableRecords([$admin, $gestor, $inativo])
        ->filterTable('papel', 'ADMIN')
        ->assertCanSeeTableRecords([$admin])
        ->assertCanNotSeeTableRecords([$gestor, $inativo]);

    Livewire::test(ListUsuarios::class)
        ->filterTable('ativo', false)
        ->assertCanSeeTableRecords([$inativo])
        ->assertCanNotSeeTableRecords([$admin, $gestor]);
});

it('cria usuário pelo painel com senha, papel e auditoria', function () {
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(CreateUsuario::class)
        ->fillForm([
            'nome' => '  Beltrana Souza  ',
            'email' => 'Beltrana.Souza@Exemplo.Jus.BR',
            'papel' => 'GESTOR_COMARCA',
            'ativo' => true,
            'senha' => 'senha-inicial-1',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $novo = Usuario::query()->where('email', 'beltrana.souza@exemplo.jus.br')->firstOrFail();

    expect($novo->nome)->toBe('Beltrana Souza')
        ->and($novo->papel)->toBe('GESTOR_COMARCA')
        ->and($novo->ativo)->toBeTrue()
        ->and(Hash::check('senha-inicial-1', $novo->senha))->toBeTrue();

    $auditoria = Auditoria::query()->where('acao', 'usuario.criado')->firstOrFail();

    expect($auditoria->ator_id)->toBe($admin->id)
        ->and($auditoria->entidade_chave)->toBe('beltrana.souza@exemplo.jus.br')
        ->and($auditoria->depois['papel'])->toBe('GESTOR_COMARCA');

    Livewire::test(CreateUsuario::class)
        ->fillForm([
            'nome' => 'Carlos Inativo',
            'email' => 'carlos@exemplo.jus.br',
            'papel' => 'EDITOR',
            'ativo' => false,
            'senha' => 'senha-inicial-2',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Usuario::query()->where('email', 'carlos@exemplo.jus.br')->value('ativo'))->toBeFalse();
});

it('recusa e-mail repetido em qualquer caixa e senha curta no formulário', function () {
    Usuario::factory()->create(['email' => 'ocupado@exemplo.jus.br']);
    $admin = Usuario::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test(CreateUsuario::class)
        ->fillForm([
            'nome' => 'Outra Pessoa',
            'email' => 'Ocupado@Exemplo.Jus.BR',
            'papel' => 'EDITOR',
            'senha' => 'curta',
        ])
        ->call('create')
        ->assertHasFormErrors(['email', 'senha']);

    expect(Usuario::query()->where('email', 'ocupado@exemplo.jus.br')->count())->toBe(1);
});

it('altera papel, situação e senha de outro usuário pela edição com auditoria', function () {
    $admin = Usuario::factory()->admin()->create();
    $alvo = Usuario::factory()->create(['nome' => 'Pessoa Alvo', 'email' => 'alvo@exemplo.jus.br']);

    $this->actingAs($admin);

    Livewire::test(EditUsuario::class, ['record' => $alvo->getRouteKey()])
        ->fillForm([
            'nome' => 'Pessoa Alvo Corrigida',
            'email' => 'Alvo.Corrigida@Exemplo.Jus.br',
            'papel' => 'GESTOR_COMARCA',
            'ativo' => false,
            'nova_senha' => 'nova-senha-9',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $alvo->refresh();

    expect($alvo->nome)->toBe('Pessoa Alvo Corrigida')
        ->and($alvo->email)->toBe('alvo.corrigida@exemplo.jus.br')
        ->and($alvo->papel)->toBe('GESTOR_COMARCA')
        ->and($alvo->ativo)->toBeFalse()
        ->and(Hash::check('nova-senha-9', $alvo->senha))->toBeTrue();

    expect(Auditoria::query()->where('acao', 'usuario.atualizado')->exists())->toBeTrue()
        ->and(Auditoria::query()->where('acao', 'usuario.papel_alterado')->exists())->toBeTrue()
        ->and(Auditoria::query()->where('acao', 'usuario.ativo_alterado')->exists())->toBeTrue()
        ->and(Auditoria::query()->where('acao', 'usuario.senha_definida')->firstOrFail()->depois)->toBe(['senha' => 'definida']);
});

it('não deixa o admin trocar o próprio papel nem a própria situação', function () {
    $admin = Usuario::factory()->admin()->create(['nome' => 'Ana Administradora']);

    $this->actingAs($admin);

    Livewire::test(EditUsuario::class, ['record' => $admin->getRouteKey()])
        ->assertFormFieldDisabled('papel')
        ->assertFormFieldDisabled('ativo')
        ->fillForm([
            'nome' => 'Ana Corrigida',
            'papel' => 'DEMO',
            'ativo' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $admin->refresh();

    expect($admin->nome)->toBe('Ana Corrigida')
        ->and($admin->papel)->toBe('ADMIN')
        ->and($admin->ativo)->toBeTrue();
});

it('protege o último administrador ativo de rebaixamento e desativação', function () {
    $admin = Usuario::factory()->admin()->create();
    $outro = Usuario::factory()->admin()->create();
    Usuario::factory()->admin()->inativo()->create();

    app(AlterarPapel::class)->executar($outro, 'EDITOR', $admin);
    expect($outro->fresh()->papel)->toBe('EDITOR');

    expect(fn () => app(AlterarPapel::class)->executar($admin, 'GESTOR_COMARCA', $admin))
        ->toThrow(DomainException::class, 'O último administrador ativo não pode ser rebaixado.')
        ->and(fn () => app(DefinirAtivo::class)->executar($admin, false, $admin))
        ->toThrow(DomainException::class, 'O último administrador ativo não pode ser desativado.')
        ->and($admin->fresh()->papel)->toBe('ADMIN')
        ->and($admin->fresh()->ativo)->toBeTrue();
});

it('recusa senha curta ou acima de 72 bytes e e-mail repetido nas Actions', function () {
    $usuario = Usuario::factory()->create(['email' => 'dono@exemplo.jus.br']);
    Usuario::factory()->create(['email' => 'tomado@exemplo.jus.br']);

    expect(fn () => app(DefinirSenha::class)->executar($usuario, 'curta'))->toThrow(DomainException::class)
        ->and(fn () => app(DefinirSenha::class)->executar($usuario, str_repeat('á', 40)))->toThrow(DomainException::class)
        ->and(fn () => app(AtualizarUsuario::class)->executar($usuario, 'Dono', 'Tomado@Exemplo.jus.br', $usuario))->toThrow(DomainException::class);

    expect(Auditoria::query()->where('acao', 'usuario.senha_definida')->count())->toBe(0)
        ->and($usuario->fresh()->email)->toBe('dono@exemplo.jus.br');
});

it('deixa o demo ver a lista sem criar nem editar e sem ver e-mails', function () {
    $admin = Usuario::factory()->admin()->create(['nome' => 'Ana Administradora', 'email' => 'ana@exemplo.jus.br']);
    $demo = Usuario::factory()->demo()->create(['nome' => 'Dora Demonstração', 'email' => 'demo@exemplo.jus.br']);

    $this->actingAs($demo);

    expect(UsuarioResource::canViewAny())->toBeTrue()
        ->and(UsuarioResource::canCreate())->toBeFalse()
        ->and(UsuarioResource::canEdit($admin))->toBeFalse();

    $this->get('/admin/usuarios')
        ->assertOk()
        ->assertSee('Ana Administradora')
        ->assertDontSee('ana@exemplo.jus.br')
        ->assertDontSee('demo@exemplo.jus.br')
        ->assertDontSee('Novo usuário');

    Livewire::test(ListUsuarios::class)
        ->assertCanSeeTableRecords([$admin, $demo])
        ->searchTable('Ana')
        ->assertCanSeeTableRecords([$admin])
        ->assertCanNotSeeTableRecords([$demo])
        ->searchTable('ana@exemplo.jus.br')
        ->assertCanNotSeeTableRecords([$admin, $demo]);

    $this->get('/admin/usuarios/create')->assertForbidden();
    $this->get('/admin/usuarios/'.$admin->id.'/edit')->assertForbidden();
});

it('nega criar e editar ao gestor', function () {
    $gestor = Usuario::factory()->gestor()->create();
    $alvo = Usuario::factory()->create();

    $this->actingAs($gestor);

    expect(UsuarioResource::canViewAny())->toBeTrue()
        ->and(UsuarioResource::canCreate())->toBeFalse()
        ->and(UsuarioResource::canEdit($alvo))->toBeFalse();

    $this->get('/admin/usuarios/create')->assertForbidden();
    $this->get('/admin/usuarios/'.$alvo->id.'/edit')->assertForbidden();
});

it('exige sessão para os Usuários', function () {
    $this->get('/admin/usuarios')->assertRedirect('/admin/login');
});
