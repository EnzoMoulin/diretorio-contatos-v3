<?php

namespace App\Filament\Resources\Nos\Tables;

use App\Models\No;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')
                    ->label('Unidade')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => No::TIPOS[$state] ?? $state)
                    ->color(static fn (string $state): string => match ($state) {
                        'UNIDADE' => 'info',
                        'SETOR' => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('local.nome')
                    ->label('Local')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('pai.nome')
                    ->label('Unidade pai')
                    ->searchable()
                    ->placeholder('—'),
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
                TextColumn::make('arquivado_em')
                    ->label('Arquivado em')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('local_id')
                    ->label('Local')
                    ->relationship('local', 'nome')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(No::TIPOS),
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
                    ->orderBy('local_id')
                    ->orderByRaw('pai_id NULLS FIRST')
                    ->orderByRaw('ordem_num NULLS LAST')
                    ->orderBy('ordem_idx')
                    ->orderBy('nome')
            )
            ->emptyStateHeading('Nenhuma unidade no seu escopo');
    }
}
