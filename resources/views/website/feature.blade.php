<x-website-layout
    :title="$feature['name'] . ' | Lead365 CRM'"
    :meta-description="$feature['meta_description']"
    :meta-keywords="$feature['meta_keywords']"
    :og-title="$feature['hero_title']"
    :og-description="$feature['short']"
    :schemas="$schemas"
    :breadcrumbs="$breadcrumbs"
>
    <div class="ld-site">
        <nav class="ld-crumbs" aria-label="Breadcrumb">
            <div class="shell">
                <a href="{{ route('website.home') }}">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('website.features') }}">Features</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $feature['name'] }}</span>
            </div>
        </nav>

        <section class="page-hero feature-hero">
            <div class="shell">
                <span class="eyebrow"><x-icon :name="$feature['icon']" :size="14"/> {{ $feature['name'] }}</span>
                <h1>{{ $feature['hero_title'] }}</h1>
                <p class="sub">{{ $feature['hero_subtitle'] }}</p>
                <div class="hero-ctas">
                    <a class="btn btn-primary" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                    <a class="btn btn-ghost" href="https://wa.me/917275013628?text={{ urlencode('Hi! I would like to know more about ' . $feature['name'] . ' in Lead365.') }}" target="_blank" rel="noopener"><x-icon name="whatsapp" :size="16"/> Ask us on WhatsApp</a>
                </div>
                <p class="hero-meta">No credit card required · Set up in about 30 minutes · Human support on WhatsApp</p>
            </div>
        </section>

        <section class="feature-process">
            <div class="shell">
                <header class="ft-section-heading">
                    <div>
                        <span class="eyebrow">How it works</span>
                        @if (isset($feature['process_title']))
                            <h2>{{ $feature['process_title'][0] }} <span class="serif">{{ $feature['process_title'][1] }}</span></h2>
                        @else
                            <h2>From first touch to follow-up, <span class="serif">in four steps.</span></h2>
                        @endif
                    </div>
                    <p>{{ $feature['process_intro'] ?? 'Here is the exact path a lead takes through ' . $feature['name'] . ', from the moment a customer responds to the moment your team acts on it.' }}</p>
                </header>
                <x-process-flow :steps="$feature['process']" :label="$feature['name'] . ' process'"/>
            </div>
        </section>

        <section class="feature-body">
            <div class="shell feature-grid">
                <div class="feature-main">
                    <h2>What {{ $feature['name'] }} does</h2>
                    <p class="lead">{{ $feature['summary'] }}</p>

                    <ul class="f-list">
                        @foreach($feature['bullets'] as $bullet)
                            <li><span class="tick"><x-icon name="check" :size="12"/></span> {{ $bullet }}</li>
                        @endforeach
                    </ul>

                    <div class="result-grid">
                        @foreach($feature['outcomes'] as $outcome)
                            <div class="result-card">
                                <span class="big">{{ $outcome['big'] }}</span>
                                <p>{{ $outcome['text'] }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="faq feature-faq">
                        <span class="eyebrow">FAQ</span>
                        <h2>Questions about {{ $feature['name'] }}</h2>
                        <div class="faq-list">
                            @foreach($faqs as $faq)
                                <div class="faq-item">
                                    <button class="faq-q">{{ $faq['q'] }}<span class="fx">+</span></button>
                                    <div class="faq-a"><p>{{ $faq['a'] }}</p></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <aside class="feature-aside">
                    <div class="feature-cta-card">
                        <span class="eyebrow">Try it on your own leads</span>
                        <h3>{{ $feature['hero_title'] }}</h3>
                        <p>{{ $feature['aside_text'] ?? 'Connect your Meta Page and website, import existing leads with a CSV, and see the pipeline fill up in minutes.' }}</p>
                        <a class="btn btn-primary btn-block" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                        <a class="feature-wa" href="https://wa.me/917275013628?text={{ urlencode('Hi! I would like a walkthrough of ' . $feature['name'] . '.') }}" target="_blank" rel="noopener"><x-icon name="whatsapp" :size="16"/> Get a walkthrough on WhatsApp</a>
                        <small>No credit card needed. Cancel anytime.</small>
                    </div>

                    @if(count($related))
                        <nav class="feature-related" aria-label="Related features">
                            <h3>Related features</h3>
                            @foreach($related as $rSlug => $rFeature)
                                <a href="{{ route('website.feature', $rSlug) }}">
                                    <span class="ico"><x-icon :name="$rFeature['icon']" :size="18"/></span>
                                    <span><b>{{ $rFeature['name'] }}</b><small>{{ $rFeature['short'] }}</small></span>
                                </a>
                            @endforeach
                            <a class="feature-related-all" href="{{ route('website.features') }}">All features <x-icon name="arrow-right" :size="14"/></a>
                        </nav>
                    @endif
                </aside>
            </div>
        </section>

        <section class="final" style="border-radius:32px;margin:20px 24px;padding:90px 24px">
            <div style="position:relative;z-index:1">
                <span class="eyebrow" style="background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.16);color:#d9ccff">Ready when you are</span>
                <h2 style="margin-top:18px">Start following up better today. <span class="serif">Setup takes about 30 minutes.</span></h2>
                <p class="sub" style="margin:18px auto 0;max-width:560px">{{ $feature['final_text'] ?? 'Bring Meta ads, WhatsApp and website leads into one shared pipeline, with ' . $feature['name'] . ' switched on from day one.' }}</p>
                <div class="hero-ctas" style="margin-top:32px">
                    <a class="btn btn-lime" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                    <a class="btn btn-ghost" href="{{ route('website.contact') }}">Schedule a demo</a>
                    <a class="feature-final-link" href="{{ route('website.pricing') }}">See plans &amp; pricing <x-icon name="arrow-right" :size="14"/></a>
                </div>
                <p class="hero-meta" style="margin-top:22px">No credit card needed · Cancel anytime · Human support on WhatsApp</p>
            </div>
        </section>
    </div>
</x-website-layout>
