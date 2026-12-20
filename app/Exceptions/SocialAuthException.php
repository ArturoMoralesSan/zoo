<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Error controlado del inicio de sesión con Google o Apple.
 *
 * En la API se responde con { success, message, data: { reason } } para que la
 * app sepa qué hacer (por ejemplo, pedir la confirmación de edad y reintentar).
 * En el panel, el controlador lo atrapa y muestra el mensaje en el login.
 */
class SocialAuthException extends Exception
{
    public function __construct(
        string $message,
        private int $status,
        private string $reason,
    ) {
        parent::__construct($message);
    }

    public static function disabled(): self
    {
        return new self('Este método de inicio de sesión no está disponible.', 404, 'provider_disabled');
    }

    public static function invalidToken(): self
    {
        return new self('No se pudo verificar tu cuenta. Inténtalo de nuevo.', 401, 'invalid_token');
    }

    public static function providerUnavailable(): self
    {
        return new self('El servicio de inicio de sesión no responde. Inténtalo más tarde.', 503, 'provider_unavailable');
    }

    public static function emailRequired(): self
    {
        return new self('Tu cuenta no compartió un correo verificado. Usa otro método para registrarte.', 422, 'email_required');
    }

    public static function ageConfirmationRequired(): self
    {
        return new self(
            'Debes confirmar que tienes 13 años o más, o la autorización de tu madre, padre o tutor.',
            422,
            'age_confirmation_required'
        );
    }

    public static function accountNotFound(): self
    {
        return new self('No hay una cuenta del panel con ese correo.', 403, 'account_not_found');
    }

    public static function noPanelAccess(): self
    {
        return new self('Esta cuenta no tiene acceso al panel. Usa la app.', 403, 'no_panel_access');
    }

    public static function alreadyLinked(): self
    {
        return new self('Tu cuenta ya tiene otra cuenta de este proveedor vinculada.', 409, 'already_linked');
    }

    public static function codeExpired(): self
    {
        return new self('El inicio de sesión venció. Inténtalo de nuevo.', 401, 'code_expired');
    }

    public function reason(): string
    {
        return $this->reason;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'data' => ['reason' => $this->reason],
        ], $this->status);
    }
}
