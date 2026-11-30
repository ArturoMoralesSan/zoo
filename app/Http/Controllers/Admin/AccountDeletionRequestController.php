<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountDeletionRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccountDeletionRequest\UpdateAccountDeletionRequestRequest;
use App\Models\AccountDeletionRequest;
use App\Services\Account\AccountDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Solicitudes de baja enviadas desde la página pública /eliminar-cuenta.
 */
class AccountDeletionRequestController extends Controller
{
    public function index(): Response
    {
        $requests = AccountDeletionRequest::query()
            ->withExists('user')
            ->when(
                request('search'),
                fn ($query, $search) => $query->where(
                    fn ($query) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                )
            )
            ->when(
                AccountDeletionRequestStatus::tryFrom((string) request('status')),
                fn ($query, $status) => $query->where('status', $status)
            )
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (AccountDeletionRequest $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'email' => $item->email,
                'status' => $item->status->value,
                'status_label' => $item->status->label(),
                'has_account' => (bool) $item->getAttribute('user_exists'),
                'account_deleted' => $item->account_deleted,
                'created_at' => $item->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/account-deletion-requests/Index', [
            'requests' => $requests,
            'filters' => [
                'search' => request('search'),
                'status' => request('status'),
            ],
        ]);
    }

    public function edit(AccountDeletionRequest $accountDeletionRequest): Response
    {
        $item = $accountDeletionRequest->load('handler:id,name');
        $user = $item->user()->withCount(['cardCaptures', 'ticketOrders', 'donations'])->first();

        return Inertia::render('admin/account-deletion-requests/Edit', [
            'request' => [
                'id' => $item->id,
                'name' => $item->name,
                'email' => $item->email,
                'message' => $item->message,
                'status' => $item->status->value,
                'status_label' => $item->status->label(),
                'notes' => $item->notes,
                'account_deleted' => $item->account_deleted,
                'handled_at' => $item->handled_at?->toIso8601String(),
                'handled_by' => $item->handler?->name,
                'created_at' => $item->created_at?->toIso8601String(),
            ],
            // Cuenta con el mismo correo, para que el personal compare antes de borrar.
            'account' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at?->toIso8601String(),
                'points' => (int) $user->points,
                'card_captures_count' => (int) $user->getAttribute('card_captures_count'),
                'ticket_orders_count' => (int) $user->getAttribute('ticket_orders_count'),
                'donations_count' => (int) $user->getAttribute('donations_count'),
                'can_delete' => ! $user->hasPanelRole(),
            ] : null,
            'statuses' => collect(AccountDeletionRequestStatus::cases())
                ->map(fn (AccountDeletionRequestStatus $status) => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ])
                ->values(),
        ]);
    }

    public function update(
        UpdateAccountDeletionRequestRequest $request,
        AccountDeletionRequest $accountDeletionRequest,
        AccountDeletionService $service,
    ): RedirectResponse {
        $validated = $request->validated();
        $status = AccountDeletionRequestStatus::from($validated['status']);
        $deleteAccount = (bool) ($validated['delete_account'] ?? false);
        $user = $deleteAccount ? $accountDeletionRequest->user : null;

        if ($deleteAccount) {
            if ($status !== AccountDeletionRequestStatus::Completed) {
                throw ValidationException::withMessages([
                    'delete_account' => 'Para eliminar la cuenta, marca la solicitud como atendida.',
                ]);
            }

            if (! $user) {
                throw ValidationException::withMessages([
                    'delete_account' => 'No hay ninguna cuenta con ese correo.',
                ]);
            }

            if ($user->hasPanelRole()) {
                throw ValidationException::withMessages([
                    'delete_account' => 'Es una cuenta del panel: elimínala desde Usuarios.',
                ]);
            }
        }

        // El borrado abre su propia transacción, que queda anidada en esta.
        DB::transaction(function () use ($accountDeletionRequest, $validated, $status, $user, $service) {
            if ($user) {
                $service->delete($user);
            }

            $accountDeletionRequest->update([
                'status' => $status,
                'notes' => $validated['notes'] ?? null,
                'handled_by' => $status === AccountDeletionRequestStatus::Pending ? null : auth()->id(),
                'handled_at' => $status === AccountDeletionRequestStatus::Pending ? null : now(),
                'account_deleted' => $accountDeletionRequest->account_deleted || $user !== null,
            ]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $user
                ? 'Cuenta eliminada y solicitud marcada como atendida.'
                : 'Solicitud actualizada.',
        ]);

        return redirect()->route('admin.account-deletion-requests.index');
    }
}
