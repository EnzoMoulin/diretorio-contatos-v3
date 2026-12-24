<?php

namespace App\Filament\Resources\Contatos\Schemas;

use App\Models\Contato;
use Closure;
use DateTimeInterface;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ContatoForm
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
                        TextEntry::make('local.nome')
                            ->label('Local')
                            ->default('—'),
                        TextEntry::make('no.nome')
                            ->label('Nó')
                            ->default('— (contato do local)'),
                        Select::make('tipo')
                            ->label('Tipo')
                            ->options(Contato::TIPOS)
                            ->required(),
                        TextInput::make('descricao')
                            ->label('Descrição')
                            ->maxLength(255)
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                    ])
                    ->columns(2),
                Section::make('Valor')
                    ->components([
                        TextInput::make('valor')
                            ->label('Valor')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Telefone/WhatsApp/Ramal/Fax: 8 a 13 dígitos ou máscara com X; e-mail precisa de arroba e domínio.')
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                            ->rule(static function (Get $get): Closure {
                                return static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                    $tipo = $get('tipo');
                                    $valor = trim((string) $value);

                                    if ($valor === '') {
                                        return;
                                    }

                                    if ($tipo === 'E-mail') {
                                        if (preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/u', $valor) !== 1) {
                                            $fail('Informe um e-mail válido, com arroba e domínio.');
                                        }

                                        return;
                                    }

                                    if (in_array($tipo, Contato::TIPOS_NUMERICOS, true)) {
                                        $digitos = preg_replace('/\D/', '', $valor) ?? '';
                                        $numero = preg_match('/^[0-9]{8,13}$/', $digitos) === 1;
                                        $mascarado = preg_match('/^[0-9x()\s.\-+]+$/i', $valor) === 1
                                            && preg_match('/[x]{2,}/i', $valor) === 1;

                                        if (! $numero && ! $mascarado) {
                                            $fail('Informe de 8 a 13 dígitos ou um número mascarado com X, como no catálogo.');
                                        }
                                    }
                                };
                            }),
                    ]),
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
                Section::make('Procedência')
                    ->description('Alterar o valor ou o tipo regrava a procedência como "edição manual" com a data de hoje.')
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
