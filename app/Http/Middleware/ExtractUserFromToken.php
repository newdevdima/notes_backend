<?php

namespace App\Http\Middleware;

use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;

class ExtractUserFromToken
{
    public function handle(Request $request, Closure $next)
    {
        // tests en local seulement : faux prof si aucun token n'est envoyé
        if (app()->environment('local') && ! $request->bearerToken()) {
            $request->attributes->set('user', [
                'id'    => 'test-user-123',
                'roles' => [config('services.keycloak.role_prof')],
            ]);

            return $next($request);
        }
        $token = $request->bearerToken();
        if (! $token) {
            return response()->json(['message' => 'Token manquant'], 401);
        }

        try {
            $key = "-----BEGIN PUBLIC KEY-----\n"
                 . wordwrap(config('services.keycloak.public_key'), 64, "\n", true)
                 . "\n-----END PUBLIC KEY-----";

            $payload = JWT::decode($token, new Key($key, 'RS256')); 
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Token invalide'], 401);
        }

        $request->attributes->set('user', [
            'id'       => $payload->sub,
            'username' => $payload->preferred_username ?? null,
            'email'    => $payload->email ?? null,
            'roles'    => $this->roles($payload),
        ]);

        return $next($request);
    }

    // rôles du realm, plus ceux du client si KEYCLOAK_CLIENT_ID est dans le .env
    private function roles(object $payload): array
    {
        $client = config('services.keycloak.client_id');

        return array_merge(
            $payload->realm_access->roles ?? [],
            $client ? ($payload->resource_access->{$client}->roles ?? []) : [],
        );
    }
}
