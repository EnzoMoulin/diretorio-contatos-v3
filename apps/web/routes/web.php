<?php

use App\Http\Controllers\BuscaController;
use App\Http\Controllers\ComarcaController;
use App\Http\Controllers\ContatoController;
use App\Http\Controllers\FavoritosController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ListagemContatosController;
use App\Http\Controllers\ListasController;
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

// Listas (19/12/2026): índice das folhas A4, que saíram do bloco no fim de
// /uteis e ganharam item próprio no rail.
Route::get('/listas', ListasController::class)->name('listas');

// As telas das listagens (Telefones/WhatsApp/E-mails e Ramais) saíram do rail
// e do código em 18/12/2026: eram tabela densa fora do wireframe e o seed de
// demonstração só tinha XXXX para mostrar. Ficaram as folhas A4 — o conteúdo
// delas sempre foi para imprimir ou salvar em PDF. O `defaults` evita três
// controllers; a folha aceita o recorte por comarca, local, nó e busca.
Route::get('/ramais/impressao', RamaisController::class)->name('ramais.impressao');

Route::get('/telefones/impressao', [ListagemContatosController::class, 'impressao'])
    ->name('canal.telefones.impressao')
    ->defaults('canal', 'telefones');

Route::get('/whatsapp/impressao', [ListagemContatosController::class, 'impressao'])
    ->name('canal.whatsapp.impressao')
    ->defaults('canal', 'whatsapp');

Route::get('/emails/impressao', [ListagemContatosController::class, 'impressao'])
    ->name('canal.emails.impressao')
    ->defaults('canal', 'emails');
