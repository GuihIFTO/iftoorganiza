<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\GoogleIdentity;
use App\Services\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Login com o Google. Os redirecionamentos são relativos de propósito: assim
 * funcionam em qualquer endereço em que o app esteja publicado.
 */
class AuthController extends Controller
{
    private const SESSION = '__Host-ifto-session';

    private const NONCE = '__Host-ifto-nonce';

    private const NO_STORE = ['Cache-Control' => 'no-store'];

    public function __construct(private GoogleIdentity $google, private Turnstile $turnstile) {}

    public function showLogin(Request $request): Response
    {
        if ($this->account($request)) {
            return $this->redirectTo('/');
        }

        $nonce = (string) Str::uuid();

        return response()
            ->view('login', [
                'clientId' => config('services.google.client_id'),
                'nonce' => $nonce,
                'turnstileKey' => Turnstile::siteKey(),
            ], 200, [
                ...self::NO_STORE,
                'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
            ])
            ->withCookie($this->cookie(self::NONCE, $nonce, 600));
    }

    public function login(Request $request): Response
    {
        if (! $this->sameOrigin($request)) {
            return response('', 403, self::NO_STORE);
        }

        // A tela só mostra o widget; quem obriga a verificação é o servidor.
        if (! $this->turnstile->passes($request->json('turnstile'))) {
            return response()->json(['message' => 'Complete a verificação antes de entrar.'], 422, self::NO_STORE);
        }

        $credential = $request->json('credential');
        $claims = $this->google->verify($credential);
        $nonce = $request->cookies->get(self::NONCE);

        if (! $claims || ! $nonce || ($claims['nonce'] ?? null) !== $nonce) {
            return response('', 401, self::NO_STORE);
        }

        if (! $this->google->isInstitutional($claims)) {
            return response('', 403, self::NO_STORE);
        }

        User::register($claims);

        $duration = min((int) ($claims['exp'] - time()), GoogleIdentity::SESSION_MAX_AGE);

        return response('', 204, self::NO_STORE)
            ->withCookie($this->cookie(self::SESSION, $credential, $duration))
            ->withCookie($this->cookie(self::NONCE, '', 0));
    }

    public function logout(Request $request): Response
    {
        if (! $this->sameOrigin($request)) {
            return response('', 403, self::NO_STORE);
        }

        $response = $this->redirectTo('/entrar');
        $response->headers->setCookie($this->cookie(self::SESSION, '', 0));

        return $response;
    }

    public function session(Request $request): Response
    {
        $claims = $this->account($request);

        if (! $claims) {
            return response('', 401, self::NO_STORE);
        }

        return response()->json([
            'id' => $claims['sub'],
            'name' => $claims['name'] ?? null,
            'picture' => $claims['picture'] ?? null,
            // Só decide o que a tela mostra; a API de administração confere de novo.
            'admin' => User::isAdminEmail($claims['email']),
        ], 200, self::NO_STORE);
    }

    public function dashboard(Request $request): Response
    {
        if (! $this->account($request)) {
            return $this->redirectTo('/entrar');
        }

        return response()->view('dashboard', [], 200, ['Cache-Control' => 'private, no-store']);
    }

    /** Dados do login em uso, ou nulo se não houver login, ele for antigo ou a conta tiver sido excluída. */
    private function account(Request $request): ?array
    {
        $claims = $this->google->verify($request->cookies->get(self::SESSION));

        return $this->google->isInstitutional($claims) && $this->google->isFresh($claims)
            && User::query()->where('google_id', $claims['sub'])->exists() ? $claims : null;
    }

    private function sameOrigin(Request $request): bool
    {
        return $request->headers->get('Origin') === rtrim((string) config('app.url'), '/');
    }

    private function redirectTo(string $path): Response
    {
        return response('', 303, [...self::NO_STORE, 'Location' => $path]);
    }

    private function cookie(string $name, string $value, int $maxAge): Cookie
    {
        // Com validade zero, a data no passado faz o navegador apagar o cookie.
        $expires = $maxAge > 0 ? time() + $maxAge : 1;

        return Cookie::create($name, $value, $expires, '/', null, true, true, false, Cookie::SAMESITE_LAX);
    }
}
