<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\DeleteAccountRequest;
use App\Models\User;
use App\Services\Account\AccountDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * @tags Cuenta
 */
class AccountController extends Controller
{
    /**
     * Eliminar la cuenta
     *
     * Borra de inmediato la cuenta, el perfil (con su foto), las tarjetas obtenidas, los
     * intentos de duelo, los puntos y los canjes de recompensas, y cierra todas las sesiones.
     * Las compras de boletos y las donaciones se conservan sin datos personales, porque son
     * registros fiscales (aviso de privacidad, sección 7). No se puede deshacer.
     *
     * Pide la contraseña actual: si es incorrecta responde 422 con el error en `password`.
     * Las cuentas del panel (personal y administradores) no se pueden borrar desde la app
     * y responden 403. Responde 204 sin contenido al terminar.
     */
    public function destroy(DeleteAccountRequest $request, AccountDeletionService $service): Response|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->getRoleNames()->contains(fn (string $role) => $role !== 'visitor')) {
            return response()->json([
                'success' => false,
                'message' => 'Las cuentas del panel no se pueden eliminar desde la app. Pide la baja a un administrador.',
            ], 403);
        }

        $service->delete($user);

        return response()->noContent();
    }
}
