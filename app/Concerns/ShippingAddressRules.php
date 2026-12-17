<?php

namespace App\Concerns;

/**
 * Dirección opcional del perfil para enviar el diploma a domicilio. La usan el
 * registro (con contraseña o con Google/Apple) y la edición del perfil en la API.
 */
trait ShippingAddressRules
{
    /**
     * @return array<string, list<string>>
     */
    protected function shippingAddressRules(): array
    {
        return [
            // Calle, número, colonia y municipio en una sola línea.
            'address' => ['nullable', 'string', 'max:255'],
            // Código postal mexicano: 5 dígitos.
            'postal_code' => ['nullable', 'string', 'regex:/^\d{5}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function shippingAddressMessages(): array
    {
        return [
            'postal_code.regex' => 'El código postal debe tener 5 dígitos.',
        ];
    }
}
