<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * CEP → coordenada, com cache — ideia 01 (#5).
 *
 * A BrasilAPI devolve o **centro do município**, não o centroide do CEP: medido
 * em 11/12/2026, três CEPs de Vitória deram o mesmo ponto. Por isso a tela diz
 * "a partir do centro de <cidade>" em vez de fingir precisão de bairro.
 *
 * Cache de 30 dias no store da aplicação (tabela `cache` em produção): o CEP
 * consultado uma vez não volta à rede, e o resultado negativo também é guardado
 * — CEP inexistente não vira uma consulta por visitante.
 */
final class Cep
{
    public const DIAS_DE_CACHE = 30;

    /**
     * Só dígitos, oito deles, sem zero à esquerda: é o formato que a BrasilAPI
     * aceita. Devolve null quando o valor não é CEP — quem chama decide o aviso.
     */
    public static function normalizar(?string $valor): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $valor) ?? '';

        if (strlen($digitos) !== 8 || str_starts_with($digitos, '0')) {
            return null;
        }

        return $digitos;
    }

    /**
     * @return array{lat: float, lon: float, cidade: string, uf: string}|null
     */
    public static function coordenadas(string $cep): ?array
    {
        $chave = 'cep:'.$cep;
        $guardado = Cache::get($chave);

        if (is_array($guardado)) {
            /** @var array{lat: float, lon: float, cidade: string, uf: string}|null $dados */
            $dados = $guardado['ok'] ? $guardado['dados'] : null;

            return $dados;
        }

        $dados = self::consultar($cep);
        Cache::put($chave, ['ok' => $dados !== null, 'dados' => $dados ?? []], now()->addDays(self::DIAS_DE_CACHE));

        return $dados;
    }

    /**
     * @return array{lat: float, lon: float, cidade: string, uf: string}|null
     */
    private static function consultar(string $cep): ?array
    {
        try {
            $resposta = Http::withHeaders(['User-Agent' => 'diretorio-contatos-v3/1.0'])
                ->acceptJson()
                ->timeout(4)
                ->get("https://brasilapi.com.br/api/cep/v2/{$cep}");
        } catch (\Throwable) {
            // Rede fora, TLS, timeout: a tela segue sem ordenar — não é erro 500.
            return null;
        }

        if (! $resposta->successful()) {
            return null;
        }

        $lat = $resposta->json('location.coordinates.latitude');
        $lon = $resposta->json('location.coordinates.longitude');

        if (! is_numeric($lat) || ! is_numeric($lon)) {
            return null;
        }

        return [
            'lat' => (float) $lat,
            'lon' => (float) $lon,
            'cidade' => (string) ($resposta->json('city') ?? ''),
            'uf' => (string) ($resposta->json('state') ?? ''),
        ];
    }
}
