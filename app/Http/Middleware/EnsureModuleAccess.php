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

        if ($request->expectsJson()) {
            return response()->json(['message' => "You don't have access to {$label}. Ask your workspace admin to enable it under Settings → Team access."], 403);
        }

        return redirect()->route('dashboard')->with('error', "You don't have access to {$label}. Ask your workspace admin to enable it under Settings → Team access.");
    }
}
