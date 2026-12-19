<?php

namespace App\Exceptions;

use App\Traits\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Global exception handler for the EventFinder API.
 *
 * Intercepts all exceptions on JSON (API) requests and maps them to
 * standardized responses using the ApiResponse trait. Non-API requests
 * fall through to the default Laravel HTML error pages.
 */
class Handler extends ExceptionHandler
{
    use ApiResponse;

    /**
     * Exception types that should never be reported to log drivers.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [];

    /**
     * Input fields that are never flashed to the session on validation errors.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Render an exception into an HTTP response.
     *
     * JSON requests are handled by {@see handleApiException()}.
     * All other requests fall back to the default Laravel renderer.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable                $e
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Throwable
     */
    public function render($request, Throwable $e): Response
    {
        if ($request->expectsJson()) {
            return $this->handleApiException($request, $e);
        }

        return parent::render($request, $e);
    }

    /**
     * Map a known exception type to a standardized JSON error response.
     *
     * Handled exceptions (in priority order):
     *  - {@see ModelNotFoundException}      → 404
     *  - {@see NotFoundHttpException}        → 404  (route not found)
     *  - {@see AuthenticationException}      → 401
     *  - {@see AuthorizationException}       → 403
     *  - {@see ValidationException}          → 422
     *  - {@see ThrottleRequestsException}    → 429
     *  - Any other {@see \Throwable}         → 500
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable                $e
     * @return \Illuminate\Http\JsonResponse
     */
    private function handleApiException(Request $request, Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ModelNotFoundException => $this->notFoundResponse(
                'The requested resource was not found.'
            ),

            $e instanceof NotFoundHttpException => $this->notFoundResponse(
                'The requested endpoint does not exist.'
            ),

            $e instanceof AuthenticationException => $this->unauthorizedResponse(
                'Unauthenticated. Please log in to continue.'
            ),

            $e instanceof AuthorizationException => $this->forbiddenResponse(
                'You do not have permission to perform this action.'
            ),

            $e instanceof ValidationException => $this->validationErrorResponse(
                $e->errors(),
                'The given data was invalid.'
            ),

            $e instanceof ThrottleRequestsException => $this->errorResponse(
                'Too many requests. Please slow down.',
                [],
                429
            ),

            default => $this->handleGenericException($e),
        };
    }

    /**
     * Handle unexpected exceptions.
     *
     * In debug mode, returns full exception details (class, file, line, trace).
     * In production, returns a generic message to avoid leaking internals.
     *
     * @param  \Throwable  $e
     * @return \Illuminate\Http\JsonResponse
     */
    private function handleGenericException(Throwable $e): JsonResponse
    {
        if (config('app.debug')) {
            return $this->errorResponse(
                $e->getMessage(),
                [
                    'exception' => get_class($e),
                    'file'      => $e->getFile(),
                    'line'      => $e->getLine(),
                    'trace'     => collect($e->getTrace())->take(5)->toArray(),
                ],
                500
            );
        }

        return $this->errorResponse(
            'An unexpected error occurred. Please try again later.',
            [],
            500
        );
    }
}
