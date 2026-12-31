<?php

use App\Actions\ListarContatos;
use App\Actions\ResolverFavoritos;
use App\Models\TelefoneUtil;
use App\Support\CteArvore;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Achados Baixos de consulta: CTE recursiva única (B-09), JSON inválido na
 * listagem de contatos (B-10) e uma só carga dos serviços úteis por resolução
 * de favoritos (B-04).
 */

it('carrega os serviços úteis uma vez para vários favoritos do grupo', function () {
    TelefoneUtil::factory()->create(['chave' => 'UTL0001', 'nome' => 'Saúde', 'ordem_idx' => 1]);
    TelefoneUtil::factory()->create(['chave' => 'UTL0002', 'nome' => 'Saúde', 'ordem_idx' => 2]);
    TelefoneUtil::factory()->create(['chave' => 'UTL0003', 'nome' => 'Previdência', 'ordem_idx' => 3]);
    TelefoneUtil::factory()->create(['chave' => 'UTL0004', 'nome' => 'Previdência', 'ordem_idx' => 4]);

    $chaves = [
        TelefoneUtil::chaveDoGrupo('Saúde'),
        TelefoneUtil::chaveDoGrupo('Previdência'),
    ];

    $consultas = 0;
    DB::listen(function ($consulta) use (&$consultas): void {
        if (str_contains($consulta->sql, 'telefones_uteis')) {
            $consultas++;
        }
    });

    $linhas = app(ResolverFavoritos::class)->executar($chaves);

    expect($linhas)->toHaveCount(2)
        ->and($linhas[0]['contatos'])->toBe(2)
        ->and($linhas[0]['url'])->toEndWith('#UTL0001')
        ->and($linhas[1]['contatos'])->toBe(2)
        ->and($linhas[1]['url'])->toEndWith('#UTL0003')
        ->and($consultas)->toBe(1);
});

it('rejeita JSON corrompido na listagem de contatos em vez de devolver vazio', function () {
    Log::spy();

    expect(fn () => ListarContatos::jsonDoBanco('{"itens":', 'itens'))
        ->toThrow(DomainException::class);

    Log::shouldHaveReceived('error')->once();

    expect(ListarContatos::jsonDoBanco(null, 'itens'))->toBe([])
        ->and(ListarContatos::jsonDoBanco('[{"chave":"CT0001"}]', 'itens'))->toBe([['chave' => 'CT0001']]);
});

it('monta a CTE recursiva em um único lugar', function () {
    $sql = CteArvore::sql(
        'n.id AS raiz_id, n.id',
        'a.raiz_id, f.id',
        'WHERE n.local_id = ? AND n.pai_id IS NULL',
    );

    expect($sql)
        ->toContain('WITH RECURSIVE arvore AS (')
        ->toContain('SELECT n.id AS raiz_id, n.id')
        ->toContain('FROM nos n')
        ->toContain('UNION ALL')
        ->toContain('SELECT a.raiz_id, f.id')
        ->toContain('JOIN arvore a ON f.pai_id = a.id')
        ->toContain('WHERE n.local_id = ? AND n.pai_id IS NULL')
        ->not->toContain(';');
});
