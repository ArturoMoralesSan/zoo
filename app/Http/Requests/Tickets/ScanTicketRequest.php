<?php

namespace App\Http\Requests\Tickets;

use App\Services\Tickets\TicketGate;
use Illuminate\Foundation\Http\FormRequest;

/**
 * La usan el quemador del panel y el de la app.
 */
class ScanTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(TicketGate::PERMISSION) ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // El contenido del QR del boleto.
            'qr_token' => ['required', 'string', 'max:255'],
            // true = solo revisar, sin marcar el boleto como usado.
            'preview' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'qr_token' => 'código QR',
        ];
    }
}
