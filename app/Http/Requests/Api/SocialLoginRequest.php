<?php

namespace App\Http\Requests\Api;

use App\Concerns\ShippingAddressRules;
use Illuminate\Foundation\Http\FormRequest;

class SocialLoginRequest extends FormRequest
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
             * id_token que devuelve el SDK nativo de Google o Apple.
             */
            'id_token' => ['required', 'string', 'max:8192'],
            /**
             * Nonce en claro que la app pasó al SDK, si usó uno. Se acepta tal cual o su SHA-256.
             */
            'nonce' => ['nullable', 'string', 'max:255'],
            /**
             * Nombre para una cuenta nueva. Apple lo da solo la primera vez y fuera del token.
             */
            'name' => ['nullable', 'string', 'max:255'],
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
            'id_token' => 'token de acceso',
            'name' => 'nombre',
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
