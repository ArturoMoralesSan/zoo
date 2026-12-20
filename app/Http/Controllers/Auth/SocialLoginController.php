<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SocialProvider;
use App\Exceptions\SocialAuthException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\SocialAppCodes;
use App\Services\Auth\SocialLoginService;
use App\Services\Auth\SocialOAuthClient;
use App\Services\Auth\SocialTokenVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Inicio de sesión con Google o Apple por el navegador.
 *
 * Panel: solo entra el personal que ya tiene cuenta (vinculada o con el mismo correo
 * verificado); nunca crea cuentas. App (`/auth/{provider}/app`): mismo flujo con el
 * cliente web, pero al volver no abre sesión web; regresa a la app con un código de
 * un solo uso (SocialAppCodes) que la app canjea en POST /api/auth/exchange.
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

    /**
     * Lo abre la app en el navegador del teléfono, con el `code_challenge` de PKCE.
     */
    public function app(Request $request, string $provider, SocialOAuthClient $client): RedirectResponse
    {
        $provider = $this->enabledProvider($provider);
        $challenge = (string) $request->query('code_challenge');

        abort_unless(preg_match(SocialAppCodes::CHALLENGE_PATTERN, $challenge) === 1, 400);

        $state = Str::random(40);
        $nonce = Str::random(40);

        Cache::put($this->stateKey($state), [
            'provider' => $provider->value,
            'nonce' => $nonce,
            'app_challenge' => $challenge,
        ], now()->addMinutes(self::STATE_TTL_MINUTES));

        return redirect()->away($client->authorizeUrl($provider, $this->callbackUrl($provider), $state, $nonce));
    }

    public function callback(
        Request $request,
        string $provider,
        SocialOAuthClient $client,
        SocialTokenVerifier $verifier,
        SocialLoginService $service,
        SocialAppCodes $codes,
    ): RedirectResponse {
        $provider = $this->enabledProvider($provider);

        $state = Cache::pull($this->stateKey((string) $request->input('state')));

        if (! is_array($state) || $state['provider'] !== $provider->value) {
            return $this->fail('La solicitud de inicio de sesión venció. Inténtalo de nuevo.');
        }

        $appChallenge = $state['app_challenge'] ?? null;

        if ($request->filled('error') || ! $request->filled('code')) {
            return $appChallenge
                ? $this->returnToApp(['error' => 'cancelled'])
                : $this->fail('Se canceló el inicio de sesión con '.$provider->label().'.');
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

            if ($appChallenge) {
                $user = $service->findUser($identity);

                // Sin cuenta ni correo verificado no se podrá crear: se avisa ya.
                if (! $user && ! $identity->verifiedEmail()) {
                    throw SocialAuthException::emailRequired();
                }

                return $this->returnToApp(['code' => $codes->issue($appChallenge, $identity, $user?->getKey())]);
            }

            $user = $service->findUser($identity) ?? throw SocialAuthException::accountNotFound();

            if (! $user->canUsePanel()) {
                throw SocialAuthException::noPanelAccess();
            }
        } catch (SocialAuthException $e) {
            return $appChallenge ? $this->returnToApp(['error' => $e->reason()]) : $this->fail($e->getMessage());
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

    /**
     * Redirección al esquema de la app: el navegador la entrega a la app, que cierra la pestaña.
     *
     * @param  array<string, string>  $query
     */
    private function returnToApp(array $query): RedirectResponse
    {
        return redirect()->away(config('app.mobile_social_login_url').'?'.http_build_query($query));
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
