<?php

namespace App\Filament\Resources\Comarcas\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ComarcasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')
                    ->label('Comarca')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('chave')
                    ->label('Chave')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('codigo_ibge')
                    ->label('Código IBGE')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('ordem_num')
                    ->label('Ordem')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('arquivado_em')
                    ->label('Arquivada em')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('arquivado_em')
                    ->label('Arquivamento')
                    ->placeholder('Todas')
                    ->trueLabel('Arquivadas')
                    ->falseLabel('Ativas')
                    ->nullable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort(
                fn (Builder $query): Builder => $query
                    ->orderByRaw('ordem_num NULLS LAST')
                    ->orderBy('ordem_idx')
            )
            ->emptyStateHeading('Nenhuma comarca no seu escopo');
    }
}
