<x-website-layout
    title="Lead365 CRM Features | Leads, WhatsApp, Invoicing, Tasks, HR & Payroll"
    meta-description="Explore Lead365 CRM features for Indian SMBs and MSMEs: Meta Lead Ads sync, WhatsApp, visual pipeline, automations, GST invoices, tasks, projects, calendar, greetings, hiring, attendance and payroll. Each explained step by step."
    meta-keywords="Lead365 features, CRM for SMB India, MSME CRM, Meta lead ads CRM, GST invoice CRM, task management, payroll for small business, WhatsApp automation, Conversions API"
    :schemas="$schemas"
    :breadcrumbs="$breadcrumbs"
>
    <div class="ld-site">
        <section class="page-hero">
            <div class="shell">
                <span class="eyebrow">The product</span>
                <h1>Sales, work and payroll. <span class="serif">One simple CRM.</span></h1>
                <p class="sub">{{ count($features) }} focused tools that each do one job well, all in the same workspace. Turn on what your team needs now and add the rest later. Open any feature to see exactly how it works, step by step.</p>
                <div class="hero-ctas">
                    <a class="btn btn-primary" href="{{ $trialUrl }}">{{ $trialCta }} — all features included <span class="arrow">→</span></a>
                    <a class="btn btn-ghost" href="{{ route('website.pricing') }}">See pricing</a>
                </div>
            </div>
        </section>

        <section class="features feature-index" id="platform-features" style="padding-top:0">
            <div class="shell">
                @php
                    $groupLabels = [
                        'sales' => ['Sell more', 'Capture, follow up', 'and get paid.', 'Leads from ads, WhatsApp and your website flow into one pipeline, then move through follow-up, quotation and invoice without leaving Lead365.'],
                        'operations' => ['Run the day-to-day', 'Keep the work', 'moving.', 'Tasks, projects, calendar, meetings, notes and team chat give everyone a clear picture of what is due, who owns it and what comes next.'],
                        'hr' => ['Team & HR', 'Look after the people', 'behind the sales.', 'Hiring, staff records, attendance, leave and payroll for small teams, in the same tool the team already uses every day.'],
                    ];
                    $number = 0;
                @endphp

                @foreach ($groupLabels as $group => [$kicker, $heading, $tagline, $blurb])
                    @if (!empty($grouped[$group]))
                    <section class="feature-group" aria-labelledby="feature-group-{{ $group }}">
                        <header class="ft-section-heading">
                            <div>
                                <span class="eyebrow">{{ $kicker }}</span>
                                <h2 id="feature-group-{{ $group }}">{{ $heading }} <span class="serif">{{ $tagline }}</span></h2>
                            </div>
                            <p>{{ $blurb }}</p>
                        </header>
                        <div class="feature-card-grid">
                            @foreach ($grouped[$group] as $slug => $feature)
                                @php
                                    $number++;
                                @endphp
                                <article class="feature-card reveal" id="{{ $slug }}">
                                    <header class="feature-card-head">
                                        <span class="ico"><x-icon :name="$feature['icon']" :size="22"/></span>
                                        <div>
                                            <small>{{ str_pad((string) $number, 2, '0', STR_PAD_LEFT) }} / {{ count($features) }}</small>
                                            <h3>{{ $feature['name'] }}</h3>
                                        </div>
                                    </header>
                                    <p>{{ $feature['short'] }}</p>
                                    <x-process-flow :steps="$feature['process']" compact :label="$feature['name'] . ' in four steps'"/>
                                    <a class="feature-card-link" href="{{ route('website.feature', $slug) }}">How {{ $feature['name'] }} works <x-icon name="arrow-right" :size="15"/></a>
                                </article>
                            @endforeach
                        </div>
                    </section>
                    @endif
                @endforeach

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
                            ['icon' => 'users', 'title' => 'Organise', 'desc' => 'Each lead gets a stage, an owner and the campaign it came from. Tasks and meetings keep the follow-up on track.'],
                            ['icon' => 'workflow', 'title' => 'Follow up', 'desc' => 'Workflows send WhatsApp replies and create dated follow-ups automatically. Quotes and invoices close the deal.'],
                            ['icon' => 'chart', 'title' => 'Grow', 'desc' => 'Reports and the Conversions API show which ads bring customers. Targets, attendance and payroll keep the team growing too.'],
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
