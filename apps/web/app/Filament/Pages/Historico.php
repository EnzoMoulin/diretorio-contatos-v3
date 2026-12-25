<?php

namespace App\Filament\Pages;

use App\Models\Historico as RegistroHistorico;
use App\Models\Usuario;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Histórico: a trilha do dado — toda edição do painel (`atualizar`) e cada
 * "✓ Conferi" (`conferir`) com autor e retrato antes/depois. Guarda 180 dias,
 * como o schema; o que sobrevive ao expurgo é a contagem em `historico_mensal`.
 * Espelha o `/api/historico` do v2: qualquer usuário do painel lê.
 */
class Historico extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.historico';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|\UnitEnum|null $navigationGroup = 'Controle';

    protected static ?string $navigationLabel = 'Histórico';

    protected static ?string $title = 'Histórico';

    protected static ?string $slug = 'historico';

    protected static ?int $navigationSort = 2;

    public const ENTIDADES = [
        'contato' => 'Contato',
        'no' => 'Nó',
        'local' => 'Local',
        'comarca' => 'Comarca',
        'util' => 'Útil',
    ];

    public const ACOES = [
        'criar' => 'Criar',
        'atualizar' => 'Atualizar',
        'conferir' => 'Conferir',
        'remover' => 'Remover',
        'arquivar' => 'Arquivar',
        'restaurar' => 'Restaurar',
        'importar' => 'Importar',
        'expurgar' => 'Expurgar',
    ];

    public static function canAccess(): bool
    {
        return auth()->user() instanceof Usuario;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return sprintf(
            '%s mudanças registradas · expurgo de 180 dias',
            number_format(RegistroHistorico::query()->count(), 0, ',', '.'),
        );
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => RegistroHistorico::query())
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('criado_em')
                    ->label('Quando')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('entidade')
                    ->label('Entidade')
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => self::ENTIDADES[$state] ?? $state),
                TextColumn::make('entidade_chave')
                    ->label('Chave')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('acao')
                    ->label('Ação')
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => self::ACOES[$state] ?? $state)
                    ->color(static fn (string $state): string => match ($state) {
                        'criar' => 'success',
                        'conferir' => 'primary',
                        'remover' => 'danger',
                        'arquivar', 'expurgar' => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('mudanca')
                    ->label('Mudança')
                    ->getStateUsing(fn (RegistroHistorico $record): string => $this->descreverMudanca($record))
                    ->wrap(),
                TextColumn::make('autor')
                    ->label('Autor')
                    ->formatStateUsing(static fn (string $state): string => self::nomeDoAutor($state))
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('entidade')
                    ->label('Entidade')
                    ->options(self::ENTIDADES),
                SelectFilter::make('acao')
                    ->label('Ação')
                    ->options(self::ACOES),
            ])
            ->emptyStateHeading('Nenhuma mudança registrada')
            ->emptyStateDescription('Edições do painel e conferências aparecem aqui.');
    }

    private function descreverMudanca(RegistroHistorico $registro): string
    {
        $antes = $registro->antes ?? [];
        $depois = $registro->depois ?? [];
        $campos = array_unique([...array_keys($antes), ...array_keys($depois)]);

        $partes = [];

        foreach ($campos as $campo) {
            $de = $this->valor($antes[$campo] ?? null);
            $para = $this->valor($depois[$campo] ?? null);

            $partes[] = $de === $para ? "{$campo}: {$para}" : "{$campo}: {$de} → {$para}";
        }

        return implode(' · ', $partes);
    }

    private function valor(mixed $valor): string
    {
        return match (true) {
            $valor === null => '(vazio)',
            is_bool($valor) => $valor ? 'sim' : 'não',
            is_array($valor) => (string) json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $valor,
        };
    }

    private static function nomeDoAutor(string $autor): string
    {
        if ($autor === '') {
            return '—';
        }

        if (! preg_match('/^usr_(\d+):([a-z]+)$/', $autor, $partes)) {
            return $autor;
        }

        static $nomes = [];

        $id = (int) $partes[1];
        $nomes[$id] ??= Usuario::query()->whereKey($id)->value('nome');

        return $nomes[$id] === null
            ? $autor
            : sprintf('%s (%s)', $nomes[$id], $partes[2]);
    }
}
