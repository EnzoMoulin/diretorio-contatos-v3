<?php

namespace App\Actions;

use Illuminate\Support\Facades\DB;

/**
 * Comarcas acesas no mapa da busca (item 2 da #97).
 *
 * O resultado da busca é heterogêneo — comarca, local, unidade e contato —, e o
 * mapa só sabe acender município. Aqui cada linha do recorte é resolvida para a
 * comarca que a contém: a própria chave na comarca, o `comarca_id` no local, e o
 * local no nó e no contato.
 *
 * A Sede é local (`MUN0000`) e não tem polígono no mapa: ela sai como booleano
 * à parte, que a tela transforma na faixa "resultado na Sede". Sem essa faixa,
 * um resultado só da Sede não acenderia nada e sumiria do mapa.
 *
 * Telefone útil é lista do estado, não de comarca: não acende polígono.
 */
final class ComarcasDoResultado
{
    /**
     * @param  list<array{tipo: string, chave: string}>  $resultados
     * @return array{destaques: list<string>, sede: bool}
     */
    public function executar(array $resultados): array
    {
        $chaves = ['comarca' => [], 'local' => [], 'no' => [], 'contato' => []];

        foreach ($resultados as $item) {
            if (isset($chaves[$item['tipo']])) {
                $chaves[$item['tipo']][] = $item['chave'];
            }
        }

        $destaques = [];
        $sede = false;

        $acender = function (?string $ibge) use (&$destaques): void {
            if ($ibge !== null && $ibge !== '') {
                $destaques[] = $ibge;
            }
        };

        if ($chaves['comarca'] !== []) {
            foreach (DB::table('comarcas')->whereIn('chave', $chaves['comarca'])->get(['codigo_ibge']) as $linha) {
                $acender($linha->codigo_ibge);
            }
        }

        if ($chaves['local'] !== []) {
            $linhas = DB::table('locais as l')
                ->leftJoin('comarcas as c', 'c.id', '=', 'l.comarca_id')
                ->whereIn('l.chave', $chaves['local'])
                ->get(['l.tipo', 'c.codigo_ibge']);

            foreach ($linhas as $linha) {
                $sede = $sede || $linha->tipo === 'SEDE';
                $acender($linha->codigo_ibge);
            }
        }

        // O nó e o contato herdam a comarca do local: é a mesma regra de escopo
        // que o resto do app usa — o lugar que tem página é o local.
        if ($chaves['no'] !== []) {
            $linhas = DB::table('nos as n')
                ->join('locais as l', 'l.id', '=', 'n.local_id')
                ->leftJoin('comarcas as c', 'c.id', '=', 'l.comarca_id')
                ->whereIn('n.chave', $chaves['no'])
                ->get(['l.tipo', 'c.codigo_ibge']);

            foreach ($linhas as $linha) {
                $sede = $sede || $linha->tipo === 'SEDE';
                $acender($linha->codigo_ibge);
            }
        }

        if ($chaves['contato'] !== []) {
            $linhas = DB::table('contatos as ct')
                ->join('locais as l', 'l.id', '=', 'ct.local_id')
                ->leftJoin('comarcas as c', 'c.id', '=', 'l.comarca_id')
                ->whereIn('ct.chave', $chaves['contato'])
                ->get(['l.tipo', 'c.codigo_ibge']);

            foreach ($linhas as $linha) {
                $sede = $sede || $linha->tipo === 'SEDE';
                $acender($linha->codigo_ibge);
            }
        }

        $destaques = array_values(array_unique($destaques));
        sort($destaques);

        return ['destaques' => $destaques, 'sede' => $sede];
    }
}
