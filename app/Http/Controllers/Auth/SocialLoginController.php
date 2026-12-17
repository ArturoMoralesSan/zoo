<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SocialProvider;
use App\Exceptions\SocialAuthException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\SocialLoginService;
use App\Services\Auth\SocialOAuthClient;
use App\Services\Auth\SocialTokenVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Inicio de sesión del panel con Google o Apple. Solo entra el personal que ya
 * tiene cuenta (vinculada o con el mismo correo verificado); nunca crea cuentas.
 */
class SocialLoginController extends Controller
{
    /** Minutos que vale el state entre la redirección y el callback. */
    private const STATE_TTL_MINUTES = 10;

    public function redirect(Request $request, string $provider, SocialOAuthClient $client): RedirectResponse
    {
        $provider = $this->enabledProvider($provider);

        $state = Str::random(40);
        $nonce = Str::random(40);

        // En caché y no en sesión: Apple vuelve con un POST entre sitios, y la cookie
        // de sesión (SameSite=Lax) no viaja en él.
        Cache::put($this->stateKey($state), [
            'provider' => $provider->value,
            'nonce' => $nonce,
            'remember' => $request->boolean('remember'),
        ], now()->addMinutes(self::STATE_TTL_MINUTES));

        return redirect()->away($client->authorizeUrl($provider, $this->callbackUrl($provider), $state, $nonce));
    }

    public function callback(
        Request $request,
        string $provider,
        SocialOAuthClient $client,
        SocialTokenVerifier $verifier,
        SocialLoginService $service,
    ): RedirectResponse {
        $provider = $this->enabledProvider($provider);

        $state = Cache::pull($this->stateKey((string) $request->input('state')));

        if (! is_array($state) || $state['provider'] !== $provider->value) {
            return $this->fail('La solicitud de inicio de sesión venció. Inténtalo de nuevo.');
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->fail('Se canceló el inicio de sesión con '.$provider->label().'.');
        }

        try {
            $callbackUrl = $this->callbackUrl($provider);
            $idToken = $client->exchangeCode($provider, (string) $request->input('code'), $callbackUrl);
            $identity = $verifier->verify(
                $provider,
                $idToken,
                [(string) config("services.{$provider->value}.client_id")],
                $state['nonce'],
            );

            $user = $service->findUser($identity) ?? throw SocialAuthException::accountNotFound();

            if (! $user->canUsePanel()) {
                throw SocialAuthException::noPanelAccess();
            }
        } catch (SocialAuthException $e) {
            return $this->fail($e->getMessage());
        }

        return $this->login($request, $user, (bool) $state['remember']);
    }

    /**
     * Respeta la verificación en dos pasos: deja al usuario en el reto de Fortify
     * igual que el login con contraseña.
     */
    private function login(Request $request, User $user, bool $remember): RedirectResponse
    {
        if ($user->two_factor_secret && $user->two_factor_confirmed_at) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => $remember,
            ]);

            return redirect()->route('two-factor.login');
        }

        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('social_error', $message);
    }

    private function enabledProvider(string $provider): SocialProvider
    {
        $provider = SocialProvider::from($provider);

        abort_unless($provider->enabledForPanel(), 404);

        return $provider;
    }

    private function callbackUrl(SocialProvider $provider): string
    {
        return route('auth.social.callback', ['provider' => $provider->value]);
    }

    private function stateKey(string $state): string
    {
        return 'social-auth:state:'.hash('sha256', $state);
    }
}
