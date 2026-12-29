<?php

namespace App\Filament\Pages;

use App\Actions\ConferirContato;
use App\Models\Contato;
use App\Models\Usuario;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Conferência: a fila do que precisa ser reconferido — a tela de trabalho de
 * quem entra no painel. A ordem é a do v2: nunca conferidos na frente, depois
 * o conferido há mais tempo, depois o documento mais antigo.
 *
 * A fila aparece inteira a qualquer usuário do painel (o dado é público); o
 * "✓ Conferir" só habilita onde a Policy deixa — papel que escreve e escopo que
 * cobre o contato (decisão de 26/11). A contagem do topo é o progresso da base
 * com documento, não o da página filtrada.
 *
 * @property Table $table
 */
class Conferencia extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.conferencia';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|\UnitEnum|null $navigationGroup = 'Controle';

    protected static ?string $navigationLabel = 'Conferência';

    protected static ?string $title = 'Conferência';

    protected static ?string $slug = 'conferencia';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user() instanceof Usuario
            && Gate::forUser(auth()->user())->allows('viewAny', Contato::class);
    }

    /** O progresso da base como legenda da toolbar da tabela (29/12/2026). */
    public function legendaDaTabela(): string
    {
        return self::subtitulo();
    }

    /**
     * O progresso da Conferência na base inteira (não o da página filtrada):
     * a fonte única da legenda da tela e do cartão "Conferência" do Painel
     * de Controle.
     *
     * @return array{conferidos: int, com_documento: int, sem_documento: int}
     */
    public static function numeros(): array
    {
        $linha = Contato::query()
            ->selectRaw(
                'count(*) filter (where vigente_desde is not null) as com_documento,
                 count(*) filter (where vigente_desde is not null and conferido_em is not null) as conferidos,
                 count(*) filter (where vigente_desde is null) as sem_documento'
            )
            ->toBase()
            ->first();

        return [
            'conferidos' => (int) $linha->conferidos,
            'com_documento' => (int) $linha->com_documento,
            'sem_documento' => (int) $linha->sem_documento,
        ];
    }

    /** A legenda por extenso — o mesmo texto no cartão do painel. */
    public static function subtitulo(): string
    {
        $numeros = self::numeros();

        return sprintf(
            '%s de %s com documento conferidos · %s sem documento',
            number_format($numeros['conferidos'], 0, ',', '.'),
            number_format($numeros['com_documento'], 0, ',', '.'),
            number_format($numeros['sem_documento'], 0, ',', '.'),
        );
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Contato::query()->with(['local', 'no']))
            ->columns([
                TextColumn::make('valor')
                    ->label('Valor')
                    ->searchable(),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => Contato::TIPOS[$state] ?? $state)
                    ->color(static fn (string $state): string => match ($state) {
                        'Telefone' => 'info',
                        'WhatsApp' => 'success',
                        'Ramal' => 'gray',
                        'E-mail' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('descricao')
                    ->label('Descrição')
                    ->searchable()
                    ->limit(40)
                    ->placeholder('—'),
                TextColumn::make('local.nome')
                    ->label('Local')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('no.nome')
                    ->label('Unidade')
                    ->searchable()
                    ->placeholder('— (do local)')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('vigente_desde')
                    ->label('Documento')
                    ->date('d/m/Y')
                    ->placeholder('sem documento')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('fonte')
                    ->label('Fonte')
                    ->limit(30)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('conferido_em')
                    ->label('Conferido em')
                    ->date('d/m/Y')
                    ->placeholder('nunca conferido')
                    ->sortable(),
                TextColumn::make('conferido_por')
                    ->label('Conferido por')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('documento')
                    ->label('Documento')
                    ->options([
                        'com' => 'Com documento',
                        'sem' => 'Sem documento',
                    ])
                    ->default('com')
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'com' => $query->whereNotNull('vigente_desde'),
                        'sem' => $query->whereNull('vigente_desde'),
                        default => $query,
                    }),
                SelectFilter::make('situacao')
                    ->label('Situação')
                    ->options([
                        'nunca' => 'Nunca conferidos',
                        'conferido' => 'Já conferidos',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'nunca' => $query->whereNull('conferido_em'),
                        'conferido' => $query->whereNotNull('conferido_em'),
                        default => $query,
                    }),
                SelectFilter::make('local_id')
                    ->label('Local')
                    ->relationship('local', 'nome')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('conferir')
                    ->label('Conferir')
                    ->icon(Heroicon::OutlinedCheck)
                    ->button()
                    ->color('success')
                    ->disabled(fn (Contato $record): bool => ! (auth()->user()?->can('conferir', $record) ?? false))
                    ->tooltip(fn (Contato $record): string => (auth()->user()?->can('conferir', $record) ?? false)
                        ? 'O dado continua valendo hoje: registra quem conferiu e quando'
                        : 'Fora do seu escopo — conferir exige poder editar o contato')
                    ->action(function (Contato $record): void {
                        $ator = auth()->user();
                        abort_unless($ator instanceof Usuario, 403);

                        app(ConferirContato::class)->executar($record, $ator);

                        Notification::make()
                            ->title('Conferido hoje')
                            ->body($record->valor)
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query
                // ordem do v2: nunca conferido na frente (NULLS FIRST põe o
                // NULL antes de qualquer data), depois o conferido há mais
                // tempo, depois o documento mais antigo
                ->orderByRaw('conferido_em NULLS FIRST')
                ->orderByRaw('vigente_desde NULLS LAST')
                ->orderBy('id'))
            ->emptyStateHeading('Nenhum contato nesta faixa')
            ->emptyStateDescription('Troque o filtro de documento ou de situação para ver o resto da fila.');
    }
}
