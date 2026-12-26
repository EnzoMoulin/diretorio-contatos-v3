<?php

namespace App\Providers;

use App\Escopo\ResolvedorDeEscopo;
use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use App\Models\Pedido;
use App\Models\TelefoneUtil;
use App\Models\Usuario;
use App\Policies\DiretorioPolicy;
use App\Policies\UsuarioPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Uma resolução de escopo por requisição; o `scoped` é limpo entre
        // requests mesmo sob worker persistente (Octane).
        $this->app->scoped(ResolvedorDeEscopo::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Em produção o app só é servido em https (Render). Forçar o esquema
        // mantém os links absolutos em https mesmo que o proxy mude o cabeçalho
        // ou numa execução sem request (comandos de console, fila). Em teste e
        // local (http://localhost) nada muda.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Mass assignment silencioso é escalada: `papel` e `ativo` não são
        // fillable, e qualquer chave descartada por engano vira exceção.
        Model::preventSilentlyDiscardingAttributes();

        foreach ([Comarca::class, Local::class, No::class, Contato::class, TelefoneUtil::class, Pedido::class] as $modelo) {
            Gate::policy($modelo, DiretorioPolicy::class);
        }

        // Usuários têm regra própria: ler qualquer ativo; criar, editar papel,
        // situação e senha, só o ADMIN ativo (a estrutura segue na DiretorioPolicy).
        Gate::policy(Usuario::class, UsuarioPolicy::class);
    }
}
