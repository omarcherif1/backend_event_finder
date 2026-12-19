<?php

use App\Modules\Admin\Controllers\AdminController;
use App\Modules\Auth\Controllers\AuthController;
use App\Modules\Events\Controllers\EventController;
use App\Modules\Notifications\Controllers\NotificationController;
use App\Modules\Places\Controllers\PlaceController;
use App\Modules\Subscriptions\Controllers\SubscriptionController;
use App\Modules\Users\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — EventFinder v1
|--------------------------------------------------------------------------
| Préfixe : /api (bootstrap/app.php)
| Middleware global : ForceJsonResponse (toujours JSON, même les erreurs)
|
| Throttle :
|   api-guest           → 60 req/min par IP   (routes publiques)
|   api-auth            → 120 req/min par user (routes authentifiées)
|   api-organizer-write → 30 req/min par user  (écritures organisateur)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // -----------------------------------------------------------------------
    // Health check — GET /api/v1/health
    // -----------------------------------------------------------------------
    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'message' => 'EventFinder API is running.',
            'data'    => ['version' => '1.0.0', 'timestamp' => now()->toIso8601String()],
            'errors'  => null,
        ]);
    });

    // -----------------------------------------------------------------------
    // Auth — /api/v1/auth  (throttle guest pour register/login)
    // -----------------------------------------------------------------------
    Route::prefix('auth')->group(function () {

        Route::middleware('throttle:api-guest')->group(function () {
            Route::post('/register', [AuthController::class, 'register']);
            Route::post('/login',    [AuthController::class, 'login']);
        });

        Route::middleware(['auth:sanctum', 'throttle:api-auth'])->group(function () {
            Route::post('/logout',  [AuthController::class, 'logout']);
            Route::post('/refresh', [AuthController::class, 'refresh']);
            Route::get('/me',       [AuthController::class, 'me']);
        });
    });

    // -----------------------------------------------------------------------
    // Places — lecture publique  [throttle:api-guest]
    // -----------------------------------------------------------------------
    Route::middleware('throttle:api-guest')->group(function () {
        Route::get('/places',             [PlaceController::class, 'index']);
        Route::get('/places/{id}',        [PlaceController::class, 'show']);
        Route::get('/places/{id}/events', [EventController::class, 'placeEvents']);
    });

    // -----------------------------------------------------------------------
    // Places — écritures organisateur  [auth:sanctum, throttle:api-organizer-write]
    // -----------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'throttle:api-organizer-write'])->group(function () {
        Route::post('/places',        [PlaceController::class, 'store']);
        Route::put('/places/{id}',    [PlaceController::class, 'update']);
        Route::delete('/places/{id}', [PlaceController::class, 'destroy']);
    });

    // -----------------------------------------------------------------------
    // Events — lecture publique  [throttle:api-guest]
    // -----------------------------------------------------------------------
    Route::middleware('throttle:api-guest')->group(function () {
        Route::get('/events',      [EventController::class, 'index']);
        Route::get('/events/{id}', [EventController::class, 'show']);
    });

    // -----------------------------------------------------------------------
    // Events — écritures organisateur  [auth:sanctum, throttle:api-organizer-write]
    // -----------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'throttle:api-organizer-write'])->group(function () {
        Route::post('/events',        [EventController::class, 'store']);
        Route::put('/events/{id}',    [EventController::class, 'update']);
        Route::delete('/events/{id}', [EventController::class, 'destroy']);
    });

    // -----------------------------------------------------------------------
    // Events — actions utilisateur  [auth:sanctum, throttle:api-auth]
    // -----------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'throttle:api-auth'])->group(function () {
        Route::post('/events/{id}/interested', [EventController::class, 'interested']);
    });

    // -----------------------------------------------------------------------
    // Users — profil public  [throttle:api-guest]
    // IMPORTANT : déclarer AVANT /users/{id} pour éviter le conflit wildcard
    // -----------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'throttle:api-auth'])->group(function () {
        Route::put('/users/profile',      [UserController::class, 'updateProfile']);
        Route::get('/users/preferences',  [UserController::class, 'getPreferences']);
        Route::put('/users/preferences',  [UserController::class, 'updatePreferences']);
        Route::put('/users/fcm-token',    [AuthController::class, 'updateFcmToken']);
    });

    // GET /users/{id} — profil public (après les routes spécifiques)
    Route::middleware('throttle:api-guest')->group(function () {
        Route::get('/users/{id}', [UserController::class, 'show']);
    });

    // -----------------------------------------------------------------------
    // Subscriptions — [auth:sanctum, throttle:api-auth]
    // -----------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'throttle:api-auth'])->group(function () {
        Route::get('/subscriptions',                [SubscriptionController::class, 'index']);
        Route::post('/subscriptions/place/{id}',    [SubscriptionController::class, 'subscribeToPlace']);
        Route::delete('/subscriptions/place/{id}',  [SubscriptionController::class, 'unsubscribeFromPlace']);
        Route::post('/subscriptions/type/{type}',   [SubscriptionController::class, 'subscribeToType']);
        Route::delete('/subscriptions/type/{type}', [SubscriptionController::class, 'unsubscribeFromType']);
    });

    // -----------------------------------------------------------------------
    // Notifications — [auth:sanctum, throttle:api-auth]
    // -----------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'throttle:api-auth'])->group(function () {
        Route::get('/notifications',             [NotificationController::class, 'index']);
        Route::post('/notifications/read-all',   [NotificationController::class, 'readAll']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    });

    // -----------------------------------------------------------------------
    // My — raccourcis organisateur  [auth:sanctum, throttle:api-auth]
    // -----------------------------------------------------------------------
    Route::middleware(['auth:sanctum', 'throttle:api-auth'])->prefix('my')->group(function () {
        Route::get('/places', [PlaceController::class, 'myPlaces']);
        Route::get('/events', [EventController::class, 'myEvents']);
    });

    // -----------------------------------------------------------------------
    // Admin — [auth:sanctum, admin, throttle:api-auth]
    // -----------------------------------------------------------------------
    Route::prefix('admin')
        ->middleware(['auth:sanctum', 'admin', 'throttle:api-auth'])
        ->group(function () {
            Route::get('/places/pending',              [AdminController::class, 'pendingPlaces']);
            Route::post('/places/{id}/verify',         [AdminController::class, 'verifyPlace']);
            Route::post('/places/{id}/unverify',       [AdminController::class, 'unverifyPlace']);
            Route::get('/users',                       [AdminController::class, 'listUsers']);
            Route::patch('/users/{id}/toggle-status',  [AdminController::class, 'toggleUserStatus']);
        });
});
