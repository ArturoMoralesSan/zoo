<?php

namespace App\Http\Controllers\Api;

use App\Enums\SocialProvider;
use App\Exceptions\SocialAuthException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SocialLoginRequest;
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
        $created = false;

        if (! $user) {
            if (! $identity->verifiedEmail()) {
                throw SocialAuthException::emailRequired();
            }

            if (! $request->boolean('age_confirmed')) {
                throw SocialAuthException::ageConfirmationRequired();
            }

            $user = $service->registerVisitor($identity, $request->only([
                'name',
                'marketing_consent',
                'statistics_consent',
                'address',
                'postal_code',
            ]));
            $created = true;
        }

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
