<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vérifie que l'utilisateur authentifié a le rôle 'admin'.
 *
 * À utiliser après le middleware auth:sanctum (l'utilisateur doit être connecté).
 * Retourne 403 avec le format ApiResponse standardisé si le rôle est insuffisant.
 *
 * Alias : 'admin' (enregistré dans bootstrap/app.php)
 */
class EnsureUserIsAdmin
{
    use ApiResponse;

    /**
     * @param  Request  $request
     * @param  Closure  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'admin' || ! $request->user()?->is_active) {
            return $this->forbiddenResponse('Admin access required.');
        }

        return $next($request);
    }
}
