<?php

namespace App\Modules\Places\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON d'un lieu pour les listes.
 *
 * Les champs logo et cover (base64 brut) ne sont jamais exposés ici —
 * seuls logo_url et cover_url (Data URL via accesseur) sont inclus.
 * Pour le détail complet avec base64 et événements, utiliser PlaceDetailResource.
 */
class PlaceResource extends JsonResource
{
    /**
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'user_id'      => $this->user_id,
            'name'         => $this->name,
            'type'         => $this->type,
            'description'  => $this->description,
            'address'      => $this->address,
            'city'         => $this->city,
            'lat'          => $this->lat,
            'lng'          => $this->lng,
            'logo_url'     => $this->logo_url,    // Data URL via accesseur (jamais le base64 brut)
            'cover_url'    => $this->cover_url,   // Data URL via accesseur
            'is_active'    => $this->is_active,
            'is_verified'  => $this->is_verified,
            'distance'     => isset($this->distance) ? round((float) $this->distance, 2) : null,
            'events_count' => $this->whenCounted('events', fn () => $this->events_count),
            'created_at'   => $this->created_at?->toIso8601String(),
        ];
    }
}
