<?php

namespace App\Http\Controllers\Api;

use App\Actions\ListarLocais;
use App\Http\Controllers\Controller;
use App\Http\Requests\LocaisRequest;
use App\Http\Resources\LocaisResource;

class LocaisController extends Controller
{
    public function __invoke(LocaisRequest $request, ListarLocais $acao): LocaisResource
    {
        return new LocaisResource($acao->executar(
            $request->validated('comarca'),
            $request->validated('tipo'),
        ));
    }
}
