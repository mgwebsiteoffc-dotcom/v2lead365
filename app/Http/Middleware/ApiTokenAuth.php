<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next, string $permission = '*'): Response
    {
        $token = $this->extractToken($request);

        if (!$token) {
            return response()->json([
                'success' => false,
                'error' => 'API token is required.',
                'code' => 'MISSING_TOKEN',
            ], 401);
        }

        $apiToken = ApiToken::where('token', $token)
            ->where('is_active', true)
            ->first();

        if (!$apiToken) {
            return response()->json([
                'success' => false,
                'error' => 'Invalid or inactive API token.',
                'code' => 'INVALID_TOKEN',
            ], 401);
        }

        if ($apiToken->isExpired()) {
            return response()->json([
                'success' => false,
                'error' => 'API token has expired.',
                'code' => 'EXPIRED_TOKEN',
            ], 401);
        }

        if ($permission !== '*' && !$apiToken->hasPermission($permission)) {
            return response()->json([
                'success' => false,
                'error' => 'Insufficient permissions.',
                'code' => 'FORBIDDEN',
            ], 403);
        }

        if ($apiToken->organization && !$apiToken->organization->hasIntegration('api')) {
            return response()->json([
                'success' => false,
                'error' => 'API access is not included in your current plan.',
                'code' => 'PLAN_RESTRICTED',
            ], 403);
        }

        // Update last used
        $apiToken->update(['last_used_at' => now()]);

        // Set on request
        $request->merge(['api_token' => $apiToken]);
        $request->setUserResolver(fn() => $apiToken->user);

        // Share organization scope
        app()->instance('current_organization', $apiToken->organization);
        app()->instance('current_api_token', $apiToken);

        return $next($request);
    }

    protected function extractToken(Request $request): ?string
    {
        $authHeader = $request->header('Authorization');

        if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
            return substr($authHeader, 7);
        }

        return $request->query('api_token') ?? $request->input('api_token');
    }
}