<?php

namespace App\Modules\Places\Resources;

use Illuminate\Http\Request;

/**
 * Représentation JSON complète d'un lieu pour la vue détail.
 *
 * Étend PlaceResource en ajoutant :
 *  - logo  : base64 complet (pour affichage ou édition en mobile)
 *  - cover : base64 complet
 *  - upcoming_events : 5 prochains événements publiés
 *
 * Note : EventResource sera remplacé par App\Modules\Events\Resources\EventResource
 * lorsque le module Events sera créé.
 */
class PlaceDetailResource extends PlaceResource
{
    /**
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'logo'            => $this->logo,   // base64 brut — uniquement en vue détail
            'cover'           => $this->cover,  // base64 brut — uniquement en vue détail
            'upcoming_events' => $this->whenLoaded('upcomingEvents', function () {
                return $this->upcomingEvents
                    ->take(5)
                    ->map(fn ($event) => [
                        'id'       => $event->id,
                        'title'    => $event->title,
                        'type'     => $event->type,
                        'start_at' => $event->start_at?->toIso8601String(),
                        'end_at'   => $event->end_at?->toIso8601String(),
                        'is_free'  => $event->is_free,
                        'price'    => $event->price,
                        'cover_url' => $event->cover
                            ? 'data:image/jpeg;base64,' . $event->cover
                            : null,
                    ]);
            }),
        ]);
    }
}
