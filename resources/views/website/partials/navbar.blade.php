@php
    $resourceLinks = [
        ['label' => 'WhatsApp workflows', 'url' => route('website.whatsapp-automations.index'), 'icon' => 'workflow'],
        ['label' => 'Free tools', 'url' => route('website.free-tools.index'), 'icon' => 'sparkles'],
        ['label' => 'Help center', 'url' => route('website.help'), 'icon' => 'help-circle'],
        ['label' => 'Blog & sales insights', 'url' => route('blog.index'), 'icon' => 'file'],
    ];
    $companyLinks = [
        ['label' => 'About Lead365', 'url' => route('website.about')],
        ['label' => 'Careers', 'url' => route('website.careers')],
        ['label' => 'Contact', 'url' => route('website.contact')],
        ['label' => 'Cities', 'url' => route('website.cities')],
    ];
    $productLinks = [
        ['icon' => 'facebook', 'label' => 'Meta Lead Ads sync', 'desc' => 'Facebook & Instagram leads flow in, in real time.', 'url' => route('website.feature', 'meta-lead-ads')],
        ['icon' => 'grid', 'label' => 'Modules & dashboard', 'desc' => 'Industry presets, switch modules on or off, one box per module.', 'url' => route('website.feature', 'modular-workspace')],
        ['icon' => 'popup', 'label' => 'Popups & widgets', 'desc' => 'Popups, floating buttons and slide-ins for your site.', 'url' => route('website.feature', 'website-popups')],
        ['icon' => 'form', 'label' => 'Form builder', 'desc' => 'Share forms by link, QR code, WhatsApp or embed.', 'url' => route('website.feature', 'form-builder')],
        ['icon' => 'pipeline', 'label' => 'Visual pipeline', 'desc' => 'Drag-and-drop stages built for your industry.', 'url' => route('website.feature', 'visual-pipeline')],
        ['icon' => 'workflow', 'label' => 'Automations', 'desc' => 'Auto-replies, round-robin assignment, follow-ups.', 'url' => route('website.feature', 'automations')],
        ['icon' => 'cloud', 'label' => 'Conversions API', 'desc' => 'Tell Meta which leads became customers.', 'url' => route('website.feature', 'conversions-api')],
    ];
    $solutionLinks = [
        ['icon' => 'home', 'label' => 'Real estate', 'url' => route('website.industry', 'real_estate')],
        ['icon' => 'graduation-cap', 'label' => 'Education & coaching', 'url' => route('website.industry', 'coaching')],
        ['icon' => 'heart-pulse', 'label' => 'Healthcare & clinics', 'url' => route('website.industry', 'healthcare')],
        ['icon' => 'shopping-bag', 'label' => 'D2C & e-commerce', 'url' => route('website.industry', 'ecommerce')],
        ['icon' => 'briefcase', 'label' => 'B2B services', 'url' => route('website.industry', 'b2b_services')],
        ['icon' => 'pin', 'label' => 'CRM for your city', 'url' => route('website.cities')],
    ];
    $productTourUrl = route('website.home') . '#lead-flow';
@endphp

