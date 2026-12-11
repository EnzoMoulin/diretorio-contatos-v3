<?php

use App\Http\Controllers\BuscaController;
use App\Http\Controllers\ComarcaController;
use App\Http\Controllers\ContatoController;
use App\Http\Controllers\FavoritosController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ListagemContatosController;
use App\Http\Controllers\LocalController;
use App\Http\Controllers\MunicipioController;
use App\Http\Controllers\RamaisController;
use App\Http\Controllers\UteisController;
use Illuminate\Support\Facades\Route;

Route::get('/', InicioController::class)->name('inicio');

// Busca global (item 5, passo 4 da #75): o resultado agrupa por tipo e cada
// linha abre a tela que já existe — comarca, local ou ficha. Não existe página
// de resultado separada da busca.
Route::get('/busca', BuscaController::class)->name('busca');

// Comarca e estrutura central no mesmo painel: a chave decide qual é, e o que
// não existe no banco responde 404 (sem rota separada para a sede).
Route::get('/comarca/{chave}', ComarcaController::class)->name('comarca');

// A página do local serve fórum, estrutura central e unidade. O setor não tem
// tela: a chave dele responde 302 para a unidade com a âncora do setor.
Route::get('/local/{chave}', LocalController::class)->name('local');

// A ficha do contato é a última tela da navegação: o dono (unidade, fórum ou
// estrutura central) é o título e o caminho de volta.
Route::get('/contato/{chave}', ContatoController::class)->name('contato');

// Favoritos (fatia 3, passo 4 da #75): a lista vive no navegador e a página
// resolve os códigos em `/favoritos/dados`. Nada é escrito no banco.
Route::get('/favoritos', FavoritosController::class)->name('favoritos');
Route::get('/favoritos/dados', [FavoritosController::class, 'dados'])->name('favoritos.dados');

// Município por código IBGE (fatia 3, passo 5 da #75): comarca ativa responde
// 302 para a página dela; os 9 sem comarca abrem o estado vazio, e o que não é
// município do ES responde 404 — inclusive fora do formato de 7 dígitos.
Route::get('/municipio/{ibge}', MunicipioController::class)
    ->where('ibge', '[0-9]{7}')
    ->name('municipio');

// Telefones úteis: lista curta e plana, fora da hierarquia de comarcas.
Route::get('/uteis', UteisController::class)->name('uteis');

Route::get('/ramais', RamaisController::class)->name('ramais');

// A listagem é a mesma; o eixo é o `tipo`. O `defaults` evita três controllers.
Route::get('/telefones', ListagemContatosController::class)
    ->name('canal.telefones')
    ->defaults('canal', 'telefones');

Route::get('/whatsapp', ListagemContatosController::class)
    ->name('canal.whatsapp')
    ->defaults('canal', 'whatsapp');

Route::get('/emails', ListagemContatosController::class)
    ->name('canal.emails')
    ->defaults('canal', 'emails');

// A folha A4 é o recorte inteiro, sem paginação e sem os controles da tela.
Route::get('/telefones/impressao', [ListagemContatosController::class, 'impressao'])
    ->name('canal.telefones.impressao')
    ->defaults('canal', 'telefones');

Route::get('/whatsapp/impressao', [ListagemContatosController::class, 'impressao'])
    ->name('canal.whatsapp.impressao')
    ->defaults('canal', 'whatsapp');

Route::get('/emails/impressao', [ListagemContatosController::class, 'impressao'])
    ->name('canal.emails.impressao')
    ->defaults('canal', 'emails');
