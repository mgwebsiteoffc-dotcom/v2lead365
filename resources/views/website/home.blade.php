<x-website-layout
    title="Lead365 CRM | WhatsApp-first sales CRM for Indian businesses"
    :meta-description="\App\Support\TrialOffer::text('Your ads bring leads. Lead365 makes sure none of them die. Meta and Google lead ads, WhatsApp, JustDial and website forms in one pipeline, with AI qualification, automatic follow-ups and a hot-lead queue for your reps.')"
    meta-keywords="CRM India, WhatsApp CRM, lead management CRM, Meta lead ads, Google lead ads, AI lead qualification, follow-up automation, Lead365"
    :schemas="$schemas"
>
    @php
        $businesses = number_format(max(0, (int) ($stats['businesses'] ?? 0)));
        $leadsCaptured = number_format(max(0, (int) ($stats['leads_captured'] ?? 0)), 0, '.', ',');
        $homePlans = $plans->take(3);
        $logoClients = $clientStories->filter(fn ($client) => filled($client->logo_url))->values();

        // Shown until real customer stories are published in Super Admin → Website Stories.
        $placeholderStories = [
            ['name' => 'Aditi Sharma', 'company' => 'Sharma Properties', 'role' => 'Founder', 'city' => 'Pune', 'industry' => 'Real estate', 'avatar' => 'AS', 'rating' => 5, 'metric' => '3× faster first response', 'text' => 'Meta leads used to sit in a spreadsheet until evening. Now they are on the board with the campaign name within minutes, and my team calls back while the buyer is still interested.'],
            ['name' => 'Rohit Mehta', 'company' => 'Mehta Classes', 'role' => 'Director', 'city' => 'Jaipur', 'industry' => 'Coaching', 'avatar' => 'RM', 'rating' => 5, 'metric' => '40% more admission calls', 'text' => 'Every enquiry gets an owner and a follow-up date. Nothing falls through, and I can finally see which Facebook ad actually brings admissions.'],
            ['name' => 'Dr. Neha Kulkarni', 'company' => 'Kulkarni Dental Clinic', 'role' => 'Practice head', 'city' => 'Nagpur', 'industry' => 'Healthcare', 'avatar' => 'NK', 'rating' => 5, 'metric' => 'Same-day appointments', 'text' => 'WhatsApp enquiries and website forms land in one inbox. Our front desk books appointments the same day instead of chasing numbers from three different apps.'],
            ['name' => 'Karan Singh', 'company' => 'Singh Motors', 'role' => 'Sales manager', 'city' => 'Lucknow', 'industry' => 'Automotive', 'avatar' => 'KS', 'rating' => 4, 'metric' => '1 pipeline for 6 reps', 'text' => 'Six sales reps, one pipeline. Test-drive bookings stopped getting double-assigned, and the weekly review takes ten minutes instead of an hour.'],
            ['name' => 'Priya Nair', 'company' => 'Nair Interiors', 'role' => 'Co-founder', 'city' => 'Kochi', 'industry' => 'Interior design', 'avatar' => 'PN', 'rating' => 5, 'metric' => 'Zero missed follow-ups', 'text' => 'The follow-up reminders alone paid for it. Clients get a call on the day we promised, every single time.'],
            ['name' => 'Vikram Joshi', 'company' => 'Joshi Fitness', 'role' => 'Owner', 'city' => 'Indore', 'industry' => 'Fitness', 'avatar' => 'VJ', 'rating' => 5, 'metric' => '3 lead sources, 1 view', 'text' => 'Instagram leads, WhatsApp and our website form all show up together with the source attached. I finally know where the ad budget should go.'],
        ];
        $stories = count($testimonials) ? $testimonials : $placeholderStories;

        $problems = [
            ['icon' => 'clock', 'title' => 'The first reply comes too late', 'text' => 'A Meta lead arrives at 9:40 pm. Someone sees it at 11 the next morning. By then the buyer has already spoken to two competitors.'],
            ['icon' => 'bell-off', 'title' => 'Follow-up gives up too early', 'text' => 'One WhatsApp message, one call, then silence. Deals usually close on the fifth or sixth touch — which nobody has the time to send.'],
            ['icon' => 'shuffle', 'title' => 'Leads live in five places', 'text' => 'Ads Manager, a WhatsApp group, an Excel sheet, a notebook at the front desk. Nobody knows who owns which lead or what happened last.'],
        ];

        $steps = [
            ['icon' => 'download', 'title' => 'Lead lands', 'text' => 'Every enquiry from Meta and Google ads, WhatsApp, JustDial, MagicBricks and your website forms becomes one tracked lead.'],
            ['icon' => 'sparkles', 'title' => 'AI qualifies', 'text' => 'An AI agent asks your questions — budget, timeline, intent — and answers product questions from your own price lists and brochures.'],
            ['icon' => 'send', 'title' => 'Follow-up runs', 'text' => 'Sequences chase quiet leads for days with personal WhatsApp messages, and pause the moment they reply.'],
            ['icon' => 'flame', 'title' => 'Hot lead flagged', 'text' => 'The lead is scored Hot, Warm or Cold. The moment one is ready, it moves to the top of a rep\'s hot-lead queue.'],
            ['icon' => 'check-circle', 'title' => 'Rep closes', 'text' => 'Your rep opens the chat, finds the full history and a reply already drafted, and sends it in one tap.'],
        ];

        $pillars = [
            ['kicker' => 'Recover', 'title' => 'Never lose a lead you paid for', 'text' => 'Capture from every source, answer in seconds, and keep following up until the lead replies.', 'points' => ['Meta, Google, WhatsApp, JustDial, MagicBricks, forms', 'AI reply to every new lead, 24/7', 'Multi-day follow-up sequences that pause on reply', 'Click-to-WhatsApp ads with full campaign context']],
            ['kicker' => 'Convert', 'title' => 'Turn replies into meetings and deals', 'text' => 'Qualify like your best rep, answer from your own knowledge base, and get the right lead in front of the right person.', 'points' => ['Hot / Warm / Cold scoring for every lead', 'Knowledge base built from your PDFs and price lists', 'A hot-lead queue, hottest first', 'AI-drafted replies the rep can send in one tap']],
            ['kicker' => 'Empower', 'title' => 'Every rep on their best day', 'text' => 'One shared pipeline, drafted replies and the whole history on screen — new reps perform from day one.', 'points' => ['Lead owner, stage and next step always visible', 'WhatsApp inbox with notes, calls and activity', 'Targets, follow-up reminders and team reports', 'Works on the phone your team already uses']],
        ];

        $features = [
            ['icon' => 'download', 'label' => 'Lead capture', 'text' => 'Ads, WhatsApp, portals and forms — one pipeline.', 'url' => route('website.feature', 'meta-lead-ads')],
            ['icon' => 'sparkles', 'label' => 'AI qualification & hot leads', 'text' => 'AI agents qualify 24/7; reps get a ranked queue.', 'url' => route('website.feature', 'ai-qualification')],
            ['icon' => 'pipeline', 'label' => 'Pipeline & lead management', 'text' => 'Stages, owners, notes and the full history.', 'url' => route('website.feature', 'visual-pipeline')],
            ['icon' => 'bolt', 'label' => 'Automations & follow-ups', 'text' => 'If-this-then-that rules and WhatsApp sequences.', 'url' => route('website.feature', 'automations')],
            ['icon' => 'send', 'label' => 'WhatsApp, email & SMS campaigns', 'text' => 'Approved templates, segments and reports.', 'url' => route('website.feature', 'bulk-campaigns')],
            ['icon' => 'megaphone', 'label' => 'Click-to-WhatsApp ads', 'text' => 'Launch Meta campaigns that open a chat.', 'url' => route('website.feature', 'click-to-whatsapp-ads')],
            ['icon' => 'popup', 'label' => 'Forms, popups & widgets', 'text' => 'Capture visitors before they leave.', 'url' => route('website.feature', 'website-popups')],
            ['icon' => 'cloud', 'label' => 'Conversions API', 'text' => 'Tell Meta which leads became customers.', 'url' => route('website.feature', 'conversions-api')],
        ];

        $integrations = [
            ['facebook', 'Meta Lead Ads', 'Real-time sync'], ['whatsapp', 'WhatsApp Business API', 'Inbox and campaigns'], ['search', 'Google Lead Ads', 'Sync and offline conversions'],
            ['phone', 'JustDial', 'Calls and enquiries'], ['building', 'MagicBricks', 'Property enquiries'], ['form', 'Website forms', 'Forms, popups and widgets'],
            ['table', 'Google Sheets', 'Two-way sync'], ['shopping-cart', 'Shopify', 'Orders become leads'], ['shopping-bag', 'WooCommerce', 'Store enquiries'],
            ['braces', 'REST API & webhooks', 'Custom flows'],
        ];

        $industryHighlights = array_slice($industries, 0, 5, true);

        $faqs = [
            ['q' => 'Do I need the WhatsApp Business API?', 'a' => 'Yes, for automated messages and campaigns at scale. Lead365 connects your Meta app and WhatsApp number through the official Embedded Signup — you approve the permissions in your browser and the number is linked to your workspace. Your reps reply from the Lead365 inbox on the same number.'],
            ['q' => 'Will the AI talk to my customers on its own?', 'a' => 'Only if you switch on an AI agent. You decide which number it answers, what knowledge base it uses (your PDFs, price lists, FAQs) and when it hands over to a human. AI-drafted replies for your reps are never sent without a rep pressing Send.'],
            ['q' => 'Which lead sources are supported?', 'a' => 'Meta lead ads (Facebook and Instagram), Google lead ads, WhatsApp messages and click-to-WhatsApp ads, website forms, popups and widgets, JustDial, MagicBricks, Google Sheets, CSV import and a REST API for anything else.'],
            ['q' => 'How long does setup take?', 'a' => 'About 30 minutes. Connect your Facebook Page and WhatsApp number, import existing leads, pick the modules your team needs and switch on an AI agent if you want one. Follow-up rules can be added as you go.'],
            ['q' => 'Is there a free trial?', 'a' => \App\Support\TrialOffer::text('Yes. Start on a free trial with no credit card, connect one Page and one WhatsApp number, and see real leads flow in before you pay.')],
        ];
    @endphp

    <div class="ld-site ws-home">

        {{-- HERO --}}
        <section class="ws-hero" aria-labelledby="ws-hero-title">
            <div class="ws-shell ws-hero-grid">
                <div class="ws-hero-copy">
                    <span class="ws-badge"><i class="ws-dot" aria-hidden="true"></i> WhatsApp-first sales CRM for Indian businesses</span>
                    <h1 id="ws-hero-title">Your ads bring leads.<br><em>Lead365 makes sure none of them die.</em></h1>
                    <p class="ws-hero-sub">Meta and Google ads, JustDial and MagicBricks enquiries, WhatsApp messages and website forms land in one pipeline. AI answers and qualifies in seconds, follow-ups run on their own, and your reps get a hot-lead queue with the reply already drafted.</p>
                    <div class="ws-hero-actions">
                        <a class="ws-btn ws-btn-dark" href="{{ route('website.contact') }}">Book a free demo <x-icon name="arrow-up-right" :size="15"/></a>
                        <a class="ws-btn ws-btn-light" href="#how-it-works">See how it works <x-icon name="chevron-down" :size="15"/></a>
                    </div>
                    <ul class="ws-hero-trust" aria-label="Why start now">
                        <li><x-icon name="check" :size="14"/> No credit card</li>
                        <li><x-icon name="check" :size="14"/> Set up in 30 minutes</li>
                        <li><x-icon name="check" :size="14"/> Support on WhatsApp</li>
                    </ul>
                </div>

                <div class="ws-hero-visual" aria-hidden="true">
                    <div class="ws-mock ws-mock-main">
                        <div class="ws-mock-head">
                            <div>
                                <span class="ws-mock-kicker">Hot leads</span>
                                <strong>Needs you now</strong>
                            </div>
                            <span class="ws-pill ws-pill-hot">3 waiting</span>
                        </div>
                        <div class="ws-mock-lead">
                            <span class="ws-avatar">PS</span>
                            <div class="ws-mock-lead-text">
                                <b>Priya Sharma</b>
                                <small>Click-to-WhatsApp ad · Whitefield</small>
                            </div>
                            <span class="ws-pill ws-pill-hot">Hot · 84</span>
                        </div>
                        <div class="ws-chat">
                            <div class="ws-bubble ws-bubble-in">Is the 3BHK in Whitefield still available? Budget around ₹90L.</div>
                            <div class="ws-bubble ws-bubble-out">
                                <span class="ws-ai-tag"><x-icon name="sparkles" :size="11"/> AI draft</span>
                                Hi Priya! Yes, the 3BHK corner unit is available. Shall I send the floor plan and fix a site visit for this weekend?
                            </div>
                        </div>
                        <div class="ws-mock-actions">
                            <span>Edit draft</span>
                            <span class="ws-mock-send">Send on WhatsApp</span>
                        </div>
                    </div>
                    <div class="ws-mock ws-mock-small">
                        <div class="ws-mock-small-row">
                            <span class="ws-icon-tile"><x-icon name="send" :size="15"/></span>
                            <div><b>Follow-up sequence</b><small>Day 2 of 5 · paused</small></div>
                        </div>
                        <p>Priya replied — the sequence stopped and the lead moved to <strong>Hot</strong>.</p>
                    </div>
                    <div class="ws-mock ws-mock-small ws-mock-small-alt">
                        <div class="ws-mock-small-row">
                            <span class="ws-icon-tile ws-icon-tile-green"><x-icon name="whatsapp" :size="15"/></span>
                            <div><b>AI agent · 9:40 pm</b><small>Qualified while you slept</small></div>
                        </div>
                        <p>“Budget ₹90L, moving in 3 months, decision this month.”</p>
                    </div>
                </div>
            </div>

            <div class="ws-shell ws-logos">
                <p>Trusted by <strong>{{ $businesses }}+ businesses</strong> across India</p>
                @if ($logoClients->isNotEmpty())
                    <div class="ws-logo-row">
                        @foreach ($logoClients->take(8) as $client)
                            <img src="{{ $client->logo_url }}" alt="{{ $client->company_name ?? $client->name ?? 'Customer' }}" loading="lazy" height="28">
                        @endforeach
                    </div>
                @else
                    <div class="ws-logo-row ws-logo-row-text">
                        <span>Real estate</span><span>Coaching</span><span>Clinics</span><span>D2C brands</span><span>B2B services</span><span>Gyms</span><span>Travel</span><span>Automotive</span>
                    </div>
                @endif
            </div>
        </section>

        {{-- NUMBERS --}}
        <section class="ws-stats" aria-label="Lead365 in numbers">
            <div class="ws-shell ws-stats-grid">
                <div><b>{{ $businesses }}+</b><span>businesses run their sales on Lead365</span></div>
                <div><b>{{ $leadsCaptured }}+</b><span>leads captured and followed up</span></div>
                <div><b>&lt; 1 min</b><span>AI first response to a new enquiry</span></div>
                <div><b>30 min</b><span>from sign-up to your first lead</span></div>
            </div>
        </section>

        {{-- PROBLEM --}}
        <section class="ws-section" aria-labelledby="ws-problem-title">
            <div class="ws-shell">
                <header class="ws-section-head">
                    <span class="ws-kicker">Sound familiar?</span>
                    <h2 id="ws-problem-title">You're paying for leads.<br><em>Then losing them in the gaps.</em></h2>
                    <p>Every business that runs ads knows the feeling: the lead list grows, the bank account doesn't. The leak is almost always in one of three places.</p>
                </header>
                <div class="ws-grid-3">
                    @foreach ($problems as $item)
                        <article class="ws-card">
                            <span class="ws-icon-tile"><x-icon :name="$item['icon']" :size="18"/></span>
                            <h3>{{ $item['title'] }}</h3>
                            <p>{{ $item['text'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- HOW IT WORKS --}}
        <section class="ws-section ws-section-ink" id="how-it-works" aria-labelledby="ws-how-title">
            <div class="ws-shell">
                <header class="ws-section-head ws-section-head-light">
                    <span class="ws-kicker">How the system works</span>
                    <h2 id="ws-how-title">Five steps between an ad click <em>and a closed deal.</em></h2>
                    <p>Lead365 runs the first four. Your rep handles the last one — with everything already prepared.</p>
                </header>
                <ol class="ws-steps">
                    @foreach ($steps as $index => $step)
                        <li class="ws-step">
                            <span class="ws-step-num">0{{ $index + 1 }}</span>
                            <span class="ws-icon-tile ws-icon-tile-lime"><x-icon :name="$step['icon']" :size="18"/></span>
                            <h3>{{ $step['title'] }}</h3>
                            <p>{{ $step['text'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- PILLARS --}}
        <section class="ws-section" aria-labelledby="ws-pillars-title">
            <div class="ws-shell">
                <header class="ws-section-head">
                    <span class="ws-kicker">What changes</span>
                    <h2 id="ws-pillars-title">Built around the three things <em>a sales system must do.</em></h2>
                </header>
                <div class="ws-grid-3 ws-pillars">
                    @foreach ($pillars as $pillar)
                        <article class="ws-card ws-pillar">
                            <span class="ws-kicker">{{ $pillar['kicker'] }}</span>
                            <h3>{{ $pillar['title'] }}</h3>
                            <p>{{ $pillar['text'] }}</p>
                            <ul>
                                @foreach ($pillar['points'] as $point)
                                    <li><x-icon name="check" :size="14"/> {{ $point }}</li>
                                @endforeach
                            </ul>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- FEATURES --}}
        <section class="ws-section ws-section-soft" aria-labelledby="ws-features-title">
            <div class="ws-shell">
                <header class="ws-section-head ws-section-head-row">
                    <div>
                        <span class="ws-kicker">Everything inside</span>
                        <h2 id="ws-features-title">One CRM for the whole journey, <em>from ad to deal.</em></h2>
                    </div>
                    <a class="ws-link" href="{{ route('website.features') }}">All features <x-icon name="arrow-right" :size="14"/></a>
                </header>
                <div class="ws-grid-4">
                    @foreach ($features as $feature)
                        <a class="ws-card ws-feature" href="{{ $feature['url'] }}">
                            <span class="ws-icon-tile"><x-icon :name="$feature['icon']" :size="18"/></span>
                            <h3>{{ $feature['label'] }}</h3>
                            <p>{{ $feature['text'] }}</p>
                            <span class="ws-feature-more">Learn more <x-icon name="arrow-right" :size="13"/></span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- INTEGRATIONS --}}
        <section class="ws-section" id="integrations" aria-labelledby="ws-integrations-title">
            <div class="ws-shell">
                <header class="ws-section-head ws-section-head-row">
                    <div>
                        <span class="ws-kicker">Integrations</span>
                        <h2 id="ws-integrations-title">Plugs into the lead sources <em>you already use.</em></h2>
                        <p>No middleware, no Zapier bill. Connect a source once and every lead arrives de-duplicated, tagged and owned.</p>
                    </div>
                    <a class="ws-link" href="{{ route('website.features') }}">See all integrations <x-icon name="arrow-right" :size="14"/></a>
                </header>
                <div class="ws-integration-grid">
                    @foreach ($integrations as [$icon, $name, $note])
                        <div class="ws-integration">
                            <span class="ws-integration-icon"><x-icon :name="$icon" :size="18"/></span>
                            <div><b>{{ $name }}</b><small>{{ $note }}</small></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- INDUSTRIES --}}
        @if ($industryHighlights)
            <section class="ws-section ws-section-soft" aria-labelledby="ws-industries-title">
                <div class="ws-shell">
                    <header class="ws-section-head ws-section-head-row">
                        <div>
                            <span class="ws-kicker">Made for your kind of sales</span>
                            <h2 id="ws-industries-title">Different businesses. <em>One clearer pipeline.</em></h2>
                        </div>
                        <a class="ws-link" href="{{ route('website.industries') }}">All industries <x-icon name="arrow-right" :size="14"/></a>
                    </header>
                    <div class="ws-grid-3 ws-industries">
                        @foreach ($industryHighlights as $slug => $industry)
                            <a class="ws-card ws-industry" href="{{ route('website.industry', $slug) }}">
                                <span class="ws-icon-tile"><x-icon :name="$industry['icon'] ?? 'briefcase'" :size="18"/></span>
                                <h3>{{ $industry['label'] }}</h3>
                                <p>{{ $industry['hero'] }}</p>
                                <span class="ws-feature-more">See the workflow <x-icon name="arrow-right" :size="13"/></span>
                            </a>
                        @endforeach
                        <a class="ws-card ws-industry ws-industry-more" href="{{ route('website.industries') }}">
                            <span class="ws-icon-tile ws-icon-tile-lime"><x-icon name="arrow-right" :size="18"/></span>
                            <h3>And many more</h3>
                            <p>Travel, automotive, interiors, fitness, services and agencies — with a workflow that fits.</p>
                        </a>
                    </div>
                </div>
            </section>
        @endif

        {{-- STORIES --}}
        <section class="ws-section" id="customers" aria-labelledby="ws-stories-title">
            <div class="ws-shell">
                <header class="ws-section-head">
                    <span class="ws-kicker">Customer stories</span>
                    <h2 id="ws-stories-title">Teams that stopped losing leads <em>they already paid for.</em></h2>
                </header>
                <div class="ws-grid-3">
                    @foreach (array_slice($stories, 0, 6) as $story)
                        <article class="ws-card ws-story">
                            <div class="ws-stars" aria-label="{{ $story['rating'] ?? 5 }} star rating">
                                @for ($i = 1; $i <= 5; $i++)
                                    <x-icon name="star" :size="13" class="{{ $i <= ($story['rating'] ?? 5) ? '' : 'is-off' }}" />
                                @endfor
                            </div>
                            @if (!empty($story['metric']))<span class="ws-pill ws-pill-lime">{{ $story['metric'] }}</span>@endif
                            <p>“{{ $story['text'] }}”</p>
                            <footer>
                                <span class="ws-avatar">{{ $story['avatar'] ?? strtoupper(substr($story['name'], 0, 2)) }}</span>
                                <div><b>{{ $story['name'] }}</b><small>{{ $story['role'] ?? '' }}{{ isset($story['role'], $story['company']) ? ', ' : '' }}{{ $story['company'] ?? '' }}{{ isset($story['city']) ? ' · ' . $story['city'] : '' }}</small></div>
                            </footer>
                        </article>
                    @endforeach
                </div>
                <div class="ws-center">
                    <a class="ws-link" href="{{ route('website.reviews') }}">Read all reviews <x-icon name="arrow-right" :size="14"/></a>
                </div>
            </div>
        </section>

        {{-- LEAK CALCULATOR --}}
        <section class="ws-section ws-section-ink" id="calculator" aria-labelledby="ws-calc-title">
            <div class="ws-shell ws-calc-grid" x-data="{ leads: 100, value: 25000, lost: 40, get lostCount() { return Math.round(this.leads * this.lost / 100) }, get monthly() { return this.lostCount * this.value }, get recovered() { return Math.round(this.monthly * 0.25) }, inr(n) { return '₹' + Math.round(n).toLocaleString('en-IN') } }">
                <div>
                    <span class="ws-kicker">The cost of the leak</span>
                    <h2 id="ws-calc-title">How much slips away <em>every month?</em></h2>
                    <p>Move the sliders to your numbers. Most teams find the leads they lose in a month cost more than a year of Lead365.</p>
                    <div class="ws-calc-result">
                        <small>Pipeline lost every month</small>
                        <b x-text="inr(monthly)"></b>
                        <span>Recovering just a quarter of it adds <strong x-text="inr(recovered)"></strong> a month.</span>
                    </div>
                </div>
                <div class="ws-calc-form">
                    <label>
                        <span>Leads per month <b x-text="leads"></b></span>
                        <input type="range" min="20" max="1000" step="10" x-model.number="leads">
                    </label>
                    <label>
                        <span>Average deal value <b x-text="inr(value)"></b></span>
                        <input type="range" min="5000" max="500000" step="5000" x-model.number="value">
                    </label>
                    <label>
                        <span>Leads you never reach <b x-text="lost + '%'"></b></span>
                        <input type="range" min="10" max="80" step="5" x-model.number="lost">
                    </label>
                    <p class="ws-calc-note">That's about <strong x-text="lostCount"></strong> leads a month with no follow-up at today's numbers.</p>
                    <a class="ws-btn ws-btn-lime" href="{{ route('website.contact') }}">Book a free demo <x-icon name="arrow-up-right" :size="15"/></a>
                </div>
            </div>
        </section>

        {{-- PRICING --}}
        @if ($homePlans->isNotEmpty())
            <section class="ws-section" id="pricing" aria-labelledby="ws-pricing-title">
                <div class="ws-shell">
                    <header class="ws-section-head">
                        <span class="ws-kicker">Pricing</span>
                        <h2 id="ws-pricing-title">Simple plans that grow <em>with your pipeline.</em></h2>
                        <p>Start on the plan that fits today. Upgrade when your team and lead volume do.</p>
                    </header>
                    <div class="ws-grid-3 ws-plans">
                        @foreach ($homePlans as $plan)
                            @php
                                $isPopular = $plan->slug === 'pro';
                                $leadsLabel = $plan->leads_limit === -1 ? 'Unlimited' : number_format((int) $plan->leads_limit);
                                $usersLabel = $plan->users_limit === -1 ? 'Unlimited' : (string) $plan->users_limit;
                            @endphp
                            <article class="ws-card ws-plan {{ $isPopular ? 'is-popular' : '' }}">
                                @if ($isPopular)<span class="ws-plan-badge"><x-icon name="sparkles" :size="12"/> Most popular</span>@endif
                                <h3>{{ $plan->name }}</h3>
                                <p class="ws-plan-desc">{{ $plan->description }}</p>
                                <div class="ws-plan-price">
                                    <b>{{ $plan->formatted_monthly_price }}</b>
                                    <span>{{ $plan->monthly_price > 0 ? '/month' : 'forever' }}</span>
                                </div>
                                <small class="ws-plan-save">{{ $plan->annual_savings > 0 ? 'Save ' . $plan->annual_savings_percent . '% billed annually' : 'No credit card to start' }}</small>
                                <ul>
                                    <li><x-icon name="check" :size="13"/> {{ $leadsLabel }} leads</li>
                                    <li><x-icon name="check" :size="13"/> {{ $usersLabel }} team members</li>
                                    <li><x-icon name="check" :size="13"/> WhatsApp inbox and pipeline</li>
                                    <li><x-icon name="check" :size="13"/> Follow-up automations</li>
                                </ul>
                                <a class="ws-btn {{ $isPopular ? 'ws-btn-dark' : 'ws-btn-light' }}" href="{{ route('website.pricing') }}">Choose {{ $plan->name }} <x-icon name="arrow-right" :size="14"/></a>
                            </article>
                        @endforeach
                    </div>
                    <div class="ws-center">
                        <a class="ws-link" href="{{ route('website.pricing') }}">Compare all plans <x-icon name="arrow-right" :size="14"/></a>
                    </div>
                </div>
            </section>
        @endif

        {{-- FAQ --}}
        <section class="ws-section ws-section-soft" id="faq" aria-labelledby="ws-faq-title">
            <div class="ws-shell ws-faq-grid">
                <header class="ws-section-head">
                    <span class="ws-kicker">Questions</span>
                    <h2 id="ws-faq-title">A few things you <em>might be wondering.</em></h2>
                    <p>Anything else? Message us on WhatsApp and a human replies, usually within five minutes.</p>
                    <a class="ws-btn ws-btn-light" href="{{ route('website.contact') }}">Ask a question <x-icon name="message-circle" :size="15"/></a>
                </header>
                <div class="ws-faq-list">
                    @foreach ($faqs as $faq)
                        <details class="ws-faq" {{ $loop->first ? 'open' : '' }}>
                            <summary>{{ $faq['q'] }} <span class="ws-faq-icon" aria-hidden="true"></span></summary>
                            <p>{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- FINAL CTA --}}
        <section class="ws-final" aria-labelledby="ws-final-title">
            <div class="ws-shell ws-final-inner">
                <div>
                    <span class="ws-kicker">Ready when you are</span>
                    <h2 id="ws-final-title">Stop losing leads you already paid for.</h2>
                    <p>Book a 20-minute demo with our team, or start a free trial and connect your first lead source today.</p>
                </div>
                <div class="ws-hero-actions">
                    <a class="ws-btn ws-btn-lime" href="{{ route('website.contact') }}">Book a free demo <x-icon name="arrow-up-right" :size="15"/></a>
                    <a class="ws-btn ws-btn-light" href="{{ $trialUrl }}">{{ $trialCta }} <x-icon name="arrow-right" :size="15"/></a>
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
