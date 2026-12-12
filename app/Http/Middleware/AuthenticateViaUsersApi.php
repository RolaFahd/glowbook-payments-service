<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validates the bearer token by asking the Users service (GET /api/me).
 * Payments never touches users_db: it only keeps the user's id and role for this request.
 */
class AuthenticateViaUsersApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(5)
                ->get(rtrim(config('services.users.url'), '/') . '/api/me');
        } catch (ConnectionException) {
            return response()->json(['message' => 'Users service is unavailable.'], 503);
        }

        if (in_array($response->status(), [401, 403], true)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($response->failed()) {
            return response()->json(['message' => 'Users service is unavailable.'], 503);
        }

        $user = $response->json('data', $response->json());

        if (! isset($user['id'], $user['role'])) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $request->attributes->set('auth_id', (int) $user['id']);
        $request->attributes->set('auth_role', strtolower($user['role']));

        return $next($request);
    }
}
