<?php

namespace App\Modules\Subscriptions\Services;

use App\Models\User;
use App\Modules\Places\Models\Place;
use App\Modules\Subscriptions\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    /**
     * Types d'événements valides pour un abonnement.
     */
    public const VALID_EVENT_TYPES = [
        'techno', 'jazz', 'hip_hop', 'live', 'cocktail', 'soiree', 'concert', 'autre',
    ];

    // -------------------------------------------------------------------------
    // Abonnements
    // -------------------------------------------------------------------------

    /**
     * Abonne un utilisateur à un lieu.
     *
     * Utilise updateOrCreate pour être idempotent : si l'abonnement existe déjà,
     * met à jour les préférences de notification.
     *
     * @param  User    $user     L'utilisateur qui s'abonne.
     * @param  string  $placeId  UUID du lieu cible.
     * @param  array{notify_new_event?: bool, notify_reminder?: bool, notify_proximity?: bool}  $options
     * @return Subscription
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException  Si le lieu n'existe pas.
     */
    public function subscribeToPlace(User $user, string $placeId, array $options = []): Subscription
    {
        Place::findOrFail($placeId); // lève ModelNotFoundException si introuvable

        return Subscription::updateOrCreate(
            [
                'user_id'           => $user->id,
                'subscribable_type' => 'place',
                'subscribable_id'   => $placeId,
            ],
            [
                'notify_new_event' => $options['notify_new_event'] ?? true,
                'notify_reminder'  => $options['notify_reminder']  ?? true,
                'notify_proximity' => $options['notify_proximity'] ?? false,
            ]
        );
    }

    /**
     * Abonne un utilisateur à un type d'événement.
     *
     * @param  User    $user       L'utilisateur qui s'abonne.
     * @param  string  $eventType  Type d'événement (ex : 'techno', 'jazz').
     * @param  array   $options    Préférences de notification.
     * @return Subscription
     *
     * @throws ValidationException  Si le type d'événement n'est pas valide.
     */
    public function subscribeToEventType(User $user, string $eventType, array $options = []): Subscription
    {
        if (! in_array($eventType, self::VALID_EVENT_TYPES, true)) {
            throw ValidationException::withMessages([
                'type' => ['Invalid event type. Valid values: ' . implode(', ', self::VALID_EVENT_TYPES)],
            ]);
        }

        return Subscription::updateOrCreate(
            [
                'user_id'           => $user->id,
                'subscribable_type' => 'event_type',
                'subscribable_id'   => $eventType,
            ],
            [
                'notify_new_event' => $options['notify_new_event'] ?? true,
                'notify_reminder'  => $options['notify_reminder']  ?? true,
                'notify_proximity' => $options['notify_proximity'] ?? false,
            ]
        );
    }

    /**
     * Supprime l'abonnement d'un utilisateur à une entité donnée.
     *
     * IMPORTANT : $id est l'identifiant de la RESSOURCE (UUID du lieu ou libellé
     * du type d'événement), PAS l'ID de la ligne dans la table subscriptions.
     *
     * Exemples :
     *   unsubscribe($user, 'place', 'uuid-du-lieu')
     *   unsubscribe($user, 'event_type', 'techno')
     *
     * Routes correspondantes :
     *   DELETE /api/v1/subscriptions/place/{place_id}
     *   DELETE /api/v1/subscriptions/type/{event_type}
     *
     * @param  User    $user  L'utilisateur qui se désabonne.
     * @param  string  $type  'place' | 'event_type'
     * @param  string  $id    UUID du lieu OU libellé du type (ex: 'techno'), jamais l'ID de subscription.
     * @return void
     */
    public function unsubscribe(User $user, string $type, string $id): void
    {
        Subscription::where('user_id', $user->id)
            ->where('subscribable_type', $type)
            ->where('subscribable_id', $id)
            ->delete();
    }

    /**
     * Retourne tous les abonnements d'un utilisateur, groupés par catégorie.
     *
     * Pour les lieux : charge les données essentielles (id, name, type, logo_url).
     *
     * @param  User  $user
     * @return array{places: array, event_types: array}
     */
    public function getUserSubscriptions(User $user): array
    {
        $subscriptions = Subscription::where('user_id', $user->id)->get();

        $placeSubs = $subscriptions->where('subscribable_type', 'place');
        $typeSubs  = $subscriptions->where('subscribable_type', 'event_type');

        // Une seule requête pour tous les lieux (évite le N+1)
        $places = Place::select(['id', 'name', 'type', 'city', 'logo'])
            ->whereIn('id', $placeSubs->pluck('subscribable_id'))
            ->get()
            ->keyBy('id');

        $placesResult = $placeSubs->map(function (Subscription $sub) use ($places) {
            $place = $places->get($sub->subscribable_id);

            return [
                'subscription_id'  => $sub->id,
                'notify_new_event' => $sub->notify_new_event,
                'notify_reminder'  => $sub->notify_reminder,
                'notify_proximity' => $sub->notify_proximity,
                'place'            => $place ? [
                    'id'       => $place->id,
                    'name'     => $place->name,
                    'type'     => $place->type,
                    'city'     => $place->city,
                    'logo_url' => $place->logo_url,
                ] : null,
            ];
        })
            ->filter(fn ($item) => $item['place'] !== null)
            ->values();

        $typesResult = $typeSubs->map(fn (Subscription $sub) => [
            'subscription_id'  => $sub->id,
            'event_type'       => $sub->subscribable_id,
            'notify_new_event' => $sub->notify_new_event,
            'notify_reminder'  => $sub->notify_reminder,
            'notify_proximity' => $sub->notify_proximity,
        ])->values();

        return [
            'places'      => $placesResult,
            'event_types' => $typesResult,
        ];
    }

    // -------------------------------------------------------------------------
    // Récupération des abonnés (utilisés par NotificationService)
    // -------------------------------------------------------------------------

    /**
     * Retourne les utilisateurs abonnés à un lieu avec notify_new_event activé.
     *
     * @param  string  $placeId  UUID du lieu.
     * @return Collection<int, User>
     */
    public function getPlaceSubscribers(string $placeId): Collection
    {
        $userIds = Subscription::forPlace($placeId)
            ->where('notify_new_event', true)
            ->pluck('user_id');

        return User::whereIn('id', $userIds)->whereNotNull('fcm_token')->get();
    }

    /**
     * Retourne les utilisateurs abonnés à un type d'événement avec notify_new_event activé.
     *
     * @param  string  $eventType  ex : 'techno', 'jazz'
     * @return Collection<int, User>
     */
    public function getEventTypeSubscribers(string $eventType): Collection
    {
        $userIds = Subscription::forEventType($eventType)
            ->where('notify_new_event', true)
            ->pluck('user_id');

        return User::whereIn('id', $userIds)->whereNotNull('fcm_token')->get();
    }
}
