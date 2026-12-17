<?php

namespace App\Services\Auth;

use App\Enums\SocialProvider;

/**
 * Datos ya verificados de un id_token de Google o Apple.
 */
final readonly class SocialIdentity
{
    public function __construct(
        public SocialProvider $provider,
        public string $id,
        public ?string $email,
        public bool $emailVerified,
        public ?string $name,
    ) {}

    /**
     * Correo solo si el proveedor lo verificó; si no, no sirve para vincular ni crear cuentas.
     */
    public function verifiedEmail(): ?string
    {
        return $this->emailVerified && $this->email ? mb_strtolower($this->email) : null;
    }
}
