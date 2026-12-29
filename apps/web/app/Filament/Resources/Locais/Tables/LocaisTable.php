<?php

namespace App\Filament\Resources\Locais\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LocaisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')
                    ->label('Local')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => $state === 'SEDE' ? 'Sede' : 'Fórum')
                    ->color(static fn (string $state): string => $state === 'SEDE' ? 'info' : 'gray'),
                TextColumn::make('comarca.nome')
                    ->label('Comarca')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('chave')
                    ->label('Chave')
                    ->searchable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('cep')
                    ->label('CEP')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('endereco')
                    ->label('Endereço')
                    ->searchable()
                    ->limit(60)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('arquivado_em')
                    ->label('Arquivado em')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('comarca_id')
                    ->label('Comarca')
                    ->relationship('comarca', 'nome')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options([
                        'FORUM' => 'Fórum',
                        'SEDE' => 'Sede',
                    ]),
                TernaryFilter::make('arquivado_em')
                    ->label('Arquivamento')
                    ->placeholder('Todos')
                    ->trueLabel('Arquivados')
                    ->falseLabel('Ativos')
                    ->nullable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort(
                fn (Builder $query): Builder => $query
                    ->orderByRaw('ordem_num NULLS LAST')
                    ->orderBy('ordem_idx')
                    ->orderBy('nome')
            )
            ->emptyStateHeading('Nenhum local no seu escopo');
    }
}
