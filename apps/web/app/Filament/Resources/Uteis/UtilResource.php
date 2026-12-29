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
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class UtilResource extends Resource
{
    protected static ?string $slug = 'uteis';

    protected static ?string $model = TelefoneUtil::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Contatos';

    protected static ?string $modelLabel = 'telefone útil';

    protected static ?string $pluralModelLabel = 'telefones úteis';

    protected static ?int $navigationSort = 2;

    /**
     * O mesmo fone com ondas do rail público (`@case('uteis')` do x-icone):
     * o Heroicon de telefone com seta repetia a silhueta de Contatos e a
     * seta lia "encaminhar/abrir fora". Aqui a tinta bate com o fone de
     * Contatos (19,5 × 19,5 em caixa de 24) — no rail a escala é 0,81 porque
     * lá o bocal de Telefones tem 16,2 — e o traço é o 1,5 dos Heroicons do
     * menu. Vai como Htmlable para o SVG herdar `currentColor` do tema; o
     * cartão do Resumo da base lê o mesmo método.
     */
    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return new HtmlString(<<<'SVG'
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <g transform="translate(12 12) scale(0.975) translate(-12 -12)">
                    <path vector-effect="non-scaling-stroke" d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/>
                    <path vector-effect="non-scaling-stroke" d="M14.05 2a9 9 0 0 1 8 7.94"/>
                    <path vector-effect="non-scaling-stroke" d="M14.05 6A5 5 0 0 1 18 10"/>
                </g>
            </svg>
            SVG);
    }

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
     * cartão da Visão geral: gestor e editor abrem `/admin/uteis`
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
