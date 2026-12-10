<?php

namespace App\Http\Resources;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Un evento como lo muestra la app: el mismo formato en Explorar y en la lista completa.
 *
 * @mixin Event
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'type' => $this->type,
            'start_at' => $this->start_at->toISOString(),
            'end_at' => $this->end_at?->toISOString(),
            'image' => $this->image ? url(Storage::url($this->image)) : null,
            'capacity' => $this->capacity,
            'is_featured' => $this->is_featured,
            /** Ya terminó (Event::hasEnded()); la lista completa los pone al final. */
            'is_past' => $this->hasEnded(),
            'zone' => $this->zone
                ? [
                    'id' => $this->zone->id,
                    'name' => $this->zone->name,
                ]
                : null,
        ];
    }
}
