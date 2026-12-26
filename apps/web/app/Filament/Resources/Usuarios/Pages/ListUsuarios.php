<?php

namespace App\Filament\Resources\Usuarios\Pages;

use App\Filament\Resources\Usuarios\UsuarioResource;
use App\Models\Usuario;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ListUsuarios extends ListRecords
{
    protected static string $resource = UsuarioResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        $linha = Usuario::query()
            ->selectRaw('count(*) as total, count(*) filter (where ativo) as ativos')
            ->toBase()
            ->first();

        $total = (int) $linha->total;
        $ativos = (int) $linha->ativos;

        return sprintf(
            '%d %s no total · %d %s',
            $total,
            $total === 1 ? 'usuário' : 'usuários',
            $ativos,
            $ativos === 1 ? 'ativo' : 'ativos',
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('novo')
                ->label('Novo usuário')
                ->icon(Heroicon::OutlinedPlus)
                ->url(UsuarioResource::getUrl('create'))
                ->visible(static fn (): bool => UsuarioResource::canCreate()),
        ];
    }
}
