<?php

namespace App\Filament\Resources\Usuarios\Pages;

use App\Actions\CriarUsuario;
use App\Filament\Resources\Usuarios\UsuarioResource;
use App\Models\Usuario;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUsuario extends CreateRecord
{
    protected static string $resource = UsuarioResource::class;

    /**
     * O cadastro passa pela Action de domínio: lá ficam a normalização do
     * e-mail, o hash da senha, a auditoria e `papel`/`ativo` fora do mass
     * assignment.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $ator = auth()->user();

        if (! $ator instanceof Usuario) {
            abort(403);
        }

        return app(CriarUsuario::class)->executar(
            nome: (string) $data['nome'],
            email: (string) $data['email'],
            senha: (string) $data['senha'],
            papel: (string) $data['papel'],
            ator: $ator,
            ativo: (bool) ($data['ativo'] ?? true),
        );
    }
}
