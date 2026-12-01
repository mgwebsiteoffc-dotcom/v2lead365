<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleCors
{
    /**
     * Allowed origins — add your domains or use * for widgets
     */
    protected array $allowedOrigins = ['*'];

    /**
     * Routes that need CORS (widget/form endpoints)
     */
    protected array $corsRoutes = [
        'w/*',
        'f/*/submit',
        'api/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        // Check if this route needs CORS
        if (!$this->shouldHandleCors($request)) {
            return $next($request);
        }

        // Handle preflight OPTIONS request
        if ($request->isMethod('OPTIONS')) {
            return $this->handlePreflight($request);
        }

        // Process request and add CORS headers to response
        $response = $next($request);

        return $this->addCorsHeaders($request, $response);
    }

    /**
     * Check if request matches CORS routes
     */
    protected function shouldHandleCors(Request $request): bool
    {
        foreach ($this->corsRoutes as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Handle OPTIONS preflight request
     */
    protected function handlePreflight(Request $request): Response
    {
        $response = response('', 204);

        return $this->addCorsHeaders($request, $response);
    }

    /**
     * Add CORS headers to response
     */
    protected function addCorsHeaders(Request $request, Response $response): Response
    {
        $origin = $request->header('Origin', '*');

        // These routes (public widgets/forms, token-authenticated API) never
        // rely on cookies for auth, so credentials are never needed. A
        // wildcard/reflected origin is safe only as long as this stays false —
        // combining it with Allow-Credentials would let any site make
        // authenticated cross-origin requests using a visitor's session.
        $response->headers->set('Access-Control-Allow-Origin', $origin);
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Accept, Authorization, X-Requested-With, X-CSRF-TOKEN');
        $response->headers->set('Access-Control-Max-Age', '86400');

        return $response;
    }
}