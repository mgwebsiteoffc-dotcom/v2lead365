@php
    // Navigation mirrors Privyr's public information architecture while linking
    // only to Lead365 pages and capabilities that actually exist here.
    $productLinks = [
        ['label' => 'Features', 'url' => route('website.features')],
        ['label' => 'Pricing', 'url' => route('website.pricing')],
    ];
    $useCaseLinks = [
        ['label' => 'All use cases', 'url' => route('website.use-cases')],
        ['label' => 'Industries', 'url' => route('website.industries')],
        ['label' => 'Facebook & Instagram Lead Ads', 'url' => route('website.use-cases') . '#facebook-lead-ads'],
        ['label' => 'TikTok Lead Generation', 'url' => route('website.use-cases') . '#tiktok-lead-generation'],
        ['label' => 'WordPress Website Leads', 'url' => route('website.use-cases') . '#wordpress-website'],
        ['label' => 'ClickFunnels', 'url' => route('website.use-cases') . '#clickfunnels'],
        ['label' => 'LinkedIn Lead Gen', 'url' => route('website.use-cases') . '#linkedin-lead-generation'],
        ['label' => 'CRM', 'url' => route('website.use-cases') . '#crm'],
        ['label' => 'WhatsApp CRM', 'url' => route('website.use-cases') . '#whatsapp-crm'],
        ['label' => 'Automatic Lead Distribution', 'url' => route('website.use-cases') . '#automatic-lead-distribution'],
    ];
    $freeToolLinks = [
        ['label' => 'Facebook Leads Viewer', 'slug' => 'facebook-leads-viewer'],
        ['label' => 'Privacy Policy Generator', 'slug' => 'privacy-policy-generator'],
        ['label' => 'WhatsApp Bulk Sender', 'slug' => 'whatsapp-bulk-sender'],
        ['label' => 'WhatsApp Without Saving Number', 'slug' => 'whatsapp-without-saving-number'],
        ['label' => 'Lead Capture Form Builder', 'slug' => 'lead-capture-form'],
        ['label' => 'LinkedIn Leads Viewer', 'slug' => 'linkedin-leads-viewer'],
        ['label' => 'Lead Distribution Tool', 'slug' => 'lead-distribution'],
        ['label' => 'WhatsApp Auto-Responder', 'slug' => 'whatsapp-auto-responder'],
    ];
    $automationLinks = [
        ['label' => 'All WhatsApp Automations', 'url' => route('website.whatsapp-automations.index')],
        ['label' => 'Auto-Responder', 'url' => route('website.whatsapp-automations.show', 'auto-responder')],
        ['label' => 'WhatsApp Campaigns', 'url' => route('website.whatsapp-automations.show', 'campaigns')],
        ['label' => 'WhatsApp Chat Monitoring', 'url' => route('website.whatsapp-automations.show', 'chat-monitoring')],
    ];
    $resourceLinks = [
        ['label' => 'Sales Tips & Tricks', 'url' => route('blog.index')],
        ['label' => 'Popular Articles', 'url' => route('blog.index') . '#popular'],
        ['label' => 'Case Studies', 'url' => route('website.reviews')],
        ['label' => 'Product Updates', 'url' => route('website.help') . '#product-updates'],
        ['label' => 'Help Guide', 'url' => route('website.help')],
    ];
    $companyLinks = [
        ['label' => 'About Us', 'url' => route('website.about')],
        ['label' => 'Customer Reviews', 'url' => route('website.reviews')],
        ['label' => 'Meta Lead Ads Integration', 'url' => route('website.use-cases') . '#facebook-lead-ads'],
        ['label' => 'Careers', 'url' => route('website.careers')],
        ['label' => 'Contact Us', 'url' => route('website.contact')],
        ['label' => 'Cities', 'url' => route('website.cities')],
        ['label' => 'Privacy Policy', 'url' => route('website.privacy')],
    ];
@endphp

