<?php

namespace App\Modules\Places\Controllers;

use App\Http\Controllers\BaseController;
use App\Models\User;
use App\Modules\Places\Models\Place;
use App\Modules\Places\Requests\StorePlaceRequest;
use App\Modules\Places\Requests\UpdatePlaceRequest;
use App\Modules\Places\Resources\PlaceDetailResource;
use App\Modules\Places\Resources\PlaceResource;
use App\Modules\Places\Services\PlaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlaceController extends BaseController
{
    public function __construct(private readonly PlaceService $placeService)
    {
    }

    /**
     * Liste les lieux actifs avec filtres optionnels.
     *
     * GET /api/v1/places
     * Paramètres query : lat, lng (optionnels), radius (km, défaut 10), type, city, is_verified
     *
     * Si lat+lng fournis → tri par distance (Haversine).
     * Sinon → tri par created_at DESC, filtrable par city.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Passer null quand le paramètre est absent (évite 0,0 = océan Atlantique)
        $lat    = $request->query('lat') !== null ? (float) $request->query('lat') : null;
        $lng    = $request->query('lng') !== null ? (float) $request->query('lng') : null;
        $radius = $request->query('radius') !== null ? (float) $request->query('radius') : null;

        $filters = $request->only(['type', 'city', 'is_verified']);

        $paginator = $this->placeService->getPlacesNearby($lat, $lng, $radius, $filters);

        return $this->successResponse(
            PlaceResource::collection($paginator)->response()->getData(true)
        );
    }

    /**
     * Retourne le détail complet d'un lieu avec ses événements à venir.
     *
     * GET /api/v1/places/{id}
     *
     * @param  string  $id  UUID du lieu.
     * @return JsonResponse
     */
    public function show(Request $request, string $id): JsonResponse
    {
        /** @var \App\Models\User|null $user */
        $user  = $request->user();
        $place = $this->placeService->getPlaceById($id, $user);

        return $this->successResponse(new PlaceDetailResource($place));
    }

    /**
     * Crée un nouveau lieu pour l'organisateur authentifié.
     *
     * POST /api/v1/places
     * Middleware : auth:sanctum
     *
     * @param  StorePlaceRequest  $request
     * @return JsonResponse
     */
    public function store(StorePlaceRequest $request): JsonResponse
    {
        $this->authorize('create', Place::class);

        /** @var User $user */
        $user = $request->user();

        $place = $this->placeService->createPlace($request->validated(), $user);

        return $this->createdResponse(new PlaceDetailResource($place), 'Place created successfully.');
    }

    /**
     * Met à jour un lieu existant.
     *
     * PUT /api/v1/places/{id}
     * Middleware : auth:sanctum
     *
     * @param  UpdatePlaceRequest  $request
     * @param  string              $id       UUID du lieu.
     * @return JsonResponse
     */
    public function update(UpdatePlaceRequest $request, string $id): JsonResponse
    {
        $place = Place::findOrFail($id);

        $this->authorize('update', $place);

        /** @var User $user */
        $user = $request->user();

        $updated = $this->placeService->updatePlace($place, $request->validated(), $user);

        return $this->successResponse(new PlaceDetailResource($updated), 'Place updated successfully.');
    }

    /**
     * Supprime un lieu et ses événements associés (cascade).
     *
     * DELETE /api/v1/places/{id}
     * Middleware : auth:sanctum
     *
     * @param  Request  $request
     * @param  string   $id       UUID du lieu.
     * @return JsonResponse
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $place = Place::findOrFail($id);

        $this->authorize('delete', $place);

        /** @var User $user */
        $user = $request->user();

        $this->placeService->deletePlace($place, $user);

        return $this->successResponse(null, 'Place deleted successfully.');
    }

    /**
     * Retourne tous les lieux appartenant à l'organisateur authentifié.
     *
     * GET /api/v1/my/places
     * Middleware : auth:sanctum
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function myPlaces(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $places = $this->placeService->getOrganizerPlaces($user);

        return $this->successResponse(PlaceResource::collection($places));
    }
}
