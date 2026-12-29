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
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class NoResource extends Resource
{
    protected static ?string $slug = 'nos';

    protected static ?string $model = No::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Estrutura';

    protected static ?string $modelLabel = 'unidade';

    protected static ?string $pluralModelLabel = 'unidades';

    protected static ?int $navigationSort = 3;

    /**
     * Ícone próprio de Unidades: um organograma simples (um bloco sobre dois),
     * no traço 1,5 dos Heroicons do menu. Vai como Htmlable porque o Filament
     * só embute o SVG com `currentColor` assim; um caminho de arquivo viraria
     * `<img>` e não acompanharia o tema. O cartão do Resumo da base lê o mesmo
     * método, então a aba e o cartão usam o mesmo desenho.
     */
    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return new HtmlString(<<<'SVG'
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="8.25" y="3.25" width="7.5" height="4.5" rx="1.5"/>
                <path d="M12 7.75v3.25M6 11h12M6 11v3.25M18 11v3.25"/>
                <rect x="2.75" y="14.25" width="6.5" height="5.5" rx="1.5"/>
                <rect x="14.75" y="14.25" width="6.5" height="5.5" rx="1.5"/>
            </svg>
            SVG);
    }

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
