<?php

namespace App\Filament\Resources\Contatos\Pages;

use App\Actions\CriarContato;
use App\Filament\Resources\Contatos\ContatoResource;
use App\Models\Usuario;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateContato extends CreateRecord
{
    protected static string $resource = ContatoResource::class;

    /**
     * O cadastro passa pela Action de domínio: lá ficam a chave sequencial, a
     * procedência "criação manual", a guarda de escopo e a linha do histórico.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $ator = auth()->user();

        if (! $ator instanceof Usuario) {
            abort(403);
        }

        return app(CriarContato::class)->executar($data, $ator);
    }
}
