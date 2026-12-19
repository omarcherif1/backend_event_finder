<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\BaseController;
use App\Models\User;
use App\Modules\Places\Models\Place;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends BaseController
{
    /**
     * Liste les lieux en attente de vérification.
     *
     * GET /api/v1/admin/places/pending  [auth:sanctum, admin]
     */
    public function pendingPlaces(): JsonResponse
    {
        $places = Place::where('is_verified', false)
            ->active()
            ->with('user:id,name,email')
            ->withCount('events')
            ->orderByDesc('created_at')
            ->paginate(20);

        return $this->successResponse($places);
    }

    /**
     * Vérifie un lieu (marque is_verified = true).
     *
     * POST /api/v1/admin/places/{id}/verify  [auth:sanctum, admin]
     */
    public function verifyPlace(string $id): JsonResponse
    {
        $place = Place::findOrFail($id);
        $place->update(['is_verified' => true]);

        return $this->successResponse(null, 'Place verified successfully.');
    }

    /**
     * Retire la vérification d'un lieu (marque is_verified = false).
     *
     * POST /api/v1/admin/places/{id}/unverify  [auth:sanctum, admin]
     */
    public function unverifyPlace(string $id): JsonResponse
    {
        $place = Place::findOrFail($id);
        $place->update(['is_verified' => false]);

        return $this->successResponse(null, 'Place unverified successfully.');
    }

    /**
     * Liste tous les utilisateurs avec filtres optionnels.
     *
     * GET /api/v1/admin/users?role=&is_active=&search=  [auth:sanctum, admin]
     */
    public function listUsers(Request $request): JsonResponse
    {
        $users = User::query()
            ->when($request->query('role'), fn ($q, $role) => $q->where('role', $role))
            ->when($request->query('search'), function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->when($request->has('is_active'), fn ($q) => $q->where(
                'is_active',
                filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN)
            ))
            ->select(['id', 'name', 'email', 'role', 'city', 'is_active', 'created_at'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return $this->successResponse($users);
    }

    /**
     * Active ou désactive un compte utilisateur.
     *
     * PATCH /api/v1/admin/users/{id}/toggle-status  [auth:sanctum, admin]
     */
    public function toggleUserStatus(string $id): JsonResponse
    {
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return $this->errorResponse('Cannot toggle status of an admin account.', [], 422);
        }

        $user->update(['is_active' => !$user->is_active]);

        // Révoque tous les tokens actifs lors d'une désactivation de compte
        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        $status = $user->is_active ? 'activated' : 'deactivated';

        return $this->successResponse(
            ['is_active' => $user->is_active],
            "User account {$status} successfully."
        );
    }
}
