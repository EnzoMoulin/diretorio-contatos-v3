<?php

/*
|--------------------------------------------------------------------------
| Proxies confiáveis (B-06)
|--------------------------------------------------------------------------
|
| O Render termina o TLS no proxy e repassa HTTP para o container; o Laravel
| precisa confiar nos headers X-Forwarded-* para gerar URLs https. Em vez do
| antigo `trustProxies(at: '*')`, valem só o loopback e as faixas privadas
| (o proxy do Render fala com o container por IP privado). Uma conexão direta
| de fora não está na lista e tem o X-Forwarded-Proto ignorado.
|
| `TRUSTED_PROXIES` aceita lista separada por vírgula ou `*` para sobrepor.
|
*/

$proxies = env('TRUSTED_PROXIES');

return [
    'proxies' => is_string($proxies) && trim($proxies) !== ''
        ? array_values(array_filter(array_map('trim', explode(',', $proxies))))
        : ['127.0.0.1', '::1', 'PRIVATE_SUBNETS'],
];
