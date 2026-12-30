{{-- Floating help button (bottom right): opens the guide for the page the user is on. --}}
@php
    $helpSlug = auth()->check() ? \App\Support\HelpCenter::slugForRoute(request()->route()?->getName(), auth()->user()) : null;
    $helpHref = $helpSlug ? route('help-center.show', $helpSlug) : route('help-center.index');
    $helpLabel = $helpSlug ? 'Help for this page' : 'Help center';
@endphp
@unless (request()->routeIs('help-center.*'))
    <a href="{{ $helpHref }}" title="{{ $helpLabel }}" aria-label="{{ $helpLabel }}"
       class="fixed bottom-5 right-5 z-40 inline-flex items-center gap-2 rounded-full bg-blue-600 px-4 py-3 text-sm font-semibold text-white shadow-lg transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
        <x-icon name="help-circle" class="h-5 w-5" />
        <span class="hidden sm:inline">{{ $helpLabel }}</span>
    </a>
@endunless
