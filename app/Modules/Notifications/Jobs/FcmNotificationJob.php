<?php

namespace App\Modules\Notifications\Jobs;

use App\Models\User;
use App\Modules\Notifications\Models\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FirebaseNotification;

/**
 * Job d'envoi de notification push via Firebase Cloud Messaging.
 *
 * Dispatché par NotificationService::sendPushNotification().
 * S'exécute sur la queue 'notifications' pour isolation des autres jobs.
 *
 * Stratégie de retry : 3 tentatives avec délai exponentiel (10s, 60s, 180s).
 * En cas d'échec définitif, l'erreur est loggée sans faire planter la queue.
 */
class FcmNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Nombre maximum de tentatives. */
    public int $tries = 3;

    /** Timeout par tentative en secondes. */
    public int $timeout = 30;

    /**
     * @param  User          $user          Destinataire de la notification.
     * @param  Notification  $notification  Enregistrement DB associé.
     * @param  string        $title         Titre de la notification push.
     * @param  string        $body          Corps de la notification push.
     * @param  array         $data          Payload additionnel pour le client mobile.
     */
    public function __construct(
        public readonly User         $user,
        public readonly Notification $notification,
        public readonly string       $title,
        public readonly string       $body,
        public readonly array        $data = [],
    ) {
        $this->onQueue('notifications');
    }

    /**
     * Envoie la notification FCM et met à jour sent_at en cas de succès.
     *
     * Les valeurs du payload data sont converties en string (exigence FCM).
     *
     * @param  Messaging  $messaging  Service Firebase injecté par le container.
     * @return void
     *
     * @throws \Kreait\Firebase\Exception\MessagingException
     */
    public function handle(Messaging $messaging): void
    {
        $message = CloudMessage::withTarget('token', $this->user->fcm_token)
            ->withNotification(
                FirebaseNotification::create($this->title, $this->body)
            )
            ->withData($this->stringifyData($this->data));

        $messaging->send($message);

        // Marquer la notification comme envoyée
        $this->notification->update(['sent_at' => now()]);
    }

    /**
     * Délai de retry exponentiel entre les tentatives.
     * Tentative 1 : +10s, tentative 2 : +60s, tentative 3 : +180s.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 60, 180];
    }

    /**
     * Appelé après l'échec définitif (toutes les tentatives épuisées).
     * Log l'erreur sans relancer d'exception pour ne pas bloquer la queue.
     *
     * @param  \Throwable  $exception
     * @return void
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('FCM notification failed after all retries', [
            'user_id'         => $this->user->id,
            'notification_id' => $this->notification->id,
            'title'           => $this->title,
            'fcm_token_hint'  => substr((string) $this->user->fcm_token, 0, 12) . '…',
            'error'           => $exception->getMessage(),
        ]);
    }

    // -------------------------------------------------------------------------
    // Helpers privés
    // -------------------------------------------------------------------------

    /**
     * Convertit toutes les valeurs du tableau en string.
     * FCM exige que les valeurs du payload data soient des chaînes de caractères.
     *
     * @param  array  $data
     * @return array<string, string>
     */
    private function stringifyData(array $data): array
    {
        return array_map(static fn ($v) => (string) $v, $data);
    }
}
