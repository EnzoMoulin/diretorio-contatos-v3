<?php

/**
 * Blindagem de produção — achados Baixos da auditoria (B-01, B-02, B-06, B-07,
 * B-08). Estes testes leem os artefatos de deploy (render.yaml, nginx e
 * .env.example) e exercitam o que dá para provar pela aplicação: CORS,
 * proxies confiáveis e o token do /healthz.
 */

it('liga cookie seguro e sessão cifrada no Render', function () {
    $blueprint = file_get_contents(base_path('../../render.yaml'));

    expect($blueprint)
        ->toMatch('/key: SESSION_SECURE_COOKIE\s+value: "true"/')
        ->toMatch('/key: SESSION_ENCRYPT\s+value: "true"/')
        ->toContain('SAUDE_TOKEN');
});

it('documenta as variáveis de blindagem no .env.example', function () {
    $exemplo = file_get_contents(base_path('.env.example'));

    expect($exemplo)
        ->toContain('SESSION_SECURE_COOKIE=false')
        ->toContain('TRUSTED_PROXIES=')
        ->toContain('SAUDE_TOKEN=')
        ->toContain('CORS_ALLOWED_ORIGINS=');
});

it('limita o CORS da API à origem do app', function () {
    $origem = rtrim((string) config('app.url'), '/');

    // Com uma única origem permitida o CORS responde sempre com ela, nunca
    // ecoando a origem externa: o navegador bloqueia `https://outro.exemplo`.
    $externa = $this->withHeaders(['Origin' => 'https://outro.exemplo'])
        ->getJson('/api/v1/hierarquia')
        ->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', $origem);

    expect($externa->headers->get('Access-Control-Allow-Origin'))->not->toBe('https://outro.exemplo');

    $this->withHeaders(['Origin' => $origem])
        ->getJson('/api/v1/hierarquia')
        ->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', $origem);
});

it('confia apenas em loopback e faixas privadas por padrão', function () {
    expect(config('trustedproxy.proxies'))
        ->toBeArray()
        ->toContain('127.0.0.1')
        ->toContain('::1')
        ->toContain('PRIVATE_SUBNETS')
        ->not->toContain('*');
});

it('ignora X-Forwarded-Proto vindo de IP externo', function () {
    $html = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->withHeaders([
            'Host' => 'ramal.exemplo',
            'X-Forwarded-Proto' => 'https',
        ])
        ->get('http://ramal.exemplo/')
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('action="http://ramal.exemplo/busca"')
        ->not->toContain('action="https://ramal.exemplo/busca"');
});

it('protege a sonda /healthz com o token quando configurado', function () {
    config(['app.saude_token' => 'segredo-de-teste']);

    $semToken = $this->getJson('/healthz')->assertUnauthorized();
    expect($semToken->json())->not->toHaveKeys(['commit', 'banco', 'hora']);

    $this->withHeader('X-Saude-Token', 'errado')
        ->getJson('/healthz')
        ->assertUnauthorized();

    $this->withHeader('X-Saude-Token', 'segredo-de-teste')
        ->getJson('/healthz')
        ->assertOk()
        ->assertJsonStructure(['ok', 'commit', 'banco', 'hora']);
});

it('envia cabeçalhos de segurança no nginx de produção', function () {
    $nginx = file_get_contents(base_path('docker/producao/nginx.conf.template'));

    expect($nginx)
        ->toContain('add_header Permissions-Policy')
        ->toContain('add_header Strict-Transport-Security')
        ->toContain('add_header Content-Security-Policy')
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'self'");
});
