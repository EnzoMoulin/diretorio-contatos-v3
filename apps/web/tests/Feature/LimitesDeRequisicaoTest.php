<?php

use Illuminate\Support\Facades\Http;

it('limita a API pública por IP com 429', function () {
    config(['diretorio.limites.api' => 2]);

    $this->getJson('/api/v1/hierarquia')->assertOk();
    $this->getJson('/api/v1/hierarquia')->assertOk();
    $this->getJson('/api/v1/hierarquia')->assertStatus(429);
});

it('limita a busca, o balcão e os dados de favoritos', function (string $caminho) {
    config(['diretorio.limites.consulta' => 1]);

    $this->get($caminho)->assertOk();
    $this->get($caminho)->assertStatus(429);
})->with([
    '/busca',
    '/balcao',
    '/favoritos/dados?chaves=',
]);

it('limita as consultas de CEP sem travar a capa sem CEP', function () {
    config(['diretorio.limites.cep' => 1]);
    Http::fake([
        'https://brasilapi.com.br/*' => Http::response([
            'city' => 'Vitória',
            'state' => 'ES',
            'location' => ['coordinates' => ['latitude' => -20.3155, 'longitude' => -40.3128]],
        ], 200),
    ]);

    $this->get('/?cep=29060110')->assertOk();
    $this->get('/?cep=29060110')->assertStatus(429);
    $this->get('/')->assertOk();
});
