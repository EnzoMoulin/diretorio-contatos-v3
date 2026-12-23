<?php

namespace App\Console\Commands;

use App\Observabilidade\ResumoDiario;
use DateTimeImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ResumoDeEventos extends Command
{
    protected $signature = 'eventos:resumo {--dia= : data AAAA-MM-DD (padrão: ontem)}';

    protected $description = 'Imprime no log o resumo de requisições e erros de um dia do eventos';

    public function handle(ResumoDiario $resumo): int
    {
        $dia = $this->option('dia') ?: now()->subDay()->toDateString();

        if (! $this->dataValida($dia)) {
            $this->error("dia inválido: {$dia} (use AAAA-MM-DD)");

            return self::FAILURE;
        }

        $dados = $resumo->doDia($dia);

        if ($dados['total'] > 0) {
            Log::info('resumo diario', $dados);
        }

        $this->line($this->linha($dados));

        return self::SUCCESS;
    }

    private function dataValida(string $dia): bool
    {
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $dia);

        return $data !== false && $data->format('Y-m-d') === $dia;
    }

    /**
     * @param  array{dia: string, total: int, erros: int, erros_servidor: int, rotas: list<array{rota: string, total: int, erros: int}>}  $dados
     */
    private function linha(array $dados): string
    {
        if ($dados['total'] === 0) {
            return "{$dados['dia']}: nenhuma requisição registrada.";
        }

        $rotas = array_map(
            fn (array $rota) => "{$rota['rota']} {$rota['total']}",
            $dados['rotas'],
        );

        return sprintf(
            '%s: %s requisições · %d erros (%d de servidor) · rotas: %s',
            $dados['dia'],
            number_format($dados['total'], 0, ',', '.'),
            $dados['erros'],
            $dados['erros_servidor'],
            implode(', ', $rotas),
        );
    }
}
