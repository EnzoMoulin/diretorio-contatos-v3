<?php

/**
 * Ícone da aba (16/12/2026).
 *
 * A aba ganhou a marca da topbar (o R com o ponto do ramal) em tinta escura
 * sobre o bloco teal do acento. O `head` anuncia três arquivos: o SVG (o que
 * os browsers modernos preferem), o ICO com 16/32/48 px (o que o browser pede
 * sozinho em `/favicon.ico`, e o fallback para quem não lê SVG) e o PNG de
 * 180 px (tela inicial do iOS, que não lê SVG). Os três têm de existir em
 * `public/` — um `head` apontando para arquivo ausente dá 404 sem quebrar a
 * página e ninguém percebe.
 */
it('anuncia o ícone da aba no head das páginas HTML', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<link rel="icon" href="/favicon.svg" type="image/svg+xml">', false)
        ->assertSee('<link rel="alternate icon" href="/favicon.ico" sizes="32x32">', false)
        ->assertSee('<link rel="apple-touch-icon" href="/apple-touch-icon.png">', false);
});

it('versiona o SVG do ícone com a marca sobre o bloco teal', function () {
    $caminho = public_path('favicon.svg');

    expect($caminho)->toBeFile();

    $svg = file_get_contents($caminho);

    expect($svg)->toContain('viewBox="0 0 24 24"')
        ->toContain('fill="#2dd4bf"')
        ->toContain('stroke="#0b1220"')
        ->toContain('M6.4 19V4.2h4.4');
});

it('versiona o ICO com as três resoluções que o browser pede', function () {
    $ico = file_get_contents(public_path('favicon.ico'));

    expect($ico)->not->toBeFalse();

    $cabecalho = unpack('vreservado/vtipo/vquantidade', substr($ico, 0, 6));

    expect($cabecalho['reservado'])->toBe(0)
        ->and($cabecalho['tipo'])->toBe(1)
        ->and($cabecalho['quantidade'])->toBe(3);

    $larguras = [];

    for ($i = 0; $i < 3; $i++) {
        $entrada = unpack('Cwidth/Cheight/Ccores/Creservado/vplanos/vbits/Vbytes/Vdeslocamento', substr($ico, 6 + 16 * $i, 16));
        $larguras[] = $entrada['width'];
        // Cada entrada tem de apontar para um PNG de verdade dentro do arquivo.
        expect(substr($ico, $entrada['deslocamento'], 8))->toBe("\x89PNG\r\n\x1a\n");
    }

    expect($larguras)->toBe([16, 32, 48]);
});

it('versiona o ícone de tela inicial do iOS como PNG opaco de 180 px', function () {
    $caminho = public_path('apple-touch-icon.png');

    expect($caminho)->toBeFile();

    $png = file_get_contents($caminho);

    expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n");

    $ihdr = unpack('Nlargura/Naltura', substr($png, 16, 8));

    expect($ihdr['largura'])->toBe(180)
        ->and($ihdr['altura'])->toBe(180);
});
