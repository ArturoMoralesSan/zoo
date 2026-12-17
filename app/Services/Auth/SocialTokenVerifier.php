<?php

namespace App\Services\Auth;

use App\Enums\SocialProvider;
use App\Exceptions\SocialAuthException;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;
use UnexpectedValueException;

/**
 * Verifica el id_token de Google o Apple: firma con las llaves públicas del
 * proveedor, emisor, audiencia, vigencia y, si se envió, el nonce.
 *
 * Nunca se confía en datos del usuario que no vengan dentro del token firmado.
 */
class SocialTokenVerifier
{
    /** Las llaves rotan poco; si llega un kid desconocido se vuelven a pedir. */
    private const JWKS_TTL_SECONDS = 6 * 3600;

    /** Tolerancia de reloj entre servidores. */
    private const LEEWAY_SECONDS = 60;

    /**
     * @param  list<string>  $audiences
     */
    public function verify(SocialProvider $provider, string $idToken, array $audiences, ?string $nonce = null): SocialIdentity
    {
        if ($audiences === []) {
            throw SocialAuthException::disabled();
        }

        $claims = $this->decode($provider, $idToken);

        $issuer = (string) ($claims['iss'] ?? '');
        if (! in_array($issuer, $provider->issuers(), true)) {
            throw SocialAuthException::invalidToken();
        }

        $tokenAudiences = (array) ($claims['aud'] ?? []);
        if (array_intersect($tokenAudiences, $audiences) === []) {
            throw SocialAuthException::invalidToken();
        }

        $subject = (string) ($claims['sub'] ?? '');
        if ($subject === '') {
            throw SocialAuthException::invalidToken();
        }

        if ($nonce !== null && ! $this->nonceMatches($claims['nonce'] ?? null, $nonce)) {
            throw SocialAuthException::invalidToken();
        }

        $email = isset($claims['email']) ? (string) $claims['email'] : null;

        // Apple manda "true" como texto; Google, como booleano.
        $emailVerified = filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $name = isset($claims['name']) ? trim((string) $claims['name']) : null;

        return new SocialIdentity($provider, $subject, $email, $emailVerified, $name ?: null);
    }

    /**
     * El SDK puede mandar al proveedor el nonce tal cual (Google) o su SHA-256
     * en hexadecimal (convención de Apple en iOS); se aceptan ambos.
     */
    private function nonceMatches(mixed $claim, string $nonce): bool
    {
        if (! is_string($claim) || $claim === '') {
            return false;
        }

        return hash_equals($claim, $nonce) || hash_equals($claim, hash('sha256', $nonce));
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(SocialProvider $provider, string $idToken): array
    {
        JWT::$leeway = self::LEEWAY_SECONDS;

        try {
            return $this->decodeWith($idToken, $this->keys($provider));
        } catch (SocialAuthException $e) {
            throw $e;
        } catch (UnexpectedValueException $e) {
            // Llave nueva que aún no está en caché: se piden otra vez, una sola vez.
            if (! str_contains($e->getMessage(), 'kid')) {
                throw SocialAuthException::invalidToken();
            }
        } catch (Throwable) {
            throw SocialAuthException::invalidToken();
        }

        try {
            return $this->decodeWith($idToken, $this->keys($provider, refresh: true));
        } catch (SocialAuthException $e) {
            throw $e;
        } catch (Throwable) {
            throw SocialAuthException::invalidToken();
        }
    }

    /**
     * @param  array<string, Key>  $keys
     * @return array<string, mixed>
     */
    private function decodeWith(string $idToken, array $keys): array
    {
        return json_decode((string) json_encode(JWT::decode($idToken, $keys)), true) ?: [];
    }

    /**
     * @return array<string, Key>
     */
    private function keys(SocialProvider $provider, bool $refresh = false): array
    {
        $cacheKey = "social-auth:jwks:{$provider->value}";

        if ($refresh) {
            Cache::forget($cacheKey);
        }

        $jwks = Cache::remember($cacheKey, self::JWKS_TTL_SECONDS, function () use ($provider) {
            try {
                return Http::timeout(10)->get($provider->jwksUrl())->throw()->json();
            } catch (ConnectionException|RequestException) {
                throw SocialAuthException::providerUnavailable();
            }
        });

        try {
            return JWK::parseKeySet((array) $jwks, 'RS256');
        } catch (Throwable) {
            Cache::forget($cacheKey);

            throw SocialAuthException::providerUnavailable();
        }
    }
}
