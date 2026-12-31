@php
    // Cabeçalho e rodapé de cada folha A4 (20/12/2026). O `@page` margin box
    // é a única forma de repetir a identificação em todas as páginas sem
    // `position: fixed` (que sobrepõe a última linha) nem tabela; o nome do
    // local/canal é dinâmico e o Chromium não suporta `string()` nos margin
    // boxes, então o texto entra literal no `<style>`, escapado para CSS.
    $escaparCss = static fn (string $valor): string => str_replace(
        ['\\', '"', "\n", "\r", '<', '>'],
        ['\\\\', '\\"', ' ', ' ', '\\3C ', '\\3E '],
        $valor,
    );
    $impressoEm = now()->timezone('America/Sao_Paulo')->format('d/m/Y H:i');
@endphp

@push('estilos')
    <style>
        @media print {
            @page {
                @top-left {
                    content: "{!! $escaparCss($topo) !!}";
                    font-family: var(--fonte-mono);
                    font-size: 6.5pt;
                    letter-spacing: 0.08em;
                    text-transform: uppercase;
                    color: #444;
                }

                @top-right {
                    content: "folha " counter(page) " de " counter(pages);
                    font-family: var(--fonte-mono);
                    font-size: 6.5pt;
                    letter-spacing: 0.08em;
                    text-transform: uppercase;
                    color: #444;
                }

                @bottom-left {
                    content: "Ramal · Contatos do Judiciário do Espírito Santo · Demonstração — dados fictícios";
                    font-family: var(--fonte-texto);
                    font-size: 7pt;
                    color: #444;
                }

                @bottom-right {
                    content: "impresso em {!! $escaparCss($impressoEm) !!}";
                    font-family: var(--fonte-texto);
                    font-size: 7pt;
                    color: #444;
                }
            }

            /* A folha 1 já traz marca, data, olho e título no topo: só ela não
               repete a linha de cabeçalho. O rodapé vale para todas. */
            @page :first {
                @top-left { content: none; }
                @top-right { content: none; }
            }
        }
    </style>
@endpush
