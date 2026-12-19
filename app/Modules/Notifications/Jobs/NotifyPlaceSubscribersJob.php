<?php

namespace App\Modules\Notifications\Jobs;

use App\Modules\Events\Models\Event;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job déclenché lors de la publication d'un événement.
 *
 * Notifie :
 *  1. Les abonnés du lieu parent de l'événement.
 *  2. Les abonnés du type de l'événement (ex : tous les fans de 'techno').
 *
 * S'exécute sur la queue 'events' pour ne pas bloquer les notifications directes.
 */
class NotifyPlaceSubscribersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 60;

    /**
     * @param  Event  $event  L'événement nouvellement publié.
     */
    public function __construct(public readonly Event $event)
    {
        $this->onQueue('events');
    }

    /**
     * Notifie les abonnés du lieu et du type d'événement.
     *
     * @param  NotificationService  $notificationService
     * @return void
     */
    public function handle(NotificationService $notificationService): void
    {
        $notificationService->notifyPlaceSubscribers($this->event);
        $notificationService->notifyEventTypeSubscribers($this->event);
    }

    /**
     * Log l'échec sans faire planter la queue.
     *
     * @param  \Throwable  $exception
     * @return void
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('NotifyPlaceSubscribersJob failed', [
            'event_id' => $this->event->id,
            'error'    => $exception->getMessage(),
        ]);
    }
}
