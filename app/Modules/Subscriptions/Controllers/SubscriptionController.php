<?php

namespace App\Modules\Subscriptions\Controllers;

use App\Http\Controllers\BaseController;
use App\Models\User;
use App\Modules\Subscriptions\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends BaseController
{
    public function __construct(private readonly SubscriptionService $subscriptionService)
    {
    }

    /**
     * Retourne les abonnements (lieux + types) de l'utilisateur authentifié.
     *
     * GET /api/v1/subscriptions
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $subscriptions = $this->subscriptionService->getUserSubscriptions($user);

        return $this->successResponse($subscriptions);
    }

    /**
     * Abonne l'utilisateur à un lieu.
     *
     * POST /api/v1/subscriptions/place/{id}
     * Body optionnel : notify_new_event, notify_reminder, notify_proximity (boolean)
     *
     * @param  Request  $request
     * @param  string   $id  UUID du lieu.
     * @return JsonResponse
     */
    public function subscribeToPlace(Request $request, string $id): JsonResponse
    {
        $options = $request->validate([
            'notify_new_event' => ['sometimes', 'boolean'],
            'notify_reminder'  => ['sometimes', 'boolean'],
            'notify_proximity' => ['sometimes', 'boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $subscription = $this->subscriptionService->subscribeToPlace($user, $id, $options);

        return $this->successResponse([
            'subscription_id'  => $subscription->id,
            'subscribable_type'=> 'place',
            'subscribable_id'  => $id,
            'notify_new_event' => $subscription->notify_new_event,
            'notify_reminder'  => $subscription->notify_reminder,
            'notify_proximity' => $subscription->notify_proximity,
        ], 'Subscribed to place successfully.');
    }

    /**
     * Désabonne l'utilisateur d'un lieu.
     *
     * DELETE /api/v1/subscriptions/place/{id}
     *
     * @param  Request  $request
     * @param  string   $id  UUID du lieu.
     * @return JsonResponse
     */
    public function unsubscribeFromPlace(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->subscriptionService->unsubscribe($user, 'place', $id);

        return $this->successResponse(null, 'Unsubscribed from place.');
    }

    /**
     * Abonne l'utilisateur à un type d'événement.
     *
     * POST /api/v1/subscriptions/type/{type}
     * Body optionnel : notify_new_event, notify_reminder, notify_proximity (boolean)
     *
     * @param  Request  $request
     * @param  string   $type  ex : 'techno', 'jazz'
     * @return JsonResponse
     */
    public function subscribeToType(Request $request, string $type): JsonResponse
    {
        $options = $request->validate([
            'notify_new_event' => ['sometimes', 'boolean'],
            'notify_reminder'  => ['sometimes', 'boolean'],
            'notify_proximity' => ['sometimes', 'boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $subscription = $this->subscriptionService->subscribeToEventType($user, $type, $options);

        return $this->successResponse([
            'subscription_id'  => $subscription->id,
            'subscribable_type'=> 'event_type',
            'subscribable_id'  => $type,
            'notify_new_event' => $subscription->notify_new_event,
            'notify_reminder'  => $subscription->notify_reminder,
            'notify_proximity' => $subscription->notify_proximity,
        ], 'Subscribed to event type successfully.');
    }

    /**
     * Désabonne l'utilisateur d'un type d'événement.
     *
     * DELETE /api/v1/subscriptions/type/{type}
     *
     * @param  Request  $request
     * @param  string   $type  ex : 'techno', 'jazz'
     * @return JsonResponse
     */
    public function unsubscribeFromType(Request $request, string $type): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->subscriptionService->unsubscribe($user, 'event_type', $type);

        return $this->successResponse(null, 'Unsubscribed from event type.');
    }
}
