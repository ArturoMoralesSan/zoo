<?php

namespace App\Services\Account;

use App\Models\Donation;
use App\Models\TicketOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Elimina la cuenta de un usuario de la app (aviso de privacidad, secciones 6 y 7).
 *
 * Se borran la cuenta, el perfil y los datos del juego. Las compras de boletos
 * y las donaciones son registros fiscales que se conservan cinco años: quedan
 * sin usuario, así los totales y las facturas siguen cuadrando sin datos
 * personales (no guardan nombre ni correo, solo user_id).
 *
 * Cada tabla con llave a users se trata aquí de forma explícita, sin depender
 * de las cascadas de la base de datos.
 */
class AccountDeletionService
{
    public function delete(User $user): void
    {
        $avatar = $user->profile?->avatar;

        DB::transaction(function () use ($user, $avatar) {
            // Registros fiscales: se conservan, sin usuario.
            TicketOrder::query()->where('user_id', $user->id)->update(['user_id' => null]);
            Donation::query()->where('user_id', $user->id)->update(['user_id' => null]);

            // Perfil y datos del juego.
            $user->profile()->delete();
            $user->cardCaptures()->delete();
            $user->cardQuizStates()->delete();
            $user->quizAttempts()->delete();
            $user->pointMovements()->delete();
            $user->rewardRedemptions()->delete();
            // Solicitudes de envío del diploma: solo son la dirección, no hay registro fiscal.
            $user->diplomaShipments()->delete();

            // Accesos: tokens de la app, passkeys, sesiones web y enlaces de recuperación.
            $user->tokens()->delete();
            $user->passkeys()->delete();
            $user->socialAccounts()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            $user->roles()->detach();
            $user->permissions()->detach();

            $user->delete();

            // Los archivos no se revierten con la transacción: se borran solo
            // si se confirma (también cuando esta transacción va dentro de otra).
            if ($avatar) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($avatar));
            }
        });
    }
}
