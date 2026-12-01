<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The Whatify session cookie needs SameSite=None; Secure; Partitioned to
 * survive inside the Shopify admin iframe, but those same attributes break
 * the normal top-level login flow in Chrome — a SameSite=None / Partitioned
 * session cookie set during the login POST is not returned on the following
 * request, so the user is bounced straight back to /login (redirect loop).
 *
 * This middleware is the single source of truth for those attributes: it
 * turns them ON only for /shopify/* (the embedded iframe) and forces them
 * back to first-party-safe values for every other request — even if the
 * deployment's .env set SESSION_SAME_SITE=none / SESSION_PARTITIONED_COOKIE
 * globally. Runs before \Illuminate\Session\Middleware\StartSession.
 */
class ShopifyEmbeddedSessionCookie
{
    public function handle(Request $request, Closure $next): mixed
    {
        if ($request->is('shopify/*')) {
            // Embedded in the Shopify admin iframe → cross-site cookie.
            config([
                'session.same_site' => 'none',
                'session.secure' => true,
                'session.partitioned' => true,
            ]);
        } else {
            // Top-level request (login, dashboard, Shopify OAuth redirect …).
            // Lax + unpartitioned is required for the session to persist
            // across the post-login redirect.
            config([
                'session.same_site' => 'lax',
                'session.partitioned' => false,
            ]);
        }

        return $next($request);
    }
}
