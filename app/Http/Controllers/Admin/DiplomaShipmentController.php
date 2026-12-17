<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DiplomaShipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DiplomaShipment\UpdateDiplomaShipmentRequest;
use App\Models\DiplomaShipment;
use App\Services\Diplomas\DiplomaEligibility;
use App\Services\Diplomas\DiplomaPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Solicitudes de envío del diploma impreso, pedidas desde la app.
 */
class DiplomaShipmentController extends Controller
{
    public function index(): Response
    {
        $shipments = DiplomaShipment::query()
            ->with('user:id,email')
            ->when(
                request('search'),
                fn ($query, $search) => $query->where(
                    fn ($query) => $query
                        ->where('recipient_name', 'like', "%{$search}%")
                        ->orWhere('postal_code', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($query) => $query->where('email', 'like', "%{$search}%"))
                )
            )
            ->when(
                DiplomaShipmentStatus::tryFrom((string) request('status')),
                fn ($query, $status) => $query->where('status', $status)
            )
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (DiplomaShipment $item) => $this->data($item));

        return Inertia::render('admin/diploma-shipments/Index', [
            'shipments' => $shipments,
            'filters' => [
                'search' => request('search'),
                'status' => request('status'),
            ],
            'statuses' => $this->statuses(),
        ]);
    }

    public function edit(DiplomaShipment $diplomaShipment): Response
    {
        return Inertia::render('admin/diploma-shipments/Edit', [
            'shipment' => $this->data($diplomaShipment->load('user:id,email')),
            'statuses' => $this->statuses(),
        ]);
    }

    public function update(UpdateDiplomaShipmentRequest $request, DiplomaShipment $diplomaShipment): RedirectResponse
    {
        $validated = $request->validated();
        $status = DiplomaShipmentStatus::from($validated['status']);

        $diplomaShipment->update([
            'status' => $status,
            'tracking_number' => $validated['tracking_number'] ?? null,
            'notes' => $validated['notes'] ?? null,
            // Conserva la fecha original si ya estaba enviado.
            'shipped_at' => $status === DiplomaShipmentStatus::Shipped
                ? ($diplomaShipment->shipped_at ?? now())
                : null,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Envío actualizado.',
        ]);

        return redirect()->route('admin.diploma-shipments.index');
    }

    /**
     * PDF del diploma de este visitante para imprimirlo. Usa su elegibilidad actual;
     * si ya no cumple ninguna condición, el texto menciona ambas.
     */
    public function pdf(DiplomaShipment $diplomaShipment, DiplomaPdf $pdf): HttpResponse
    {
        $user = $diplomaShipment->user;
        $status = DiplomaEligibility::for($user);

        return response($pdf->render(
            $diplomaShipment->recipient_name,
            $status->reasons ?: [DiplomaEligibility::REASON_LEVEL, DiplomaEligibility::REASON_DONATION],
            $status->currentLevel?->name,
            $status->setting,
        ), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.DiplomaPdf::FILENAME.'"',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(DiplomaShipment $item): array
    {
        return [
            'id' => $item->id,
            'recipient_name' => $item->recipient_name,
            'email' => $item->user?->email,
            'address' => $item->address,
            'postal_code' => $item->postal_code,
            'city' => $item->city,
            'phone' => $item->phone,
            'status' => $item->status->value,
            'status_label' => $item->status->label(),
            'tracking_number' => $item->tracking_number,
            'notes' => $item->notes,
            'shipped_at' => $item->shipped_at?->toIso8601String(),
            'created_at' => $item->created_at->toIso8601String(),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statuses(): array
    {
        return array_map(fn (DiplomaShipmentStatus $status) => [
            'value' => $status->value,
            'label' => $status->label(),
        ], DiplomaShipmentStatus::cases());
    }
}
