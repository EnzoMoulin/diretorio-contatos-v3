<?php

namespace App\Filament\Resources\Uteis\Pages;

use App\Actions\CriarUtil;
use App\Filament\Resources\Uteis\UtilResource;
use App\Models\Usuario;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUtil extends CreateRecord
{
    protected static string $resource = UtilResource::class;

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

        return app(CriarUtil::class)->executar($data, $ator);
    }
}
