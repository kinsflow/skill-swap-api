<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    protected function redirectTo(Request $request): ?string
    {
        return null;
    }

    protected function unauthenticated($request, array $guards): void
    {
        abort(response()->json([
            'error' => [
                'code' => 'AUTH_TOKEN_MISSING',
                'message' => 'Authorization header is required',
            ],
            'meta' => [
                'timestamp' => now()->toIso8601String(),
            ],
        ], 401));
    }
}
