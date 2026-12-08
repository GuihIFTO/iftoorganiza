<?php

namespace App\Http\Middleware;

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

        if (! $this->google->isInstitutional($claims) || ! $this->google->isFresh($claims)) {
            return response()->json(['message' => 'Entre novamente.'], 401, ['Cache-Control' => 'no-store']);
        }

        // Sem cadastro, a conta foi excluída: só um novo login a cria de novo.
        $user = User::query()->where('google_id', $claims['sub'])->first();

        if (! $user) {
            return response()->json(['message' => 'Entre novamente.'], 401, ['Cache-Control' => 'no-store']);
        }

        $user->fill(['name' => $claims['name'] ?? $claims['email'], 'email' => $claims['email']]);

        if ($user->isDirty()) {
            $user->save();
        }

        $request->setUserResolver(fn () => $user);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
