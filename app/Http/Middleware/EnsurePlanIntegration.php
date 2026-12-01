<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks an integration route unless the organization's plan includes it.
 * Usage: ->middleware('plan.integration:meta')  (or `portal` to use the {portal} route parameter)
 */
class EnsurePlanIntegration
{
    public function handle(Request $request, Closure $next, string $integration): Response
    {
        if ($integration === 'portal') {
            $integration = (string) $request->route('portal');
        }

        $org = $request->user()?->organization;

        if ($org && !$org->hasIntegration($integration)) {
            $label = config("leadflow.plan_integrations.{$integration}.label", ucfirst($integration));
            $message = "Your current plan does not include the {$label} integration. Upgrade your plan to use it.";

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            return redirect()->route($request->user()->role === 'admin' ? 'billing.index' : 'dashboard')
                ->with('error', $message);
        }

        return $next($request);
    }
}
