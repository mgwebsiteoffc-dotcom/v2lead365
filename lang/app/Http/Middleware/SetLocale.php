<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('languages.supported', ['en' => []]));
        $locale = 'en';

        // 1. Check URL prefix (/hi/..., /ta/..., etc.)
        $segments = $request->segments();
        if (!empty($segments) && in_array($segments[0], $supported)) {
            $locale = $segments[0];
        }

        // 2. Check query param (?lang=hi)
        if ($request->has('lang') && in_array($request->query('lang'), $supported)) {
            $locale = $request->query('lang');
            session(['locale' => $locale]);
        }

        // 3. Check session
        if (session('locale') && in_array(session('locale'), $supported)) {
            $locale = session('locale');
        }

        // 4. Check cookie
        if ($request->cookie('locale') && in_array($request->cookie('locale'), $supported)) {
            $locale = $request->cookie('locale');
        }

        App::setLocale($locale);

        view()->share('currentLocale', $locale);
        view()->share('supportedLanguages', config('languages.supported'));

        return $next($request);
    }
}