<?php

namespace App\Filament\Resources\Uteis;

use App\Escopo\ResolvedorDeEscopo;
use App\Filament\Resources\Uteis\Pages\CreateUtil;
use App\Filament\Resources\Uteis\Pages\EditUtil;
use App\Filament\Resources\Uteis\Pages\ListUteis;
use App\Filament\Resources\Uteis\Schemas\UtilForm;
use App\Filament\Resources\Uteis\Tables\UteisTable;
use App\Models\TelefoneUtil;
use App\Models\Usuario;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;

class UtilResource extends Resource
{
    protected static ?string $slug = 'uteis';

    protected static ?string $model = TelefoneUtil::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoneArrowUpRight;

    protected static string|\UnitEnum|null $navigationGroup = 'Contatos';

    protected static ?string $modelLabel = 'telefone útil';

    protected static ?string $pluralModelLabel = 'telefones úteis';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return UtilForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UteisTable::configure($table);
    }

    /**
     * Úteis são globais (não pertencem a comarca, local ou nó): só o escopo
     * total (ADMIN e DEMO) cobre a lista, como em `ver`/`editar` da Policy.
     * Gestor e editor abrem a tela com a lista vazia.
     *
     * @return Builder<TelefoneUtil>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<TelefoneUtil> $query */
        $query = parent::getEloquentQuery();
        $usuario = auth()->user();

        if (! $usuario instanceof Usuario) {
            return $query->whereRaw('1 = 0');
        }

        $escopo = app(ResolvedorDeEscopo::class)->para($usuario);

        if ($escopo->tudo) {
            return $query;
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * A aba só aparece para quem lê o catálogo inteiro (ADMIN/DEMO), como o
     * cartão do Painel de Controle: gestor e editor abrem `/admin/uteis`
     * vazia, e uma aba que só leva a lista vazia seria mentira.
     */
    public static function shouldRegisterNavigation(): bool
    {
        $usuario = auth()->user();

        return $usuario instanceof Usuario
            && app(ResolvedorDeEscopo::class)->para($usuario)->tudo;
    }

    /**
     * "Telefones úteis" é caixa de frase (o app decidiu em 16/12/2026): o
     * `ucwords` do Filament subiria o adjetivo para "Úteis", fora da regra.
     */
    public static function getTitleCaseModelLabel(): string
    {
        return 'Telefone útil';
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return 'Telefones úteis';
    }

    /**
     * Só o escopo total cria telefone útil (`criarUtil` da Policy): o `create`
     * genérico segue `false`, como para a estrutura.
     */
    public static function getCreateAuthorizationResponse(): Response
    {
        return static::getAuthorizationResponse('criarUtil');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUteis::route('/'),
            'create' => CreateUtil::route('/create'),
            'edit' => EditUtil::route('/{record}/edit'),
        ];
    }
}
