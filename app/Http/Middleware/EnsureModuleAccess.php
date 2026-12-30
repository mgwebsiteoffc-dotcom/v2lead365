<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Module-based access (config('leadflow.modules') + Settings → Team access).
 * Usage: ->middleware('module:tasks'). Members without the module get a clear
 * message instead of a blank page; JSON requests get a 403.
 */
class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();

        if ($user && $user->canAccessModule($module)) {
            return $next($request);
        }

        $label = (string) config("leadflow.modules.{$module}.label", ucfirst(str_replace('_', ' ', $module)));

        // Module sold as a marketplace add-on and not bought (nor included in the plan) → point to the marketplace.
        if (($addonKey = \App\Support\AddonCatalog::moduleGate($module)) !== null && $organization = $user?->organization) {
            $addon = \App\Support\AddonCatalog::get($addonKey);
            $price = '₹' . number_format((float) ($addon['price'] ?? 0)) . '/' . ($addon['period'] ?? 'month');

            if ($request->expectsJson()) {
                return response()->json(['message' => "{$label} is a paid add-on ({$price}). Buy it from the Add-ons marketplace.", 'addon' => $addonKey], 403);
            }

            return redirect()->to(route('marketplace.index') . '#' . $addonKey)->with('error', "{$label} is a paid add-on ({$price}). Buy it once and it unlocks on your workspace.");
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => "You don't have access to {$label}. Ask your workspace admin to enable it under Settings → Team access."], 403);
        }

        return redirect()->route('dashboard')->with('error', "You don't have access to {$label}. Ask your workspace admin to enable it under Settings → Team access.");
    }
}
