<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Contagem diária de requisições por rota e status (item 11 do backlog,
     * #178). Uma linha por combinação `(dia, metodo, rota, status)`; o
     * registro é um upsert que soma 1, não uma linha por requisição — a base
     * fica com poucas dezenas de linhas por dia e nenhum dado pessoal (sem IP,
     * sem caminho concreto, sem query string).
     */
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->date('dia');
            $table->string('metodo', 8);
            $table->string('rota', 120);
            $table->unsignedSmallInteger('status');
            $table->unsignedInteger('contagem');

            $table->primary(['dia', 'metodo', 'rota', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos');
    }
};
