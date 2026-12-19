<?php

namespace App\Actions;

use App\Models\Comarca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Os parâmetros do recorte de uma folha A4 (19/12/2026): `comarca`, `local`,
 * `no` e `q`, os mesmos que as telas de listagem passavam adiante.
 *
 * As folhas de contato e o índice de ramais aceitam o mesmo recorte por URL;
 * esta ação valida os parâmetros e nomeia o recorte para o cabeçalho, e diz
 * para onde o "← Voltar" deve levar — o lugar de onde o recorte veio.
 */
final class LerRecorte
{
    /**
     * @return array{
     *     filtros: array{comarca: string|null, local: string|null, no: string|null, q: string},
     *     nomes: list<string>
     * }
     */
    public function __invoke(Request $request): array
    {
        $dados = $request->validate([
            'comarca' => ['nullable', 'string', 'max:8'],
            'local' => ['nullable', 'string', 'max:8'],
            'no' => ['nullable', 'string', 'max:8'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $texto = static fn (mixed $valor): ?string => is_string($valor) && trim($valor) !== '' ? trim($valor) : null;

        $filtros = [
            'comarca' => $texto($dados['comarca'] ?? null),
            'local' => $texto($dados['local'] ?? null),
            'no' => $texto($dados['no'] ?? null),
            'q' => $texto($dados['q'] ?? null) ?? '',
        ];

        return ['filtros' => $filtros, 'nomes' => $this->nomes($filtros)];
    }

    /**
     * A página de onde o recorte veio, para o "← Voltar" da folha: o local, a
     * unidade/setor ou a comarca que a URL nomeia; sem recorte, as folhas de
     * `/listas`. O setor cai na unidade pelo próprio redirect de `/local`.
     *
     * @param  array{comarca: string|null, local: string|null, no: string|null, q: string}  $filtros
     */
    public static function voltar(array $filtros): string
    {
        if ($filtros['local'] !== null) {
            return route('local', $filtros['local']);
        }

        if ($filtros['no'] !== null) {
            return route('local', $filtros['no']);
        }

        if ($filtros['comarca'] !== null) {
            return route('comarca', $filtros['comarca']);
        }

        return route('listas');
    }

    /**
     * Os nomes do recorte, na ordem em que se lê: comarca · local · nó · busca.
     * A folha imprime no cabeçalho.
     *
     * @param  array{comarca: string|null, local: string|null, no: string|null, q: string}  $filtros
     * @return list<string>
     */
    private function nomes(array $filtros): array
    {
        $partes = [];

        if ($filtros['comarca'] !== null) {
            $nome = Comarca::query()->where('chave', $filtros['comarca'])->value('nome');

            if ($nome !== null) {
                $partes[] = (string) $nome;
            }
        }

        if ($filtros['local'] !== null) {
            $linha = DB::table('locais')->where('chave', $filtros['local'])->first(['nome']);

            if ($linha !== null) {
                /** @var array<string, mixed> $campos */
                $campos = (array) $linha;
                $partes[] = (string) $campos['nome'];
            }
        }

        if ($filtros['no'] !== null) {
            $linha = DB::table('nos')
                ->leftJoin('nos as pai', 'pai.id', '=', 'nos.pai_id')
                ->where('nos.chave', $filtros['no'])
                ->first(['nos.nome as nome', 'pai.nome as pai_nome']);

            if ($linha !== null) {
                /** @var array<string, mixed> $campos */
                $campos = (array) $linha;
                $partes[] = $campos['pai_nome'] === null
                    ? (string) $campos['nome']
                    : (string) $campos['pai_nome'].' › '.(string) $campos['nome'];
            }
        }

        if ($filtros['q'] !== '') {
            $partes[] = 'busca “'.$filtros['q'].'”';
        }

        return $partes;
    }
}
