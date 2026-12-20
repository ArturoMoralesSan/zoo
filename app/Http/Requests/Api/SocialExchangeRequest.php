<?php

namespace App\Http\Requests\Api;

use App\Concerns\ShippingAddressRules;
use Illuminate\Foundation\Http\FormRequest;

class SocialExchangeRequest extends FormRequest
{
    use ShippingAddressRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            /**
             * Código de un solo uso que el servidor puso en el enlace zooapp://.
             */
            'code' => ['required', 'string', 'max:100'],
            /**
             * Secreto que la app generó al empezar; su SHA-256 (base64url) fue el `code_challenge`.
             */
            'code_verifier' => ['required', 'string', 'min:43', 'max:128', 'regex:/^[A-Za-z0-9\-._~]+$/'],
            /**
             * Solo al crear la cuenta: 13 años o más, o autorización de madre, padre o tutor.
             */
            'age_confirmed' => ['nullable', 'boolean'],
            'marketing_consent' => ['nullable', 'boolean'],
            'statistics_consent' => ['nullable', 'boolean'],
            // Solo al crear la cuenta: dirección opcional para enviar el diploma.
            ...$this->shippingAddressRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'código',
            'code_verifier' => 'verificador',
            'age_confirmed' => 'confirmación de edad',
            'marketing_consent' => 'consentimiento de publicidad',
            'statistics_consent' => 'consentimiento de estadísticas',
            'address' => 'dirección',
            'postal_code' => 'código postal',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->shippingAddressMessages();
    }
}
