<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ramal · folha A4 · índice de ramais</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        :root {
            --tinta: #17211d;
            --verde: #0f3d33;
            --verde-claro: #e7efe9;
            --dourado: #b98a3c;
            --dourado-escuro: #7d5a22;
            --papel: #f6f3ec;
            --linha: #d8d2c4;
            --suave: #5d6b63;
            --mono: ui-monospace, "SF Mono", "Cascadia Mono", "Roboto Mono", Menlo, Consolas, monospace;
        }

        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }

        body {
            margin: 0;
            background: var(--papel);
            color: var(--tinta);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.45;
        }

        a { color: var(--verde); }

        :focus-visible { outline: 2px solid var(--dourado); outline-offset: 3px; border-radius: 4px; }

        .barra {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            width: 210mm;
            max-width: calc(100% - 32px);
            margin: 20px auto 0;
            padding: 12px 16px;
            border: 1px solid var(--linha);
            border-radius: 14px;
            background: #fffdf8;
        }

        .barra .voltar {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            padding: 0 8px;
            font-size: 13px;
            letter-spacing: .04em;
            text-transform: uppercase;
            text-decoration: none;
            color: var(--suave);
        }

        .barra .voltar:hover { color: var(--verde); }

        .barra .dica { margin: 0; font-size: 13px; color: var(--suave); }

        .barra .acoes { display: flex; align-items: center; gap: 12px; }

        .botao-imprimir {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            padding: 0 18px;
            border: 1px solid var(--verde);
            border-radius: 999px;
            background: var(--verde);
            color: #fff;
            font: inherit;
            font-size: 13px;
            letter-spacing: .05em;
            text-transform: uppercase;
            cursor: pointer;
        }

        .botao-imprimir:hover { background: #0c322a; }

        .folha {
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto 40px;
            padding: 14mm 13mm 18mm;
            background: #fff;
            border: 1px solid #e4dfd3;
            box-shadow: 0 14px 40px rgba(23, 33, 29, .12);
        }

        .folha-topo {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 8px;
            border-bottom: 1.4px solid var(--verde);
            font-size: 9pt;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--verde);
        }

        .folha-topo b {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 13pt;
            font-weight: 400;
            letter-spacing: .01em;
            text-transform: none;
        }

        .folha-titulo {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 14px;
            margin: 7mm 0 4mm;
        }

        .olho {
            margin: 0 0 3px;
            font-size: 8pt;
            letter-spacing: .15em;
            text-transform: uppercase;
            color: var(--dourado-escuro);
        }

        h1 {
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            font-weight: 400;
            font-size: 22pt;
            line-height: 1.08;
            color: var(--verde);
        }

        .contagem {
            margin: 0;
            text-align: right;
            font-size: 9pt;
            color: var(--suave);
        }

        .contagem strong {
            display: block;
            font-family: Georgia, "Times New Roman", serif;
            font-weight: 400;
            font-size: 20pt;
            line-height: 1;
            color: var(--verde);
            font-variant-numeric: tabular-nums;
        }

        .folha-recorte {
            margin: 0 0 4mm;
            padding: 7px 10px;
            border-left: 2.5px solid var(--dourado);
            background: #f6f2e7;
            font-size: 9pt;
            color: var(--verde);
            overflow-wrap: break-word;
        }

        .folha-recorte b {
            font-size: 7.5pt;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--dourado-escuro);
        }

        .nota {
            margin: 0 0 5mm;
            padding: 9px 12px;
            border: 1px solid var(--linha);
            border-radius: 8px;
            background: #fbf8f0;
            font-size: 9pt;
            color: var(--suave);
        }

        .nota b { color: var(--tinta); font-weight: 600; }

        .tabela { width: 100%; border-collapse: collapse; table-layout: fixed; }

        .tabela caption { text-align: left; }

        .tabela th {
            padding: 0 6px 5px 0;
            border-bottom: 1px solid var(--verde);
            text-align: left;
            font-size: 7.5pt;
            font-weight: 600;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--suave);
        }

        .tabela td {
            padding: 4.2px 7px 4.2px 0;
            border-bottom: .4pt solid #ded9cd;
            vertical-align: top;
            font-size: 9pt;
        }

        .tabela tr:last-child td { border-bottom: 0; }

        .cel-lugar { width: 74%; }
        .cel-valor { width: 26%; text-align: right; }

        /* O lugar à esquerda (unidade · setor; origem embaixo quando difere) e o
           ramal à direita, como nas folhas de telefones, WhatsApp e e-mails
           (19/12/2026). */
        .lugar { display: block; }

        .lugar-setor { color: var(--suave); }

        .lugar-origem { display: block; margin-top: 1px; font-size: 7.5pt; color: var(--suave); }

        .tabela th.th-valor { text-align: right; }

        .valor {
            font-family: var(--mono);
            font-size: 9pt;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            overflow-wrap: break-word;
        }

        .mascarado .valor { color: var(--suave); font-weight: 500; }

        /* Linha sem lugar: o ramal ocupa a linha inteira e volta para a esquerda. */
        .so-contato .cel-valor { text-align: left; }

        .tabela tfoot { display: none; }

        .corrente { display: none; }

        .sr-apenas {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0 0 0 0);
            white-space: nowrap;
        }

        @media screen and (max-width: 720px) {
            .barra { flex-wrap: wrap; }
            .barra .dica { display: none; }
            .folha { width: auto; min-height: 0; margin: 14px 12px 30px; padding: 18px 16px 24px; }
            .folha-titulo { align-items: flex-start; flex-direction: column; gap: 6px; }
            .contagem { text-align: left; }
            .tabela thead { display: none; }
            .tabela, .tabela tbody, .tabela tr, .tabela td { display: block; width: auto; }
            .tabela tr { padding: 7px 0; border-bottom: .4pt solid #ded9cd; break-inside: avoid; }
            .tabela td { border: 0; padding: 1px 0; }
            .tabela td::before {
                content: attr(data-rotulo) " · ";
                font-size: 7.5pt;
                letter-spacing: .08em;
                text-transform: uppercase;
                color: var(--suave);
            }
            .tabela td.cel-valor::before, .tabela td.cel-lugar::before { content: none; }
            .tabela td.cel-valor { text-align: left; }
            /* Na tela do celular o ramal recupera o corpo que tinha antes das duas
               colunas (19/12/2026): 13 pt, como no .valor das folhas de contato. */
            .valor { font-size: 13pt; }
        }

        @media print {
            @page { size: A4 portrait; margin: 12mm 11mm 15mm; }

            body { background: #fff; color: #000; }
            .barra { display: none !important; }
            .folha {
                width: auto;
                min-height: 0;
                margin: 0;
                padding: 0;
                border: 0;
                box-shadow: none;
            }

            .folha-topo { border-bottom-color: #000; color: #000; }
            .folha-topo b { font-size: 12pt; }
            .olho { color: #333; }
            h1 { font-size: 18pt; color: #000; }
            .contagem, .contagem strong { color: #000; }
            .folha-recorte, .nota { display: none; }

            .corrente { display: table-row; }
            .corrente th {
                padding: 0 0 4px;
                border-bottom: 1px solid #000;
                background: transparent;
                font-size: 7.5pt;
                font-weight: 400;
                letter-spacing: 0;
                text-transform: none;
                color: #000;
            }
            .corrente .corrente-rotulo {
                font-weight: 600;
                letter-spacing: .08em;
                text-transform: uppercase;
            }
            .corrente .corrente-conta { float: right; }

            .tabela thead { display: table-header-group; }
            .tabela tr { break-inside: avoid; page-break-inside: avoid; }
            .tabela th { border-bottom-color: #000; color: #000; }
            .tabela td { border-bottom: .4pt solid #bbb; }
            .tabela tbody tr:nth-child(even) { background: #f7f7f7; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .lugar-setor, .lugar-origem, .mascarado .valor { color: #333; }
            .valor { color: #000; }

            /* O rodapé é o `tfoot` da tabela: o Chrome repete o pé do grupo
               em cada página e reserva a altura dele, sem sobrepor a última
               linha (posição fixa, como na folha de telefones, encostava). */
            .tabela tfoot { display: table-footer-group; }
            .tabela tfoot td {
                padding: 5px 0 0;
                border: 0;
                border-top: .4pt solid #000;
                text-align: right;
                font-size: 7.5pt;
                color: #444;
            }
            .tabela tbody tr:nth-child(even) { background: #f7f7f7; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    @php
        $data = now()->timezone('America/Sao_Paulo')->format('d/m/Y');
        $totalFormatado = number_format($total_geral, 0, ',', '.');
        $mascaradosFormatado = number_format($mascarados, 0, ',', '.');
        $textoRecorte = $recorte === [] ? 'Todo o diretório' : implode(' · ', $recorte);
    @endphp

    <div class="barra">
        <a class="voltar" href="{{ $voltar }}">← Voltar</a>
        <p class="dica">Esta é a folha do recorte inteiro — {{ $totalFormatado }} ramais em ordem do catálogo, sem os controles da tela.</p>
        <div class="acoes">
            <button class="botao-imprimir" type="button" onclick="window.print()">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M7 9V4h10v5M7 18H5a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M7 14h10v6H7z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                </svg>
                Imprimir
            </button>
        </div>
    </div>

    <main class="folha">
        <header class="folha-topo">
            <span><b>Ramal</b> · Contatos do Judiciário do Espírito Santo</span>
            <span>{{ $data }}</span>
        </header>

        <div class="folha-titulo">
            <div>
                <p class="olho">Folha A4 · Ramais</p>
                <h1>Índice de ramais</h1>
            </div>
            <p class="contagem">
                <strong>{{ $totalFormatado }}</strong>
                {{ $total_geral === 1 ? 'ramal' : 'ramais' }} no recorte
            </p>
        </div>

        <p class="folha-recorte">
            <b>Recorte</b> {{ $textoRecorte }} · <b>Ordem</b> do catálogo — o lugar à esquerda (unidade · setor, com a comarca e o local embaixo quando não repetem) e o ramal à direita, como nas folhas de telefones, WhatsApp e e-mails.
        </p>

        @if ($mascarados > 0)
            <p class="nota">
                <b>Base de demonstração.</b>
                {{ $mascaradosFormatado }} de {{ $totalFormatado }} ramais estão mascarados (XXXX) e seguem a ordem do catálogo, como os demais.
            </p>
        @endif

        @if ($total_geral === 0)
            <div class="estado-vazio">
                @if ($recorte === [])
                    <strong>Nenhum ramal na base</strong>
                    <p>O índice sai vazio enquanto não houver contato do tipo Ramal.</p>
                @else
                    <strong>Nada neste recorte</strong>
                    <p>Volte à lista e limpe o filtro para gerar a folha.</p>
                @endif
            </div>
        @else
            <table class="tabela">
                <caption class="sr-apenas">Ramais em ordem do catálogo, com o lugar à esquerda e o ramal à direita</caption>
                <colgroup>
                    <col class="cel-lugar">
                    <col class="cel-valor">
                </colgroup>
                <thead>
                    <tr class="corrente">
                        <th colspan="2" scope="colgroup">
                            <span class="corrente-rotulo">Índice de ramais</span>
                            · ordem do catálogo
                            · {{ $textoRecorte }}
                            <span class="corrente-conta">{{ $totalFormatado }} ramais</span>
                        </th>
                    </tr>
                    <tr>
                        <th scope="col">Lugar</th>
                        <th scope="col" class="th-valor">Ramal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($itens as $ramal)
                        @php
                            $unidade = trim($ramal['unidade']);
                            $setor = $ramal['setor'] === null ? null : trim($ramal['setor']);
                            $temLugar = $unidade !== '' || $setor !== null;

                            // Mesma origem das folhas de contato: comarca · local, só
                            // o que não está na linha; na Sede, o local (nunca "Sede").
                            if ($ramal['local_tipo'] === 'SEDE') {
                                $origem = $ramal['local'] === $unidade ? null : $ramal['local'];
                            } else {
                                $origem = $ramal['local'] === $unidade ? $ramal['comarca'] : $ramal['comarca'].' · '.$ramal['local'];
                            }
                        @endphp
                        <tr @class(['mascarado' => $ramal['digitos'] === '', 'so-contato' => ! $temLugar])>
                            @if ($temLugar)
                                <td class="cel-lugar" data-rotulo="Lugar">
                                    <span class="lugar">{{ $unidade }}@if ($setor !== null)<span class="lugar-setor"> · {{ $setor }}</span>@endif</span>
                                    @if ($origem !== null)
                                        <span class="lugar-origem">{{ $origem }}</span>
                                    @endif
                                </td>
                            @endif
                            <td class="cel-valor" data-rotulo="Ramal"@if (! $temLugar) colspan="2" @endif>
                                <span class="valor">{{ $ramal['digitos'] === '' ? 'XXXX' : $ramal['valor'] }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">
                            Ramal · Contatos do Judiciário do Espírito Santo · {{ $mascarados > 0 ? 'dados de demonstração mascarados' : 'dados do catálogo' }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        @endif
    </main>
</body>
</html>
