<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Account\PasswordResetCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @tags Cuenta
 */
class PasswordResetController extends Controller
{
    /**
     * Recuperar contraseña
     *
     * Envía al correo un código de 6 dígitos (válido 15 minutos) y devuelve en `data.reset_url`
     * la página web donde el visitante escribe el código y su nueva contraseña. La app la abre
     * en el navegador; al terminar, esa página ofrece volver a la app con `zooapp://login?passwordReset=1`
     * (configurable con `APP_MOBILE_PASSWORD_RESET_URL`).
     *
     * Responde igual exista o no la cuenta, para no revelar qué correos están registrados. Solo
     * se envía un código por minuto y 5 por hora a cada correo. Al restablecer la contraseña se
     * cierran todas las sesiones de la app: la siguiente petición con un token anterior responde 401.
     */
    public function forgot(Request $request, PasswordResetCodes $codes): JsonResponse
    {
        $validated = $request->validate(
            ['email' => ['required', 'string', 'email', 'max:255']],
            [],
            ['email' => 'correo electrónico'],
        );

        $codes->send($validated['email']);

        return response()->json([
            'success' => true,
            'message' => 'Si el correo está registrado, te enviamos un código de 6 dígitos.',
            'data' => [
                /** Página web donde se escribe el código y la nueva contraseña. */
                'reset_url' => route('password.reset', ['email' => PasswordResetCodes::normalizeEmail($validated['email'])]),
                /** Minutos que dura el código. */
                'expires_in_minutes' => PasswordResetCodes::MINUTES,
            ],
        ]);
    }
}
