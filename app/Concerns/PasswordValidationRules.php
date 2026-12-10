<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        return ['required', 'string', Password::default(), 'confirmed'];
    }

    /**
     * Regla de la nueva contraseña según la cuenta: el personal usa la del panel
     * y los visitantes la de la app.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected static function newPasswordRulesFor(User $user): array
    {
        return [
            'required',
            'string',
            $user->canUsePanel() ? Password::default() : self::visitorPasswordRule(),
            'confirmed',
        ];
    }

    /**
     * Las cuentas de la app usan su propia regla (mínimo 8, como valida la app):
     * Password::defaults() es la del panel, que en producción exige 12 y símbolos.
     * La consulta de filtraciones solo en producción, para no salir a la red en tests.
     */
    protected static function visitorPasswordRule(): Password
    {
        $rule = Password::min(8)->letters()->numbers();

        return app()->isProduction() ? $rule->uncompromised() : $rule;
    }

    /**
     * Get the validation rules used to validate the current password.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function currentPasswordRules(): array
    {
        return ['required', 'string', 'current_password'];
    }
}
