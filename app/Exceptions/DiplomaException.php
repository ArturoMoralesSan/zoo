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

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'data' => $this->data,
        ], $this->status);
    }
}
