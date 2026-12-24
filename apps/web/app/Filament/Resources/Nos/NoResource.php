<?php

namespace App\Filament\Resources\Nos;

use App\Escopo\ResolvedorDeEscopo;
use App\Filament\Resources\Nos\Pages\EditNo;
use App\Filament\Resources\Nos\Pages\ListNos;
use App\Filament\Resources\Nos\Schemas\NoForm;
use App\Filament\Resources\Nos\Tables\NosTable;
use App\Models\No;
use App\Models\Usuario;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NoResource extends Resource
{
    protected static ?string $slug = 'nos';

    protected static ?string $model = No::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Estrutura';

    protected static ?string $modelLabel = 'nó';

    protected static ?string $pluralModelLabel = 'nós';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return NoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NosTable::configure($table);
    }

    /**
     * Só o que o escopo cobre: ADMIN e DEMO veem todos; gestor e editor veem
     * os nós dos locais e dos nós dos seus acessos. Mesma regra de `ver`/`editar`.
     *
     * @return Builder<No>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<No> $query */
        $query = parent::getEloquentQuery();
        $usuario = auth()->user();

        if (! $usuario instanceof Usuario) {
            return $query->whereRaw('1 = 0');
        }

        $escopo = app(ResolvedorDeEscopo::class)->para($usuario);

        if ($escopo->tudo) {
            return $query;
        }

        return $query->whereIn('id', $escopo->nos ?: [0]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNos::route('/'),
            'edit' => EditNo::route('/{record}/edit'),
        ];
    }
}
