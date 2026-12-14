<?php

namespace App\Actions;

use App\Support\Distancia;
use Illuminate\Support\Str;

/**
 * "Perto de mim" por fórum — ideia 20 (14/12/2026).
 *
 * A lista por distância respondia "qual comarca está mais perto" e devolvia 69
 * linhas; quem abre o app quer o balcão. Aqui a mesma origem (CEP ou GPS) vira
 * até **cinco fóruns**: os da comarca do município do CEP primeiro, depois os
 * mais próximos em linha reta.
 *
 * A comarca do usuário sai do nome, não de polígono: o CEP traz a cidade e a
 * comarca do v3 leva o nome da sede (Vitória, Cachoeiro de Itapemirim…). Sem
 * batida — município sem comarca própria, por exemplo —, a tela não promete
 * "da sua comarca": só ordena por distância.
 *
 * A Sede fica de fora por tipo: não é fórum, é `SEDE`, e quem a lista é a
 * seção dela na capa, não o "perto de mim".
 */
final class ForunsPorDistancia
{
    /** Quantas linhas o painel mostra (o protótipo mostra cinco). */
    public const LIMITE = 5;

    /**
     * @param  array<string, mixed>  $lista  payload de ListarComarcas (usa `pinos`)
     * @param  array{lat: float, lon: float, cidade: string, uf: string}  $origem
     * @return array{
     *     comarca: string|null,
     *     linhas: list<array{chave: string, nome: string, comarca: string, aprox: bool, km: int, numero: int, da_comarca: bool}>,
     *     da_comarca: list<array<string, mixed>>,
     *     outros: list<array<string, mixed>>
     * }
     */
    public function executar(array $lista, array $origem): array
    {
        $cidade = Str::lower(Str::ascii($origem['cidade']));
        $todos = [];

        /** @var array{chave: string, nome: string, tipo: string, comarca_nome: string, lat: float, lon: float, aprox: bool} $pino */
        foreach ($lista['pinos'] as $pino) {
            if ($pino['tipo'] !== 'FORUM') {
                continue;
            }

            $comarca = $pino['comarca_nome'];
            $todos[] = [
                'chave' => (string) $pino['chave'],
                'nome' => (string) $pino['nome'],
                'comarca' => $comarca,
                'aprox' => $pino['aprox'],
                'km' => (int) round(Distancia::km($origem['lat'], $origem['lon'], (float) $pino['lat'], (float) $pino['lon'])),
                'da_comarca' => $cidade !== '' && Str::lower(Str::ascii($comarca)) === $cidade,
            ];
        }

        usort($todos, static fn (array $a, array $b): int => [$a['km'], $a['nome']] <=> [$b['km'], $b['nome']]);

        // Fóruns da comarca do usuário primeiro, mantendo o km crescente dentro
        // de cada bloco. Sem comarca reconhecida, os dois blocos são um só.
        $ordenados = [...array_values(array_filter($todos, static fn (array $f): bool => $f['da_comarca'])),
            ...array_values(array_filter($todos, static fn (array $f): bool => ! $f['da_comarca']))];

        $linhas = [];
        foreach ($ordenados as $forum) {
            if (count($linhas) >= self::LIMITE) {
                break;
            }

            $linhas[] = $forum + ['numero' => count($linhas) + 1];
        }

        $comarca = null;
        foreach ($linhas as $linha) {
            if ($linha['da_comarca']) {
                $comarca = $linha['comarca'];
                break;
            }
        }

        return [
            'comarca' => $comarca,
            'linhas' => $linhas,
            'da_comarca' => array_values(array_filter($linhas, static fn (array $l): bool => $l['da_comarca'])),
            'outros' => array_values(array_filter($linhas, static fn (array $l): bool => ! $l['da_comarca'])),
        ];
    }
}
