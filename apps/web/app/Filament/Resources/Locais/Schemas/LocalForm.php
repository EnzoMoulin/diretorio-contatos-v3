<?php

namespace App\Filament\Resources\Locais\Schemas;

use App\Models\Local;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rules\Unique;

class LocalForm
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
                        TextEntry::make('tipo')
                            ->label('Tipo')
                            ->formatStateUsing(static fn (?string $state): string => match ($state) {
                                'FORUM' => 'Fórum',
                                'SEDE' => 'Sede',
                                default => '—',
                            }),
                        TextEntry::make('comarca.nome')
                            ->label('Comarca')
                            ->default('—'),
                        TextInput::make('nome')
                            ->label('Nome')
                            ->required()
                            ->maxLength(120)
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: static function (Unique $rule, ?Local $record): Unique {
                                    $comarca = $record?->comarca_id;

                                    return $rule
                                        ->where(static fn (Builder $query) => $comarca === null
                                            ? $query->whereNull('comarca_id')
                                            : $query->where('comarca_id', $comarca))
                                        ->whereNull('arquivado_em');
                                },
                            ),
                    ])
                    ->columns(2),
                Section::make('Endereço e contato')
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
                        TextInput::make('email')
                            ->label('E-mail')
                            ->email()
                            ->maxLength(255)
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
