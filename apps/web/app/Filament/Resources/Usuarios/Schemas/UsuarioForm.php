<?php

namespace App\Filament\Resources\Usuarios\Schemas;

use App\Models\Usuario;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UsuarioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificação')
                    ->description('Nome exibido no painel e e-mail de login (guardado em minúsculas).')
                    ->components([
                        TextInput::make('nome')
                            ->label('Nome')
                            ->required()
                            ->maxLength(120)
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                        TextInput::make('email')
                            ->label('E-mail de login')
                            ->email()
                            ->required()
                            ->maxLength(180)
                            // Sem `unique()`: a comparação é em minúsculas, como a
                            // normalização do campo — o índice único do banco é no e-mail cru.
                            ->rule(static fn (?Usuario $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                $email = mb_strtolower(trim((string) $value));

                                if ($email === '') {
                                    return;
                                }

                                $repetido = Usuario::query()
                                    ->whereRaw('lower(email) = ?', [$email])
                                    ->when($record !== null, static fn ($query) => $query->whereKeyNot($record->getKey()))
                                    ->exists();

                                if ($repetido) {
                                    $fail('Já existe um usuário com este e-mail.');
                                }
                            })
                            ->dehydrateStateUsing(static fn (?string $state): string => mb_strtolower(trim((string) $state))),
                    ])
                    ->columns(2),
                Section::make('Papel e situação')
                    ->components([
                        Select::make('papel')
                            ->label('Papel')
                            ->options(Usuario::PAPEIS_ROTULOS)
                            ->required()
                            ->live()
                            ->disabled(static fn (?Usuario $record): bool => $record !== null && $record->is(auth()->user()))
                            // A própria conta não troca o próprio papel: evita o admin se rebaixar e ficar sem volta.
                            ->helperText(static fn (Get $get): string => Usuario::PAPEIS_DESCRICAO[(string) $get('papel')]
                                ?? 'O papel decide o que o usuário pode fazer no painel.'),
                        Toggle::make('ativo')
                            ->label('Ativo')
                            ->default(true)
                            ->disabled(static fn (?Usuario $record): bool => $record !== null && $record->is(auth()->user()))
                            ->helperText('Usuário inativo não entra no painel. Na própria conta, papel e situação ficam travados.'),
                    ])
                    ->columns(2),
                Section::make('Senha inicial')
                    ->description('A senha não aparece de novo depois de salvar; entregue-a ao usuário por um canal seguro.')
                    ->visibleOn('create')
                    ->components([
                        TextInput::make('senha')
                            ->label('Senha')
                            ->password()
                            ->required()
                            ->minLength(8)
                            ->maxLength(72)
                            ->helperText('Mínimo de 8 caracteres.'),
                    ]),
                Section::make('Nova senha')
                    ->description('Preencha só para definir ou redefinir a senha — serve para a conta que nasceu pela aprovação de um pedido, com senha aleatória. Em branco, a senha atual continua.')
                    ->visibleOn('edit')
                    ->components([
                        TextInput::make('nova_senha')
                            ->label('Nova senha')
                            ->password()
                            ->minLength(8)
                            ->maxLength(72)
                            ->helperText('Mínimo de 8 caracteres. O valor não fica visível depois de salvar.'),
                    ]),
            ]);
    }
}
