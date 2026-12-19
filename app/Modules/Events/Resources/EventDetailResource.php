<?php

namespace App\Modules\Events\Resources;

use App\Modules\Places\Resources\PlaceDetailResource;
use Illuminate\Http\Request;

/**
 * Représentation JSON complète d'un événement pour la vue détail.
 *
 * Étend EventResource en ajoutant :
 *  - cover       : base64 complet de la couverture
 *  - description : description complète de l'événement
 *  - place       : lieu complet via PlaceDetailResource (logo, cover, events à venir)
 */
class EventDetailResource extends EventResource
{
    /**
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $base = parent::toArray($request);

        // Remplace le lieu résumé par le lieu complet
        if ($this->relationLoaded('place')) {
            $base['place'] = new PlaceDetailResource($this->place);
        }

        return array_merge($base, [
            'description' => $this->description,
            'cover'       => $this->cover,        // base64 brut — uniquement en vue détail
        ]);
    }
}
