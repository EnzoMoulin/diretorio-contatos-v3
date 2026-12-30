<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * O arquivamento não é usado no projeto (29/12/2026): as colunas de
     * arquivamento saem de `comarcas`, `locais` e `nos`, e os índices que eram
     * parciais em `arquivado_em IS NULL` voltam a ser totais.
     *
     * O DDL continua em `db/schema.sql`, idempotente: esta migration derruba as
     * colunas (os índices parciais caem junto com elas) e reaplica o baseline,
     * que recria os índices sem o predicado. Base nova nasce direto sem as
     * colunas; base em uso perde só o que não é mais usado.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE comarcas
                DROP COLUMN IF EXISTS arquivado_em,
                DROP COLUMN IF EXISTS arquivado_por,
                DROP COLUMN IF EXISTS arquivado_motivo;
            ALTER TABLE locais
                DROP COLUMN IF EXISTS arquivado_em,
                DROP COLUMN IF EXISTS arquivado_por,
                DROP COLUMN IF EXISTS arquivado_motivo;
            ALTER TABLE nos
                DROP COLUMN IF EXISTS arquivado_em,
                DROP COLUMN IF EXISTS arquivado_por,
                DROP COLUMN IF EXISTS arquivado_motivo;
            SQL);

        $caminho = dirname(base_path(), 2).'/db/schema.sql';

        if (! is_file($caminho)) {
            throw new RuntimeException("Baseline não encontrado em {$caminho}");
        }

        DB::unprepared(file_get_contents($caminho));
    }

    /**
     * Devolve as três colunas e os cinco índices parciais. As linhas existentes
     * nascem ativas (`arquivado_em` nulo), então o estado anterior é preservado.
     */
    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE comarcas
                ADD COLUMN IF NOT EXISTS arquivado_em TIMESTAMPTZ,
                ADD COLUMN IF NOT EXISTS arquivado_por TEXT NOT NULL DEFAULT '',
                ADD COLUMN IF NOT EXISTS arquivado_motivo TEXT NOT NULL DEFAULT '';
            ALTER TABLE locais
                ADD COLUMN IF NOT EXISTS arquivado_em TIMESTAMPTZ,
                ADD COLUMN IF NOT EXISTS arquivado_por TEXT NOT NULL DEFAULT '',
                ADD COLUMN IF NOT EXISTS arquivado_motivo TEXT NOT NULL DEFAULT '';
            ALTER TABLE nos
                ADD COLUMN IF NOT EXISTS arquivado_em TIMESTAMPTZ,
                ADD COLUMN IF NOT EXISTS arquivado_por TEXT NOT NULL DEFAULT '',
                ADD COLUMN IF NOT EXISTS arquivado_motivo TEXT NOT NULL DEFAULT '';
            COMMENT ON COLUMN nos.arquivado_em IS
              'Arquivar pai não toca nos filhos: a invisibilidade é computada por subárvore (WITH RECURSIVE). Exclusão em cascata é proibida.';
            DROP INDEX IF EXISTS ux_locais_nome;
            CREATE UNIQUE INDEX ux_locais_nome
              ON locais (coalesce(comarca_id, 0), nome)
              WHERE arquivado_em IS NULL;
            DROP INDEX IF EXISTS ix_locais_comarca;
            CREATE INDEX ix_locais_comarca
              ON locais (comarca_id, ordem_num, ordem_idx)
              WHERE arquivado_em IS NULL;
            DROP INDEX IF EXISTS ix_nos_local;
            CREATE INDEX ix_nos_local
              ON nos (local_id, ordem_num, ordem_idx)
              WHERE arquivado_em IS NULL;
            DROP INDEX IF EXISTS ix_nos_pai;
            CREATE INDEX ix_nos_pai
              ON nos (pai_id, ordem_num, ordem_idx)
              WHERE arquivado_em IS NULL;
            DROP INDEX IF EXISTS ux_nos_nome_irmao;
            CREATE UNIQUE INDEX ux_nos_nome_irmao
              ON nos (local_id, coalesce(pai_id, 0), nome)
              WHERE arquivado_em IS NULL;
            SQL);
    }
};
