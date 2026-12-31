<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Origens permitidas para a API pública (B-02)
    |--------------------------------------------------------------------------
    |
    | Só o próprio app consome `/api/*` pelo navegador; a API é leitura pública
    | para clientes servidor-a-servidor. `CORS_ALLOWED_ORIGINS` aceita lista
    | separada por vírgula (parceiros, se houver); vazio usa `APP_URL`.
    |
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'OPTIONS'],

    // `CORS_ALLOWED_ORIGINS=` vazio (como no .env.example) precisa cair no
    // `APP_URL`: `env('chave', $padrao)` devolve a string vazia, não o padrão.
    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) (env('CORS_ALLOWED_ORIGINS') ?: env('APP_URL') ?: 'http://localhost')),
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Content-Type', 'Origin', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 600,

    'supports_credentials' => false,

];
