<?php

use App\Actions\AlterarPapel;
use App\Actions\AprovarPedido;
use App\Actions\AtualizarUsuario;
use App\Actions\ConcederAcesso;
use App\Actions\CriarUsuario;
use App\Actions\DefinirAtivo;
use App\Actions\DefinirSenha;
use App\Actions\RevogarAcesso;
use App\Models\Comarca;
use App\Models\Pedido;
use App\Models\Usuario;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Autorização dentro das Actions (B-05) e validação da criação de usuário
 * pela Action (B-11). As telas já checam a Policy; estes testes provam que o
 * caminho direto (artisan, comando, outro código) não fura a mesma regra.
 */

it('nega as ações de administração a um ator que não é ADMIN', function () {
    Comarca::factory()->create(['chave' => 'MUN0001']);
    $editor = Usuario::factory()->create();
    $alvo = Usuario::factory()->create();

    expect(fn () => app(CriarUsuario::class)->executar('Beltrana', 'beltrana@exemplo.com', 'senha-valida', 'EDITOR', $editor))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(AtualizarUsuario::class)->executar($alvo, 'Outro Nome', 'outro@exemplo.com', $editor))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(AlterarPapel::class)->executar($alvo, 'DEMO', $editor))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(DefinirAtivo::class)->executar($alvo, false, $editor))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(DefinirSenha::class)->executar($alvo, 'senha-valida-123', $editor))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(ConcederAcesso::class)->executar($alvo, 'comarca', 'MUN0001', $editor))
        ->toThrow(AuthorizationException::class);

    expect(fn () => app(RevogarAcesso::class)->executar($alvo, 'comarca', 'MUN0001', $editor))
        ->toThrow(AuthorizationException::class);
});

it('nega a criação de usuário sem ator', function () {
    expect(fn () => app(CriarUsuario::class)->executar('Beltrana', 'beltrana@exemplo.com', 'senha-valida'))
        ->toThrow(AuthorizationException::class);
});

it('mantém a validação de domínio antes da autorização', function () {
    $editor = Usuario::factory()->create();
    $alvo = Usuario::factory()->create(['email' => 'ocupado@exemplo.com']);

    expect(fn () => app(AtualizarUsuario::class)->executar($alvo, 'Outro Nome', 'sem-arroba', $editor))
        ->toThrow(DomainException::class);

    expect(fn () => app(AlterarPapel::class)->executar($alvo, 'PAPEL_INVALIDO', $editor))
        ->toThrow(DomainException::class);

    expect(fn () => app(DefinirSenha::class)->executar($alvo, 'curta', $editor))
        ->toThrow(DomainException::class);
});

it('permite ao ADMIN ativo e preserva as validações de CriarUsuario', function () {
    $admin = Usuario::factory()->admin()->create();

    $criado = app(CriarUsuario::class)->executar('Beltrana', 'Beltrana@Exemplo.com', 'senha-valida', 'EDITOR', $admin);

    expect($criado->email)->toBe('beltrana@exemplo.com')
        ->and($criado->papel)->toBe('EDITOR');

    expect(fn () => app(CriarUsuario::class)->executar('', 'novo@exemplo.com', 'senha-valida', 'EDITOR', $admin))
        ->toThrow(DomainException::class);

    expect(fn () => app(CriarUsuario::class)->executar('Novo', 'sem-arroba', 'senha-valida', 'EDITOR', $admin))
        ->toThrow(DomainException::class);

    expect(fn () => app(CriarUsuario::class)->executar('Duplicado', strtoupper($admin->email), 'senha-valida', 'EDITOR', $admin))
        ->toThrow(DomainException::class);
});

it('não aprova pedido com e-mail inválido', function () {
    $admin = Usuario::factory()->admin()->create();
    $pedido = Pedido::factory()->create([
        'nome' => 'Sem Arroba',
        'email' => 'sem-arroba',
        'alvo_chave' => null,
    ]);

    expect(fn () => app(AprovarPedido::class)->executar($pedido, $admin))
        ->toThrow(DomainException::class);

    expect($pedido->fresh()->status)->toBe('pendente')
        ->and(Usuario::query()->where('nome', 'Sem Arroba')->count())->toBe(0);
});
