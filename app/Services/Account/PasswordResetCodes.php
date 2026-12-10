<?php

namespace App\Services\Account;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use App\Notifications\PasswordResetCodeNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Recuperación de contraseña con un código de 6 dígitos por correo, igual para el
 * personal y para los visitantes de la app (todo ocurre en la web del panel).
 *
 * Nunca revela si un correo existe: send() responde igual siempre y reset() da el
 * mismo error para un correo desconocido que para un código equivocado. Contra la
 * fuerza bruta: el código caduca, admite pocos intentos y se envían pocos por hora.
 */
final class PasswordResetCodes
{
    use PasswordValidationRules;

    public const MINUTES = 15;

    public const MAX_ATTEMPTS = 5;

    /** Códigos por correo y hora; los de más no se envían (sin avisar). */
    public const MAX_SENDS_PER_HOUR = 5;

    /** Segundos antes de poder pedir otro código para el mismo correo. */
    public const RESEND_SECONDS = 60;

    private const TABLE = 'password_reset_codes';

    public static function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }

    /**
     * Envía un código si el correo es de una cuenta. Sin efecto (y sin error) si no lo es,
     * si se pidió otro hace menos de un minuto o si ya se enviaron demasiados.
     */
    public function send(string $email): void
    {
        $email = self::normalizeEmail($email);
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            return;
        }

        $recent = DB::table(self::TABLE)
            ->where('email', $email)
            ->where('created_at', '>', now()->subSeconds(self::RESEND_SECONDS))
            ->exists();

        if ($recent || ! RateLimiter::attempt('password-reset-send:'.sha1($email), self::MAX_SENDS_PER_HOUR, fn () => true, 3600)) {
            return;
        }

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        DB::table(self::TABLE)->updateOrInsert(['email' => $email], [
            'code' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::MINUTES),
            'created_at' => now(),
        ]);

        $user->notify(new PasswordResetCodeNotification($code, self::MINUTES));
    }

    /**
     * Cambia la contraseña si el código es válido y cierra todas las sesiones de la
     * cuenta (tokens de la app y sesiones del panel), por si alguien más la usaba.
     *
     * @throws ValidationException
     */
    public function reset(string $email, string $code, string $password, string $confirmation): User
    {
        $email = self::normalizeEmail($email);

        // El intento fallido se guarda aunque luego se lance el error, por eso no se
        // lanza dentro de la transacción.
        [$user, $error] = DB::transaction(function () use ($email, $code): array {
            $row = DB::table(self::TABLE)->where('email', $email)->lockForUpdate()->first();

            if (! $row || now()->greaterThan($row->expires_at)) {
                return [null, 'El código no es válido o ya caducó. Pide uno nuevo.'];
            }

            if ($row->attempts >= self::MAX_ATTEMPTS) {
                DB::table(self::TABLE)->where('email', $email)->delete();

                return [null, 'Demasiados intentos con este código. Pide uno nuevo.'];
            }

            if (! Hash::check($code, $row->code)) {
                DB::table(self::TABLE)->where('email', $email)->increment('attempts');

                return [null, 'El código no es válido o ya caducó. Pide uno nuevo.'];
            }

            $user = User::query()->where('email', $email)->first();

            return $user ? [$user, null] : [null, 'El código no es válido o ya caducó. Pide uno nuevo.'];
        });

        if (! $user) {
            throw ValidationException::withMessages(['code' => $error]);
        }

        // Con el código correcto: si la contraseña no cumple, el código sigue sirviendo.
        Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => self::newPasswordRulesFor($user)],
            [],
            ['password' => 'contraseña'],
        )->validate();

        DB::transaction(function () use ($user, $email, $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            $user->tokens()->delete();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            DB::table(self::TABLE)->where('email', $email)->delete();
        });

        event(new PasswordReset($user));

        return $user;
    }
}
