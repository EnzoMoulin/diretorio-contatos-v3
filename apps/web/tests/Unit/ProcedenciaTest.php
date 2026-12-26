<?php

use App\Support\Procedencia;
use Carbon\CarbonImmutable;

/**
 * Idade do dado na unidade (ideia 15 do backlog, 26/12/2026): a linha abaixo
 * dos números conta a procedência do conjunto — o documento de origem mais
 * recente, sua data e a idade; sem documento, a frase do backlog. A regra é a
 * mesma do selo por contato (fonte e data, seed de demonstração não conta).
 */
function procedencia_hoje(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-12-26 10:00', 'America/Sao_Paulo');
}

it('conta a idade do documento em linguagem de conversa', function (string $data, string $esperado) {
    expect(Procedencia::idade(CarbonImmutable::parse($data), procedencia_hoje()))->toBe($esperado);
})->with([
    'hoje' => ['2026-12-26', 'hoje'],
    'um dia' => ['2026-12-25', 'há 1 dia'],
    'doze dias' => ['2026-12-14', 'há 12 dias'],
    'um mês' => ['2026-11-26', 'há 1 mês'],
    'três meses' => ['2026-08-28', 'há 3 meses'],
    'um ano' => ['2025-12-26', 'há 1 ano'],
    'anos e meses' => ['2024-03-01', 'há 2 anos e 9 meses'],
    'data futura' => ['2027-01-05', 'data futura'],
]);

it('dá nome de leitura ao arquivo de origem e devolve o resto como está', function (string $fonte, string $esperado) {
    expect(Procedencia::rotulo($fonte))->toBe($esperado);
})->with([
    'ofício' => ['oficio-2024-03.pdf', 'ofício de março/2024'],
    'catálogo da Sede' => ['catalogo-sede-2026-08-28.pdf', 'catálogo da Sede de agosto/2026'],
    'mês inválido' => ['oficio-2024-13.pdf', 'oficio-2024-13.pdf'],
    'seed de demonstração' => ['seed_mascarado.json', 'seed_mascarado.json'],
    'vazio' => ['', ''],
]);

it('diz que não há documento de origem registrado quando nenhum contato tem fonte e data', function () {
    $resumo = Procedencia::resumo([
        // O seed de demonstração não é procedência — nem com data no registro.
        ['fonte' => 'seed_mascarado.json', 'vigente_desde' => null],
        ['fonte' => 'seed_mascarado.json', 'vigente_desde' => '2024-03-01'],
        ['fonte' => '', 'vigente_desde' => '2026-08-28'],
    ], procedencia_hoje());

    expect($resumo['total'])->toBe(3)
        ->and($resumo['com_documento'])->toBe(0)
        ->and($resumo['mais_recente'])->toBeNull()
        ->and($resumo['mais_antigo'])->toBeNull()
        ->and(Procedencia::linha($resumo))->toBe('Sem documento de origem registrado');
});

it('mostra o documento mais recente com data e idade e, se falta cobertura, quantos contatos têm documento', function () {
    $resumo = Procedencia::resumo([
        ['fonte' => 'seed_mascarado.json', 'vigente_desde' => null],
        ['fonte' => 'oficio-2024-03.pdf', 'vigente_desde' => '2024-03-01'],
        ['fonte' => 'oficio-2024-03.pdf', 'vigente_desde' => '2024-03-01'],
    ], procedencia_hoje());

    expect(Procedencia::linha($resumo))
        ->toBe('Mais recente: ofício de março/2024 · 01/03/2024 · há 2 anos e 9 meses · 2 de 3 contatos com documento');
});

it('não fala em cobertura quando todo contato tem documento', function () {
    $resumo = Procedencia::resumo([
        ['fonte' => 'catalogo-sede-2026-08-28.pdf', 'vigente_desde' => '2026-08-28'],
        ['fonte' => 'catalogo-sede-2026-08-28.pdf', 'vigente_desde' => '2026-08-28'],
    ], procedencia_hoje());

    expect(Procedencia::linha($resumo))
        ->toBe('Mais recente: catálogo da Sede de agosto/2026 · 28/08/2026 · há 3 meses');
});

it('marca onde a série de documentos começa quando a unidade tem datas diferentes', function () {
    $resumo = Procedencia::resumo([
        ['fonte' => 'oficio-2024-03.pdf', 'vigente_desde' => '2024-03-01'],
        ['fonte' => 'catalogo-sede-2026-08-28.pdf', 'vigente_desde' => '2026-08-28'],
    ], procedencia_hoje());

    expect($resumo['mais_antigo']['data'] ?? null)->toBe('01/03/2024')
        ->and(Procedencia::linha($resumo))
        ->toBe('Mais recente: catálogo da Sede de agosto/2026 · 28/08/2026 · há 3 meses · documentos desde 01/03/2024');
});

it('ignora data que não é dia civil e contato sem data', function () {
    $resumo = Procedencia::resumo([
        ['fonte' => 'oficio-2024-03.pdf', 'vigente_desde' => '2024-03-01'],
        ['fonte' => 'oficio-2024-03.pdf', 'vigente_desde' => 'ontem'],
        ['fonte' => 'oficio-2024-03.pdf'],
    ], procedencia_hoje());

    expect($resumo['total'])->toBe(3)
        ->and($resumo['com_documento'])->toBe(1);
});

it('não devolve linha quando o conjunto está vazio', function () {
    expect(Procedencia::linha(Procedencia::resumo([], procedencia_hoje())))->toBeNull();
});

it('converte o Carbon do cast para o dia civil no fuso do app', function () {
    $contato = ['fonte' => 'catalogo-sede-2026-08-28.pdf', 'vigente_desde' => new DateTimeImmutable('2026-08-28 23:30', new DateTimeZone('UTC'))];

    $resumo = Procedencia::resumo([$contato], procedencia_hoje());

    expect($resumo['mais_recente'])->toBe([
        'fonte' => 'catalogo-sede-2026-08-28.pdf',
        'rotulo' => 'catálogo da Sede de agosto/2026',
        'data' => '28/08/2026',
        'idade' => 'há 3 meses',
    ]);
});

it('lê a data do Carbon no fuso dele e compara no fuso do app', function () {
    expect(Procedencia::idade(CarbonImmutable::parse('2026-08-28 22:00', 'UTC'), procedencia_hoje()))->toBe('há 3 meses');
});
