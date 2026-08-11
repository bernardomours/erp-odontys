<?php

namespace App\Providers;

use App\Http\Middleware\EnsureClinicSubscriptionIsActive;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->hardenProduction();

        // As interações do Livewire (salvar formulário, marcar como pago, faturar...) chegam
        // por /livewire/update, que não passa pelos middlewares das rotas. Sem marcar esse
        // como persistente, a checagem de contrato valeria só pro carregamento da página: uma
        // clínica bloqueada ainda conseguiria gravar dados com uma aba já aberta.
        Livewire::addPersistentMiddleware([
            EnsureClinicSubscriptionIsActive::class,
        ]);
    }

    /**
     * Travas que só valem em produção — o ambiente onde os dados são de pacientes reais.
     */
    private function hardenProduction(): void
    {
        if (! $this->app->isProduction()) {
            return;
        }

        // APP_DEBUG=true em produção transforma qualquer exceção numa página que mostra
        // stack trace, trecho de código e o conteúdo do .env — credenciais do banco
        // inclusive. É o vazamento mais fácil de causar e o mais caro aqui, porque o banco
        // tem prontuário. Falhar no boot é melhor que servir isso a um visitante.
        if (config('app.debug')) {
            throw new RuntimeException(
                'APP_DEBUG=true em produção expõe credenciais e dados do banco na tela de erro. Defina APP_DEBUG=false.'
            );
        }

        // Sem isso, um link http:// gerado em qualquer lugar do app faz o navegador mandar o
        // cookie de sessão em texto claro pela rede.
        URL::forceScheme('https');
        request()->server->set('HTTPS', 'on');
    }
}