<div class="ld-site ld-nav-shell">
    <header class="ld-header" id="ldHeader">
        <div class="ld-nav-wrap">
            <a class="ld-brand" href="{{ route('website.home') }}" aria-label="Lead365 home">
                <img src="{{ asset('images/logo.png') }}" alt="Lead365" width="176" height="48">
            </a>

            <nav class="ld-main-nav" aria-label="Main navigation">
                <details class="ld-nav-dropdown ld-nav-mega-wrap">
                    <summary class="ld-nav-link {{ request()->routeIs('website.features', 'website.whatsapp-automations.*', 'website.free-tools.*') ? 'is-active' : '' }}">
                        Product <span class="ld-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="ld-nav-mega">
                        <div class="ld-nav-mega-grid">
                            @foreach($productLinks as $item)
                                <a class="ld-nav-mega-item" href="{{ $item['url'] }}">
                                    <i aria-hidden="true"><x-icon :name="$item['icon']" :size="17"/></i>
                                    <span><b>{{ $item['label'] }}</b><small>{{ $item['desc'] }}</small></span>
                                </a>
                            @endforeach
                        </div>
                        <div class="ld-nav-mega-more">
                            <span>Also inside</span>
                            <a href="{{ route('website.feature', 'invoices-quotations') }}">Invoices &amp; quotations</a>
                            <a href="{{ route('website.feature', 'task-management') }}">Tasks &amp; projects</a>
                            <a href="{{ route('website.feature', 'payroll') }}">Payroll &amp; HR</a>
                            <a href="{{ route('website.features') }}">All features</a>
                        </div>
                        <a class="ld-nav-mega-feature" href="{{ $productTourUrl }}">
                            <span class="ld-nav-mega-play" aria-hidden="true"><x-icon name="play" :size="12"/></span>
                            <b>See Lead365 in 2 minutes</b>
                            <small>How leads move from capture to follow-up.</small>
                        </a>
                    </div>
                </details>

                <details class="ld-nav-dropdown ld-nav-mega-wrap">
                    <summary class="ld-nav-link {{ request()->routeIs('website.use-cases', 'website.industries', 'website.industry', 'website.city', 'website.cities') ? 'is-active' : '' }}">
                        Solutions <span class="ld-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="ld-nav-mega ld-nav-mega-slim">
                        <div class="ld-nav-mega-grid">
                            @foreach($solutionLinks as $item)
                                <a class="ld-nav-mega-item" href="{{ $item['url'] }}">
                                    <i aria-hidden="true"><x-icon :name="$item['icon']" :size="17"/></i>
                                    <span><b>{{ $item['label'] }}</b></span>
                                </a>
                            @endforeach
                        </div>
                        <div class="ld-nav-mega-footer">
                            <a href="{{ route('website.industries') }}">All industries <x-icon name="arrow-right" :size="13"/></a>
                            <a href="{{ route('website.use-cases') }}">All use cases <x-icon name="arrow-right" :size="13"/></a>
                        </div>
                    </div>
                </details>

                <a class="ld-nav-link {{ request()->routeIs('website.pricing') ? 'is-active' : '' }}" href="{{ route('website.pricing') }}">Pricing</a>
                <a class="ld-nav-link {{ request()->routeIs('website.reviews') ? 'is-active' : '' }}" href="{{ route('website.reviews') }}">Customers</a>

                <details class="ld-nav-dropdown">
                    <summary class="ld-nav-link {{ request()->routeIs('website.free-tools.*', 'website.whatsapp-automations.*', 'website.help', 'blog.*') ? 'is-active' : '' }}">
                        Resources <span class="ld-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="ld-nav-popover">
                        @foreach($resourceLinks as $item)
                            <a href="{{ $item['url'] }}"><x-icon :name="$item['icon']" :size="15"/> {{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </details>
            </nav>

            <div class="ld-nav-actions">
                <a class="ld-nav-phone" href="tel:+917275013628"><i aria-hidden="true"><x-icon name="phone-call" :size="14"/></i><span><small>Sales &amp; support</small>+91 72750 13628</span></a>
                @auth
                    <a class="ld-login-link" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a class="ld-login-link" href="{{ route('login') }}">Log in</a>
                @endauth
                <a class="ld-nav-cta" href="{{ $trialUrl }}">{{ $trialCta }} <x-icon name="external-link" :size="14" /></a>

                <details class="ld-mobile-nav">
                    <summary aria-label="Toggle navigation menu"><span class="ld-menu-icon" aria-hidden="true"><i></i><i></i></span></summary>
                    <nav class="ld-mobile-panel" aria-label="Mobile navigation">
                        <a href="{{ route('website.features') }}">Product</a>
                        @foreach($productLinks as $item)
                            <a class="ld-mobile-secondary" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                        <div class="ld-mobile-divider"></div>
                        <a href="{{ route('website.use-cases') }}">Solutions</a>
                        @foreach($solutionLinks as $item)
                            <a class="ld-mobile-secondary" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                        <div class="ld-mobile-divider"></div>
                        <a href="{{ route('website.pricing') }}">Pricing</a>
                        <a href="{{ route('website.reviews') }}">Customers</a>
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
                        <a class="ld-nav-cta ld-mobile-cta" href="{{ $trialUrl }}">{{ $trialCta }} <x-icon name="external-link" :size="14" /></a>
                        <a class="ld-mobile-phone" href="tel:+917275013628"><x-icon name="phone-call" :size="14"/> +91 72750 13628</a>
                    </nav>
                </details>
            </div>
        </div>
    </header>
</div>
