<?php

namespace App\Filament\Resources\Uteis\Tables;

use App\Models\TelefoneUtil;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UteisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')
                    ->label('Serviço')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('valor')
                    ->label('Valor')
                    ->searchable(),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => TelefoneUtil::TIPOS[$state] ?? $state)
                    ->color(static fn (string $state): string => match ($state) {
                        'Telefone' => 'info',
                        'WhatsApp' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('ordem_idx')
                    ->label('Ordem')
                    ->sortable(),
                TextColumn::make('chave')
                    ->label('Chave')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('fonte')
                    ->label('Fonte')
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('vigente_desde')
                    ->label('Vigente desde')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(TelefoneUtil::TIPOS),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort(
                fn (Builder $query): Builder => $query
                    ->orderBy('ordem_idx')
                    ->orderBy('chave')
            )
            ->emptyStateHeading('Nenhum telefone útil no seu escopo');
    }
}
