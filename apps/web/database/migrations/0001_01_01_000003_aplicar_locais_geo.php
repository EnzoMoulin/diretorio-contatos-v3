<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration
{
    /**
     * A ideia 01 (#5) acrescentou `locais_geo` ao baseline. O DDL continua em
     * `db/schema.sql`, que é idempotente de propósito (`CREATE ... IF NOT
     * EXISTS`, verificado pela invariante 0): esta migration só o reaplica —
     * banco criado antes da tabela existe ganha `locais_geo`, e banco novo não
     * sente diferença (a migration anterior já criou tudo).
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
     * Só a tabela da ideia 01 sai: o resto do baseline é chão das migrations
     * anteriores e derrubá-lo aqui quebraria o rollback delas.
     */
    public function down(): void
    {
        DB::unprepared('DROP TABLE IF EXISTS locais_geo;');
    }
};
