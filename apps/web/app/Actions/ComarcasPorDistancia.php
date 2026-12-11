<?php

namespace App\Actions;

use App\Support\Distancia;

/**
 * Ordena as comarcas pela distância ao ponto do CEP — ideia 01 (#5).
 *
 * A ordem é *em linha reta* a partir do centro do município do CEP (é o que a
 * BrasilAPI entrega) até o fórum de menor ordem de cada comarca, que é a
 * coordenada que `ListarComarcas` carrega. Comarca sem coordenada não some: vai
 * para o fim, em ordem alfabética, e a tela diz quantas ficaram sem.
 *
 * A sede administrativa entra na mesma lista: ela é um local como outro e tem
 * endereço próprio. Só não tem polígono no mapa.
 */
final class ComarcasPorDistancia
{
    /**
     * @param  array<string, mixed>  $lista  payload de ListarComarcas
     * @param  array{lat: float, lon: float, cidade: string, uf: string}  $origem
     * @return array{
     *     linhas: list<array{chave: string, nome: string, rotulo: string, ibge: string, foruns: int, unidades: int, contatos: int, km: int|null}>,
     *     sem_geo: int,
     *     mais_perto: string|null
     * }
     */
    public function executar(array $lista, array $origem): array
    {
        $linhas = [];

        /** @var array<string, mixed> $sede */
        foreach ($lista['sede'] as $sede) {
            $linhas[] = $this->linha($sede, $origem, 'Estrutura central', '');
        }

        /** @var array{rotulo: string, comarcas: list<array<string, mixed>>} $grupo */
        foreach ($lista['grupos'] as $grupo) {
            foreach ($grupo['comarcas'] as $comarca) {
                $linhas[] = $this->linha($comarca, $origem, $grupo['rotulo'], (string) ($comarca['codigo_ibge'] ?? ''));
            }
        }

        // Com km primeiro (crescente); sem coordenada depois, por nome. O `<=>`
        // compara [tem_km, km, nome] — booleano false < true, então quem tem km
        // vem antes.
        usort($linhas, static function (array $a, array $b): int {
            return [$a['km'] === null, $a['km'] ?? 0, $a['nome']]
                <=> [$b['km'] === null, $b['km'] ?? 0, $b['nome']];
        });

        $semGeo = count(array_filter($linhas, static fn (array $l): bool => $l['km'] === null));

        return [
            'linhas' => $linhas,
            'sem_geo' => $semGeo,
            'mais_perto' => $linhas !== [] && $linhas[0]['km'] !== null ? $linhas[0]['chave'] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $linha
     * @param  array{lat: float, lon: float, cidade: string, uf: string}  $origem
     * @return array{chave: string, nome: string, rotulo: string, ibge: string, foruns: int, unidades: int, contatos: int, km: int|null}
     */
    private function linha(array $linha, array $origem, string $rotulo, string $ibge): array
    {
        /** @var array{lat: float, lon: float, precisao: string}|null $geo */
        $geo = $linha['geo'] ?? null;

        return [
            'chave' => (string) $linha['chave'],
            'nome' => (string) $linha['nome'],
            'rotulo' => $rotulo,
            'ibge' => $ibge,
            'foruns' => (int) ($linha['foruns'] ?? 0),
            'unidades' => (int) $linha['unidades'],
            'contatos' => (int) $linha['contatos'],
            'km' => $geo === null ? null : (int) round(Distancia::km($origem['lat'], $origem['lon'], $geo['lat'], $geo['lon'])),
        ];
    }
}
