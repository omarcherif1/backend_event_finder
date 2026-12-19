<?php

namespace App\Modules\Notifications\Services;

use App\Models\User;
use App\Modules\Events\Models\Event;
use App\Modules\Notifications\Jobs\FcmNotificationJob;
use App\Modules\Notifications\Models\Notification;
use App\Modules\Subscriptions\Services\SubscriptionService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class NotificationService
{
    public function __construct(private readonly SubscriptionService $subscriptionService)
    {
    }

    // -------------------------------------------------------------------------
    // Envoi
    // -------------------------------------------------------------------------

    /**
     * Enregistre une notification en base et dispatche un job FCM asynchrone.
     *
     * Si l'utilisateur n'a pas de fcm_token, la notification est tout de même
     * enregistrée en base (pour l'historique in-app) mais aucun push n'est envoyé.
     *
     * @param  User    $user   Destinataire.
     * @param  string  $title  Titre de la notification.
     * @param  string  $body   Corps du message.
     * @param  array   $data   Payload additionnel : type, event_id, place_id, deep_link…
     * @return void
     */
    public function sendPushNotification(User $user, string $title, string $body, array $data = []): void
    {
        // Enregistrement immédiat en base (historique in-app)
        $notification = Notification::create([
            'user_id' => $user->id,
            'type'    => $data['type'] ?? 'system',
            'title'   => $title,
            'body'    => $body,
            'data'    => $data,
        ]);

        // Envoi FCM uniquement si l'utilisateur a un token
        if ($user->fcm_token) {
            FcmNotificationJob::dispatch($user, $notification, $title, $body, $data);
        }
    }

    /**
     * Dispatche un job FCM pour chaque utilisateur de la collection.
     *
     * Seuls les utilisateurs ayant un fcm_token reçoivent le push.
     * La notification est tout de même enregistrée pour tous en base.
     *
     * @param  Collection<int, User>  $users
     * @param  string                 $title
     * @param  string                 $body
     * @param  array                  $data
     * @return void
     */
    public function sendToMultipleUsers(Collection $users, string $title, string $body, array $data = []): void
    {
        foreach ($users as $user) {
            $this->sendPushNotification($user, $title, $body, $data);
        }
    }

    /**
     * Notifie tous les abonnés du lieu parent d'un événement.
     *
     * Message : "{place->name} a ajouté un événement : {event->title}"
     * Payload data : type=new_event, event_id, place_id, deep_link.
     *
     * @param  Event  $event  L'événement nouvellement publié.
     * @return void
     */
    public function notifyPlaceSubscribers(Event $event): void
    {
        $place = $event->place ?? $event->load('place')->place;

        if (! $place) {
            return;
        }

        $subscribers = $this->subscriptionService->getPlaceSubscribers($place->id);

        if ($subscribers->isEmpty()) {
            return;
        }

        $title = $place->name . ' a ajouté un événement';
        $body  = $event->title;

        $data = [
            'type'     => 'new_event',
            'event_id' => $event->id,
            'place_id' => $place->id,
        ];

        $this->sendToMultipleUsers($subscribers, $title, $body, $data);
    }

    /**
     * Notifie tous les abonnés du type d'événement.
     *
     * Message : "Nouvel événement {type} : {event->title} chez {place->name}"
     *
     * @param  Event  $event  L'événement nouvellement publié.
     * @return void
     */
    public function notifyEventTypeSubscribers(Event $event): void
    {
        $place       = $event->place ?? $event->load('place')->place;
        $subscribers = $this->subscriptionService->getEventTypeSubscribers($event->type);

        if ($subscribers->isEmpty()) {
            return;
        }

        $placeName = $place?->name ?? 'un lieu';
        $title     = 'Nouvel événement ' . $event->type;
        $body      = "{$event->title} chez {$placeName}";

        $data = [
            'type'       => 'new_event',
            'event_id'   => $event->id,
            'place_id'   => $event->place_id,
            'event_type' => $event->type,
        ];

        $this->sendToMultipleUsers($subscribers, $title, $body, $data);
    }

    // -------------------------------------------------------------------------
    // Lecture
    // -------------------------------------------------------------------------

    /**
     * Retourne les notifications d'un utilisateur, paginées par 20.
     *
     * @param  User         $user  L'utilisateur authentifié.
     * @param  string|null  $type  Filtre optionnel par type.
     * @return LengthAwarePaginator<Notification>
     */
    public function getUserNotifications(User $user, ?string $type = null): LengthAwarePaginator
    {
        return Notification::where('user_id', $user->id)
            ->when($type, fn ($q, $t) => $q->byType($t))
            ->orderByDesc('created_at')
            ->paginate(20);
    }

    /**
     * Marque toutes les notifications non lues d'un utilisateur comme lues.
     *
     * @param  User  $user
     * @return void
     */
    public function markAllAsRead(User $user): void
    {
        Notification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
