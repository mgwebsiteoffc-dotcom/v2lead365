<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Paid add-on gate (catalogue: Super Admin → Add-ons, fallback config('leadflow.addons')).
 * Organisations without the add-on get a "restricted" screen that explains the
 * charge and links to the marketplace where an admin can buy it online, instead
 * of a bare 403 / redirect. Usage: ->middleware('addon:whatsapp_ads')
 */
class EnsureAddonAccess
{
    public function handle(Request $request, Closure $next, string $addon): Response
    {
        $organization = $request->user()?->organization;
        $config = \App\Support\AddonCatalog::live($addon);

        if (!$organization || $config === null || $organization->hasAddon($addon)) {
            return $next($request);
        }

        $label = (string) ($config['label'] ?? ucfirst(str_replace('_', ' ', $addon)));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "{$label} is a paid add-on (₹" . number_format((float) ($config['price'] ?? 0)) . "/" . ($config['period'] ?? 'month') . "). Buy it from the Add-ons marketplace..",
                'addon' => ['key' => $addon] + $config,
            ], 403);
        }

        $requestedAt = $organization->addonRequestedAt($addon);

        return response()->view('whatsapp.ads.restricted', [
            'addon' => ['key' => $addon] + $config,
            'organization' => $organization,
            'canRequest' => $request->user()->role === 'admin',
            'requestedAt' => $requestedAt,
            'billingUrl' => $request->user()->role === 'admin' && \Illuminate\Support\Facades\Route::has('billing.index') ? route('billing.index') : null,
            'requestUrl' => route('whatsapp-ads.request-addon'),
            'supportUrl' => \Illuminate\Support\Facades\Route::has('support.index') ? route('support.index') : null,
            'backUrl' => route('dashboard'),
        ]);
    }
}
