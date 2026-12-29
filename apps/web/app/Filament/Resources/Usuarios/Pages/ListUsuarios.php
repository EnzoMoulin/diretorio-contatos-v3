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
            '%s %s no total · %s %s',
            number_format($total, 0, ',', '.'),
            $total === 1 ? 'usuário' : 'usuários',
            number_format($ativos, 0, ',', '.'),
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
