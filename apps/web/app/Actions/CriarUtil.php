<?php

namespace App\Actions;

use App\Models\Historico;
use App\Models\TelefoneUtil;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Cadastro manual de telefone útil pelo painel: chave sequencial `UTL####`,
 * procedência "criação manual" com a data de hoje e `historico.acao = criar`.
 * O catálogo é global — só quem tem escopo total cria (Policy `criarUtil`).
 */
final class CriarUtil
{
    /**
     * @param  array{nome?:mixed, tipo?:mixed, valor?:mixed, ordem_idx?:mixed}  $dados
     */
    public function executar(array $dados, Usuario $ator): TelefoneUtil
    {
        Gate::forUser($ator)->authorize('criarUtil', TelefoneUtil::class);

        $nome = trim((string) ($dados['nome'] ?? ''));
        $valor = trim((string) ($dados['valor'] ?? ''));
        $tipo = (string) ($dados['tipo'] ?? 'Telefone');

        if ($nome === '') {
            throw new DomainException('O nome do serviço é obrigatório.');
        }

        if ($valor === '') {
            throw new DomainException('O valor do telefone útil é obrigatório.');
        }

        if (! array_key_exists($tipo, TelefoneUtil::TIPOS)) {
            throw new DomainException('Tipo de telefone útil desconhecido.');
        }

        return DB::transaction(function () use ($dados, $ator, $nome, $valor, $tipo): TelefoneUtil {
            $this->travarChave();

            $util = TelefoneUtil::create([
                'chave' => TelefoneUtil::proximaChave(),
                'nome' => $nome,
                'tipo' => $tipo,
                'valor' => $valor,
                'ordem_idx' => (int) ($dados['ordem_idx'] ?? 0),
                'fonte' => 'criação manual',
                'vigente_desde' => now()->toDateString(),
            ]);

            Historico::registrar($ator, 'criar', 'util', $util->chave, null, Historico::retrato($util));

            return $util;
        });
    }

    /**
     * Trava por chave dentro da transação: duas criações simultâneas não
     * calculam o mesmo "maior + 1". O advisory lock solta no commit.
     */
    private function travarChave(): void
    {
        DB::statement('select pg_advisory_xact_lock(hashtext(?))', ['telefones_uteis.chave']);
    }
}
