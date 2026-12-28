<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * O catálogo oficial do PJES não tem Fax (28/12/2026).
     *
     * O tipo sai do CHECK de `contatos.tipo` e da regra `contato_numero_tem_digito`.
     * O DDL não mora aqui: `db/schema.sql` reescreve as duas restrições de forma
     * idempotente (DROP + ADD), como as colunas de conferência da migration
     * 000005. Esta migration só reaplica o schema — base nova nasce sem Fax e a
     * base em uso troca os CHECKs sem perder linha (zero linhas de Fax no seed).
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
     * Volta o CHECK antigo com Fax: as linhas existentes continuam válidas (o
     * CHECK antigo é um superconjunto do novo).
     */
    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE contatos DROP CONSTRAINT IF EXISTS contatos_tipo_check;
            ALTER TABLE contatos ADD CONSTRAINT contatos_tipo_check
              CHECK (tipo IN ('Telefone', 'WhatsApp', 'Ramal', 'E-mail', 'Fax'));
            ALTER TABLE contatos DROP CONSTRAINT IF EXISTS contato_numero_tem_digito;
            ALTER TABLE contatos ADD CONSTRAINT contato_numero_tem_digito
              CHECK (tipo NOT IN ('Telefone', 'WhatsApp', 'Ramal', 'Fax')
                     OR so_digitos(valor) ~ '^[0-9]{8,13}$'
                     OR (valor ~* '^[0-9x()\s.\-+]+$' AND valor ~* '[x]{2,}'));
            SQL);
    }
};
