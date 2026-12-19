<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Force JSON responses on all API requests.
 *
 * Sets the Accept header to application/json so that Laravel's exception
 * handler always returns JSON instead of HTML, even when the client does
 * not explicitly send the header (e.g. cURL without -H "Accept: application/json").
 */
class ForceJsonResponse
{
    /**
     * Handle an incoming request.
     *
     * Overrides the Accept header with application/json before the request
     * reaches any controller or middleware downstream.
     *
     * @param  \Illuminate\Http\Request  $request  The incoming HTTP request.
     * @param  \Closure(\Illuminate\Http\Request): \Symfony\Component\HttpFoundation\Response  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
