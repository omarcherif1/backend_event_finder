<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Events\Models\Event;

class EventPolicy
{
    /**
     * Détermine si l'utilisateur peut modifier un événement.
     *
     * L'accès est accordé si l'utilisateur est le propriétaire du lieu
     * parent de l'événement ou un administrateur.
     *
     * @param  User   $user   L'utilisateur authentifié.
     * @param  Event  $event  L'événement à modifier.
     * @return bool
     */
    /**
     * Détermine si l'utilisateur peut créer un événement.
     *
     * Seuls les organisateurs et les admins peuvent créer des événements.
     * La vérification que le lieu appartient bien à l'organisateur
     * est faite au niveau du service (ownership du lieu spécifique).
     */
    public function create(User $user): bool
    {
        return $user->role === 'organizer' || $user->role === 'admin';
    }

    public function update(User $user, Event $event): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        // Charge la relation place si elle n'est pas encore chargée
        $place = $event->place ?? $event->load('place')->place;

        return $place?->user_id === $user->id;
    }

    /**
     * Détermine si l'utilisateur peut supprimer un événement.
     *
     * Mêmes conditions que update().
     *
     * @param  User   $user   L'utilisateur authentifié.
     * @param  Event  $event  L'événement à supprimer.
     * @return bool
     */
    public function delete(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }

    /**
     * Détermine si l'utilisateur peut publier un événement (is_published = true).
     *
     * Mêmes conditions que update() — seul le propriétaire du lieu ou un admin
     * peut rendre un événement visible au public.
     *
     * @param  User   $user   L'utilisateur authentifié.
     * @param  Event  $event  L'événement à publier.
     * @return bool
     */
    public function publish(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }
}
