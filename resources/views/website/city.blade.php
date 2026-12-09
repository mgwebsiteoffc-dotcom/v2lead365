<x-website-layout
    :title="$metaTitle"
    :meta-description="$metaDescription"
    :meta-keywords="$metaKeywords"
    :schemas="$schemas"
    :breadcrumbs="$breadcrumbs"
    :canonical-url="route('website.city', $slug)"
>

    <div class="ld-site">
        {{-- ===== HERO ===== --}}
        <section class="hero">
            <div class="trusted-pill reveal in"><span class="dot"></span> {{ __('website.city_landing.trusted_by', ['city' => $cityConfig['name'], 'count' => number_format($displayCount)]) }}</div>
            <h1>
                {{ __('website.hero.title_1') }} <span class="serif">{{ __('website.hero.title_strike') }}</span> {{ __('website.hero.title_2') }}
                <br><span class="hl">{{ __('website.hero.title_3') }}</span>
            </h1>
            <p class="hero-sub">{{ $heroText }}</p>
            <div class="hero-ctas">
                <a class="btn btn-primary" href="{{ $trialUrl }}">
                    {{ __('website.city_landing.cta', ['city' => $cityConfig['name']]) }} <span class="arrow">→</span>
                </a>
            </div>
            <div class="hero-meta">
                <span><span class="stars"><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4" /></span></span>
                <span>{{ __('website.hero.trust_card') }}</span>
                <span>{{ __('website.hero.trust_setup') }}</span>
            </div>
        </section>

        {{-- ===== CITY-SPECIFIC PROBLEM ===== --}}
        <section class="why">
            <div class="shell" style="text-align:center">
                <h2>{{ __('website.problem.title') }} <span class="serif">{{ __('website.problem.subtitle') }}</span></h2>
                <p class="sub" style="margin:18px auto 44px">{{ __('website.problem.desc') }}</p>

                <div class="pgrid" style="text-align:left">
                    @foreach([
                        ['file', __('website.problem.card_1_title'), __('website.problem.card_1_desc')],
                        ['clock', __('website.problem.card_2_title'), __('website.problem.card_2_desc')],
                        ['eye-off', __('website.problem.card_3_title'), __('website.problem.card_3_desc')],
                    ] as [$icon, $title, $desc])
                        <div class="info-card reveal"><div class="ico"><x-icon :name="$icon" size="22" /></div><h3>{{ $title }}</h3><p>{{ $desc }}</p></div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== INDUSTRIES IN THIS CITY ===== --}}
        <section class="stack-sec">
            <div class="shell" style="text-align:center">
                <h2>{{ __('website.city_landing.industry_title', ['city' => $cityConfig['name']]) }}</h2>

                @php
                    $industryIcons = [
                        'real_estate' => 'home', 'coaching' => 'graduation-cap', 'healthcare' => 'heart-pulse',
                        'ecommerce' => 'shopping-bag', 'b2b_services' => 'briefcase', 'gym_fitness' => 'dumbbell',
                        'wedding_events' => 'heart', 'home_services' => 'wrench', 'digital_agency' => 'monitor',
                        'automobile' => 'car', 'insurance' => 'shield', 'restaurant' => 'utensils',
                    ];
                @endphp
                <div class="chips" style="margin-top:36px;justify-content:center">
                    @foreach($cityIndustries as $key => $label)
                        <span class="chip"><x-icon :name="$industryIcons[$key] ?? 'grid'" size="14" /> {{ $label }}</span>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== WHY THIS CITY CHOOSES Lead365 ===== --}}
        <section class="features">
            <div class="shell">
                <h2 style="text-align:center;margin:0 auto 44px">{{ __('website.city_landing.why_title', ['city' => $cityConfig['name']]) }}</h2>

                <div class="info-grid" style="grid-template-columns:repeat(2,1fr)">
                    @foreach([
                        ['sync', 'Meta Lead Ads Sync', 'Auto-sync leads from Facebook & Instagram ads. Real-time webhook. No CSV downloads.'],
                        ['popup', 'Website Popups', 'Capture ' . $cityConfig['name'] . ' website visitors with entry/exit popups.'],
                        ['form', 'Lead Forms', 'Create forms, share via WhatsApp or QR code — perfect for ' . $cityConfig['name'] . ' businesses.'],
                        ['pipeline', 'Pipeline View', 'Drag-and-drop kanban board with industry-specific stages.'],
                        ['bolt', 'Automation', 'Auto-reply via WhatsApp, auto-assign agents, auto follow-ups.'],
                        ['chart', 'Conversions API', 'Send signals to Meta. Reduce CPL by 20-40% for your ' . $cityConfig['name'] . ' campaigns.'],
                    ] as [$icon, $title, $desc])
                        <div class="info-card reveal"><div class="ico"><x-icon :name="$icon" size="22" /></div><h3>{{ $title }}</h3><p>{{ $desc }}</p></div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== HOW IT WORKS ===== --}}
        <section class="why">
            <div class="shell" style="text-align:center;max-width:1100px">
                <h2>{{ __('website.how_it_works.title') }} <span class="serif">{{ __('website.how_it_works.title_highlight') }}</span></h2>
                <div class="info-grid" style="grid-template-columns:repeat(4,1fr);margin-top:44px;text-align:center">
                    @foreach([
                        ['1', 'user-plus', __('website.how_it_works.step_1'), __('website.how_it_works.step_1_desc')],
                        ['2', 'link', __('website.how_it_works.step_2'), __('website.how_it_works.step_2_desc')],
                        ['3', 'popup', __('website.how_it_works.step_3'), __('website.how_it_works.step_3_desc')],
                        ['4', 'rocket', __('website.how_it_works.step_4'), __('website.how_it_works.step_4_desc')],
                    ] as [$step, $icon, $title, $desc])
                        <div class="info-card reveal">
                            <div class="ico" style="margin:0 auto 12px"><x-icon :name="$icon" size="22" /></div>
                            <h3>{{ $title }}</h3>
                            <p>{{ $desc }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== TESTIMONIALS ===== --}}
        @if(!empty($testimonials))
            <section class="testimonials" style="padding-bottom:60px;overflow:visible">
                <div class="t-head shell">
                    <h2>{{ __('website.testimonials_title') }}</h2>
                </div>
                <div class="shell">
                    <div class="info-grid">
                        @foreach($testimonials as $t)
                            <div class="info-card reveal">
                                <div class="stars" style="margin-bottom:12px"><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4 inline" /><x-icon name="star" class="h-4 w-4" /></div>
                                <p style="color:#33453F;font-size:14.5px">"{{ $t['text'] }}"</p>
                                <div class="who" style="display:flex;align-items:center;gap:10px;margin-top:16px">
                                    <span class="avatar" style="background:#E3EDFF;width:34px;height:34px">{{ strtoupper(substr($t['name'], 0, 1)) }}</span>
                                    <span><b style="display:block;font-size:13.5px;color:var(--green-950)">{{ $t['name'] }}</b><small style="color:var(--muted)">{{ $t['company'] }} • {{ $t['city'] }}</small></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ===== TRIAL CTA ===== --}}
        <section class="final" style="border-radius:48px;margin:20px 24px;padding:90px 24px">
            <div style="position:relative;z-index:1">
                <span class="offer-tag">{{ __('website.pricing.trial_badge') }}</span>
                <h2 style="margin-top:18px">{{ __('website.pricing.trial_title') }} <span class="serif">{{ __('website.pricing.trial_price') }}</span></h2>
                <p class="sub" style="margin:18px auto 0;max-width:520px">{{ __('website.pricing.trial_desc') }}</p>
                <div class="hero-ctas" style="margin-top:32px">
                    <a class="btn btn-lime" href="{{ $trialUrl }}">{{ __('website.pricing.trial_cta') }} <span class="arrow">→</span></a>
                </div>
                <p class="sub" style="margin-top:18px;font-size:12.5px">{{ __('website.pricing.trial_note') }}</p>
            </div>
        </section>

        {{-- ===== CITY FAQ ===== --}}
        <section class="faq">
            <div class="shell" style="text-align:center">
                <h2>Frequently Asked Questions — <span class="serif">{{ $cityConfig['name'] }}</span></h2>
                <div class="faq-list" style="text-align:left">
                    @foreach($faqs as $faq)
                        <div class="faq-item">
                            <button class="faq-q">{{ $faq['q'] }}<span class="fx">+</span></button>
                            <div class="faq-a"><p>{{ $faq['a'] }}</p></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== OTHER CITIES ===== --}}
        <section class="trustbar" style="padding-top:0">
            <div class="shell" style="text-align:center">
                <h3 style="font-size:19px;font-weight:700;color:var(--green-950);margin-bottom:24px">Lead365 is available across India</h3>
                <div class="chips" style="justify-content:center">
                    @foreach(config('languages.cities') as $citySlug => $city)
                        <a href="{{ route('website.city', $citySlug) }}" class="chip {{ $slug === $citySlug ? 'active' : '' }}">{{ $city['name'] }}</a>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
