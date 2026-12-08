<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // A tela espera a lista de tarefas pura, sem o envelope "data".
        JsonResource::withoutWrapping();
        $this->limitRequests();
    }

    /** Limites de pedidos por minuto. Quem passa deles recebe o erro 429. */
    private function limitRequests(): void
    {
        $message = fn (Request $request, array $headers) => response()->json(
            ['message' => 'Muitos pedidos seguidos. Aguarde um minuto.'], 429, $headers,
        );

        // Com login, a conta é por pessoa: uma turma no mesmo Wi-Fi não se atrapalha.
        RateLimiter::for('conta', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()->id)->response($message));

        // Antes do login só há o endereço de internet, que a turma divide: por isso a folga.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(120)
            ->by($request->ip())->response($message));
    }
}
