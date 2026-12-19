<?php

namespace App\Modules\Events\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON d'un événement pour les listes.
 *
 * La colonne `cover` (base64 lourd) n'est jamais exposée ici.
 * Seule `description` est omise dans les listes pour alléger les réponses.
 * Utiliser EventDetailResource pour la vue complète.
 */
class EventResource extends JsonResource
{
    /**
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'place_id'         => $this->place_id,

            // Lieu résumé : id, name, city, lat, lng — sans images
            'place'            => $this->whenLoaded('place', fn () => [
                'id'   => $this->place->id,
                'name' => $this->place->name,
                'city' => $this->place->city,
                'lat'  => $this->place->lat,
                'lng'  => $this->place->lng,
            ]),

            'title'            => $this->title,
            'type'             => $this->type,
            'start_at'         => $this->start_at?->toIso8601String(),
            'end_at'           => $this->end_at?->toIso8601String(),
            'price'            => $this->price,
            'is_free'          => $this->is_free,
            'capacity'         => $this->capacity,
            'is_published'     => $this->is_published,
            'views_count'      => $this->views_count,
            'interested_count' => $this->interested_count,

            // Tags : tableau de strings (ex : ["open-bar", "dress-code"])
            'tags'             => $this->whenLoaded('tags', fn () => $this->tags->pluck('tag')->values()),

            'created_at'       => $this->created_at?->toIso8601String(),
        ];
    }
}
