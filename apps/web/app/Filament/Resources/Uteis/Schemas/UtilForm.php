<?php

namespace App\Filament\Resources\Uteis\Schemas;

use App\Models\TelefoneUtil;
use Closure;
use DateTimeInterface;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UtilForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificação')
                    ->components([
                        TextEntry::make('chave')
                            ->label('Chave')
                            ->copyable()
                            ->visibleOn('edit'),
                        TextInput::make('nome')
                            ->label('Serviço')
                            ->required()
                            ->maxLength(120)
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                        Select::make('tipo')
                            ->label('Tipo')
                            ->options(TelefoneUtil::TIPOS)
                            ->required(),
                    ])
                    ->columns(2),
                Section::make('Valor')
                    ->components([
                        TextInput::make('valor')
                            ->label('Valor')
                            ->required()
                            ->maxLength(255)
                            ->helperText('8 a 13 dígitos ou máscara com X, como no catálogo.')
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                            ->rule(static function (): Closure {
                                return static function (string $attribute, mixed $value, Closure $fail): void {
                                    $valor = trim((string) $value);

                                    if ($valor === '') {
                                        return;
                                    }

                                    $digitos = preg_replace('/\D/', '', $valor) ?? '';
                                    $numero = preg_match('/^[0-9]{8,13}$/', $digitos) === 1;
                                    $mascarado = preg_match('/^[0-9x()\s.\-+]+$/i', $valor) === 1
                                        && preg_match('/[x]{2,}/i', $valor) === 1;

                                    if (! $numero && ! $mascarado) {
                                        $fail('Informe de 8 a 13 dígitos ou um número mascarado com X, como no catálogo.');
                                    }
                                };
                            }),
                    ]),
                Section::make('Ordem')
                    ->components([
                        TextInput::make('ordem_idx')
                            ->label('Ordem (índice)')
                            ->integer()
                            ->required()
                            ->default(0),
                    ]),
                Section::make('Procedência')
                    ->description('Alterar o valor ou o tipo regrava a procedência como "edição manual" com a data de hoje.')
                    ->visibleOn('edit')
                    ->components([
                        TextEntry::make('fonte')
                            ->label('Fonte')
                            ->formatStateUsing(static fn (?string $state): string => filled($state) ? $state : '—'),
                        TextEntry::make('vigente_desde')
                            ->label('Vigente desde')
                            ->default('—')
                            ->formatStateUsing(static fn (mixed $state): string => $state instanceof DateTimeInterface
                                ? $state->format('d/m/Y')
                                : '—'),
                    ])
                    ->columns(2),
            ]);
    }
}
