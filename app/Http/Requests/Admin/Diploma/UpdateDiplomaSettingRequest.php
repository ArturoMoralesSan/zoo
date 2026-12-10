<?php

namespace App\Http\Requests\Admin\Diploma;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDiplomaSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'is_enabled' => ['required', 'boolean'],
            // Al menos una condición, o nadie podría obtenerlo.
            'level_id' => ['nullable', 'integer', 'exists:levels,id', 'required_without:min_donation_amount'],
            'min_donation_amount' => ['nullable', 'numeric', 'min:1', 'max:99999999', 'required_without:level_id'],
            'signer_name' => ['nullable', 'string', 'max:120'],
            'signer_title' => ['nullable', 'string', 'max:120'],
            // Solo PNG o JPG: dompdf no dibuja WebP en todos los servidores.
            // 1200 px de ancho mínimo para que no se vea borroso al imprimir.
            'letterhead' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:4096', 'dimensions:min_width=1200'],
            'remove_letterhead' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'level_id.required_without' => 'Elige un nivel o un monto de donación: al menos una condición debe contar.',
            'min_donation_amount.required_without' => 'Indica un monto o elige un nivel: al menos una condición debe contar.',
            'letterhead.dimensions' => 'El membrete debe medir al menos 1200 px de ancho para imprimirse nítido.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'is_enabled' => 'diploma activo',
            'level_id' => 'nivel mínimo',
            'min_donation_amount' => 'total donado mínimo',
            'signer_name' => 'nombre de quien firma',
            'signer_title' => 'cargo de quien firma',
            'letterhead' => 'membrete',
            'remove_letterhead' => 'quitar membrete',
        ];
    }
}
