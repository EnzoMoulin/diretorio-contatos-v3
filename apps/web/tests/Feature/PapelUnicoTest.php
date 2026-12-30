<?php

use App\Actions\AlterarPapel;
use App\Actions\CriarUsuario;
use App\Models\Historico;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('tem três papéis: ADMIN, EDITOR e DEMO, e o editor descreve o escopo concedido', function () {
    expect(Usuario::PAPEIS)->toBe(['ADMIN', 'EDITOR', 'DEMO'])
        ->and(array_keys(Usuario::PAPEIS_ROTULOS))->toBe(['ADMIN', 'EDITOR', 'DEMO'])
        ->and(array_keys(Usuario::PAPEIS_DESCRICAO))->toBe(['ADMIN', 'EDITOR', 'DEMO'])
        ->and(Usuario::PAPEIS_DESCRICAO['EDITOR'])->toContain('escopo concedido');
});

it('recusa o papel extinto na criação e na troca de papel', function () {
    $admin = Usuario::factory()->admin()->create();
    $editor = Usuario::factory()->create();

    expect(fn () => app(CriarUsuario::class)->executar('Antiga Gestora', 'gestora@exemplo.jus.br', 'segredo', 'GESTOR_COMARCA', $admin))
        ->toThrow(DomainException::class, 'Papel inválido: GESTOR_COMARCA.')
        ->and(fn () => app(AlterarPapel::class)->executar($editor, 'GESTOR_COMARCA', $admin))
        ->toThrow(DomainException::class, 'Papel inválido: GESTOR_COMARCA.');
});

it('grava o autor do histórico com o papel do usuário', function () {
    $editor = Usuario::factory()->create();
    $admin = Usuario::factory()->admin()->create();

    expect(Historico::autorDe($editor))->toBe(sprintf('usr_%05d:editor', $editor->id))
        ->and(Historico::autorDe($admin))->toBe(sprintf('usr_%05d:admin', $admin->id));
});

it('converte GESTOR_COMARCA em EDITOR na migration e o banco recusa o papel extinto', function () {
    $usuario = Usuario::factory()->create();

    // Simula a base anterior à migration: CHECK antigo e uma conta GESTOR_COMARCA.
    DB::statement('ALTER TABLE usuarios DROP CONSTRAINT usuarios_papel_check');
    DB::statement("ALTER TABLE usuarios ADD CONSTRAINT usuarios_papel_check CHECK (papel IN ('ADMIN', 'GESTOR_COMARCA', 'EDITOR', 'DEMO'))");
    DB::table('usuarios')->where('id', $usuario->id)->update(['papel' => 'GESTOR_COMARCA']);

    $migracao = require database_path('migrations/0001_01_01_000009_papel_unico_editor.php');
    $migracao->up();

    expect($usuario->fresh()->papel)->toBe('EDITOR');

    $erro = null;

    try {
        DB::table('usuarios')->where('id', $usuario->id)->update(['papel' => 'GESTOR_COMARCA']);
    } catch (QueryException $e) {
        $erro = $e;
    }

    expect($erro)->toBeInstanceOf(QueryException::class)
        ->and($erro->getMessage())->toContain('usuarios_papel_check')
        ->and($erro->getMessage())->toContain('23514');
});
