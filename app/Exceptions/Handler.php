<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (Throwable $e) {
            return $this->handleApiException($e);
        });
    }

    private function handleApiException(Throwable $e): JsonResponse
    {
        $statusCode = 500;
        $errorCode = 'INTERNAL_ERROR';
        $message = 'Internal server error';
        $details = null;

        if ($e instanceof ValidationException) {
            $statusCode = 422;
            $errorCode = 'VALIDATION_ERROR';
            $message = 'Validation failed';
            $details = ['validation' => $e->errors()];
        } elseif ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            $statusCode = 404;
            $errorCode = 'RESOURCE_NOT_FOUND';
            $message = 'Requested resource not found';
        } elseif ($e instanceof AuthenticationException) {
            $statusCode = 401;
            $errorCode = 'AUTH_TOKEN_INVALID';
            $message = 'Invalid or expired token';
        } elseif ($e instanceof \DomainException) {
            $statusCode = 422;
            $errorCode = 'VALIDATION_ERROR';
            $message = $e->getMessage();
        } elseif ($e instanceof HttpException) {
            $statusCode = $e->getStatusCode();
            $errorCode = match ($statusCode) {
                401 => 'AUTH_TOKEN_INVALID',
                403 => 'FORBIDDEN',
                404 => 'RESOURCE_NOT_FOUND',
                409 => 'CONFLICT',
                429 => 'RATE_LIMIT_EXCEEDED',
                default => 'HTTP_ERROR',
            };
            $message = $e->getMessage() ?: 'HTTP Error';
        }

        if (config('app.debug')) {
            $details['debug'] = [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ];
        }

        $response = [
            'error' => array_filter([
                'code' => $errorCode,
                'message' => $message,
                'details' => $details['debug'] ?? null,
                'validation' => $details['validation'] ?? null,
                'trace_id' => (string) \Illuminate\Support\Str::uuid(),
            ]),
            'meta' => [
                'timestamp' => now()->toIso8601String(),
            ],
        ];

        return response()->json($response, $statusCode);
    }
}
