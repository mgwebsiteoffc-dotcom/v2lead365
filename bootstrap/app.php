<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->prefix('super-admin')
                ->group(base_path('routes/super-admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {

        // Trust X-Forwarded-* headers from any proxy in front of the app
        // (Cloudflare, nginx, a load balancer, cloudflared tunnels, etc.) so
        // Laravel knows the original request was HTTPS even though the proxy
        // talks to this app over plain HTTP. Without this, asset()/route()
        // generate http:// URLs on an https:// page, triggering mixed-content
        // errors in the browser console.
        $middleware->trustProxies(at: '*');

         // Global middleware — runs on ALL requests BEFORE everything else
        $middleware->prepend([
            \App\Http\Middleware\HandleCors::class,
        ]);
        // Register aliases
        $middleware->alias([
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'onboarded' => \App\Http\Middleware\EnsureOnboarded::class,
            'org.active' => \App\Http\Middleware\EnsureOrganizationActive::class,
            'role' => \App\Http\Middleware\CheckRole::class,
            'org.scope' => \App\Http\Middleware\OrganizationScope::class,
            'super.admin' => \App\Http\Middleware\SuperAdminAuth::class,
            'plan.integration' => \App\Http\Middleware\EnsurePlanIntegration::class,
            'addon' => \App\Http\Middleware\EnsureAddonAccess::class,
            'module' => \App\Http\Middleware\EnsureModuleAccess::class,
            'api.token' => \App\Http\Middleware\ApiTokenAuth::class,
        ]);

        // Append to web middleware group
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\OrganizationScope::class,
        ]);

        // CSRF exceptions
        $middleware->validateCsrfTokens(except: [
            'webhook/*',
            'w/*/submit',
            'w/*/impression',
            'f/*/submit',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();