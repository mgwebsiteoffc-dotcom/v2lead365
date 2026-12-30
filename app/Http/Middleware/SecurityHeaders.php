<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security response headers.
 *
 * Public Lead365 forms:
 * - Can be embedded on any external website.
 *
 * Private application pages:
 * - Protected against cross-origin framing.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;

        // works for Forms and Widget
        
        $isPublicForm = $request->is('f/*') || $request->is('w/*');

        /*
         * Clickjacking protection.
         *
         * Public forms: Allow embedding from any domain.
         * Private pages: Allow same-origin framing only.
         */
        if ($isPublicForm) {
            // CSP frame-ancestors controls embedding.
            // X-Frame-Options SAMEORIGIN would block external websites.
            $headers->remove('X-Frame-Options');
        } else {
            $headers->set('X-Frame-Options', 'SAMEORIGIN');
        }

        // Prevent MIME type sniffing.
        $headers->set('X-Content-Type-Options', 'nosniff');

        // Control referrer information.
        $headers->set(
            'Referrer-Policy',
            'strict-origin-when-cross-origin'
        );

        // Restrict cross-domain policy files.
        $headers->set(
            'X-Permitted-Cross-Domain-Policies',
            'none'
        );

        // Cross-Origin Opener Policy.
        // 'same-origin' would cut the window.opener link of cross-origin popups, which breaks the
        // Facebook JS SDK login (Embedded Signup): the popup opens but its result never reaches the page.
        // 'same-origin-allow-popups' keeps that link for popups only.
        $headers->set(
            'Cross-Origin-Opener-Policy',
            'same-origin-allow-popups'
        );

        // Restrict browser features.
        $headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), browsing-topics=()'
        );

        // HSTS only when served over HTTPS.
        if ($request->isSecure()) {
            $headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        /*
         * Content Security Policy.
         *
         * Public forms:
         * frame-ancestors *
         *
         * Other pages:
         * frame-ancestors 'self'
         */
        if (!$headers->has('Content-Security-Policy')) {

            $frameAncestors = $isPublicForm
                ? "frame-ancestors *"
                : "frame-ancestors 'self'";

            $headers->set(
                'Content-Security-Policy',
                implode('; ', [

                    // Default source.
                    "default-src 'self'",

                    // Scripts.
                    implode(' ', [
                        "'self'", "'unsafe-inline'", "'unsafe-eval'",
                        'https://checkout.razorpay.com', 'https://cdn.razorpay.com', 'https://cdn.jsdelivr.net',
                        'https://cdn.tiny.cloud', 'https://www.googletagmanager.com', 'https://www.google-analytics.com',
                        // Meta JavaScript SDK (WhatsApp Embedded Signup loads it on the "Connect with Meta" page).
                        'https://connect.facebook.net',
                    ]),

                    // Styles.
                    "style-src 'self' 'unsafe-inline' https://fonts.bunny.net https://cdn.tiny.cloud",

                    // Fonts.
                    "font-src 'self' https://fonts.bunny.net https://cdn.tiny.cloud data:",

                    // Images.
                    "img-src 'self' data: blob: https:",

                    // API connections.
                    implode(' ', [
                        "'self'",
                        'https://cdn.razorpay.com', 'https://api.razorpay.com', 'https://lumberjack.razorpay.com', 'https://checkout.razorpay.com',
                        'https://cdn.tiny.cloud', 'https://www.google-analytics.com', 'https://*.google-analytics.com', 'https://www.googletagmanager.com',
                        // Meta JavaScript SDK (session logging + Graph calls made by the SDK itself).
                        'https://connect.facebook.net', 'https://www.facebook.com', 'https://graph.facebook.com',
                    ]),

                    // Allowed iframe sources.
                    implode(' ', [
                        "'self'", 'https://api.razorpay.com', 'https://checkout.razorpay.com',
                        // Meta JavaScript SDK talks to its login popup through a hidden facebook.com iframe.
                        'https://*.facebook.com', 'https://connect.facebook.net',
                    ]),

                    // Who can embed this page.
                    $frameAncestors,

                    // Prevent object/plugin injection.
                    "object-src 'none'",

                    // Restrict base URL.
                    "base-uri 'self'",

                    // Restrict form submission destinations.
                    "form-action 'self' https://api.razorpay.com https://checkout.razorpay.com",
                ])
            );
        }

        return $response;
    }
}
