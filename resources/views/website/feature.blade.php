<x-website-layout
    :title="$feature['name'] . ' | Lead365 CRM'"
    :meta-description="$feature['meta_description']"
    :meta-keywords="$feature['meta_keywords']"
    :og-title="$feature['hero_title']"
    :og-description="$feature['short']"
    :schemas="$schemas"
    :breadcrumbs="$breadcrumbs"
>
    @php
        $featureIcons = ['check-circle', 'bolt', 'clock', 'users', 'shield-check', 'chart', 'bell', 'download'];
        $whyItems = [
            ['title' => 'Built for WhatsApp first', 'text' => 'Your customers already message you on WhatsApp. Lead365 runs the whole sales workflow on the same thread, on the official Business API.'],
            ['title' => 'Live in about 30 minutes', 'text' => 'Connect your number, import leads with a CSV and switch on the modules you need. No developer, no week-long onboarding.'],
            ['title' => 'Modular, not monolithic', 'text' => 'Start with leads and pipeline. Add campaigns, HR or payroll later. Every module shares the same contacts and settings.'],
            ['title' => 'Humans on WhatsApp', 'text' => 'Support answers on WhatsApp in working hours, in your language. Setup help is included in every plan.'],
        ];
    @endphp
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

        {{-- 1. Hero: copy on the left, product mock on the right --}}
        <section class="fp-hero">
            <div class="shell fp-hero-grid">
                <div class="fp-hero-copy">
                    <span class="eyebrow"><x-icon :name="$feature['icon']" :size="14"/> {{ $feature['name'] }}</span>
                    <h1>{{ $feature['hero_title'] }}</h1>
                    <p class="sub">{{ $feature['hero_subtitle'] }}</p>
                    <div class="hero-ctas">
                        <a class="btn btn-primary" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                        <a class="btn btn-ghost" href="{{ route('website.contact') }}">Book a free demo</a>
                    </div>
                    <p class="hero-meta">No credit card required · Set up in about 30 minutes · Human support on WhatsApp</p>
                    <div class="fp-hero-trust">
                        <span><x-icon name="badge-check" :size="16"/> Official WhatsApp Business API</span>
                        <span><x-icon name="badge-check" :size="16"/> Meta Business Partner stack</span>
                        <span><x-icon name="badge-check" :size="16"/> Data hosted in India</span>
                    </div>
                </div>

                <div class="fp-mock" aria-hidden="true">
                    <div class="fp-mock-head">
                        <span class="fp-mock-dot"></span><span class="fp-mock-dot"></span><span class="fp-mock-dot"></span>
                        <b>Lead365 · {{ $feature['name'] }}</b>
                    </div>
                    <div class="fp-mock-body">
                        <div class="fp-chip"><x-icon name="whatsapp" :size="14"/> New lead · just now</div>
                        <div class="fp-bubble fp-bubble-in">Hi, I saw your ad. Is this still available and what is the price?</div>
                        <div class="fp-bubble fp-bubble-out"><span class="fp-ai">AI</span> Yes, it is available. The price is ₹{{ $feature['group'] === 'hr' ? '18,000' : '4,50,000' }}. Shall I arrange a call in the next 10 minutes?</div>
                        <div class="fp-lead-card">
                            <div class="fp-lead-top"><span class="fp-avatar">R</span><div><b>Rahul Sharma</b><small>From Meta ads · Delhi NCR</small></div><span class="fp-score">Hot · 86</span></div>
                            <div class="fp-lead-tags"><span>Price asked</span><span>Available now</span><span>Call requested</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. What makes Lead365 different --}}
        <section class="fp-section">
            <div class="shell">
                <header class="fp-head">
                    <span class="eyebrow">Why it works</span>
                    <h2>What makes Lead365's {{ $feature['name'] }} <span class="serif">different?</span></h2>
                    <p>Most tools add another screen for your team to update. Lead365 does the work where the customer already is.</p>
                </header>
                <div class="fp-diff-grid">
                    @foreach ($feature['differentiators'] as $d)
                        <div class="fp-diff-card">
                            <span class="fp-icon-tile"><x-icon :name="$d['icon']" :size="22"/></span>
                            <h3>{{ $d['title'] }}</h3>
                            <p>{{ $d['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 3. Why the old way fails --}}
        <section class="fp-section fp-section-soft">
            <div class="shell">
                <header class="fp-head">
                    <span class="eyebrow">The problem</span>
                    <h2>Why the old way of doing this <span class="serif">costs you leads</span></h2>
                    <p>Before Lead365, this is how {{ $feature['name'] }} usually gets handled. Every one of these is a lead that quietly goes somewhere else.</p>
                </header>
                <div class="fp-problem-grid">
                    @foreach ($feature['problems'] as $p)
                        <div class="fp-problem-card">
                            <span class="fp-problem-icon"><x-icon :name="$p['icon']" :size="20"/></span>
                            <h3>{{ $p['title'] }}</h3>
                            <p>{{ $p['text'] }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="fp-problem-close">{{ $feature['summary'] }}</p>
            </div>
        </section>

        {{-- 4. How it works: alternating steps with a visual each --}}
        <section class="fp-section">
            <div class="shell">
                <header class="fp-head">
                    <span class="eyebrow">How it works</span>
                    @if (isset($feature['process_title']))
                        <h2>{{ $feature['process_title'][0] }} <span class="serif">{{ $feature['process_title'][1] }}</span></h2>
                    @else
                        <h2>From first touch to follow-up, <span class="serif">in four steps.</span></h2>
                    @endif
                    <p>{{ $feature['process_intro'] ?? 'Here is the exact path a lead takes through ' . $feature['name'] . ', from the moment a customer responds to the moment your team acts on it.' }}</p>
                </header>

                <div class="fp-steps">
                    @foreach ($feature['process'] as $i => $step)
                        <div class="fp-step {{ $i % 2 ? 'fp-step-rev' : '' }}">
                            <div class="fp-step-copy">
                                <span class="fp-step-num">0{{ $i + 1 }}</span>
                                <h3><x-icon :name="$step['icon'] ?? 'check-circle'" :size="18"/> {{ $step['title'] }}</h3>
                                <p>{{ $step['desc'] }}</p>
                            </div>
                            <div class="fp-step-visual fp-step-{{ $i }}" aria-hidden="true">
                                @if ($i === 0)
                                    <div class="fp-v-chat"><span class="fp-chip"><x-icon name="whatsapp" :size="14"/> Incoming</span><div class="fp-bubble fp-bubble-in">I want to know more about this.</div><div class="fp-bubble fp-bubble-in">My number is 98XXXXXXXX.</div></div>
                                @elseif ($i === 1)
                                    <div class="fp-v-lead"><div class="fp-lead-top"><span class="fp-avatar">R</span><div><b>New lead</b><small>Source · Campaign</small></div><span class="fp-score">Warm</span></div><div class="fp-lead-tags"><span>Tagged</span><span>Assigned</span><span>In pipeline</span></div></div>
                                @elseif ($i === 2)
                                    <div class="fp-v-flow"><span class="fp-node">Trigger</span><span class="fp-line"></span><span class="fp-node fp-node-lime">Action</span><span class="fp-line"></span><span class="fp-node">Owner notified</span></div>
                                @else
                                    <div class="fp-v-queue"><div class="fp-q-row"><span class="fp-score">Hot · 92</span><b>Priya M.</b><small>Replied 2 min ago</small></div><div class="fp-q-row"><span class="fp-score fp-score-warm">Warm · 61</span><b>Aman K.</b><small>Asked for a call</small></div></div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 5. Key features --}}
        <section class="fp-section fp-section-ink">
            <div class="shell">
                <header class="fp-head fp-head-light">
                    <span class="eyebrow">Key features</span>
                    <h2>Everything included in <span class="serif">{{ $feature['name'] }}</span></h2>
                </header>
                <div class="fp-feature-grid">
                    @foreach ($feature['bullets'] as $i => $bullet)
                        <div class="fp-feature-card">
                            <span class="fp-feature-icon"><x-icon :name="$featureIcons[$i % count($featureIcons)]" :size="18"/></span>
                            <p>{{ $bullet }}</p>
                        </div>
                    @endforeach
                    <div class="fp-feature-card fp-feature-card-cta">
                        <b>See it on your own leads</b>
                        <p>{{ $feature['aside_text'] ?? 'Connect your Meta Page and website, import existing leads with a CSV, and see the pipeline fill up in minutes.' }}</p>
                        <a href="{{ $trialUrl }}">{{ $trialCta }} <x-icon name="arrow-right" :size="14"/></a>
                    </div>
                </div>
            </div>
        </section>

        {{-- 6. Results + case study --}}
        <section class="fp-section">
            <div class="shell">
                <header class="fp-head">
                    <span class="eyebrow">Results</span>
                    <h2>What teams see after switching to <span class="serif">Lead365</span></h2>
                </header>
                <div class="fp-results-grid">
                    @foreach ($feature['outcomes'] as $outcome)
                        <div class="fp-result">
                            <span class="big">{{ $outcome['big'] }}</span>
                            <p>{{ $outcome['text'] }}</p>
                        </div>
                    @endforeach
                    <div class="fp-case">
                        <span class="fp-case-label">Case study</span>
                        <p>{{ $feature['case_study'] }}</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- 7. Why choose Lead365 --}}
        <section class="fp-section fp-section-soft">
            <div class="shell fp-why-grid">
                <div>
                    <header class="fp-head fp-head-left">
                        <span class="eyebrow">Why Lead365</span>
                        <h2>Built for teams that sell <span class="serif">on WhatsApp</span></h2>
                        <p>Four reasons businesses across India run their sales on Lead365 instead of a bigger, heavier CRM.</p>
                    </header>
                    <ol class="fp-why-list">
                        @foreach ($whyItems as $i => $w)
                            <li><span>{{ $i + 1 }}</span><div><b>{{ $w['title'] }}</b><p>{{ $w['text'] }}</p></div></li>
                        @endforeach
                    </ol>
                </div>
                <div class="fp-why-visual" aria-hidden="true">
                    <div class="fp-why-stat"><b>{{ $stats['businesses'] }}+</b><small>businesses run their sales on Lead365</small></div>
                    <div class="fp-why-stat"><b>{{ $stats['leads_captured'] }}+</b><small>leads captured and followed up</small></div>
                    <div class="fp-why-stat"><b>&lt; 1 min</b><small>AI first response to a new enquiry</small></div>
                    <div class="fp-why-note"><x-icon name="whatsapp" :size="18"/> Official WhatsApp Business API · Meta-approved infrastructure</div>
                </div>
            </div>
        </section>

        {{-- 8. FAQ --}}
        <section class="fp-section">
            <div class="shell fp-faq-grid">
                <header class="fp-head fp-head-left">
                    <span class="eyebrow">FAQ</span>
                    <h2>Questions about <span class="serif">{{ $feature['name'] }}</span></h2>
                    <p>Still unsure? Message us on WhatsApp and a human will answer.</p>
                    <a class="fp-wa-link" href="https://wa.me/917275013628?text={{ urlencode('Hi! I have a question about ' . $feature['name'] . ' in Lead365.') }}" target="_blank" rel="noopener"><x-icon name="whatsapp" :size="16"/> Chat on WhatsApp</a>
                </header>
                <div class="faq-list">
                    @foreach ($faqs as $faq)
                        <div class="faq-item">
                            <button class="faq-q">{{ $faq['q'] }}<span class="fx">+</span></button>
                            <div class="faq-a"><p>{{ $faq['a'] }}</p></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 9. Related features --}}
        @if(count($related))
            <section class="fp-section fp-related">
                <div class="shell">
                    <header class="fp-head fp-head-row">
                        <h2>Works well with</h2>
                        <a href="{{ route('website.features') }}">All features <x-icon name="arrow-right" :size="14"/></a>
                    </header>
                    <div class="fp-related-grid">
                        @foreach ($related as $rSlug => $rFeature)
                            <a href="{{ route('website.feature', $rSlug) }}">
                                <span class="ico"><x-icon :name="$rFeature['icon']" :size="18"/></span>
                                <span><b>{{ $rFeature['name'] }}</b><small>{{ $rFeature['short'] }}</small></span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 10. Final CTA --}}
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
