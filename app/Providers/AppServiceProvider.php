<?php

namespace App\Providers;

use App\Exceptions\Handler;
use App\Modules\Events\Models\Event;
use App\Modules\Places\Models\Place;
use App\Policies\EventPolicy;
use App\Policies\PlacePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * Binds the custom exception handler so that all exceptions — including
     * those thrown outside of controllers — are rendered through the
     * standardized ApiResponse format defined in App\Exceptions\Handler.
     */
    public function register(): void
    {
        $this->app->singleton(ExceptionHandler::class, Handler::class);
    }

    /**
     * Bootstrap any application services.
     *
     * Enregistre les policies des modèles modulaires qui ne suivent pas
     * la convention de nommage auto-découverte de Laravel
     * (ex : App\Modules\Places\Models\Place → App\Policies\PlacePolicy).
     */
    public function boot(): void
    {
        Gate::policy(Place::class, PlacePolicy::class);
        Gate::policy(Event::class, EventPolicy::class);

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        // Visiteurs non authentifiés : 60 req/min par IP
        RateLimiter::for('api-guest', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        // Utilisateurs authentifiés : 120 req/min par utilisateur
        RateLimiter::for('api-auth', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?? $request->ip());
        });

        // Opérations d'écriture organizer : 30 req/min par utilisateur
        RateLimiter::for('api-organizer-write', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?? $request->ip());
        });
    }
}
