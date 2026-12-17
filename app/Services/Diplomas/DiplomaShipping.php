<?php

namespace App\Services\Diplomas;

use App\Enums\DiplomaShipmentStatus;
use App\Exceptions\DiplomaException;
use App\Models\DiplomaShipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Envío del diploma impreso a domicilio. Es el único lugar que decide si un
 * visitante puede pedirlo: debe ser elegible (DiplomaEligibility), tener dirección
 * y código postal en su perfil, y no tener ya un envío pendiente o hecho.
 */
class DiplomaShipping
{
    /**
     * Último envío que cuenta (pendiente o enviado). Uno cancelado permite pedir otro.
     */
    public static function activeFor(User $user): ?DiplomaShipment
    {
        return $user->diplomaShipments()
            ->whereIn('status', [DiplomaShipmentStatus::Pending, DiplomaShipmentStatus::Shipped])
            ->latest('id')
            ->first();
    }

    public function request(User $user): DiplomaShipment
    {
        $status = DiplomaEligibility::for($user);

        if (! $status->enabled()) {
            throw DiplomaException::disabled();
        }

        if (! $status->eligible()) {
            throw DiplomaException::notEligible();
        }

        $profile = $user->profile;

        if (! $profile?->hasShippingAddress()) {
            throw DiplomaException::addressRequired();
        }

        return DB::transaction(function () use ($user, $profile) {
            // Bloquea al usuario para que dos solicitudes a la vez no creen dos envíos.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            if (self::activeFor($user)) {
                throw DiplomaException::shippingAlreadyRequested();
            }

            return $user->diplomaShipments()->create([
                'recipient_name' => $user->name,
                'address' => $profile->address,
                'postal_code' => $profile->postal_code,
                'city' => $profile->city,
                'phone' => $profile->phone,
                'status' => DiplomaShipmentStatus::Pending,
            ]);
        });
    }
}
