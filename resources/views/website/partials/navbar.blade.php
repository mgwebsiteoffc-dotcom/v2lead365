@php
    $resourceLinks = [
        ['label' => 'Blog & sales insights', 'url' => route('blog.index')],
        ['label' => 'Product updates', 'url' => route('website.help') . '#product-updates'],
        ['label' => 'Help center', 'url' => route('website.help')],
    ];
    $companyLinks = [
        ['label' => 'About Lead365', 'url' => route('website.about')],
        ['label' => 'Client stories', 'url' => route('website.reviews')],
        ['label' => 'Careers', 'url' => route('website.careers')],
        ['label' => 'Contact', 'url' => route('website.contact')],
        ['label' => 'Cities', 'url' => route('website.cities')],
    ];
@endphp

<div class="ld-site ld-nav-shell">
    <header class="ld-header" id="ldHeader">
        <div class="ld-nav-wrap">
            <a class="ld-brand" href="{{ route('website.home') }}" aria-label="Lead365 home">
                <img src="{{ asset('images/logo.png') }}" alt="Lead365" width="176" height="48">
            </a>

            <nav class="ld-main-nav" aria-label="Main navigation">
                <a class="ld-nav-link {{ request()->routeIs('website.features') ? 'is-active' : '' }}" href="{{ route('website.features') }}">Platform</a>
                <a class="ld-nav-link {{ request()->routeIs('website.use-cases', 'website.industries', 'website.industry') ? 'is-active' : '' }}" href="{{ route('website.use-cases') }}">Solutions</a>
                <a class="ld-nav-link {{ request()->routeIs('website.whatsapp-automations.*') ? 'is-active' : '' }}" href="{{ route('website.whatsapp-automations.index') }}">WhatsApp</a>
                <a class="ld-nav-link {{ request()->routeIs('website.free-tools.*') ? 'is-active' : '' }}" href="{{ route('website.free-tools.index') }}">Free tools</a>
                <a class="ld-nav-link {{ request()->routeIs('website.pricing') ? 'is-active' : '' }}" href="{{ route('website.pricing') }}">Pricing</a>

                <details class="ld-nav-dropdown">
                    <summary class="ld-nav-link {{ request()->routeIs('blog.*', 'website.help') ? 'is-active' : '' }}">
                        Resources <span class="ld-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="ld-nav-popover">
                        @foreach($resourceLinks as $item)
                            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </details>

                <details class="ld-nav-dropdown">
                    <summary class="ld-nav-link {{ request()->routeIs('website.about', 'website.reviews', 'website.careers', 'website.contact') ? 'is-active' : '' }}">
                        Company <span class="ld-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="ld-nav-popover">
                        @foreach($companyLinks as $item)
                            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </details>
            </nav>

            <div class="ld-nav-actions">
                @auth
                    <a class="ld-login-link" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a class="ld-login-link" href="{{ route('login') }}">Log in</a>
                @endauth
                <a class="ld-nav-cta" href="{{ $trialUrl }}">{{ $trialCta }} <span aria-hidden="true">↗</span></a>

                <details class="ld-mobile-nav">
                    <summary aria-label="Toggle navigation menu"><span class="ld-menu-icon" aria-hidden="true"><i></i><i></i></span></summary>
                    <nav class="ld-mobile-panel" aria-label="Mobile navigation">
                        <a href="{{ route('website.features') }}">Platform</a>
                        <a href="{{ route('website.use-cases') }}">Solutions</a>
                        <a href="{{ route('website.whatsapp-automations.index') }}">WhatsApp</a>
                        <a href="{{ route('website.free-tools.index') }}">Free tools</a>
                        <a href="{{ route('website.pricing') }}">Pricing</a>
                        <div class="ld-mobile-divider"></div>
                        <span class="ld-mobile-label">Resources</span>
                        @foreach($resourceLinks as $item)
                            <a class="ld-mobile-secondary" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                        <div class="ld-mobile-divider"></div>
                        <span class="ld-mobile-label">Company</span>
                        @foreach($companyLinks as $item)
                            <a class="ld-mobile-secondary" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                        @auth
                            <a class="ld-mobile-secondary" href="{{ route('dashboard') }}">Dashboard</a>
                        @else
                            <a class="ld-mobile-secondary" href="{{ route('login') }}">Log in</a>
                        @endauth
                        <a class="ld-nav-cta ld-mobile-cta" href="{{ $trialUrl }}">{{ $trialCta }} <span aria-hidden="true">↗</span></a>
                    </nav>
                </details>
            </div>
        </div>
    </header>
</div>
