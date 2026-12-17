<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Error controlado del diploma, con el formato { success, message, data } de la API.
 */
class DiplomaException extends Exception
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        string $message,
        private int $status,
        private array $data = []
    ) {
        parent::__construct($message);
    }

    public static function disabled(): self
    {
        return new self('El diploma no está disponible por ahora.', 404, [
            'reason' => 'disabled',
        ]);
    }

    public static function notEligible(): self
    {
        return new self('Aún no cumples los requisitos para obtener el diploma.', 403, [
            'reason' => 'not_eligible',
        ]);
    }

    public static function addressRequired(): self
    {
        return new self('Agrega tu dirección y código postal en tu perfil para recibir el diploma.', 422, [
            'reason' => 'address_required',
        ]);
    }

    public static function shippingAlreadyRequested(): self
    {
        return new self('Ya solicitaste el envío de tu diploma.', 409, [
            'reason' => 'already_requested',
        ]);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'data' => $this->data,
        ], $this->status);
    }
}
