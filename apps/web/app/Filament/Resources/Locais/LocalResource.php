<?php

namespace App\Filament\Resources\Locais;

use App\Escopo\ResolvedorDeEscopo;
use App\Filament\Resources\Locais\Pages\EditLocal;
use App\Filament\Resources\Locais\Pages\ListLocais;
use App\Filament\Resources\Locais\Schemas\LocalForm;
use App\Filament\Resources\Locais\Tables\LocaisTable;
use App\Models\Local;
use App\Models\Usuario;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LocalResource extends Resource
{
    protected static ?string $slug = 'locais';

    protected static ?string $model = Local::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|\UnitEnum|null $navigationGroup = 'Estrutura';

    protected static ?string $modelLabel = 'local';

    protected static ?string $pluralModelLabel = 'locais';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return LocalForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LocaisTable::configure($table);
    }

    /**
     * Só o que o escopo cobre: ADMIN e DEMO veem todos; gestor e editor veem
     * os locais das comarcas e dos locais dos seus acessos. Mesma regra de
     * `ver`/`editar`.
     *
     * @return Builder<Local>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Local> $query */
        $query = parent::getEloquentQuery();
        $usuario = auth()->user();

        if (! $usuario instanceof Usuario) {
            return $query->whereRaw('1 = 0');
        }

        $escopo = app(ResolvedorDeEscopo::class)->para($usuario);

        if ($escopo->tudo) {
            return $query;
        }

        return $query->whereIn('id', $escopo->locais ?: [0]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLocais::route('/'),
            'edit' => EditLocal::route('/{record}/edit'),
        ];
    }
}