<div class="ld-site" x-data="{ mobileOpen: false, openMenu: null }">
    <div class="announce">
        Trusted by 500+ Indian businesses —
        <a href="{{ $trialUrl }}">{{ $siteTrial ? 'Start your ' . $trialPriceLabel . ' ' . $siteTrial->name . ' trial today →' : 'Book a free demo today →' }}</a>
    </div>

    <header id="ldHeader">
        <div class="nav-wrap">
            <a class="logo" href="{{ route('website.home') }}" aria-label="Lead365 home">
                <img src="{{ asset('images/logo.png') }}" alt="Lead365" style="height:36px;width:auto;display:block">
            </a>

            <nav class="links" aria-label="Main navigation">
                <div class="nav-group">
                    <button type="button" class="nav-trigger {{ request()->routeIs('website.features', 'website.pricing') ? 'active' : '' }}" @click="openMenu = openMenu === 'product' ? null : 'product'" :aria-expanded="openMenu === 'product'" aria-controls="nav-product">
                        Product <span class="nav-chevron" aria-hidden="true">⌄</span>
                    </button>
                    <div id="nav-product" class="nav-menu" x-cloak x-show="openMenu === 'product'" @click.outside="openMenu = null" x-transition>
                        @foreach($productLinks as $item)
                            <a href="{{ $item['url'] }}" @click="openMenu = null">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="nav-group">
                    <button type="button" class="nav-trigger {{ request()->routeIs('website.use-cases', 'website.industries', 'website.industry') ? 'active' : '' }}" @click="openMenu = openMenu === 'use-cases' ? null : 'use-cases'" :aria-expanded="openMenu === 'use-cases'" aria-controls="nav-use-cases">
                        Use Cases <span class="nav-chevron" aria-hidden="true">⌄</span>
                    </button>
                    <div id="nav-use-cases" class="nav-menu nav-menu-wide" x-cloak x-show="openMenu === 'use-cases'" @click.outside="openMenu = null" x-transition>
                        @foreach($useCaseLinks as $item)
                            <a href="{{ $item['url'] }}" @click="openMenu = null">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="nav-group">
                    <button type="button" class="nav-trigger {{ request()->routeIs('website.free-tools.*') ? 'active' : '' }}" @click="openMenu = openMenu === 'free-tools' ? null : 'free-tools'" :aria-expanded="openMenu === 'free-tools'" aria-controls="nav-free-tools">
                        Free Tools <span class="nav-chevron" aria-hidden="true">⌄</span>
                    </button>
                    <div id="nav-free-tools" class="nav-menu nav-menu-wide" x-cloak x-show="openMenu === 'free-tools'" @click.outside="openMenu = null" x-transition>
                        <a class="nav-menu-feature" href="{{ route('website.free-tools.index') }}" @click="openMenu = null">Explore all free tools <span aria-hidden="true">→</span></a>
                        @foreach($freeToolLinks as $item)
                            <a href="{{ route('website.free-tools.show', $item['slug']) }}" @click="openMenu = null">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="nav-group">
                    <button type="button" class="nav-trigger {{ request()->routeIs('website.whatsapp-automations.*') ? 'active' : '' }}" @click="openMenu = openMenu === 'whatsapp' ? null : 'whatsapp'" :aria-expanded="openMenu === 'whatsapp'" aria-controls="nav-whatsapp">
                        WhatsApp Automations <span class="nav-chevron" aria-hidden="true">⌄</span>
                    </button>
                    <div id="nav-whatsapp" class="nav-menu" x-cloak x-show="openMenu === 'whatsapp'" @click.outside="openMenu = null" x-transition>
                        @foreach($automationLinks as $item)
                            <a href="{{ $item['url'] }}" @click="openMenu = null">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="nav-group">
                    <button type="button" class="nav-trigger {{ request()->routeIs('blog.*') ? 'active' : '' }}" @click="openMenu = openMenu === 'resources' ? null : 'resources'" :aria-expanded="openMenu === 'resources'" aria-controls="nav-resources">
                        Sales Tips & Tricks <span class="nav-chevron" aria-hidden="true">⌄</span>
                    </button>
                    <div id="nav-resources" class="nav-menu" x-cloak x-show="openMenu === 'resources'" @click.outside="openMenu = null" x-transition>
                        @foreach($resourceLinks as $item)
                            <a href="{{ $item['url'] }}" @click="openMenu = null">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="nav-group">
                    <button type="button" class="nav-trigger {{ request()->routeIs('website.about', 'website.reviews', 'website.careers', 'website.contact') ? 'active' : '' }}" @click="openMenu = openMenu === 'company' ? null : 'company'" :aria-expanded="openMenu === 'company'" aria-controls="nav-company">
                        Company <span class="nav-chevron" aria-hidden="true">⌄</span>
                    </button>
                    <div id="nav-company" class="nav-menu nav-menu-right" x-cloak x-show="openMenu === 'company'" @click.outside="openMenu = null" x-transition>
                        @foreach($companyLinks as $item)
                            <a href="{{ $item['url'] }}" @click="openMenu = null">{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </div>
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

                <button class="hamburger" @click="mobileOpen = true" aria-label="Open menu" :aria-expanded="mobileOpen">☰</button>
            </div>
        </div>
    </header>

    <div class="mobile-menu" :class="{ open: mobileOpen }" :aria-hidden="!mobileOpen">
        <button class="mm-close" @click="mobileOpen = false" aria-label="Close menu">✕</button>
        <a href="{{ route('website.features') }}" @click="mobileOpen = false">Features</a>
        <a href="{{ route('website.pricing') }}" @click="mobileOpen = false">Pricing</a>

        <details class="mobile-nav-group">
            <summary>Use Cases</summary>
            @foreach($useCaseLinks as $item)
                <a href="{{ $item['url'] }}" @click="mobileOpen = false">{{ $item['label'] }}</a>
            @endforeach
        </details>
        <details class="mobile-nav-group">
            <summary>Free Tools</summary>
            <a href="{{ route('website.free-tools.index') }}" @click="mobileOpen = false">All Free Tools</a>
            @foreach($freeToolLinks as $item)
                <a href="{{ route('website.free-tools.show', $item['slug']) }}" @click="mobileOpen = false">{{ $item['label'] }}</a>
            @endforeach
        </details>
        <details class="mobile-nav-group">
            <summary>WhatsApp Automations</summary>
            @foreach($automationLinks as $item)
                <a href="{{ $item['url'] }}" @click="mobileOpen = false">{{ $item['label'] }}</a>
            @endforeach
        </details>
        <details class="mobile-nav-group">
            <summary>Sales Tips & Tricks</summary>
            @foreach($resourceLinks as $item)
                <a href="{{ $item['url'] }}" @click="mobileOpen = false">{{ $item['label'] }}</a>
            @endforeach
        </details>
        <details class="mobile-nav-group">
            <summary>Company</summary>
            @foreach($companyLinks as $item)
                <a href="{{ $item['url'] }}" @click="mobileOpen = false">{{ $item['label'] }}</a>
            @endforeach
        </details>

        @auth
            <a href="{{ route('dashboard') }}" @click="mobileOpen = false">{{ __('website.nav.dashboard') }}</a>
        @else
            <a href="{{ route('login') }}" @click="mobileOpen = false">{{ __('website.nav.login') }}</a>
        @endauth
        <a class="btn btn-lime" href="{{ $trialUrl }}" @click="mobileOpen = false">{{ $trialCta }} →</a>
    </div>
</div>
