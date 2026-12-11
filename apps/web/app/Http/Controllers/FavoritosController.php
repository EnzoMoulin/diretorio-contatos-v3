<?php

namespace App\Http\Controllers;

use App\Actions\ResolverFavoritos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Favoritos de nó no navegador (fatia 3, passo 4 da #75).
 *
 * A tela chega vazia do servidor; o módulo `favoritos.js` lê
 * `ramal:favoritos` e pede os nomes em `/favoritos/dados`. Nada é gravado no
 * banco — o recurso existe sem conta, e por isso funciona no demo somente
 * leitura.
 */
class FavoritosController extends Controller
{
    public function __invoke(): View
    {
        return view('favoritos');
    }

    /**
     * Lista de códigos separada por vírgula. Não é 422: a entrada é o
     * localStorage, que pode estar velho — código inválido some da resposta em
     * vez de virar erro na tela.
     */
    public function dados(Request $request, ResolverFavoritos $acao): JsonResponse
    {
        $bruto = (string) $request->query('chaves', '');

        $chaves = array_slice(
            array_values(array_filter(
                array_map('trim', explode(',', $bruto)),
                static fn (string $chave): bool => $chave !== '',
            )),
            0,
            50,
        );

        return response()
            ->json(['favoritos' => $acao->executar($chaves)])
            ->header('Cache-Control', 'no-store');
    }
}
