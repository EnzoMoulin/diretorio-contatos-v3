<?php

use App\Support\Cep;
use App\Support\Distancia;

it('mede zero entre o mesmo ponto', function () {
    expect(Distancia::km(-20.315564, -40.290724, -20.315564, -40.290724))->toBe(0.0);
});

it('mede a distância em linha reta entre capitais conhecidas', function () {
    // Rio → São Paulo: ~357 km em linha reta (a estrada é ~430 km).
    $km = Distancia::km(-22.9068, -43.1729, -23.5505, -46.6333);

    expect($km)->toBeGreaterThan(350.0)->toBeLessThan(365.0);
});

it('mede distância curta sem perder precisão', function () {
    // Centro de Vitória → centro de Vila Velha: ~1,6 km atravessando a baía.
    $km = Distancia::km(-20.315564, -40.290724, -20.329722, -40.292500);

    expect($km)->toBeGreaterThan(1.4)->toBeLessThan(1.8);
});

it('normaliza o CEP para oito dígitos', function (?string $entrada, ?string $esperado) {
    expect(Cep::normalizar($entrada))->toBe($esperado);
})->with([
    'com hífen' => ['29060-110', '29060110'],
    'só dígitos' => ['29060110', '29060110'],
    'com espaço' => [' 29060 110 ', '29060110'],
    'sete dígitos' => ['2906011', null],
    'nove dígitos' => ['290601100', null],
    'vazio' => ['', null],
    'nulo' => [null, null],
    'letras' => ['abcdefgh', null],
    'zero à esquerda' => ['09060110', null],
]);
