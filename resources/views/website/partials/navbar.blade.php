@php
    $navLinks = [
        ['route' => 'website.features', 'label' => 'Features'],
        ['route' => 'website.industries', 'label' => 'Industries'],
        ['route' => 'blog.index', 'label' => 'Blog'],
        ['route' => 'website.cities', 'label' => 'Cities'],
        ['route' => 'website.pricing', 'label' => 'Pricing'],
        ['route' => 'website.contact', 'label' => 'Contact'],
    ];
@endphp

<div class="ld-site" x-data="{ mobileOpen: false }">
    <div class="announce">
        Trusted by 500+ Indian businesses —
        <a href="{{ $trialUrl }}">{{ $siteTrial ? 'Start your ' . $trialPriceLabel . ' ' . $siteTrial->name . ' trial today →' : 'Book a free demo today →' }}</a>
    </div>

    <header id="ldHeader">
        <div class="nav-wrap">
            <a class="logo" href="{{ route('website.home') }}">
                <img src="{{ asset('images/logo.png') }}" alt="Lead365" style="height:36px;width:auto;display:block">
            </a>

            <nav class="links">
                @foreach($navLinks as $item)
                    <a href="{{ route($item['route']) }}"
                       style="{{ request()->routeIs($item['route'] . '*') ? 'color:var(--green-950)' : '' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="nav-cta">
                @auth
                    <a class="btn btn-ghost nav-small" href="{{ route('dashboard') }}">{{ __('website.nav.dashboard') }}</a>
                @else
                    <a class="btn btn-ghost nav-small" href="{{ route('login') }}">{{ __('website.nav.login') }}</a>
                @endauth

                <a class="btn btn-lime nav-small" href="{{ $trialUrl }}">
                    {{ $trialCta }} <span class="arrow">→</span>
                </a>

                <button class="hamburger" @click="mobileOpen = true" aria-label="Open menu">☰</button>
            </div>
        </div>
    </header>

    <div class="mobile-menu" :class="{ open: mobileOpen }">
        <button class="mm-close" @click="mobileOpen = false" aria-label="Close menu">✕</button>
        @foreach($navLinks as $item)
            <a href="{{ route($item['route']) }}" @click="mobileOpen = false">{{ $item['label'] }}</a>
        @endforeach
        @auth
            <a href="{{ route('dashboard') }}" @click="mobileOpen = false">{{ __('website.nav.dashboard') }}</a>
        @else
            <a href="{{ route('login') }}" @click="mobileOpen = false">{{ __('website.nav.login') }}</a>
        @endauth
        <a class="btn btn-lime" href="{{ $trialUrl }}" @click="mobileOpen = false">{{ $trialCta }} →</a>
    </div>
</div>
