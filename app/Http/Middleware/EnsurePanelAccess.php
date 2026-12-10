<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Saca del panel a quien no es personal (visitantes y cuentas sin rol). El login
 * con contraseña ya los rechaza, pero las passkeys y las sesiones abiertas antes
 * no pasan por ahí.
 */
class EnsurePanelAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->canUsePanel()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Esta cuenta no tiene acceso al panel. Usa la app.',
            ]);
        }

        return $next($request);
    }
}
