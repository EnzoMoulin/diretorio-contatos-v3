<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * A conferência ("✓ Conferi") do contato acrescentou `conferido_em` e
     * `conferido_por` ao baseline. O DDL continua em `db/schema.sql`, que é
     * idempotente de propósito (o acréscimo é `ADD COLUMN IF NOT EXISTS`):
     * esta migration só o reaplica — banco criado antes das colunas as ganha, e
     * banco novo não sente diferença (a baseline já as criou).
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
     * Só as duas colunas e o índice da fila saem: o resto do baseline é chão
     * das migrations anteriores e derrubá-lo aqui quebraria o rollback delas.
     */
    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS ix_contatos_conferencia;
            ALTER TABLE contatos DROP COLUMN IF EXISTS conferido_em;
            ALTER TABLE contatos DROP COLUMN IF EXISTS conferido_por;
        SQL);
    }
};
