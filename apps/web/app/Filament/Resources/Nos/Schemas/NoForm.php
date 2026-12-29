<?php

namespace App\Filament\Resources\Nos\Schemas;

use App\Models\No;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rules\Unique;

class NoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificação')
                    ->components([
                        TextEntry::make('chave')
                            ->label('Chave')
                            ->copyable(),
                        TextEntry::make('origem')
                            ->label('Origem')
                            ->formatStateUsing(static fn (?string $state): string => match ($state) {
                                'app' => 'App',
                                'seed' => 'Seed',
                                default => '—',
                            }),
                        TextEntry::make('local.nome')
                            ->label('Local')
                            ->default('—'),
                        TextEntry::make('pai.nome')
                            ->label('Unidade pai')
                            ->default('— (raiz do local)'),
                        Select::make('tipo')
                            ->label('Tipo')
                            ->options(No::TIPOS)
                            ->required()
                            ->default('UNIDADE'),
                        TextInput::make('nome')
                            ->label('Nome')
                            ->required()
                            ->maxLength(120)
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: static function (Unique $rule, ?No $record): Unique {
                                    $local = $record->local_id ?? 0;
                                    $pai = $record?->pai_id;

                                    return $rule
                                        ->where(static fn (Builder $query) => $query->where('local_id', $local))
                                        ->where(static fn (Builder $query) => $pai === null
                                            ? $query->whereNull('pai_id')
                                            : $query->where('pai_id', $pai))
                                        ->whereNull('arquivado_em');
                                },
                            ),
                    ])
                    ->columns(2),
                Section::make('Endereço e observação')
                    ->components([
                        TextInput::make('endereco')
                            ->label('Endereço')
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                        TextInput::make('cep')
                            ->label('CEP')
                            ->mask('99999-999')
                            ->regex('/^[0-9]{5}-[0-9]{3}$/')
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                        Textarea::make('observacao')
                            ->label('Observação')
                            ->rows(3)
                            ->columnSpanFull()
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                    ])
                    ->columns(2),
                Section::make('Ordem')
                    ->components([
                        TextInput::make('ordem_num')
                            ->label('Ordem (numérica)')
                            ->numeric()
                            ->nullable(),
                        TextInput::make('ordem_idx')
                            ->label('Ordem (índice)')
                            ->integer()
                            ->required()
                            ->default(0),
                    ])
                    ->columns(2),
            ]);
    }
}
