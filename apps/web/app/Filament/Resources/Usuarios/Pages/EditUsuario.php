<?php

namespace App\Filament\Resources\Usuarios\Pages;

use App\Actions\AlterarPapel;
use App\Actions\AtualizarUsuario;
use App\Actions\DefinirAtivo;
use App\Actions\DefinirSenha;
use App\Filament\Concerns\SalvaNoTopo;
use App\Filament\Resources\Usuarios\UsuarioResource;
use App\Models\Usuario;
use DomainException;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditUsuario extends EditRecord
{
    use SalvaNoTopo;

    protected static string $resource = UsuarioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->acaoSalvarNoTopo(),
        ];
    }

    /**
     * Nome e e-mail vão pela `AtualizarUsuario`; papel, situação e senha têm
     * Actions próprias, com auditoria e a guarda do último ADMIN ativo. Na
     * própria conta, papel e situação não passam por aqui, mesmo que o
     * formulário os envie: os campos vêm desabilitados, mas o corte é aqui.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $ator = auth()->user();

        if (! $ator instanceof Usuario || ! $record instanceof Usuario) {
            abort(403);
        }

        return DB::transaction(function () use ($record, $data, $ator): Usuario {
            $propriaConta = $record->is($ator);
            $papel = $data['papel'] ?? null;
            $ativo = $data['ativo'] ?? null;
            $novaSenha = $data['nova_senha'] ?? null;

            try {
                $record = app(AtualizarUsuario::class)->executar(
                    $record,
                    (string) ($data['nome'] ?? $record->nome),
                    (string) ($data['email'] ?? $record->email),
                    $ator,
                );
            } catch (DomainException $excecao) {
                throw ValidationException::withMessages(['email' => $excecao->getMessage()]);
            }

            if (! $propriaConta && is_string($papel)) {
                try {
                    $record = app(AlterarPapel::class)->executar($record, $papel, $ator);
                } catch (DomainException $excecao) {
                    throw ValidationException::withMessages(['papel' => $excecao->getMessage()]);
                }
            }

            if (! $propriaConta && $ativo !== null) {
                try {
                    $record = app(DefinirAtivo::class)->executar($record, (bool) $ativo, $ator);
                } catch (DomainException $excecao) {
                    throw ValidationException::withMessages(['ativo' => $excecao->getMessage()]);
                }
            }

            if (is_string($novaSenha) && $novaSenha !== '') {
                try {
                    $record = app(DefinirSenha::class)->executar($record, $novaSenha, $ator);
                } catch (DomainException $excecao) {
                    throw ValidationException::withMessages(['nova_senha' => $excecao->getMessage()]);
                }
            }

            return $record;
        });
    }
}
