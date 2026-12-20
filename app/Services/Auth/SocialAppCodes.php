<?php

namespace App\Services\Auth;

use App\Enums\SocialProvider;
use App\Exceptions\SocialAuthException;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Códigos de un solo uso del login con Google o Apple que la app hace en el navegador.
 *
 * El callback deja aquí la identidad ya verificada y vuelve a la app con el código en un
 * enlace zooapp://. Otra app podría registrar el mismo esquema y leer ese enlace, así que
 * el código solo se canjea con el secreto (code_verifier) cuyo SHA-256 mandó la app al
 * empezar (PKCE, RFC 7636, método S256): el código solo no sirve.
 */
class SocialAppCodes
{
    /** Minutos que vale un código; incluye el tiempo de la pantalla de edad y consentimientos. */
    private const TTL_MINUTES = 10;

    /** code_challenge S256: SHA-256 en base64url sin relleno. */
    public const CHALLENGE_PATTERN = '/^[A-Za-z0-9_-]{43}$/';

    public static function challengeFor(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    public function issue(string $challenge, SocialIdentity $identity, ?int $userId): string
    {
        $code = Str::random(48);

        Cache::put($this->key($code), [
            'challenge' => $challenge,
            'user_id' => $userId,
            'provider' => $identity->provider->value,
            'id' => $identity->id,
            'email' => $identity->email,
            'email_verified' => $identity->emailVerified,
            'name' => $identity->name,
        ], now()->addMinutes(self::TTL_MINUTES));

        return $code;
    }

    /**
     * Canjea el código. Se borra solo si $use termina: si pide la confirmación de edad
     * (lanza), la app puede reintentar con el mismo código. Un verifier equivocado lo borra.
     *
     * @template T
     *
     * @param  Closure(SocialIdentity, int|null): T  $use
     * @return T
     */
    public function redeem(string $code, string $verifier, Closure $use): mixed
    {
        $key = $this->key($code);
        $lock = Cache::lock($key.':lock', 10);

        // Dos canjes a la vez del mismo código: solo uno sigue.
        if (! $lock->get()) {
            throw SocialAuthException::codeExpired();
        }

        try {
            $entry = Cache::get($key);

            if (! is_array($entry)) {
                throw SocialAuthException::codeExpired();
            }

            if (! hash_equals((string) $entry['challenge'], self::challengeFor($verifier))) {
                Cache::forget($key);

                throw SocialAuthException::codeExpired();
            }

            $identity = new SocialIdentity(
                SocialProvider::from((string) $entry['provider']),
                (string) $entry['id'],
                $entry['email'],
                (bool) $entry['email_verified'],
                $entry['name'],
            );

            $result = $use($identity, $entry['user_id']);
            Cache::forget($key);

            return $result;
        } finally {
            $lock->release();
        }
    }

    private function key(string $code): string
    {
        return 'social-auth:app-code:'.hash('sha256', $code);
    }
}
