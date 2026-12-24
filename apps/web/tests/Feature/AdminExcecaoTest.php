<?php

it('mantém a exceção de advisory restrita ao openspout e nenhum import de planilha no painel', function () {
    $composer = json_decode((string) file_get_contents(base_path('composer.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($composer)->toBeArray();

    $ignorados = $composer['config']['policy']['advisories']['ignore-id'] ?? [];

    expect($ignorados)->toBeArray()
        ->and(array_keys($ignorados))->toBe(['PKSA-fzw3-cjhk-3239']);

    $fontes = '';
    $arquivos = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(app_path('Filament'))
    );

    /** @var SplFileInfo $arquivo */
    foreach ($arquivos as $arquivo) {
        if ($arquivo->isFile() && str_ends_with($arquivo->getFilename(), '.php')) {
            $fontes .= (string) file_get_contents($arquivo->getPathname());
        }
    }

    expect($fontes)->not->toMatch('/ImportAction|ExportAction|ImportRecords|ExportRecords/');
});
