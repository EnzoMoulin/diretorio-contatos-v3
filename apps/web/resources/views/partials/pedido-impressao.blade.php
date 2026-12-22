{{-- Pedido de impressão vindo do menu da ficha do local ou da folha da comarca:
     o navegador abre o diálogo assim que a página carrega e o `?imprimir=`
     sai da URL depois, para recarregar ou voltar não reimprimir sozinho. --}}
@push('scripts')
    @if ($impressao !== null)
        <script>
            window.addEventListener('load', function () {
                window.print();
            });

            window.addEventListener('afterprint', function () {
                const url = new URL(window.location.href);
                url.searchParams.delete('imprimir');
                window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
            });
        </script>
    @endif
@endpush
