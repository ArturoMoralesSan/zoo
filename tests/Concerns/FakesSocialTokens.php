<?php

namespace Tests\Concerns;

use App\Enums\SocialProvider;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;

/**
 * Firma id_tokens de prueba con una llave RSA propia y publica su JWKS con
 * Http::fake, para probar la verificación sin llamar a Google ni a Apple.
 */
trait FakesSocialTokens
{
    private static ?string $socialPrivateKey = null;

    /** @var array<string, string>|null */
    private static ?array $socialPublicJwk = null;

    protected function fakeSocialJwks(array $extra = []): void
    {
        $this->ensureSocialKey();

        Http::fake(array_merge([
            SocialProvider::Google->jwksUrl() => Http::response(['keys' => [self::$socialPublicJwk]]),
            SocialProvider::Apple->jwksUrl() => Http::response(['keys' => [self::$socialPublicJwk]]),
        ], $extra));
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    protected function socialIdToken(SocialProvider $provider, array $claims = [], string $kid = 'test-key'): string
    {
        $this->ensureSocialKey();

        return JWT::encode(array_merge([
            'iss' => $provider->issuers()[0],
            'aud' => 'app-client-id',
            'sub' => 'sub-123',
            'email' => 'ana@example.com',
            'email_verified' => true,
            'iat' => time(),
            'exp' => time() + 3600,
        ], $claims), (string) self::$socialPrivateKey, 'RS256', $kid);
    }

    private function ensureSocialKey(): void
    {
        if (self::$socialPrivateKey !== null) {
            return;
        }

        $options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];

        // PHP en Windows no encuentra openssl.cnf por sí solo; viene en extras/ssl.
        $cnf = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        if (! getenv('OPENSSL_CONF') && is_file($cnf)) {
            $options['config'] = $cnf;
        }

        $key = openssl_pkey_new($options);
        openssl_pkey_export($key, $pem, null, $options);
        $details = openssl_pkey_get_details($key);

        $b64 = fn (string $bin) => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');

        self::$socialPrivateKey = $pem;
        self::$socialPublicJwk = [
            'kty' => 'RSA',
            'alg' => 'RS256',
            'use' => 'sig',
            'kid' => 'test-key',
            'n' => $b64($details['rsa']['n']),
            'e' => $b64($details['rsa']['e']),
        ];
    }
}
