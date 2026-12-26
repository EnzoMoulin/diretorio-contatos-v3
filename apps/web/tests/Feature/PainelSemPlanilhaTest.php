<?php

it('mantém o painel sem importação/exportação de planilha e o composer.json sem advisory ignorado', function () {
    $composer = json_decode((string) file_get_contents(base_path('composer.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($composer)->toBeArray();

    $ignorados = $composer['config']['policy']['advisories']['ignore-id'] ?? [];

    expect($ignorados)->toBeArray()
        ->and(array_keys($ignorados))->toBe([]);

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
