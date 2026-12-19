<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    /**
     * Return a generic success JSON response.
     *
     * @param  mixed       $data    Payload to include in the response.
     * @param  string      $message Human-readable message.
     * @param  int         $code    HTTP status code (2xx).
     */
    protected function successResponse(mixed $data = null, string $message = 'Success', int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
            'errors'  => null,
        ], $code);
    }

    /**
     * Return a 201 Created JSON response.
     *
     * @param  mixed   $data    Newly created resource.
     * @param  string  $message Human-readable message.
     */
    protected function createdResponse(mixed $data = null, string $message = 'Created'): JsonResponse
    {
        return $this->successResponse($data, $message, 201);
    }

    /**
     * Return a generic error JSON response.
     *
     * @param  string  $message Human-readable error message.
     * @param  array   $errors  Optional map of field-level or contextual errors.
     * @param  int     $code    HTTP status code (4xx / 5xx).
     */
    protected function errorResponse(string $message, array $errors = [], int $code = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data'    => null,
            'errors'  => empty($errors) ? null : $errors,
        ], $code);
    }

    /**
     * Return a 404 Not Found JSON response.
     *
     * @param  string  $message Human-readable message.
     */
    protected function notFoundResponse(string $message = 'Resource not found'): JsonResponse
    {
        return $this->errorResponse($message, [], 404);
    }

    /**
     * Return a 401 Unauthorized JSON response.
     *
     * @param  string  $message Human-readable message.
     */
    protected function unauthorizedResponse(string $message = 'Unauthorized'): JsonResponse
    {
        return $this->errorResponse($message, [], 401);
    }

    /**
     * Return a 403 Forbidden JSON response.
     *
     * @param  string  $message Human-readable message.
     */
    protected function forbiddenResponse(string $message = 'Forbidden'): JsonResponse
    {
        return $this->errorResponse($message, [], 403);
    }

    /**
     * Return a 422 Validation Error JSON response.
     *
     * @param  array   $errors  Map of field names to their validation error messages.
     * @param  string  $message Human-readable message.
     */
    protected function validationErrorResponse(array $errors, string $message = 'Validation failed'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data'    => null,
            'errors'  => $errors,
        ], 422);
    }
}
