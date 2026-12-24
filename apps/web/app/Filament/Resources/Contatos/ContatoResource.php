<?php

namespace App\Filament\Resources\Contatos;

use App\Escopo\ResolvedorDeEscopo;
use App\Filament\Resources\Contatos\Pages\EditContato;
use App\Filament\Resources\Contatos\Pages\ListContatos;
use App\Filament\Resources\Contatos\Schemas\ContatoForm;
use App\Filament\Resources\Contatos\Tables\ContatosTable;
use App\Models\Contato;
use App\Models\Usuario;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ContatoResource extends Resource
{
    protected static ?string $slug = 'contatos';

    protected static ?string $model = Contato::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|\UnitEnum|null $navigationGroup = 'Contatos';

    protected static ?string $modelLabel = 'contato';

    protected static ?string $pluralModelLabel = 'contatos';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return ContatoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContatosTable::configure($table);
    }

    /**
     * Só o que o escopo cobre: ADMIN e DEMO veem todos; gestor e editor veem
     * os contatos dos locais e dos nós dos seus acessos. Mesma regra de
     * `ver`/`editar` (`EscopoResolvido::cobreContato`).
     *
     * @return Builder<Contato>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Contato> $query */
        $query = parent::getEloquentQuery();
        $usuario = auth()->user();

        if (! $usuario instanceof Usuario) {
            return $query->whereRaw('1 = 0');
        }

        $escopo = app(ResolvedorDeEscopo::class)->para($usuario);

        if ($escopo->tudo) {
            return $query;
        }

        return $query->visiveisPor($escopo);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContatos::route('/'),
            'edit' => EditContato::route('/{record}/edit'),
        ];
    }
}
