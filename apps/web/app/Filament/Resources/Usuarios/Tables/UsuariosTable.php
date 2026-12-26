<?php

namespace App\Filament\Resources\Usuarios\Tables;

use App\Models\Usuario;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsuariosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')
                    ->label('Nome')
                    ->description(static fn (Usuario $record): string => $record->email)
                    ->searchable(['nome', 'email'])
                    ->sortable(),
                TextColumn::make('papel')
                    ->label('Papel')
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => Usuario::PAPEIS_ROTULOS[$state] ?? $state)
                    ->color(static fn (string $state): string => match ($state) {
                        'ADMIN' => 'danger',
                        'GESTOR_COMARCA' => 'info',
                        'EDITOR' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('ativo')
                    ->label('Situação')
                    ->badge()
                    ->formatStateUsing(static fn (bool $state): string => $state ? 'Ativo' : 'Inativo')
                    ->color(static fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('acessos_count')
                    ->counts('acessos')
                    ->label('Acessos')
                    ->badge()
                    ->formatStateUsing(static function (mixed $state, Usuario $record): string {
                        return $record->ehAdmin() ? 'todos' : (string) ((int) $state);
                    })
                    ->tooltip('Escopos concedidos ao usuário; o ADMIN tem acesso total, sem escopo.'),
                TextColumn::make('criado_em')
                    ->label('Criado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('papel')
                    ->label('Papel')
                    ->options(Usuario::PAPEIS_ROTULOS),
                TernaryFilter::make('ativo')
                    ->label('Situação')
                    ->trueLabel('Ativos')
                    ->falseLabel('Inativos')
                    ->placeholder('Todos'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('nome')
            ->emptyStateHeading('Nenhum usuário encontrado');
    }
}
