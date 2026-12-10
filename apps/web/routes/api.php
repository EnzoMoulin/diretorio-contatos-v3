<?php

use App\Http\Controllers\Api\BuscaController;
use App\Http\Controllers\Api\ContatosController;
use App\Http\Controllers\Api\HierarquiaController;
use App\Http\Controllers\Api\LocaisController;
use App\Http\Controllers\Api\NosDoLocalController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/hierarquia', HierarquiaController::class)
    ->name('api.v1.hierarquia');

Route::get('/v1/busca', BuscaController::class)
    ->name('api.v1.busca');

Route::get('/v1/contatos', ContatosController::class)
    ->name('api.v1.contatos');

Route::get('/v1/locais', LocaisController::class)
    ->name('api.v1.locais');

// Os nós de um local: a chave é `FOR####` ou `MUN0000` (a Sede), nunca a de
// comarca. A rota é o par estrito de `/api/unidades?forum_id=` do v2.
Route::get('/v1/locais/{chave}/nos', NosDoLocalController::class)
    ->name('api.v1.locais.nos')
    ->where('chave', '[A-Za-z]{3}[0-9]{4}');
