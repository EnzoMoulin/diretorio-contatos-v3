<?php

namespace App\Filament\Pages;

use App\Actions\AprovarPedido;
use App\Actions\RecusarPedido;
use App\Models\Pedido;
use App\Models\Usuario;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pedidos de acesso: a caixa de entrada do ADMIN. A lista abre nos pendentes
 * e o resto fica a um clique no filtro de situação; qualquer usuário do
 * painel vê a tela (o demo lê), mas só o ADMIN ativo decide — a Policy
 * `decidir` desabilita os botões e as Actions autorizam de novo.
 *
 * @property Table $table
 */
class Pedidos extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.pedidos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|\UnitEnum|null $navigationGroup = 'Controle';

    protected static ?string $navigationLabel = 'Pedidos de acesso';

    protected static ?string $title = 'Pedidos de acesso';

    protected static ?string $slug = 'pedidos';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user() instanceof Usuario;
    }

    /** O progresso da base como legenda da toolbar da tabela (29/12/2026). */
    public function legendaDaTabela(): string
    {
        return self::subtitulo();
    }

    /**
     * A fila de Pedidos na base inteira: a fonte única da legenda da tela e
     * do cartão "Pedidos de acesso" da Visão geral.
     *
     * @return array{pendentes: int, total: int}
     */
    public static function numeros(): array
    {
        $linha = Pedido::query()
            ->selectRaw("count(*) filter (where status = 'pendente') as pendentes, count(*) as total")
            ->toBase()
            ->first();

        return [
            'pendentes' => (int) $linha->pendentes,
            'total' => (int) $linha->total,
        ];
    }

    /** A legenda por extenso — o mesmo texto no cartão do painel. */
    public static function subtitulo(): string
    {
        $numeros = self::numeros();

        return sprintf(
            '%s aguardando decisão · %s no total',
            number_format($numeros['pendentes'], 0, ',', '.'),
            number_format($numeros['total'], 0, ',', '.'),
        );
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Pedido::query()->with(['usuario', 'decididoPor']))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw("case when status = 'pendente' then 0 else 1 end")
                ->orderByDesc('criado_em')
                ->orderByDesc('id'))
            ->columns([
                TextColumn::make('status')
                    ->label('Situação')
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => Pedido::STATUS[$state] ?? $state)
                    ->color(static fn (string $state): string => match ($state) {
                        'pendente' => 'warning',
                        'aprovado' => 'success',
                        'recusado' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('nome')
                    ->label('Solicitante')
                    ->description(fn (Pedido $record): string => $record->email)
                    ->searchable(['nome', 'email']),
                TextColumn::make('nivel')
                    ->label('Nível')
                    ->formatStateUsing(static fn (string $state): string => Pedido::NIVEIS[$state] ?? $state),
                TextColumn::make('alvo_chave')
                    ->label('Alvo')
                    ->searchable()
                    ->placeholder('acesso amplo'),
                // O motivo é a justificativa inteira do pedido: a célula
                // quebra em linhas e mostra o texto completo — antes o
                // `limit(50)` cortava justamente o que o ADMIN precisa ler.
                // A largura de 20rem tira a coluna do min-content (que a
                // espremia em ~110 px e fazia a linha inteira ter meia tela
                // de altura); as duas datas saem da vista padrão para abrir
                // esse espaço e voltam pelo gerenciador de colunas (28/12/2026).
                TextColumn::make('motivo')
                    ->label('Motivo')
                    ->wrap()
                    ->width('20rem')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('criado_em')
                    ->label('Recebido em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('decidido_em')
                    ->label('Decidido em')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('decididoPor.nome')
                    ->label('Decidido por')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('motivo_recusa')
                    ->label('Motivo da recusa')
                    ->wrap()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Situação')
                    ->options(Pedido::STATUS)
                    ->default('pendente'),
                SelectFilter::make('nivel')
                    ->label('Nível')
                    ->options(Pedido::NIVEIS),
            ])
            ->recordActions([
                Action::make('aprovar')
                    ->label('Aprovar')
                    ->icon(Heroicon::OutlinedCheck)
                    ->button()
                    ->color('success')
                    ->disabled(fn (Pedido $record): bool => ! $this->podeDecidir($record))
                    ->tooltip(fn (Pedido $record): string => $this->porQueNaoDecide($record, 'Vincula o usuário e concede o acesso pedido'))
                    ->requiresConfirmation()
                    ->modalHeading(fn (Pedido $record): string => "Aprovar o pedido de {$record->nome}")
                    ->modalDescription(fn (Pedido $record): string => $this->resumoDaAprovacao($record))
                    ->modalSubmitActionLabel('Aprovar')
                    ->action(function (Pedido $record): void {
                        $ator = auth()->user();
                        abort_unless($ator instanceof Usuario, 403);

                        try {
                            $atualizado = app(AprovarPedido::class)->executar($record, $ator);
                        } catch (DomainException $excecao) {
                            Notification::make()
                                ->title('Pedido não aprovado')
                                ->body($excecao->getMessage())
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Pedido aprovado')
                            ->body($this->resumoDoPedido($atualizado))
                            ->success()
                            ->send();
                    }),
                Action::make('recusar')
                    ->label('Recusar')
                    ->icon(Heroicon::OutlinedXMark)
                    ->button()
                    ->color('danger')
                    ->disabled(fn (Pedido $record): bool => ! $this->podeDecidir($record))
                    ->tooltip(fn (Pedido $record): string => $this->porQueNaoDecide($record, 'Marca o pedido como recusado e guarda o motivo'))
                    ->modalHeading(fn (Pedido $record): string => "Recusar o pedido de {$record->nome}")
                    ->modalDescription('O pedido fica como recusado com o motivo abaixo; nada é apagado.')
                    ->schema([
                        Textarea::make('motivo_recusa')
                            ->label('Motivo da recusa')
                            ->required()
                            ->maxLength(500)
                            ->rows(3)
                            ->helperText('Fica registrado no pedido e na auditoria.'),
                    ])
                    ->modalSubmitActionLabel('Recusar pedido')
                    ->action(function (Pedido $record, array $data): void {
                        $ator = auth()->user();
                        abort_unless($ator instanceof Usuario, 403);

                        try {
                            app(RecusarPedido::class)->executar($record, (string) ($data['motivo_recusa'] ?? ''), $ator);
                        } catch (DomainException $excecao) {
                            Notification::make()
                                ->title('Pedido não recusado')
                                ->body($excecao->getMessage())
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Pedido recusado')
                            ->body($record->nome)
                            ->success()
                            ->send();
                    }),
            ])
            ->emptyStateHeading('Nenhum pedido nesta faixa')
            ->emptyStateDescription('Troque o filtro de situação para ver os pedidos já decididos.');
    }

    private function podeDecidir(Pedido $pedido): bool
    {
        $ator = auth()->user();

        return $pedido->status === 'pendente'
            && $ator instanceof Usuario
            && $ator->can('decidir', $pedido);
    }

    /**
     * A dica de hover dos dois botões: já decidido ou sem permissão é o mesmo
     * aviso para ambos; quando pode decidir, cada botão diz o próprio efeito
     * (`$quandoPode`) — Aprovar e Recusar não fazem a mesma coisa.
     */
    private function porQueNaoDecide(Pedido $pedido, string $quandoPode): string
    {
        if ($pedido->status !== 'pendente') {
            return "Pedido já decidido ({$pedido->status})";
        }

        return $this->podeDecidir($pedido)
            ? $quandoPode
            : 'Só um administrador ativo decide pedidos';
    }

    private function resumoDoPedido(Pedido $pedido): string
    {
        $escopo = $pedido->alvo_chave === null
            ? 'acesso amplo (sem escopo)'
            : sprintf('%s %s', Pedido::NIVEIS[$pedido->nivel] ?? $pedido->nivel, $pedido->alvo_chave);

        return sprintf('%s (%s) · %s', $pedido->nome, $pedido->email, $escopo);
    }

    private function resumoDaAprovacao(Pedido $pedido): string
    {
        $efeito = $pedido->alvo_chave === null
            ? 'liga o pedido à conta do e-mail, sem conceder escopo'
            : sprintf('concede acesso de %s em %s', mb_strtolower(Pedido::NIVEIS[$pedido->nivel] ?? $pedido->nivel), $pedido->alvo_chave);

        return sprintf(
            'Vincula o pedido ao usuário do e-mail %s — se não existir, cria um EDITOR ativo com senha aleatória — e %s.',
            $pedido->email,
            $efeito,
        );
    }
}
