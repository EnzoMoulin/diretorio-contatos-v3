<?php

namespace App\Filament\Widgets;

use App\Escopo\ResolvedorDeEscopo;
use App\Filament\Resources\Comarcas\ComarcaResource;
use App\Filament\Resources\Contatos\ContatoResource;
use App\Filament\Resources\Locais\LocalResource;
use App\Filament\Resources\Nos\NoResource;
use App\Filament\Resources\Uteis\UtilResource;
use App\Filament\Resources\Usuarios\UsuarioResource;
use App\Models\Usuario;
use Filament\Resources\Resource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * O primeiro bloco do Painel de Controle: um cartão por lista do menu, com
 * quantos itens ela tem no escopo de quem olhou.
 *
 * A contagem sai da mesma consulta do Resource (`getEloquentQuery`), então o
 * número do cartão é exatamente o que a lista mostra ao abrir — o gestor
 * conta só as comarcas dele, o ADMIN/DEMO conta a base inteira. Rótulo, ícone
 * e link vêm do próprio Resource (o mesmo item do menu), e os Telefones úteis
 * só ganham cartão para quem os lê (ADMIN/DEMO): cartão que abre lista vazia
 * seria mentira.
 */
class ResumoDaBase extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static ?bool $isLazyLoaded = false;

    protected ?string $heading = 'Resumo da base';

    protected int|array|null $columns = [
        'default' => 1,
        'sm' => 2,
        'lg' => 3,
    ];

    protected function getStats(): array
    {
        $usuario = auth()->user();

        if (! $usuario instanceof Usuario) {
            return [];
        }

        $stats = [
            $this->cartao(ComarcaResource::class),
            $this->cartao(LocalResource::class),
            $this->cartao(NoResource::class),
            $this->cartao(ContatoResource::class),
        ];

        if (app(ResolvedorDeEscopo::class)->para($usuario)->tudo) {
            $stats[] = $this->cartao(UtilResource::class);
        }

        $stats[] = $this->cartao(UsuarioResource::class);

        return $stats;
    }

    /**
     * @param  class-string<Resource>  $resource
     */
    private function cartao(string $resource): Stat
    {
        return Stat::make(
            $resource::getTitleCasePluralModelLabel(),
            number_format($resource::getEloquentQuery()->count(), 0, ',', '.'),
        )
            ->icon($resource::getNavigationIcon())
            ->url($resource::getUrl());
    }
}
