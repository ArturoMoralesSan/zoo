<?php

namespace App\Http\Controllers\Api;

use App\Enums\SocialProvider;
use App\Exceptions\SocialAuthException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SocialExchangeRequest;
use App\Http\Requests\Api\SocialLoginRequest;
use App\Models\User;
use App\Services\Auth\SocialAppCodes;
use App\Services\Auth\SocialIdentity;
use App\Services\Auth\SocialLoginService;
use App\Services\Auth\SocialTokenVerifier;
use Illuminate\Http\JsonResponse;

/**
 * @tags Autenticación
 */
class SocialAuthController extends Controller
{
    /**
     * Iniciar sesión con Google o Apple
     *
     * La app obtiene el `id_token` con el SDK nativo y lo manda aquí; el servidor verifica
     * firma, emisor, audiencia y vigencia. Responde igual que `/login` (`token`, `user`) y
     * agrega `created` (true si se acaba de crear la cuenta, con 201).
     *
     * Si ya existe una cuenta vinculada se entra con ella. Si no, se vincula la cuenta con el
     * mismo correo verificado (por ejemplo, alguien que se registró con contraseña). Si no hay
     * ninguna se crea un visitante, para lo que hace falta `age_confirmed`: sin él responde
     * 422 con `data.reason = age_confirmation_required` y la app debe mostrar la pantalla de
     * edad y consentimientos y reenviar el mismo `id_token`. Las cuentas creadas así no tienen
     * contraseña (`has_password` en el perfil). Al crearla también se guardan `address` y
     * `postal_code` si vienen (opcionales, para enviar el diploma a domicilio).
     *
     * Otros errores, en `data.reason`: `provider_disabled` 404, `invalid_token` 401,
     * `email_required` 422 (el proveedor no compartió un correo verificado), `already_linked`
     * 409, `provider_unavailable` 503.
     */
    public function login(SocialLoginRequest $request, string $provider, SocialTokenVerifier $verifier, SocialLoginService $service): JsonResponse
    {
        $provider = SocialProvider::from($provider);

        if (! $provider->enabledForApp()) {
            throw SocialAuthException::disabled();
        }

        $identity = $verifier->verify(
            $provider,
            $request->string('id_token')->toString(),
            $provider->appAudiences(),
            $request->filled('nonce') ? $request->string('nonce')->toString() : null,
        );

        $user = $service->findUser($identity);
        $created = $user === null;
        $user ??= $this->registerVisitor($request, $service, $identity);

        return $this->respond($user, $created);
    }

    /**
     * Proveedores disponibles por el navegador
     *
     * Pública. Indica qué botones mostrar en la app: `true` si el servidor tiene las
     * credenciales para iniciar sesión con ese proveedor desde el navegador
     * (`GET /auth/{provider}/app`).
     *
     * @unauthenticated
     */
    public function providers(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => collect(SocialProvider::cases())
                ->mapWithKeys(fn (SocialProvider $provider) => [$provider->value => $provider->enabledForPanel()]),
        ]);
    }

    /**
     * Canjear el código del login por el navegador
     *
     * Flujo sin SDK nativo: la app genera un `code_verifier` aleatorio y abre en el navegador
     * `GET /auth/{provider}/app?code_challenge=<SHA-256 en base64url del verifier>`. Tras
     * elegir la cuenta, el servidor vuelve a `zooapp://social-auth?code=…` (o `?error=<reason>`)
     * y la app manda aquí el `code` con su `code_verifier`. El código vale 10 minutos y sirve
     * una vez; un verifier equivocado lo anula.
     *
     * Responde igual que `POST /auth/{provider}`: entra, vincula por correo verificado o crea
     * un visitante. Para crearlo hace falta `age_confirmed`; sin él responde 422 con
     * `data.reason = age_confirmation_required` y **el código sigue valiendo**: la app muestra
     * la pantalla de edad y consentimientos y lo reenvía. Código vencido, ya usado o con otro
     * verifier: 401 `code_expired`.
     *
     * @unauthenticated
     */
    public function exchange(SocialExchangeRequest $request, SocialAppCodes $codes, SocialLoginService $service): JsonResponse
    {
        [$user, $created] = $codes->redeem(
            $request->string('code')->toString(),
            $request->string('code_verifier')->toString(),
            function (SocialIdentity $identity, ?int $userId) use ($request, $service): array {
                // La cuenta pudo crearse o borrarse mientras la app pedía la edad.
                $user = ($userId ? User::find($userId) : null) ?? $service->findUser($identity);

                return $user
                    ? [$user, false]
                    : [$this->registerVisitor($request, $service, $identity), true];
            },
        );

        return $this->respond($user, $created);
    }

    private function registerVisitor(SocialLoginRequest|SocialExchangeRequest $request, SocialLoginService $service, SocialIdentity $identity): User
    {
        if (! $identity->verifiedEmail()) {
            throw SocialAuthException::emailRequired();
        }

        if (! $request->boolean('age_confirmed')) {
            throw SocialAuthException::ageConfirmationRequired();
        }

        return $service->registerVisitor($identity, $request->only([
            'name',
            'marketing_consent',
            'statistics_consent',
            'address',
            'postal_code',
        ]));
    }

    private function respond(User $user, bool $created): JsonResponse
    {
        $token = $user->createToken('zooapp')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => $created ? 'Usuario registrado correctamente.' : 'Inicio de sesión exitoso.',
            'token' => $token,
            'user' => [...$user->load('level')->toArray(), 'has_password' => $user->hasPassword()],
            'created' => $created,
        ], $created ? 201 : 200);
    }
}
