<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Places\Models\Place;

class PlacePolicy
{
    /**
     * Détermine si l'utilisateur peut créer un nouveau lieu.
     *
     * Seuls les organisateurs et les administrateurs peuvent créer des lieux.
     *
     * @param  User  $user  L'utilisateur authentifié.
     * @return bool
     */
    public function create(User $user): bool
    {
        return in_array($user->role, ['organizer', 'admin']);
    }

    /**
     * Détermine si l'utilisateur peut modifier un lieu existant.
     *
     * L'accès est accordé si l'utilisateur est le propriétaire du lieu ou un administrateur.
     *
     * @param  User   $user   L'utilisateur authentifié.
     * @param  Place  $place  Le lieu à modifier.
     * @return bool
     */
    public function update(User $user, Place $place): bool
    {
        return $user->role === 'admin' || $place->user_id === $user->id;
    }

    /**
     * Détermine si l'utilisateur peut supprimer un lieu.
     *
     * L'accès est accordé si l'utilisateur est le propriétaire du lieu ou un administrateur.
     *
     * @param  User   $user   L'utilisateur authentifié.
     * @param  Place  $place  Le lieu à supprimer.
     * @return bool
     */
    public function delete(User $user, Place $place): bool
    {
        return $user->role === 'admin' || $place->user_id === $user->id;
    }
}
