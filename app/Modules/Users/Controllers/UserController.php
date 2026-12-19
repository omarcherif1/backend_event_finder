<?php

namespace App\Modules\Users\Controllers;

use App\Http\Controllers\BaseController;
use App\Models\User;
use App\Modules\Places\Models\Place;
use App\Modules\Places\Resources\PlaceResource;
use App\Modules\Users\Requests\UpdatePreferencesRequest;
use App\Modules\Users\Requests\UpdateProfileRequest;
use App\Modules\Users\Services\UserPreferenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Intervention\Image\Laravel\Facades\Image;

class UserController extends BaseController
{
    private const IMAGE_QUALITY   = 75;
    private const IMAGE_MAX_WIDTH = 800;
    private const IMAGE_MAX_BYTES = 256_000; // 250 KB pour les avatars

    public function __construct(private readonly UserPreferenceService $preferenceService)
    {
    }

    /**
     * Retourne le profil public d'un utilisateur.
     *
     * GET /api/v1/users/{id}
     */
    public function show(string $id): JsonResponse
    {
        $user = User::findOrFail($id);

        // Les profils de simples utilisateurs ne sont pas accessibles publiquement
        if ($user->role === 'user') {
            return $this->notFoundResponse('Organizer not found.');
        }

        $places = Place::where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        return $this->successResponse([
            'id'         => $user->id,
            'name'       => $user->name,
            'role'       => $user->role,
            'city'       => $user->city,
            'avatar_url' => $user->avatar_url,
            'created_at' => $user->created_at,
            'places'     => PlaceResource::collection($places),
        ]);
    }

    /**
     * Met à jour le profil de l'utilisateur authentifié.
     *
     * PUT /api/v1/users/profile  [auth:sanctum]
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validated();

        if (!empty($data['avatar'])) {
            $data['avatar'] = $this->compressAvatar($data['avatar']);
        } elseif (array_key_exists('avatar', $data) && $data['avatar'] === null) {
            $data['avatar'] = null;
        }

        $user->update($data);

        return $this->successResponse([
            'id'         => $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'city'       => $user->city,
            'avatar_url' => $user->avatar_url,
        ], 'Profile updated successfully.');
    }

    /**
     * Retourne les préférences de l'utilisateur authentifié.
     *
     * GET /api/v1/users/preferences  [auth:sanctum]
     */
    public function getPreferences(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->successResponse($this->preferenceService->getOrCreate($user));
    }

    /**
     * Met à jour les préférences de l'utilisateur authentifié.
     *
     * PUT /api/v1/users/preferences  [auth:sanctum]
     */
    public function updatePreferences(UpdatePreferencesRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $preferences = $this->preferenceService->update($user, $request->validated());

        return $this->successResponse($preferences, 'Preferences updated successfully.');
    }

    private function compressAvatar(string $base64): string
    {
        $base64 = preg_replace('/^data:image\/\w+;base64,/', '', $base64);
        $binary = base64_decode($base64);

        if (strlen($binary) <= self::IMAGE_MAX_BYTES) {
            return $base64;
        }

        $image = Image::read($binary);

        if ($image->width() > self::IMAGE_MAX_WIDTH) {
            $image->scaleDown(width: self::IMAGE_MAX_WIDTH);
        }

        return base64_encode((string) $image->toJpeg(self::IMAGE_QUALITY));
    }
}
