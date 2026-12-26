<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Os três índices de expressão da busca (`ix_comarcas_nome_trgm`,
     * `ix_locais_busca_trgm` e `ix_nos_nome_trgm`) entraram no baseline. O DDL
     * continua em `db/schema.sql`, que é idempotente de propósito (`CREATE
     * INDEX IF NOT EXISTS`): esta migration só o reaplica — banco criado antes
     * dos índices os ganha, e banco novo não sente diferença (a baseline já os
     * criou).
     */
    public function up(): void
    {
        $caminho = dirname(base_path(), 2).'/db/schema.sql';

        if (! is_file($caminho)) {
            throw new RuntimeException("Baseline não encontrado em {$caminho}");
        }

        DB::unprepared(file_get_contents($caminho));
    }

    /**
     * Só os três índices saem: o resto do baseline é chão das migrations
     * anteriores e derrubá-lo aqui quebraria o rollback delas.
     */
    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS ix_comarcas_nome_trgm;
            DROP INDEX IF EXISTS ix_locais_busca_trgm;
            DROP INDEX IF EXISTS ix_nos_nome_trgm;
        SQL);
    }
};
