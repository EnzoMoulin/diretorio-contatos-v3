<?php

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Paleta de busca rápida (item 10 do backlog, 22/12/2026): Ctrl/⌘ K abre um
 * `<dialog>` nativo no layout, com atalhos e a busca da API. O campo do topo e
 * a busca completa continuam sendo os caminhos sem atalho.
 */
it('traz a paleta de busca rápida no layout com atalhos e destinos', function () {
    $html = $this->get('/busca')->assertOk()->getContent();

    $achou = preg_match('/<dialog[^>]*data-paleta.*?<\/dialog>/s', $html, $trecho);
    expect($achou)->toBe(1);

    $paleta = $trecho[0];

    expect($paleta)
        ->toContain('aria-labelledby="paleta-titulo"')
        ->toContain('id="paleta-titulo"')
        ->toContain('Fechar busca rápida')
        ->toContain('Buscar comarca, unidade, setor…')
        ->toContain('data-url-busca="'.route('api.v1.busca').'"')
        ->toContain('data-url-busca-tela="'.route('busca').'"')
        ->toContain('data-url-comarca="'.url('/comarca').'"')
        ->toContain('data-url-local="'.url('/local').'"')
        ->toContain('data-url-contato="'.url('/contato').'"')
        ->toContain('data-url-uteis="'.route('uteis').'"')
        ->toContain('role="status" aria-live="polite"')
        ->toContain('atalhos')
        ->toContain('href="'.route('inicio').'"')
        ->toContain('href="'.route('local', ['chave' => 'MUN0000']).'"')
        ->toContain('href="'.route('uteis').'"')
        ->toContain('href="'.route('favoritos').'"')
        ->toContain('data-paleta-icone="comarca"')
        ->toContain('data-paleta-icone="externo"')
        ->toContain('busca completa');
});

it('mantém o campo do topo como caminho sem atalho e repete a paleta em outra página', function () {
    $html = $this->get('/favoritos')->assertOk()->getContent();

    expect($html)
        ->toContain('data-paleta')
        ->toContain('data-url-busca="'.route('api.v1.busca').'"')
        ->toContain('data-busca-campo')
        ->toContain('action="'.route('busca').'"');
});
