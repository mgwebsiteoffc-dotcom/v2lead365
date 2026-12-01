<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OrganizationScope
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->organization_id) {
            $user = auth()->user();
            $organization = $user->organization;

            $request->merge([
                'organization_id' => $user->organization_id,
            ]);

            // Share with views
            view()->share('currentOrganization', $organization);
            view()->share('currentUser', $user);
            view()->share('isAdmin', $user->isAdmin());
            view()->share('isManager', $user->isManager());
        }

        return $next($request);
    }
}