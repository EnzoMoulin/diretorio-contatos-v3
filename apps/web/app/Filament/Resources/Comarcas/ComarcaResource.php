<?php

namespace App\Filament\Resources\Comarcas;

use App\Escopo\ResolvedorDeEscopo;
use App\Filament\Resources\Comarcas\Pages\EditComarca;
use App\Filament\Resources\Comarcas\Pages\ListComarcas;
use App\Filament\Resources\Comarcas\Schemas\ComarcaForm;
use App\Filament\Resources\Comarcas\Tables\ComarcasTable;
use App\Models\Comarca;
use App\Models\Usuario;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ComarcaResource extends Resource
{
    protected static ?string $model = Comarca::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|\UnitEnum|null $navigationGroup = 'Estrutura';

    protected static ?string $modelLabel = 'comarca';

    protected static ?string $pluralModelLabel = 'comarcas';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return ComarcaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ComarcasTable::configure($table);
    }

    /**
     * Só o que o escopo do usuário cobre: ADMIN e DEMO veem todas; gestor e
     * editor veem as comarcas dos seus acessos. É a mesma regra de `ver`/`editar`.
     *
     * @return Builder<Comarca>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Comarca> $query */
        $query = parent::getEloquentQuery();
        $usuario = auth()->user();

        if (! $usuario instanceof Usuario) {
            return $query->whereRaw('1 = 0');
        }

        $escopo = app(ResolvedorDeEscopo::class)->para($usuario);

        if ($escopo->tudo) {
            return $query;
        }

        return $query->whereIn('id', $escopo->comarcas ?: [0]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComarcas::route('/'),
            'edit' => EditComarca::route('/{record}/edit'),
        ];
    }
}
