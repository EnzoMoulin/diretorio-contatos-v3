<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Historico;
use App\Models\Historico as RegistroHistorico;
use Filament\Actions\Action;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * As seis últimas linhas da trilha (`historico`) no Painel de Controle:
 * quando, o quê, quem e a mudança — o bastante para ver movimento sem abrir
 * a aba; "Abrir o histórico" leva à trilha inteira, com filtros. O texto de
 * cada linha é o mesmo da aba (o model `Historico` é a fonte única de
 * rótulos, autor e mudança).
 */
class UltimasMudancas extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Últimas mudanças')
            ->query(fn (): Builder => RegistroHistorico::query()->orderByDesc('id')->limit(6))
            ->paginated(false)
            ->columns([
                TextColumn::make('criado_em')
                    ->label('Quando')
                    ->dateTime('d/m/Y H:i'),
                TextColumn::make('entidade')
                    ->label('Entidade')
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => RegistroHistorico::ENTIDADES[$state] ?? $state),
                TextColumn::make('entidade_chave')
                    ->label('Chave')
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
                    ->getStateUsing(fn (RegistroHistorico $registro): string => $registro->mudancaComoTexto())
                    ->wrap(),
                TextColumn::make('autor')
                    ->label('Autor')
                    ->formatStateUsing(static fn (string $state): string => RegistroHistorico::autorLegivel($state)),
            ])
            ->headerActions([
                Action::make('abrirHistorico')
                    ->label('Abrir o histórico')
                    ->icon(Heroicon::OutlinedArrowRight)
                    ->iconPosition(IconPosition::After)
                    ->color('gray')
                    ->url(Historico::getUrl()),
            ])
            ->emptyStateHeading('Nenhuma mudança registrada')
            ->emptyStateDescription('Edições do painel e conferências aparecem aqui.')
            ->emptyStateIcon(Heroicon::OutlinedClock);
    }
}
