<?php

namespace App\Support;

/**
 * Distância em linha reta entre dois pontos — ideia 01 (#5).
 *
 * Haversine, raio médio da Terra. "Em linha reta" é o que a tela promete: não é
 * rota nem tempo de viagem, serve para ordenar. A coordenada do local é derivada
 * de endereço (ver `locais_geo.precisao`), então o número é sempre aproximado —
 * por isso a tela arredonda para km inteiro e diz de onde partiu.
 */
final class Distancia
{
    private const RAIO_KM = 6371.0088;

    public static function km(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        // O `min` protege o asin de erro de ponto flutuante em pontos antipodais.
        return 2 * self::RAIO_KM * asin(min(1.0, sqrt($a)));
    }
}
