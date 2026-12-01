<x-website-layout
    :title="sprintf('%s CRM — Meta Ad Lead Management | Lead365', $industry['label'])"
    :meta-description="$industry['meta_description']"
    meta-keywords="{{ $industry['label'] }} CRM, Meta ads CRM, Lead conversion CRM"
    :schemas="$schemas"
    :breadcrumbs="$breadcrumbs">

    <div class="ld-site">
        <section class="hero" style="padding-top:150px">
            <div class="shell" style="max-width:1100px;display:grid;grid-template-columns:1.1fr 1fr;gap:56px;align-items:center;text-align:left">
                <div>
                    <span class="eyebrow">{{ $industry['label'] }}</span>
                    <h1 style="text-align:left;margin:18px 0 0;max-width:none">{{ $industry['hero'] }}</h1>
                    <p class="hero-sub" style="text-align:left;margin:20px 0 0">{{ $industry['description'] }}</p>
                    <div class="hero-ctas" style="justify-content:flex-start">
                        <a class="btn btn-primary" href="{{ $trialUrl }}">{{ $industry['cta_text'] }} <span class="arrow">→</span></a>
                        <a class="btn btn-ghost" href="{{ route('website.industries') }}">See all industries</a>
                    </div>
                </div>
                <div class="info-grid" style="grid-template-columns:1fr 1fr">
                    @foreach($industry['features'] as $feature)
                        <div class="info-card reveal">
                            <h3>{{ $feature['title'] }}</h3>
                            <p>{{ $feature['description'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="stack-sec">
            <div class="shell">
                <div class="f-head">
                    <div>
                        <span class="eyebrow">Why it works</span>
                        <h2 style="margin-top:18px">Designed for <span class="serif">{{ strtolower($industry['label']) }}</span> campaigns and teams.</h2>
                    </div>
                    <a class="btn btn-primary" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                </div>

                <div class="info-grid">
                    <div class="info-card reveal">
                        <div class="ico"><x-icon name="pipeline" size="22" /></div>
                        <h3>Industry-specific pipeline</h3>
                        <p>Use a CRM pipeline built around your lead flow, from enquiry to meeting to won business.</p>
                    </div>
                    <div class="info-card reveal">
                        <div class="ico"><x-icon name="sync" size="22" /></div>
                        <h3>Capture leads from Meta</h3>
                        <p>Auto-sync leads from Facebook and Instagram ads directly into Lead365 without manual exports.</p>
                    </div>
                    <div class="info-card reveal">
                        <div class="ico"><x-icon name="bolt" size="22" /></div>
                        <h3>Speed up follow-up</h3>
                        <p>Respond to leads faster with automation, WhatsApp replies, and instant task assignment.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="problem">
            <div class="shell">
                <h2 style="text-align:center;margin:0 auto">Key results for <span class="serif">{{ $industry['label'] }}</span> teams.</h2>
                <div class="result-grid">
                    <div class="result-card reveal"><div class="big">3X</div><p>Faster response to Meta leads.</p></div>
                    <div class="result-card reveal"><div class="big">40%</div><p>More demo and site visit bookings from the same ad budget.</p></div>
                    <div class="result-card reveal"><div class="big">1</div><p>One dashboard for leads, follow-ups, and proposals.</p></div>
                </div>
            </div>
        </section>

        <section class="pricing">
            <div class="shell">
                <div class="p-grid" style="grid-template-columns:1fr 1fr">
                    <div class="price-card reveal">
                        <h3 style="color:var(--cream);font-size:22px;font-weight:800">Ready to launch faster?</h3>
                        <p style="color:rgba(246,244,236,.65);margin:12px 0 24px">{{ $siteTrial ? 'Start your ' . $trialPriceLabel . ' trial' : 'Book a demo' }} and get your first lead workflows set up with a 15-minute onboarding path.</p>
                        <a class="btn btn-lime" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                    </div>
                    <div class="info-card reveal">
                        <h3>Industry pages</h3>
                        <p style="margin-bottom:16px">Choose the business type closest to yours and see the exact onboarding, campaign, and lead workflows that work best.</p>
                        <div style="display:grid;gap:10px">
                            @foreach($industries as $key => $item)
                                <a href="{{ route('website.industry', $key) }}" class="orb-row" style="padding:12px 16px"><b>{{ $item['label'] }}</b></a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="faq">
            <div class="shell" style="text-align:center">
                <h2>Frequently asked <span class="serif">questions.</span></h2>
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
    </div>
</x-website-layout>
