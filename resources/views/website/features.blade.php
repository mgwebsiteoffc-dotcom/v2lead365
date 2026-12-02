<x-website-layout
    title="Features"
    meta-description="All Lead365 CRM features for India: Meta lead sync, website popups, form builder, pipeline, WhatsApp automation, Conversions API, call tracking, and reports."
    meta-keywords="Lead365 features, Meta leads CRM India, website popups, WhatsApp automation CRM, Conversions API CRM"
    :schemas="[\App\Services\SeoService::softwareSchema()]"
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'Features']]"
>
    <x-slot:title>Features</x-slot:title>

    <div class="ld-site">
        <section class="page-hero ld-feature-intro">
            <div class="shell">
                <span class="eyebrow" style="justify-content:center">The Platform</span>
                <h1>Everything you need to <span class="serif">convert leads.</span></h1>
                <p class="sub">One platform to capture, manage, and convert leads from Meta Ads, your website, and more.</p>
                <div class="ld-feature-actions">
                    <a class="btn btn-primary" href="{{ $trialUrl }}">{{ $trialCta }} <span aria-hidden="true">↗</span></a>
                    <a class="btn btn-ghost" href="#platform-features">Explore features <span aria-hidden="true">↓</span></a>
                </div>
            </div>
        </section>

        <section class="features ld-feature-library" id="platform-features">
            <div class="shell">
                <div class="feat-rows">
                    @foreach([
                        [
                            'image' => 'meta-leads.png',
                            'title' => 'Meta Lead Ads Integration',
                            'alt' => 'Lead365 Meta Lead Ads CRM auto-sync for India',
                            'desc' => 'Auto-sync leads from Facebook & Instagram ads in real-time. No more downloading CSV files.',
                            'features' => [
                                'Real-time webhook sync',
                                'Auto-tag by campaign name',
                                'Instant push notifications',
                                'Duplicate detection',
                                'All lead fields captured',
                            ],
                        ],
                        [
                            'image' => 'popups.png',
                            'title' => 'Website Popups & Widgets',
                            'alt' => 'Lead365 website popup lead capture widgets',
                            'desc' => 'Capture website visitors with entry popups, exit-intent popups, floating buttons, and slide-in bars.',
                            'features' => [
                                'Entry popup with time delay',
                                'Exit-intent detection',
                                'Floating chat button',
                                'Mobile responsive',
                                'A/B testing ready',
                            ],
                        ],
                        [
                            'image' => 'form-builder.png',
                            'title' => 'Lead Form Builder',
                            'alt' => 'Lead365 lead form builder for Indian businesses',
                            'desc' => 'Create beautiful lead forms with 11 field types. Share via link, QR code, WhatsApp, or embed on website.',
                            'features' => [
                                'Drag-and-drop builder',
                                '11 field types',
                                'QR code generation',
                                'WhatsApp share',
                                'iFrame embed code',
                            ],
                        ],
                        [
                            'image' => 'pipeline.png',
                            'title' => 'Visual Pipeline',
                            'alt' => 'Lead365 visual CRM pipeline for lead management',
                            'desc' => 'Drag-and-drop kanban board with industry-specific stages. See every lead\'s status at a glance.',
                            'features' => [
                                'Drag-and-drop cards',
                                '10+ industry templates',
                                'Custom stages & colors',
                                'Quick lead modal',
                                'Stage value tracking',
                            ],
                        ],
                        [
                            'image' => 'automation.png',
                            'title' => 'Automation Workflows',
                            'alt' => 'Lead365 WhatsApp and lead follow-up automation',
                            'desc' => 'Set up auto-replies, auto-assignments, follow-up creation, and more. No coding required.',
                            'features' => [
                                'Auto WhatsApp reply',
                                'Round-robin assignment',
                                'Auto follow-up creation',
                                'Stage-based triggers',
                                'Webhook actions',
                            ],
                        ],
                        [
                            'image' => 'capi.png',
                            'title' => 'Conversions API',
                            'alt' => 'Lead365 Meta Conversions API CRM tracking',
                            'desc' => 'Send conversion signals to Meta for better ad optimization. Reduce your CPL by 20-40%.',
                            'features' => [
                                'Server-side tracking',
                                'Stage-to-event mapping',
                                'PII hashing (SHA-256)',
                                'Bulk retargeting',
                                'Event deduplication',
                            ],
                        ],
                    ] as $item)
                        <div class="feat-row reveal {{ $loop->odd ? 'rev' : '' }}">
                            <div class="feat-media">
                                <img src="{{ asset('images/features/' . $item['image']) }}" alt="{{ $item['alt'] }}" loading="lazy">
                            </div>
                            <div class="feat-copy">
                                <span class="eyebrow">Feature {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <h2>{{ $item['title'] }}</h2>
                                <p>{{ $item['desc'] }}</p>
                                <ul class="f-list">
                                    @foreach($item['features'] as $feat)
                                        <li><span class="tick">✓</span> {{ $feat }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div style="text-align:center;margin-top:20px">
                    <a class="btn btn-primary" href="{{ $trialUrl }}">{{ $trialCta }} — All Features Included <span class="arrow">→</span></a>
                    <p class="sub" style="margin:14px auto 0">No credit card required • Instant setup</p>
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
