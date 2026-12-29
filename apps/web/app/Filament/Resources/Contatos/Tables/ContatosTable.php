<?php

namespace App\Filament\Resources\Contatos\Tables;

use App\Models\Contato;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ContatosTable
{
    public static function configure(Table $table): Table
    {
        return $table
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
                    ->limit(50)
                    ->placeholder('—'),
                TextColumn::make('local.nome')
                    ->label('Local')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('no.nome')
                    ->label('Unidade')
                    ->searchable()
                    ->placeholder('— (do local)'),
                TextColumn::make('chave')
                    ->label('Chave')
                    ->searchable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                SelectFilter::make('local_id')
                    ->label('Local')
                    ->relationship('local', 'nome')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(Contato::TIPOS),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort(
                fn (Builder $query): Builder => $query
                    ->orderBy('local_id')
                    ->orderByRaw('no_id NULLS FIRST')
                    ->orderByRaw('ordem_num NULLS LAST')
                    ->orderBy('ordem_idx')
                    ->orderBy('chave')
            )
            ->emptyStateHeading('Nenhum contato no seu escopo');
    }
}
