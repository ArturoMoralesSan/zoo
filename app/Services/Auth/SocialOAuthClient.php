<?php

namespace App\Services\Auth;

use App\Enums\SocialProvider;
use App\Exceptions\SocialAuthException;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Flujo web de OAuth (código de autorización) para el panel. Solo se usa el
 * id_token de la respuesta, que se verifica igual que el de la app.
 */
class SocialOAuthClient
{
    public function authorizeUrl(SocialProvider $provider, string $redirectUri, string $state, string $nonce): string
    {
        $params = [
            'client_id' => config("services.{$provider->value}.client_id"),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'state' => $state,
            'nonce' => $nonce,
        ];

        $params += match ($provider) {
            SocialProvider::Google => [
                'scope' => 'openid email profile',
                'prompt' => 'select_account',
            ],
            // Apple exige form_post cuando se pide el correo: el callback llega por POST.
            SocialProvider::Apple => [
                'scope' => 'email',
                'response_mode' => 'form_post',
            ],
        };

        return $provider->authorizeUrl().'?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeCode(SocialProvider $provider, string $code, string $redirectUri): string
    {
        try {
            $response = Http::asForm()->timeout(10)->post($provider->tokenUrl(), [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
                'client_id' => config("services.{$provider->value}.client_id"),
                'client_secret' => $this->clientSecret($provider),
            ]);
        } catch (ConnectionException) {
            throw SocialAuthException::providerUnavailable();
        }

        $idToken = $response->json('id_token');

        if (! $response->successful() || ! is_string($idToken)) {
            throw SocialAuthException::invalidToken();
        }

        return $idToken;
    }

    /**
     * Apple no da un secreto fijo: es un JWT firmado con la llave .p8 que vence pronto.
     */
    private function clientSecret(SocialProvider $provider): string
    {
        if ($provider === SocialProvider::Google) {
            return (string) config('services.google.client_secret');
        }

        $path = (string) config('services.apple.private_key');
        $path = str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) ? $path : base_path($path);
        $key = is_readable($path) ? file_get_contents($path) : false;

        if ($key === false) {
            throw new RuntimeException('No se pudo leer la llave de Apple (APPLE_PRIVATE_KEY_PATH).');
        }

        $now = time();

        return JWT::encode([
            'iss' => config('services.apple.team_id'),
            'iat' => $now,
            'exp' => $now + 300,
            'aud' => 'https://appleid.apple.com',
            'sub' => config('services.apple.client_id'),
        ], $key, 'ES256', (string) config('services.apple.key_id'));
    }
}
