@php
    // Kraya-style navigation: two mega menus (Features, Industries) + plain links + one CTA.
    $featureLinks = [
        ['icon' => 'sparkles', 'label' => 'AI Qualification', 'desc' => 'Qualifies every lead instantly through tailored conversations', 'url' => route('website.feature', 'ai-qualification')],
        ['icon' => 'pipeline', 'label' => 'Lead Management', 'desc' => 'Segment, prioritise and move leads through your pipeline', 'url' => route('website.feature', 'visual-pipeline')],
        ['icon' => 'workflow', 'label' => 'Auto Follow-ups', 'desc' => 'Engage leads with timely and personalised messages', 'url' => route('website.feature', 'automations')],
        ['icon' => 'send', 'label' => 'WhatsApp Campaigns', 'desc' => 'Bulk WhatsApp, email and SMS campaigns in one place', 'url' => route('website.feature', 'bulk-campaigns')],
        ['icon' => 'megaphone', 'label' => 'WhatsApp Ads', 'desc' => 'Click-to-WhatsApp ads that open a conversation', 'url' => route('website.feature', 'click-to-whatsapp-ads')],
        ['icon' => 'form', 'label' => 'Lead Capture', 'desc' => 'Forms, popups and widgets that store leads instantly', 'url' => route('website.feature', 'form-builder')],
        ['icon' => 'facebook', 'label' => 'Meta Lead Ads', 'desc' => 'Facebook & Instagram leads synced in real time', 'url' => route('website.feature', 'meta-lead-ads')],
        ['icon' => 'check-circle', 'label' => 'Tasks & Projects', 'desc' => 'Assign, remind and close work without leaving the CRM', 'url' => route('website.feature', 'task-management')],
    ];
    $industryLinks = [
        ['icon' => 'home', 'label' => 'Real Estate', 'desc' => 'Capture, qualify and close property leads faster', 'url' => route('website.industry', 'real_estate')],
        ['icon' => 'graduation-cap', 'label' => 'Education & Coaching', 'desc' => 'Turn enquiries into enrolled students', 'url' => route('website.industry', 'coaching')],
        ['icon' => 'heart-pulse', 'label' => 'Healthcare & Clinics', 'desc' => 'Respond to patient enquiries in minutes', 'url' => route('website.industry', 'healthcare')],
        ['icon' => 'shopping-bag', 'label' => 'D2C & E-commerce', 'desc' => 'Recover carts and confirm orders on WhatsApp', 'url' => route('website.industry', 'ecommerce')],
        ['icon' => 'briefcase', 'label' => 'B2B Services', 'desc' => 'Qualify and nurture high-intent business leads', 'url' => route('website.industry', 'b2b_services')],
        ['icon' => 'target', 'label' => 'Use Cases', 'desc' => 'Lead follow-up, reminders, campaigns and more', 'url' => route('website.use-cases')],
        ['icon' => 'pin', 'label' => 'CRM for your city', 'desc' => 'Delhi NCR, Mumbai, Bengaluru and beyond', 'url' => route('website.cities')],
        ['icon' => 'grid', 'label' => 'All Industries', 'desc' => 'See every industry Lead365 is built for', 'url' => route('website.industries')],
    ];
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
    ];
@endphp

