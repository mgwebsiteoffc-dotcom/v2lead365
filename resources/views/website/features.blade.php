<x-website-layout
    title="Lead365 CRM Features | Meta Lead Ads, WhatsApp & Pipeline"
    meta-description="Explore Lead365 CRM features for Indian SMBs and MSMEs: Meta Lead Ads sync, website popups and widgets, lead form builder, visual pipeline, automation workflows and Conversions API. Each feature explained step by step."
    meta-keywords="Lead365 features, CRM for SMB India, MSME CRM, Meta lead ads CRM, website popup lead capture, lead form builder, visual pipeline, WhatsApp automation, Conversions API"
    :schemas="$schemas"
    :breadcrumbs="$breadcrumbs"
>
    <div class="ld-site">
        <section class="page-hero">
            <div class="shell">
                <span class="eyebrow">The product</span>
                <h1>Six focused tools. <span class="serif">One simple CRM.</span></h1>
                <p class="sub">Each piece of Lead365 does one job well, and every piece writes into the same pipeline. Open any feature to see exactly how it works, step by step.</p>
                <div class="hero-ctas">
                    <a class="btn btn-primary" href="{{ $trialUrl }}">{{ $trialCta }} — all features included <span class="arrow">→</span></a>
                    <a class="btn btn-ghost" href="{{ route('website.pricing') }}">See pricing</a>
                </div>
            </div>
        </section>

        <section class="features feature-index" id="platform-features" style="padding-top:0">
            <div class="shell">
                <div class="feature-card-grid">
                    @foreach($features as $slug => $feature)
                        <article class="feature-card reveal" id="{{ $slug }}">
                            <header class="feature-card-head">
                                <span class="ico"><x-icon :name="$feature['icon']" :size="22"/></span>
                                <div>
                                    <small>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }} / {{ count($features) }}</small>
                                    <h2>{{ $feature['name'] }}</h2>
                                </div>
                            </header>
                            <p>{{ $feature['short'] }}</p>
                            <x-process-flow :steps="$feature['process']" compact :label="$feature['name'] . ' in four steps'"/>
                            <a class="feature-card-link" href="{{ route('website.feature', $slug) }}">How {{ $feature['name'] }} works <x-icon name="arrow-right" :size="15"/></a>
                        </article>
                    @endforeach
                </div>

                <div class="feature-overall">
                    <header class="ft-section-heading">
                        <div>
                            <span class="eyebrow">How it all fits together</span>
                            <h2>Capture once. <span class="serif">Follow up everywhere.</span></h2>
                        </div>
                        <p>Ads, your website and WhatsApp feed one pipeline. Workflows assign and remind. Reports show what converts, and the Conversions API teaches Meta who your customers are.</p>
                    </header>
                    @php
                        $overallSteps = [
                            ['icon' => 'megaphone', 'title' => 'Capture', 'desc' => 'Meta lead ads, website popups, forms and WhatsApp enquiries arrive in one inbox.'],
                            ['icon' => 'users', 'title' => 'Organise', 'desc' => 'Each lead gets a stage, an owner and the campaign it came from.'],
                            ['icon' => 'workflow', 'title' => 'Follow up', 'desc' => 'Workflows send WhatsApp replies and create dated follow-ups automatically.'],
                            ['icon' => 'chart', 'title' => 'Grow', 'desc' => 'Reports and the Conversions API show which ads bring customers, not just leads.'],
                        ];
                    @endphp
                    <x-process-flow :steps="$overallSteps" label="How Lead365 fits together, step by step"/>
                </div>

                <div class="feature-index-cta">
                    <a class="btn btn-primary" href="{{ $trialUrl }}">{{ $trialCta }} — all features included <span class="arrow">→</span></a>
                    <p class="sub" style="margin:14px auto 0">No credit card required. Set up in about 30 minutes.</p>
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
