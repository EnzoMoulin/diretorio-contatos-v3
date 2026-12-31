<?php

namespace App\Filament\Resources\Comarcas\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ComarcaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificação')
                    ->components([
                        TextInput::make('nome')
                            ->label('Nome')
                            ->required()
                            ->maxLength(120)
                            ->regex('/^[^<>]+$/u')
                            ->unique(ignoreRecord: true),
                        TextInput::make('codigo_ibge')
                            ->label('Código IBGE')
                            ->maxLength(7)
                            ->regex('/^[0-9]{7}$/')
                            ->nullable(),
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