<div class="ld-site ld-nav-shell kr-nav">
    <header class="ld-header" id="ldHeader">
        <div class="ld-nav-wrap">
            <a class="ld-brand" href="{{ route('website.home') }}" aria-label="Lead365 home">
                <img src="{{ asset('images/logo.png') }}" alt="Lead365" width="176" height="48">
            </a>

            <nav class="ld-main-nav kr-nav-links" aria-label="Main navigation">
                {{-- Features mega menu --}}
                <div class="kr-mega-wrap" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @click.outside="open = false" @keydown.escape.window="open = false" @pageshow.window="open = false">
                    <button type="button" class="ld-nav-link kr-nav-link {{ request()->routeIs('website.features', 'website.feature', 'website.whatsapp-automations.*', 'website.free-tools.*') ? 'is-active' : '' }}"
                            :aria-expanded="open ? 'true' : 'false'" @click="open = !open">
                        Features <span class="ld-chevron" aria-hidden="true"></span>
                    </button>
                    <div class="kr-mega" x-show="open" x-cloak style="display: none"
                         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
                        <div class="kr-mega-grid">
                            @foreach ($featureLinks as $item)
                                <a class="kr-mega-item" href="{{ $item['url'] }}">
                                    <i aria-hidden="true"><x-icon :name="$item['icon']" :size="19"/></i>
                                    <span><b>{{ $item['label'] }}</b><small>{{ $item['desc'] }}</small></span>
                                </a>
                            @endforeach
                        </div>
                        <div class="kr-mega-foot">
                            <a href="{{ route('website.features') }}">All 23 features <x-icon name="arrow-right" :size="13"/></a>
                            <a href="{{ route('website.contact') }}">Book a free demo <x-icon name="arrow-right" :size="13"/></a>
                        </div>
                    </div>
                </div>

                {{-- Industries mega menu --}}
                <div class="kr-mega-wrap" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @click.outside="open = false" @keydown.escape.window="open = false" @pageshow.window="open = false">
                    <button type="button" class="ld-nav-link kr-nav-link {{ request()->routeIs('website.use-cases', 'website.industries', 'website.industry', 'website.city', 'website.cities') ? 'is-active' : '' }}"
                            :aria-expanded="open ? 'true' : 'false'" @click="open = !open">
                        Industries <span class="ld-chevron" aria-hidden="true"></span>
                    </button>
                    <div class="kr-mega" x-show="open" x-cloak style="display: none"
                         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
                        <div class="kr-mega-grid">
                            @foreach ($industryLinks as $item)
                                <a class="kr-mega-item" href="{{ $item['url'] }}">
                                    <i aria-hidden="true"><x-icon :name="$item['icon']" :size="19"/></i>
                                    <span><b>{{ $item['label'] }}</b><small>{{ $item['desc'] }}</small></span>
                                </a>
                            @endforeach
                        </div>
                        <div class="kr-mega-foot">
                            <a href="{{ route('website.reviews') }}">Customer stories <x-icon name="arrow-right" :size="13"/></a>
                            <a href="{{ route('website.use-cases') }}">All use cases <x-icon name="arrow-right" :size="13"/></a>
                        </div>
                    </div>
                </div>

                <a class="ld-nav-link kr-nav-link {{ request()->routeIs('website.reviews') ? 'is-active' : '' }}" href="{{ route('website.reviews') }}">Customer Reviews</a>
                <a class="ld-nav-link kr-nav-link {{ request()->routeIs('blog.*') ? 'is-active' : '' }}" href="{{ route('blog.index') }}">Blog</a>
                <a class="ld-nav-link kr-nav-link {{ request()->routeIs('website.pricing') ? 'is-active' : '' }}" href="{{ route('website.pricing') }}">Pricing</a>
            </nav>

            <div class="ld-nav-actions">
                @auth
                    <a class="ld-login-link" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a class="ld-login-link" href="{{ route('login') }}">Log in</a>
                @endauth
                <a class="ld-nav-cta" href="{{ $trialUrl }}">{{ $trialCta }}</a>

                <details class="ld-mobile-nav">
                    <summary aria-label="Toggle navigation menu"><span class="ld-menu-icon" aria-hidden="true"><i></i><i></i></span></summary>
                    <nav class="ld-mobile-panel" aria-label="Mobile navigation">
                        <span class="ld-mobile-label">Features</span>
                        @foreach ($featureLinks as $item)
                            <a class="ld-mobile-secondary" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                        <div class="ld-mobile-divider"></div>
                        <span class="ld-mobile-label">Industries</span>
                        @foreach ($industryLinks as $item)
                            <a class="ld-mobile-secondary" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                        <div class="ld-mobile-divider"></div>
                        <a href="{{ route('website.reviews') }}">Customer Reviews</a>
                        <a href="{{ route('blog.index') }}">Blog</a>
                        <a href="{{ route('website.pricing') }}">Pricing</a>
                        <div class="ld-mobile-divider"></div>
                        <span class="ld-mobile-label">Resources</span>
                        @foreach ($resourceLinks as $item)
                            <a class="ld-mobile-secondary" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                        <span class="ld-mobile-label">Company</span>
                        @foreach ($companyLinks as $item)
                            <a class="ld-mobile-secondary" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                        @endforeach
                        <div class="ld-mobile-divider"></div>
                        @auth
                            <a class="ld-mobile-secondary" href="{{ route('dashboard') }}">Dashboard</a>
                        @else
                            <a class="ld-mobile-secondary" href="{{ route('login') }}">Log in</a>
                        @endauth
                        <a class="ld-nav-cta ld-mobile-cta" href="{{ $trialUrl }}">{{ $trialCta }}</a>
                        <a class="ld-mobile-phone" href="tel:+917275013628"><x-icon name="phone-call" :size="14"/> +91 72750 13628</a>
                    </nav>
                </details>
            </div>
        </div>
    </header>
</div>
