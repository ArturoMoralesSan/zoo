<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class DeleteAccountRequest extends FormRequest
{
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
             * Contraseña actual de la cuenta, para confirmar la baja. No se pide a las
             * cuentas creadas con Google o Apple que aún no tienen contraseña
             * (`has_password` en el perfil).
             */
            'password' => [
                $this->user()?->hasPassword() ? 'required' : 'nullable',
                'string',
                'current_password:sanctum',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'password' => 'contraseña',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.current_password' => 'La contraseña es incorrecta.',
        ];
    }
}
