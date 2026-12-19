<?php

namespace App\Modules\Notifications\Controllers;

use App\Http\Controllers\BaseController;
use App\Models\User;
use App\Modules\Notifications\Models\Notification;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends BaseController
{
    public function __construct(private readonly NotificationService $notificationService)
    {
    }

    /**
     * Retourne les notifications paginées de l'utilisateur authentifié.
     *
     * GET /api/v1/notifications
     * Query param : type — filtre optionnel (new_event, reminder, proximity, system)
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $type      = $request->query('type');
        $paginator = $this->notificationService->getUserNotifications($user, $type);

        return $this->successResponse(
            $paginator->through(fn (Notification $n) => [
                'id'         => $n->id,
                'type'       => $n->type,
                'title'      => $n->title,
                'body'       => $n->body,
                'data'       => $n->data,
                'is_read'    => $n->read_at !== null,
                'read_at'    => $n->read_at?->toIso8601String(),
                'sent_at'    => $n->sent_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
            ])->toArray()
        );
    }

    /**
     * Marque une notification spécifique comme lue.
     *
     * PATCH /api/v1/notifications/{id}/read
     *
     * @param  Request  $request
     * @param  string   $id  UUID de la notification.
     * @return JsonResponse
     */
    public function markRead(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $notification = Notification::where('user_id', $user->id)->findOrFail($id);
        $notification->markAsRead();

        return $this->successResponse(null, 'Notification marked as read.');
    }

    /**
     * Marque toutes les notifications non lues comme lues.
     *
     * POST /api/v1/notifications/read-all
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function readAll(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->notificationService->markAllAsRead($user);

        return $this->successResponse(null, 'All notifications marked as read.');
    }
}
