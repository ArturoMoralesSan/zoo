<?php

namespace App\Enums;

enum SocialProvider: string
{
    case Google = 'google';
    case Apple = 'apple';

    public function label(): string
    {
        return match ($this) {
            self::Google => 'Google',
            self::Apple => 'Apple',
        };
    }

    /**
     * Emisores válidos del id_token.
     *
     * @return list<string>
     */
    public function issuers(): array
    {
        return match ($this) {
            self::Google => ['https://accounts.google.com', 'accounts.google.com'],
            self::Apple => ['https://appleid.apple.com'],
        };
    }

    public function jwksUrl(): string
    {
        return match ($this) {
            self::Google => 'https://www.googleapis.com/oauth2/v3/certs',
            self::Apple => 'https://appleid.apple.com/auth/keys',
        };
    }

    public function authorizeUrl(): string
    {
        return match ($this) {
            self::Google => 'https://accounts.google.com/o/oauth2/v2/auth',
            self::Apple => 'https://appleid.apple.com/auth/authorize',
        };
    }

    public function tokenUrl(): string
    {
        return match ($this) {
            self::Google => 'https://oauth2.googleapis.com/token',
            self::Apple => 'https://appleid.apple.com/auth/token',
        };
    }

    /**
     * Audiencias que acepta la API: los client ID de la app (iOS, Android y el
     * client web que usa Android como serverClientId) o el bundle ID en Apple.
     *
     * @return list<string>
     */
    public function appAudiences(): array
    {
        $raw = (string) config("services.{$this->value}.app_client_ids", '');

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    public function enabledForApp(): bool
    {
        return $this->appAudiences() !== [];
    }

    /**
     * El panel usa el flujo web de OAuth: hace falta el client ID web y su secreto
     * (en Apple, el equipo, la llave y su archivo .p8 para firmar el secreto).
     */
    public function enabledForPanel(): bool
    {
        $config = (array) config("services.{$this->value}");

        $required = match ($this) {
            self::Google => ['client_id', 'client_secret'],
            self::Apple => ['client_id', 'team_id', 'key_id', 'private_key'],
        };

        foreach ($required as $key) {
            if (blank($config[$key] ?? null)) {
                return false;
            }
        }

        return true;
    }
}
