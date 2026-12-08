<?php

namespace App\Http\Middleware;

use App\Models\SharedTask;
use App\Models\User;
use App\Services\GoogleIdentity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Protege a API: exige uma conta do IFTO conectada e carrega o usuário do banco. */
class AuthenticateGoogle
{
    public function __construct(private GoogleIdentity $google) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Pedidos que alteram dados só são aceitos quando partem do próprio site.
        if (! $request->isMethodSafe()
            && $request->headers->get('Origin') !== rtrim((string) config('app.url'), '/')) {
            return response()->json(['message' => 'Origem não permitida.'], 403, ['Cache-Control' => 'no-store']);
        }

        $claims = $this->google->verify($request->cookies->get('__Host-ifto-session'));

        if (! $this->google->isInstitutional($claims)) {
            return response()->json(['message' => 'Entre novamente.'], 401, ['Cache-Control' => 'no-store']);
        }

        $user = User::firstOrCreate(
            ['google_id' => $claims['sub']],
            ['name' => $claims['name'] ?? $claims['email'], 'email' => $claims['email']],
        );
        $user->fill(['name' => $claims['name'] ?? $claims['email'], 'email' => $claims['email']]);

        if ($user->isDirty()) {
            $user->save();
        }

        // Conta nova recebe as tarefas enviadas para todos que ainda estão no prazo.
        if ($user->wasRecentlyCreated) {
            SharedTask::query()->whereDate('due_date', '>=', today())->get()
                ->each(fn (SharedTask $task) => $task->copyTo($user));
        }

        $request->setUserResolver(fn () => $user);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
