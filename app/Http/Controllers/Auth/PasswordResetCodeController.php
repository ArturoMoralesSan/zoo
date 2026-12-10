<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Account\PasswordResetCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Recuperar contraseña con un código de 6 dígitos. Lo usan el personal y los
 * visitantes (la app abre /forgot-password en el navegador); al terminar, la
 * pantalla final manda al panel o a la app según la cuenta.
 */
class PasswordResetCodeController extends Controller
{
    /** Clave de sesión con el destino de la pantalla final: panel o app. */
    private const DONE_KEY = 'password_reset_destination';

    public function create(Request $request): Response
    {
        return Inertia::render('auth/ForgotPassword', [
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function store(Request $request, PasswordResetCodes $codes): RedirectResponse
    {
        $validated = $request->validate(
            ['email' => ['required', 'string', 'email', 'max:255']],
            [],
            ['email' => 'correo electrónico'],
        );

        $codes->send($validated['email']);

        // Mismo mensaje exista o no la cuenta, para no revelar qué correos están registrados.
        return to_route('password.reset', ['email' => PasswordResetCodes::normalizeEmail($validated['email'])])
            ->with('status', 'Si el correo está registrado, te enviamos un código de 6 dígitos. Revisa también la carpeta de spam.');
    }

    public function edit(Request $request): Response|RedirectResponse
    {
        $email = (string) $request->query('email', '');

        if ($email === '') {
            return to_route('password.request');
        }

        return Inertia::render('auth/ResetPassword', [
            'email' => $email,
            'status' => $request->session()->get('status'),
            'minutes' => PasswordResetCodes::MINUTES,
            // La regla exacta depende de la cuenta; esta es la más estricta (panel).
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(Request $request, PasswordResetCodes $codes): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'code' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', 'max:255'],
            'password_confirmation' => ['nullable', 'string', 'max:255'],
        ], [
            'code.digits' => 'El código tiene 6 dígitos.',
        ], [
            'email' => 'correo electrónico',
            'code' => 'código',
            'password' => 'contraseña',
        ]);

        $user = $codes->reset(
            $validated['email'],
            $validated['code'],
            $validated['password'],
            (string) ($validated['password_confirmation'] ?? ''),
        );

        return to_route('password.done')->with(self::DONE_KEY, $user->canUsePanel() ? 'panel' : 'app');
    }

    public function done(Request $request): Response|RedirectResponse
    {
        $destination = $request->session()->get(self::DONE_KEY);

        if (! in_array($destination, ['panel', 'app'], true)) {
            return to_route('login');
        }

        return Inertia::render('auth/PasswordResetDone', [
            'destination' => $destination,
            'appUrl' => config('app.mobile_password_reset_url'),
        ]);
    }
}
