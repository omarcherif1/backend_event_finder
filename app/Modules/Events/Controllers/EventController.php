<?php

namespace App\Modules\Events\Controllers;

use App\Http\Controllers\BaseController;
use App\Models\User;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Requests\StoreEventRequest;
use App\Modules\Events\Requests\UpdateEventRequest;
use App\Modules\Events\Resources\EventDetailResource;
use App\Modules\Events\Resources\EventResource;
use App\Modules\Events\Services\EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends BaseController
{
    public function __construct(private readonly EventService $eventService)
    {
    }

    /**
     * Liste les événements publiés avec filtres optionnels.
     *
     * GET /api/v1/events
     * Query params : lat, lng, radius, type, date, is_free, price_max, place_id, search
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'lat', 'lng', 'radius',
            'type', 'date', 'is_free', 'price_max',
            'place_id', 'search',
        ]);

        /** @var User|null $user */
        $user = $request->user();

        $paginator = $this->eventService->getEvents($filters, $user);

        return $this->successResponse(
            EventResource::collection($paginator)->response()->getData(true)
        );
    }

    /**
     * Retourne le détail complet d'un événement et incrémente ses vues.
     *
     * GET /api/v1/events/{id}
     *
     * @param  Request  $request
     * @param  string   $id
     * @return JsonResponse
     */
    public function show(Request $request, string $id): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        $event = $this->eventService->getEventById($id, $user);

        return $this->successResponse(new EventDetailResource($event));
    }

    /**
     * Crée un nouvel événement dans l'un des lieux de l'organisateur.
     *
     * POST /api/v1/events
     * Middleware : auth:sanctum
     *
     * @param  StoreEventRequest  $request
     * @return JsonResponse
     */
    public function store(StoreEventRequest $request): JsonResponse
    {
        $this->authorize('create', Event::class);

        /** @var User $user */
        $user = $request->user();

        $event = $this->eventService->createEvent($request->validated(), $user);

        return $this->createdResponse(new EventDetailResource($event), 'Event created successfully.');
    }

    /**
     * Met à jour un événement existant.
     *
     * PUT /api/v1/events/{id}
     * Middleware : auth:sanctum
     *
     * @param  UpdateEventRequest  $request
     * @param  string              $id
     * @return JsonResponse
     */
    public function update(UpdateEventRequest $request, string $id): JsonResponse
    {
        $event = Event::findOrFail($id);

        $this->authorize('update', $event);

        /** @var User $user */
        $user = $request->user();

        $updated = $this->eventService->updateEvent($event, $request->validated(), $user);

        return $this->successResponse(new EventDetailResource($updated), 'Event updated successfully.');
    }

    /**
     * Supprime un événement et ses tags associés.
     *
     * DELETE /api/v1/events/{id}
     * Middleware : auth:sanctum
     *
     * @param  Request  $request
     * @param  string   $id
     * @return JsonResponse
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $event = Event::findOrFail($id);

        $this->authorize('delete', $event);

        /** @var User $user */
        $user = $request->user();

        $this->eventService->deleteEvent($event, $user);

        return $this->successResponse(null, 'Event deleted successfully.');
    }

    /**
     * Bascule l'intérêt de l'utilisateur pour un événement.
     *
     * POST /api/v1/events/{id}/interested
     * Middleware : auth:sanctum
     *
     * @param  Request  $request
     * @param  string   $id
     * @return JsonResponse
     */
    public function interested(Request $request, string $id): JsonResponse
    {
        $event = Event::findOrFail($id);

        /** @var User $user */
        $user = $request->user();

        $count = $this->eventService->toggleInterested($event, $user);

        return $this->successResponse(
            ['interested_count' => $count],
            'Interest updated.'
        );
    }

    /**
     * Retourne les événements publiés et à venir d'un lieu spécifique.
     *
     * GET /api/v1/places/{id}/events
     *
     * @param  string  $placeId
     * @return JsonResponse
     */
    public function placeEvents(string $placeId): JsonResponse
    {
        $paginator = $this->eventService->getPlaceEvents($placeId);

        return $this->successResponse(
            EventResource::collection($paginator)->response()->getData(true)
        );
    }

    /**
     * Retourne tous les événements appartenant aux lieux de l'organisateur connecté.
     *
     * GET /api/v1/my/events
     * Middleware : auth:sanctum
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function myEvents(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $paginator = $this->eventService->getOrganizerEvents($user);

        return $this->successResponse(
            EventResource::collection($paginator)->response()->getData(true)
        );
    }
}
