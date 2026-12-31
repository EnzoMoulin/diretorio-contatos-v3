<?php

use App\Http\Controllers\BuscaController;
use App\Http\Controllers\ComarcaController;
use App\Http\Controllers\ContatoController;
use App\Http\Controllers\FavoritosController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\LocalController;
use App\Http\Controllers\MunicipioController;
use App\Http\Controllers\UteisController;
use App\Http\Middleware\LimitarCep;
use Illuminate\Support\Facades\Route;

Route::get('/', InicioController::class)->middleware(LimitarCep::class)->name('inicio');

// Busca global (item 5, passo 4 da #75): o resultado agrupa por tipo e cada
// linha abre a tela que já existe — comarca, local ou ficha. Não existe página
// de resultado separada da busca.
Route::get('/busca', BuscaController::class)->middleware('throttle:consulta')->name('busca');

// Modo balcão (backlog 07): a mesma busca, com o cursor no campo, atalho de
// teclado numérico para ramal e cópia de telefone/e-mail direto no resultado.
// É outro caminho de tela, não um filtro: os mesmos dados e a mesma API.
Route::get('/balcao', [BuscaController::class, 'balcao'])->middleware('throttle:consulta')->name('balcao');

// Comarca e estrutura central no mesmo painel: a chave decide qual é, e o que
// não existe no banco responde 404 (sem rota separada para a sede).
Route::get('/comarca/{chave}', ComarcaController::class)->name('comarca');

// A página do local serve fórum, estrutura central e unidade. O setor não tem
// tela: a chave dele responde 302 para a unidade com a âncora do setor. É aqui
// que a ficha A4 é pedida: `?imprimir=todos` ou o canal (telefones, whatsapp,
// emails, ramais) filtra a ficha e abre a impressão; sem o parâmetro a página
// é só a tela, com a ficha inteira pronta para o Ctrl+P.
Route::get('/local/{chave}', LocalController::class)->name('local');

// A ficha do contato é a última tela da navegação: o dono (unidade, fórum ou
// estrutura central) é o título e o caminho de volta.
Route::get('/contato/{chave}', ContatoController::class)->name('contato');

// Favoritos (fatia 3, passo 4 da #75): a lista vive no navegador e a página
// resolve os códigos em `/favoritos/dados`. Nada é escrito no banco.
Route::get('/favoritos', FavoritosController::class)->name('favoritos');
Route::get('/favoritos/dados', [FavoritosController::class, 'dados'])->middleware('throttle:consulta')->name('favoritos.dados');

// Município por código IBGE (fatia 3, passo 5 da #75): comarca ativa responde
// 302 para a página dela; os 9 sem comarca abrem o estado vazio, e o que não é
// município do ES responde 404 — inclusive fora do formato de 7 dígitos.
Route::get('/municipio/{ibge}', MunicipioController::class)
    ->where('ibge', '[0-9]{7}')
    ->name('municipio');

// Telefones úteis: lista curta e plana, fora da hierarquia de comarcas.
Route::get('/uteis', UteisController::class)->name('uteis');

// As telas das listagens (Telefones/WhatsApp/E-mails e Ramais) saíram em
// 18/12/2026, as folhas globais por canal e o índice /listas em 19/12/2026:
// imprimir um canal agora é um recorte da ficha do próprio local, pela opção
// "Imprimir/Salvar PDF". Nenhuma rota por canal sobreviveu.
