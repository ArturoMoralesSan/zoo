<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Services\Diplomas\DiplomaEligibility;
use App\Services\Diplomas\DiplomaShipping;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property DiplomaEligibility $resource
 */
class DiplomaStatusResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->resource;

        return [
            /** El zoológico ofrece el diploma. Si es false, no muestres la opción. */
            'enabled' => $status->enabled(),
            /** Puede descargarlo ya (cumple al menos una condición). */
            'eligible' => $status->eligible(),
            /**
             * Condiciones que cumple: `level`, `donation` o ambas.
             *
             * @var list<'level'|'donation'>
             */
            'reasons' => $status->reasons,
            'level' => [
                /** Nivel mínimo que da el diploma, o null si el nivel no cuenta. */
                'required' => $status->requiredLevel?->name,
                /** Nivel actual del visitante. */
                'current' => $status->currentLevel?->name,
                'reached' => in_array(DiplomaEligibility::REASON_LEVEL, $status->reasons, true),
            ],
            'donations' => [
                /** Total donado mínimo en MXN, o null si las donaciones no cuentan. */
                'required' => $status->requiredDonation,
                /** Total de sus donaciones completadas, en MXN. */
                'total' => $status->donatedTotal,
                'reached' => in_array(DiplomaEligibility::REASON_DONATION, $status->reasons, true),
            ],
            'shipping' => $this->shipping($request),
        ];
    }

    /**
     * Envío a domicilio del diploma impreso.
     *
     * @return array{address_complete: bool, can_request: bool, request: array<string, mixed>|null}
     */
    private function shipping(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();
        $shipment = DiplomaShipping::activeFor($user);
        $addressComplete = (bool) $user->profile?->hasShippingAddress();

        return [
            /** Su perfil tiene dirección y código postal. */
            'address_complete' => $addressComplete,
            /** Puede pedir el envío ya: elegible, con dirección y sin un envío pendiente o hecho. */
            'can_request' => $this->resource->eligible() && $addressComplete && $shipment === null,
            /** Envío pedido (pendiente o enviado), o null. */
            'request' => $shipment ? [
                'id' => $shipment->id,
                /** `pending` o `shipped`. */
                'status' => $shipment->status->value,
                'address' => $shipment->address,
                'postal_code' => $shipment->postal_code,
                'requested_at' => $shipment->created_at->toIso8601String(),
                'shipped_at' => $shipment->shipped_at?->toIso8601String(),
                'tracking_number' => $shipment->tracking_number,
            ] : null,
        ];
    }
}
