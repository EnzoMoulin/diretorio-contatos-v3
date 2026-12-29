<?php

namespace App\Filament\Pages;

use App\Models\Historico as RegistroHistorico;
use App\Models\Usuario;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Histórico: a trilha do dado — toda edição do painel (`atualizar`) e cada
 * "✓ Conferi" (`conferir`) com autor e retrato antes/depois. Guarda 180 dias,
 * como o schema; o que sobrevive ao expurgo é a contagem em `historico_mensal`.
 * Espelha o `/api/historico` do v2: qualquer usuário do painel lê.
 */
class Historico extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.historico';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|\UnitEnum|null $navigationGroup = 'Controle';

    protected static ?string $navigationLabel = 'Histórico';

    protected static ?string $title = 'Histórico';

    protected static ?string $slug = 'historico';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user() instanceof Usuario;
    }

    /** O progresso da base como legenda da toolbar da tabela (29/12/2026). */
    public function legendaDaTabela(): string
    {
        return sprintf(
            '%s mudanças registradas · expurgo de 180 dias',
            number_format(RegistroHistorico::query()->count(), 0, ',', '.'),
        );
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => RegistroHistorico::query())
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('criado_em')
                    ->label('Quando')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('entidade')
                    ->label('Entidade')
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => RegistroHistorico::ENTIDADES[$state] ?? $state),
                TextColumn::make('entidade_chave')
                    ->label('Chave')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('acao')
                    ->label('Ação')
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => RegistroHistorico::ACOES[$state] ?? $state)
                    ->color(static fn (string $state): string => match ($state) {
                        'criar' => 'success',
                        'conferir' => 'primary',
                        'remover' => 'danger',
                        'arquivar', 'expurgar' => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('mudanca')
                    ->label('Mudança')
                    ->getStateUsing(fn (RegistroHistorico $record): string => $record->mudancaComoTexto())
                    ->wrap(),
                TextColumn::make('autor')
                    ->label('Autor')
                    ->formatStateUsing(static fn (string $state): string => RegistroHistorico::autorLegivel($state))
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('entidade')
                    ->label('Entidade')
                    ->options(RegistroHistorico::ENTIDADES),
                SelectFilter::make('acao')
                    ->label('Ação')
                    ->options(RegistroHistorico::ACOES),
            ])
            ->emptyStateHeading('Nenhuma mudança registrada')
            ->emptyStateDescription('Edições do painel e conferências aparecem aqui.');
    }
}
