<?php

return [

    /*
    | Caminho do seed mascarado do v2. Fica fora do repositório de propósito;
    | sem o arquivo, o DiretorioSeeder cria um conjunto sintético.
    */
    'seed_json' => env('SEED_JSON'),

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@diretorio.test'),
        'senha' => env('ADMIN_SENHA'),
    ],

    /*
    | Limites por IP (M-01). O CEP é mais estreito porque cada consulta dispara
    | chamada externa; API e telas públicas compartilham o teto folgado.
    */
    'limites' => [
        'api' => (int) env('DIRETORIO_LIMITE_API', 240),
        'consulta' => (int) env('DIRETORIO_LIMITE_CONSULTA', 90),
        'cep' => (int) env('DIRETORIO_LIMITE_CEP', 30),
    ],

];
