<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\BaseController;
use App\Models\User;
use App\Modules\Auth\Requests\LoginRequest;
use App\Modules\Auth\Requests\RegisterRequest;
use App\Modules\Auth\Resources\UserResource;
use App\Modules\Auth\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends BaseController
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    // -------------------------------------------------------------------------
    // Routes publiques
    // -------------------------------------------------------------------------

    /**
     * Inscrit un nouvel utilisateur.
     *
     * POST /api/v1/auth/register
     *
     * @param  RegisterRequest  $request
     * @return JsonResponse  201 avec user + token, ou 422 si validation échoue.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return $this->createdResponse($result, 'Account created successfully.');
    }

    /**
     * Authentifie un utilisateur existant.
     *
     * POST /api/v1/auth/login
     *
     * @param  LoginRequest  $request
     * @return JsonResponse  200 avec user + token, ou 401 si identifiants invalides.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        return $this->successResponse($result, 'Login successful.');
    }

    // -------------------------------------------------------------------------
    // Routes protégées (auth:sanctum)
    // -------------------------------------------------------------------------

    /**
     * Déconnecte l'utilisateur en révoquant son token actif.
     *
     * POST /api/v1/auth/logout
     *
     * @param  Request  $request
     * @return JsonResponse  200 avec message de confirmation.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->authService->logout($user);

        return $this->successResponse(null, 'Logged out successfully.');
    }

    /**
     * Renouvelle le token Sanctum de l'utilisateur authentifié.
     *
     * POST /api/v1/auth/refresh
     *
     * @param  Request  $request
     * @return JsonResponse  200 avec le nouveau token.
     */
    public function refresh(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $result = $this->authService->refreshToken($user);

        return $this->successResponse($result, 'Token refreshed successfully.');
    }

    /**
     * Retourne le profil de l'utilisateur authentifié.
     *
     * GET /api/v1/auth/me
     *
     * @param  Request  $request
     * @return JsonResponse  200 avec les données du profil.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->successResponse(new UserResource($user));
    }

    /**
     * Met à jour le token Firebase Cloud Messaging de l'utilisateur.
     *
     * PUT /api/v1/users/fcm-token
     * Middleware : auth:sanctum
     *
     * Appelé par le client mobile à chaque démarrage de l'app ou
     * quand FCM renouvelle le token de l'appareil.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function updateFcmToken(Request $request): JsonResponse
    {
        $request->validate([
            'fcm_token' => ['required', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->update(['fcm_token' => $request->fcm_token]);

        return $this->successResponse(null, 'FCM token updated successfully.');
    }
}
