<?php

namespace App\Modules\Auth\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Transforme un modèle User en réponse JSON sécurisée.
 *
 * Règles :
 *  - Le password n'est jamais exposé.
 *  - L'avatar brut (base64) n'est jamais exposé dans les listes ;
 *    seul avatar_url (Data URL) est retourné.
 *  - Le fcm_token est inclus pour que le client mobile puisse le synchroniser.
 */
class UserResource extends JsonResource
{
    /**
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'email'      => $this->email,
            'role'       => $this->role,
            'avatar_url' => $this->avatar_url,   // accesseur — jamais le base64 brut
            'fcm_token'  => $this->fcm_token,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
