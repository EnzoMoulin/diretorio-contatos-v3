<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Support\Components\Attributes\Unexposed;

/**
 * Formulário longo do painel: o "Salvar" do rodapé fica fixo na janela e a
 * mesma ação mora também no topo da página — quem está na primeira dobra não
 * precisa rolar até o fim para gravar. O rodapé já existe em toda página de
 * edição do Filament; este trait só o prende à janela e o repete no topo.
 */
trait SalvaNoTopo
{
    #[Unexposed]
    public function areFormActionsSticky(): bool
    {
        return true;
    }

    /** A ação do topo: o mesmo `save()` do rodapé, com validação, histórico e aviso. */
    protected function acaoSalvarNoTopo(): Action
    {
        return Action::make('salvar')
            ->label('Salvar')
            ->color('primary')
            ->action(fn () => $this->save());
    }
}
