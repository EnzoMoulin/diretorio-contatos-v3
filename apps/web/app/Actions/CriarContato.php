<?php

namespace App\Actions;

use App\Models\Contato;
use App\Models\Historico;
use App\Models\Local;
use App\Models\No;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Cadastro manual de contato pelo painel — escrita que o admin do v2 tinha e
 * que o v3 ganha aqui: chave sequencial `C######`, procedência "criação
 * manual" com a data de hoje, conferência vazia e `historico.acao = criar`.
 * A autorização é a da Policy: papel que escreve e escopo que cobre o local
 * ou o nó escolhidos.
 */
final class CriarContato
{
    /**
     * @param  array{local_id?:mixed, no_id?:mixed, tipo?:mixed, descricao?:mixed, valor?:mixed, ordem_num?:mixed, ordem_idx?:mixed}  $dados
     */
    public function executar(array $dados, Usuario $ator): Contato
    {
        $localId = (int) ($dados['local_id'] ?? 0);
        $noId = filled($dados['no_id'] ?? null) ? (int) $dados['no_id'] : null;

        Gate::forUser($ator)->authorize('criarContato', new Contato([
            'local_id' => $localId,
            'no_id' => $noId,
        ]));

        $local = Local::query()->whereKey($localId)->whereNull('arquivado_em')->first();

        if ($local === null) {
            throw new DomainException('O local escolhido não existe ou está arquivado.');
        }

        if ($noId !== null) {
            $no = No::query()->whereKey($noId)->whereNull('arquivado_em')->first();

            if ($no === null || (int) $no->local_id !== (int) $local->id) {
                throw new DomainException('A unidade escolhida não pertence ao local.');
            }
        }

        $tipo = (string) ($dados['tipo'] ?? '');
        $valor = trim((string) ($dados['valor'] ?? ''));

        if (! array_key_exists($tipo, Contato::TIPOS)) {
            throw new DomainException('Tipo de contato desconhecido.');
        }

        if ($valor === '') {
            throw new DomainException('O valor do contato é obrigatório.');
        }

        return DB::transaction(function () use ($dados, $ator, $localId, $noId, $tipo, $valor): Contato {
            $this->travarChave();

            $contato = Contato::create([
                'chave' => Contato::proximaChave(),
                'local_id' => $localId,
                'no_id' => $noId,
                'tipo' => $tipo,
                'descricao' => trim((string) ($dados['descricao'] ?? '')),
                'valor' => $valor,
                'ordem_num' => filled($dados['ordem_num'] ?? null) ? (float) $dados['ordem_num'] : null,
                'ordem_idx' => (int) ($dados['ordem_idx'] ?? 0),
                'fonte' => 'criação manual',
                'vigente_desde' => now()->toDateString(),
                'conferido_por' => '',
            ]);

            Historico::registrar($ator, 'criar', 'contato', $contato->chave, null, Historico::retrato($contato));

            return $contato;
        });
    }

    /**
     * Trava por chave dentro da transação: duas criações simultâneas não
     * calculam o mesmo "maior + 1". O advisory lock solta no commit.
     */
    private function travarChave(): void
    {
        DB::statement('select pg_advisory_xact_lock(hashtext(?))', ['contatos.chave']);
    }
}
