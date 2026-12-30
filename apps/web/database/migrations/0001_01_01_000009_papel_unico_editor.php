<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Papel único de escrita (29/12/2026, ADR-012): `GESTOR_COMARCA` e `EDITOR`
     * tinham a mesma autorização — o que recorta o poder é a tabela `acessos`
     * (comarca, local ou unidade), não o papel. `GESTOR_COMARCA` sai do CHECK e
     * as contas existentes com esse papel viram `EDITOR`, mantendo os acessos.
     *
     * O `down()` restaura o CHECK antigo, mas não devolve o papel às contas
     * convertidas: `EDITOR` e o antigo `GESTOR_COMARCA` são indistinguíveis
     * depois da conversão.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE usuarios DROP CONSTRAINT IF EXISTS usuarios_papel_check;
            UPDATE usuarios SET papel = 'EDITOR' WHERE papel = 'GESTOR_COMARCA';
            ALTER TABLE usuarios ADD CONSTRAINT usuarios_papel_check
                CHECK (papel IN ('ADMIN', 'EDITOR', 'DEMO'));
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE usuarios DROP CONSTRAINT IF EXISTS usuarios_papel_check;
            ALTER TABLE usuarios ADD CONSTRAINT usuarios_papel_check
                CHECK (papel IN ('ADMIN', 'GESTOR_COMARCA', 'EDITOR', 'DEMO'));
            SQL);
    }
};
