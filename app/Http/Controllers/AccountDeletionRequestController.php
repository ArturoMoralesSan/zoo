<?php

namespace App\Http\Controllers;

use App\Enums\AccountDeletionRequestStatus;
use App\Http\Requests\StoreAccountDeletionRequestRequest;
use App\Models\AccountDeletionRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Página pública /eliminar-cuenta: pedir la baja sin la app.
 */
class AccountDeletionRequestController extends Controller
{
    /**
     * Guarda la solicitud para que el personal la atienda en el panel.
     *
     * La respuesta es la misma exista o no una cuenta con ese correo, y no se
     * repite una solicitud pendiente del mismo correo.
     */
    public function store(StoreAccountDeletionRequestRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (blank($validated['website'] ?? null)) {
            $email = mb_strtolower(trim($validated['email']));

            $pending = AccountDeletionRequest::query()
                ->where('email', $email)
                ->where('status', AccountDeletionRequestStatus::Pending)
                ->exists();

            if (! $pending) {
                AccountDeletionRequest::create([
                    'name' => $validated['name'],
                    'email' => $email,
                    'message' => $validated['message'] ?? null,
                    'status' => AccountDeletionRequestStatus::Pending,
                ]);
            }
        }

        return redirect()
            ->route('account-deletion')
            ->with('status', 'Recibimos tu solicitud. Te escribiremos al correo que indicaste para confirmar tu identidad antes de eliminar la cuenta.');
    }
}
