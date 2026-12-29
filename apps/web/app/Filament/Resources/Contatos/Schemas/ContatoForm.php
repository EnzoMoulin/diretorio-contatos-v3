<?php

namespace App\Filament\Resources\Contatos\Schemas;

use App\Escopo\EscopoResolvido;
use App\Escopo\ResolvedorDeEscopo;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use App\Models\Usuario;
use Closure;
use DateTimeInterface;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ContatoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Onde fica')
                    ->description('O contato pertence a um local e, opcionalmente, a uma unidade desse local.')
                    ->visibleOn('create')
                    ->components([
                        Select::make('local_id')
                            ->label('Local')
                            ->options(static fn (): array => self::opcoesDeLocal(self::escopo()))
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(static fn (Set $set) => $set('no_id', null)),
                        Select::make('no_id')
                            ->label('Unidade')
                            ->options(static fn (Get $get): array => self::opcoesDeNo(self::escopo(), $get('local_id')))
                            ->searchable()
                            ->required(static fn (Get $get): bool => self::noObrigatorio(self::escopo(), $get('local_id')))
                            ->helperText('Em branco = contato do local (Geral, Recepção…). Só aparecem unidades do local escolhido.'),
                    ])
                    ->columns(2),
                Section::make('Identificação')
                    ->components([
                        TextEntry::make('chave')
                            ->label('Chave')
                            ->copyable()
                            ->visibleOn('edit'),
                        TextEntry::make('local.nome')
                            ->label('Local')
                            ->default('—')
                            ->visibleOn('edit'),
                        TextEntry::make('no.nome')
                            ->label('Unidade')
                            ->default('— (contato do local)')
                            ->visibleOn('edit'),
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
                            ->helperText('Telefone/WhatsApp/Ramal: 8 a 13 dígitos ou máscara com X; e-mail precisa de arroba e domínio.')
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

    /** Escopo do usuário logado, resolvido uma vez por request. */
    private static function escopo(): EscopoResolvido
    {
        $usuario = auth()->user();

        return app(ResolvedorDeEscopo::class)->para($usuario instanceof Usuario ? $usuario : null);
    }

    /**
     * Locais em que dá para cadastrar: todos os ativos no escopo total; para
     * gestor/editor, os locais que o escopo cobre mais os locais dos nós
     * cobertos (o editor só de nó pendura o contato no nó, dentro do local).
     *
     * @return array<int, string>
     */
    private static function opcoesDeLocal(EscopoResolvido $escopo): array
    {
        $query = Local::query()->whereNull('arquivado_em');

        if (! $escopo->tudo) {
            $ids = $escopo->locais;

            if ($escopo->nos !== []) {
                $doNo = No::query()
                    ->whereIn('id', $escopo->nos)
                    ->pluck('local_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all();

                $ids = array_values(array_unique([...$ids, ...$doNo]));
            }

            $query->whereIn('id', $ids);
        }

        return $query
            ->with('comarca:id,nome')
            ->orderByRaw('ordem_num NULLS LAST')
            ->orderBy('ordem_idx')
            ->orderBy('chave')
            ->get()
            ->mapWithKeys(static fn (Local $local): array => [
                $local->id => $local->comarca->nome.' — '.$local->nome,
            ])
            ->all();
    }

    /**
     * Nós do local escolhido que o escopo cobre (todos, no escopo total).
     *
     * @return array<int, string>
     */
    private static function opcoesDeNo(EscopoResolvido $escopo, mixed $localId): array
    {
        if (blank($localId)) {
            return [];
        }

        $query = No::query()
            ->where('local_id', (int) $localId)
            ->whereNull('arquivado_em');

        if (! $escopo->tudo) {
            $query->whereIn('id', $escopo->nos);
        }

        return $query
            ->orderByRaw('ordem_num NULLS LAST')
            ->orderBy('ordem_idx')
            ->orderBy('chave')
            ->get(['id', 'nome', 'ordem_num', 'ordem_idx', 'chave'])
            ->mapWithKeys(static fn (No $no): array => [$no->id => $no->nome])
            ->all();
    }

    /**
     * O nó só é obrigatório para quem não cobre o local escolhido: o editor
     * com escopo só de nó não pode criar o contato do local.
     */
    private static function noObrigatorio(EscopoResolvido $escopo, mixed $localId): bool
    {
        return ! $escopo->tudo && filled($localId) && ! $escopo->cobreLocal((int) $localId);
    }
}
