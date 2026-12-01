    <x-website-layout
    title="Lead365 CRM | WhatsApp Ads, Lead Capture & Campaign Attribution"
    :meta-description="\App\Support\TrialOffer::text('Turn Meta and WhatsApp ad clicks into trackable leads. Capture WhatsApp enquiries, campaign names and UTMs in one CRM pipeline. ₹99 trial for 30 days.')"
    meta-keywords="CRM India, Meta Ads CRM, Facebook Lead Ads CRM, lead management India, WhatsApp CRM, pipeline CRM, Lead365"
    :schemas="$schemas"
>
@php
    $logoClients = $clientStories->filter(fn ($client) => filled($client->logo_url))->values();
@endphp
<div x-data="{ demoOpen: false }" class="ld-site ld-home">

    {{-- ====== HERO ====== --}}
    <section class="hero">
        <div class="hero-glow" aria-hidden="true"></div>
        <div class="hero-copy">
        <div class="trusted-pill reveal in"><span class="dot"></span> WhatsApp · Ads · CRM · Attribution</div>
        <h1>
            Turn every ad click into a <span class="serif">real conversation.</span>
            <br><span class="hl">Every lead, tracked.</span>
        </h1>
        <p class="hero-sub">Click-to-WhatsApp ads, website forms and Meta leads flow into one CRM — with the source, campaign, UTM tags and next step already attached.</p>
        <div class="hero-ctas">
            <a class="btn btn-primary" href="{{ $trialUrl }}">{{ $siteTrial ? __('website.hero.cta_primary') : $trialCta }} <span class="arrow">→</span></a>
            <button type="button" class="btn btn-ghost" @click="demoOpen = true">▶ {{ __('website.hero.cta_secondary') }}</button>
        </div>
        <div class="hero-meta">
            <span><span class="stars">★★★★★</span> {{ __('website.hero.trust_rating') }}</span>
            <span>{{ __('website.hero.trust_card') }}</span>
            <span>{{ __('website.hero.trust_setup') }}</span>
        </div>

        <div class="hero-chips" id="ldHeroChips">
            <span class="chip active">WhatsApp Click-to-Chat</span><span class="chip">UTM + campaign tracking</span><span class="chip">Meta Lead Ads</span><span class="chip">Tagged enquiries</span><span class="chip">Sales pipeline</span><span class="chip">Auto follow-ups</span><span class="chip">CAPI</span><span class="chip">Team analytics</span>
        </div>
        </div>

        <div class="mock-wrap">
            <div class="mockup" id="ldMockup">
                <div class="mock-top">
                    <span class="mock-dot" style="background:#FF5F57"></span>
                    <span class="mock-dot" style="background:#FEBC2E"></span>
                    <span class="mock-dot" style="background:#28C840"></span>
                    <div class="mock-url">app.lead365.in/pipeline</div>
                </div>
                <div class="board">
                    @foreach([
                        ['label' => 'New Lead', 'count' => 3, 'cards' => [
                            ['n' => 'WhatsApp lead', 'a' => 'WA', 'bg' => '#D6F6E4', 'tag' => 'whatsapp', 'tag_label' => 'WhatsApp'],
                            ['n' => 'Meta ad lead', 'a' => 'MA', 'bg' => '#D6E8FF', 'tag' => 'meta-ad', 'tag_label' => 'Meta Ad'],
                            ['n' => 'Website form lead', 'a' => 'WF', 'bg' => '#FFE1C2', 'tag' => 'form', 'tag_label' => 'Website form'],
                        ]],
                        ['label' => 'Contacted', 'count' => 2, 'cards' => [
                            ['n' => 'Follow-up due', 'a' => 'FU', 'bg' => '#FFD6EE', 'tag' => 'popup', 'tag_label' => 'Popup'],
                            ['n' => 'Assigned lead', 'a' => 'AL', 'bg' => '#FFF3C2', 'tag' => 'form', 'tag_label' => 'Form'],
                        ]],
                        ['label' => 'Interested', 'count' => 4, 'cards' => [
                            ['n' => 'WhatsApp lead', 'a' => 'WA', 'bg' => '#E0D6FF', 'tag' => 'popup', 'tag_label' => 'Popup'],
                            ['n' => 'Website form lead', 'a' => 'WF', 'bg' => '#C2F0FF', 'tag' => 'meta-ad', 'tag_label' => 'Meta Ad'],
                        ]],
                        ['label' => 'Won', 'count' => 4, 'cards' => [
                            ['n' => 'Website form lead', 'a' => 'WF', 'bg' => '#D9FFC2', 'tag' => 'popup', 'tag_label' => 'Popup'],
                            ['n' => 'Follow-up due', 'a' => 'FU', 'bg' => '#FFE1C2', 'tag' => 'meta-ad', 'tag_label' => 'Meta Ad'],
                            ['n' => 'Assigned lead', 'a' => 'AL', 'bg' => '#D6E8FF', 'tag' => 'meta-ad', 'tag_label' => 'Meta Ad'],
                        ]],
                    ] as $col)
                        <div class="col">
                            <div class="col-h">{{ $col['label'] }} <span class="count">{{ $col['count'] }}</span></div>
                            @foreach($col['cards'] as $card)
                                <div class="card">
                                    <div class="nm"><span class="avatar" style="background:{{ $card['bg'] }}">{{ $card['a'] }}</span>{{ $card['n'] }}</div>
                                    <div class="meta">98xxx <span class="tag {{ $card['tag'] }}">{{ $card['tag_label'] }}</span></div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="toast"><span class="ic"><x-icon name="whatsapp" size="18" /></span><span><b>WhatsApp enquiry captured</b><small>UTM + campaign saved · just now</small></span></div>
            <div class="toast2"><span class="ring"><i>76%</i></span><span><b>Response rate</b><br><small style="color:var(--muted)">↑ 32% this month</small></span></div>
        </div>
    </section>

    {{-- ====== CLIENT LOGOS ====== --}}
    @if($logoClients->isNotEmpty())
    <section class="trustbar" aria-label="Client logos">
        <p class="reveal">Growing with teams that care about every lead</p>
        <div class="marquee reveal" style="--marquee-duration: {{ max(15, $logoClients->count() * 4) }}s">
            <div class="marquee-track">
                @for($i = 0; $i < 2; $i++)
                    <div class="marquee-set" @if($i === 1) aria-hidden="true" @endif>
                        @foreach($logoClients as $client)
                            <span class="mlogo mlogo-image">
                                <img src="{{ $client->logo_url }}" alt="{{ $client->company }} logo" loading="lazy" decoding="async">
                            </span>
                        @endforeach
                    </div>
                @endfor
            </div>
        </div>
    </section>
    @endif

    {{-- ====== EXPLORE THE LEAD JOURNEY ====== --}}
    <section class="journey" aria-labelledby="journey-title">
        <div class="shell">
            <div class="journey-heading reveal">
                <span class="eyebrow">One connected lead journey</span>
                <h2 id="journey-title">From first signal to <span class="serif">next step.</span></h2>
                <p class="sub">See how Lead365 brings your channels, workflows, and customer outcomes into one clear picture.</p>
            </div>
            <div class="journey-grid">
                <a class="journey-card reveal d1" href="{{ route('website.features') }}">
                    <span class="journey-top"><span>01 — PLATFORM</span><i aria-hidden="true">↗</i></span>
                    <h3>See the product in action.</h3>
                    <p>Explore lead capture, pipeline management, automation, and campaign attribution.</p>
                    <span class="journey-link">Explore the platform <b aria-hidden="true">→</b></span>
                </a>
                <a class="journey-card reveal d2" href="{{ route('website.use-cases') }}">
                    <span class="journey-top"><span>02 — SOLUTIONS</span><i aria-hidden="true">↗</i></span>
                    <h3>Find your workflow.</h3>
                    <p>Browse practical paths for Meta leads, WhatsApp enquiries, websites, and sales teams.</p>
                    <span class="journey-link">Browse use cases <b aria-hidden="true">→</b></span>
                </a>
                <a class="journey-card reveal d3" href="{{ route('website.reviews') }}">
                    <span class="journey-top"><span>03 — CUSTOMER STORIES</span><i aria-hidden="true">↗</i></span>
                    <h3>Explore customer stories.</h3>
                    <p>Read published customer quotes and watch available videos to see what works in practice.</p>
                    <span class="journey-link">Meet our customers <b aria-hidden="true">→</b></span>
                </a>
            </div>
        </div>
    </section>

    {{-- ====== WHY ====== --}}
    <section class="why">
        <div class="shell">
            <span class="eyebrow reveal">Why Lead365?</span>
            <p class="why-text" id="ldWhyText" data-accents="second,first,closes,more." style="margin-top:26px">
                Your leads start in ads, WhatsApp chats, forms and landing pages. Lead365 brings them together — with the campaign context, UTMs and follow-up your team needs to move faster.
            </p>
        </div>
    </section>

    {{-- ====== PROBLEM ====== --}}
    <section class="problem">
        <div class="shell">
            <span class="eyebrow reveal" style="color:var(--lime)">The Problem</span>
            <h2 class="reveal d1" style="margin-top:18px;max-width:760px">{{ __('website.problem.title') }} <span class="serif">{{ __('website.problem.subtitle') }}</span></h2>
            <p class="sub reveal d2" style="margin-top:20px">{{ __('website.problem.desc') }}</p>
            <div class="pgrid">
                <div class="pcard reveal d1"><div class="ico"><x-icon name="file" size="22" /></div><h3>{{ __('website.problem.card_1_title') }}</h3><p>{{ __('website.problem.card_1_desc') }}</p></div>
                <div class="pcard reveal d2"><div class="ico"><x-icon name="clock" size="22" /></div><h3>{{ __('website.problem.card_2_title') }}</h3><p>{{ __('website.problem.card_2_desc') }}</p></div>
                <div class="pcard reveal d3"><div class="ico"><x-icon name="eye-off" size="22" /></div><h3>{{ __('website.problem.card_3_title') }}</h3><p>{{ __('website.problem.card_3_desc') }}</p></div>
            </div>
            <div class="stat-strip">
                <div class="stat reveal d1"><div class="num"><span class="counter" data-target="{{ $stats['businesses'] }}">0</span><span class="suf">+</span></div><div class="lbl">Indian businesses onboard</div></div>
                <div class="stat reveal d2"><div class="num"><span class="counter" data-target="40">0</span><span class="suf">%</span></div><div class="lbl">avg. reduction in cost per lead</div></div>
                <div class="stat reveal d3"><div class="num"><span class="counter" data-target="5">0</span><span class="suf"> min</span></div><div class="lbl">avg. lead response time</div></div>
                <div class="stat reveal d4"><div class="num"><span class="counter" data-target="15">0</span><span class="suf"> min</span></div><div class="lbl">to go fully live</div></div>
            </div>
        </div>
    </section>

    {{-- ====== PLATFORM STACK ====== --}}
    <section class="stack-sec" id="platform">
        <div class="shell" style="text-align:center">
            <span class="eyebrow reveal" style="justify-content:center">Lead365 Platform</span>
            <h2 class="reveal d1" style="margin-top:18px;max-width:760px;margin-left:auto;margin-right:auto">A complete lead operating system, <span class="serif">built for Indian businesses.</span></h2>
            <div class="stack" style="text-align:left">
                <div class="layer l1 reveal d1">
                    <div class="l-head"><b>Lead365 Capture</b><em>Every lead, from every channel</em><span class="l-tag">Capture Layer</span></div>
                    <div class="pills"><span class="pill">Meta Lead Ads</span><span class="pill">WhatsApp Click-to-Chat</span><span class="pill">Website Forms</span><span class="pill">UTM Capture</span><span class="pill">Campaign Attribution</span></div>
                </div>
                <div class="stack-connector reveal d2"></div>
                <div class="layer l2 reveal d2">
                    <div class="l-head"><b>Lead365 Manage</b><em>One pipeline, full visibility</em><span class="l-tag">Pipeline Layer</span></div>
                    <div class="pills"><span class="pill">Kanban Pipeline</span><span class="pill">Lead Assignment</span><span class="pill">Follow-up Tasks</span><span class="pill">Call Tracking</span><span class="pill">Team Roles</span></div>
                </div>
                <div class="stack-connector reveal d3"></div>
                <div class="layer l3 reveal d3">
                    <div class="l-head"><b>Lead365 Automate</b><em>Follow-ups on autopilot</em><span class="l-tag">Automation Layer</span></div>
                    <div class="pills"><span class="pill">WhatsApp Auto-reply</span><span class="pill">Auto-tag Enquiries</span><span class="pill">Round-robin Assignment</span><span class="pill">Auto Follow-ups</span><span class="pill">REST API</span></div>
                </div>
                <div class="stack-connector reveal d4"></div>
                <div class="layer l4 reveal d4">
                    <div class="l-head"><b>Lead365 Optimize</b><em>Better ads, lower CPL</em><span class="l-tag">Intelligence Layer</span></div>
                    <div class="pills"><span class="pill">Conversions API</span><span class="pill">Campaign Reports</span><span class="pill">Team Leaderboards</span><span class="pill">Conversion Analytics</span></div>
                </div>
            </div>
        </div>
    </section>

    {{-- ====== WHATSAPP CLICK-TO-ADS ATTRIBUTION ====== --}}
    <section class="wa-attribution" id="whatsapp-attribution">
        <div class="shell wa-attribution-grid">
            <div class="wa-attribution-copy">
                <span class="eyebrow reveal">WhatsApp click-to-ads</span>
                <h2 class="reveal d1" style="margin-top:18px">Click-to-chat is easy. <span class="serif">Knowing what worked is harder.</span></h2>
                <p class="sub reveal d2" style="margin-top:20px">Lead365 links the ad click to the WhatsApp enquiry, then saves it in your pipeline with its campaign, UTM values and tags intact.</p>
                <div class="wa-check-list reveal d3">
                    <div class="wa-check"><span>01</span><div><b>Give every campaign a trackable link</b><small>Build a click-to-chat link and pass standard UTM parameters.</small></div></div>
                    <div class="wa-check"><span>02</span><div><b>Capture the first WhatsApp enquiry</b><small>Inbound messages become leads or enrich an existing lead.</small></div></div>
                    <div class="wa-check"><span>03</span><div><b>See source, campaign and follow-up together</b><small>Auto-tags help your team filter and respond to the right leads.</small></div></div>
                </div>
                <div class="wa-attribution-ctas reveal d4">
                    <a class="btn btn-primary" href="{{ $trialUrl }}">Track your first campaign <span class="arrow">→</span></a>
                    <span class="wa-mini-note">Native Meta click-to-WhatsApp ad referrals are captured too.</span>
                </div>
            </div>

            <div class="wa-attribution-demo reveal d2" aria-label="Example of a WhatsApp ad enquiry saved in Lead365">
                <div class="wa-demo-top">
                    <span class="wa-demo-mark"><x-icon name="whatsapp" size="19" /></span>
                    <span><b>Campaign activity</b><small>Updated just now</small></span>
                    <span class="wa-live-pill"><i></i> Live</span>
                </div>
                <div class="wa-flow">
                    <div class="wa-flow-node"><span class="wa-node-icon ads"><x-icon name="megaphone" size="18" /></span><span><small>AD CLICK</small><b>Summer enquiry campaign</b></span><span class="wa-flow-time">10:42</span></div>
                    <div class="wa-flow-line"><i></i><i></i><i></i></div>
                    <div class="wa-flow-node"><span class="wa-node-icon chat"><x-icon name="whatsapp" size="18" /></span><span><small>WHATSAPP</small><b>New message received</b></span><span class="wa-flow-time">10:42</span></div>
                </div>
                <div class="wa-lead-preview">
                    <div class="wa-lead-preview-head">
                        <span class="wa-lead-avatar">AK</span>
                        <span><b>New enquiry</b><small>Lead saved to your pipeline</small></span>
                        <span class="wa-lead-stage">New lead</span>
                    </div>
                    <div class="wa-lead-tags"><span>whatsapp</span><span>click-to-whatsapp</span><span>summer-offer</span></div>
                    <div class="wa-utm-grid">
                        <div><small>Source</small><b>facebook</b></div>
                        <div><small>Campaign</small><b>summer_enquiry</b></div>
                        <div><small>Medium</small><b>paid_social</b></div>
                    </div>
                    <div class="wa-attribution-foot"><span><b>✓</b> Attribution saved</span><span>Open lead <b>↗</b></span></div>
                </div>
                <div class="wa-demo-footer"><span>Campaign → WhatsApp → CRM</span><span class="wa-footer-dots"><i></i><i></i><i></i></span><span>One connected flow</span></div>
            </div>
        </div>
    </section>

    {{-- ====== FEATURES ====== --}}
    <section class="features" id="features">
        <div class="shell">
            <div class="f-head">
                <div>
                    <span class="eyebrow reveal">The Platform</span>
                    <h2 class="reveal d1" style="margin-top:18px">{{ __('website.features.title') }} <span class="serif">{{ __('website.features.title_highlight') }}</span></h2>
                </div>
                <p class="sub reveal d2">{{ __('website.features.subtitle') }}</p>
            </div>

            <div class="tabs reveal" id="ldFeatureTabs">
                <button class="tab active" data-tab="0">Meta Sync</button>
                <button class="tab" data-tab="1">Popups &amp; Forms</button>
                <button class="tab" data-tab="2">Pipeline</button>
                <button class="tab" data-tab="3">WhatsApp &amp; Automation</button>
                <button class="tab" data-tab="4">Attribution &amp; Reports</button>
            </div>

            <div class="f-panel active" data-panel="0">
                <div>
                    <h3>Meta Lead Ads sync, <em>in real-time.</em></h3>
                    <p class="desc">Auto-sync leads from Facebook &amp; Instagram ads the moment they arrive. No CSV downloads. Instant notification on every new lead.</p>
                    <ul class="f-list">
                        <li><span class="tick">✓</span> One-click Facebook page connection</li>
                        <li><span class="tick">✓</span> Instant WhatsApp &amp; app notifications</li>
                        <li><span class="tick">✓</span> Campaign, ad-set and ad ID attribution</li>
                        <li><span class="tick">✓</span> UTM and click-to-WhatsApp tracking</li>
                    </ul>
                    <a class="btn btn-primary" style="margin-top:30px" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                </div>
                <div class="f-visual">
                    <div class="frow"><span class="fi"><x-icon name="facebook" size="18" /></span><span><b>Facebook Lead Ad</b><small>Diwali Offer Campaign</small></span><span class="end">Synced • 2s</span></div>
                    <div class="frow"><span class="fi"><x-icon name="instagram" size="18" /></span><span><b>Instagram Lead Ad</b><small>Reel Boost — Interiors</small></span><span class="end">Synced • 4s</span></div>
                    <div class="frow"><span class="fi"><x-icon name="bell" size="18" /></span><span><b>Notification sent</b><small>Assigned to sales queue</small></span><span class="end">Instant</span></div>
                    <div class="frow"><span class="fi"><x-icon name="phone-call" size="18" /></span><span><b>Lead called</b><small>Response time: 4 min 32 sec</small></span><span class="end">↓ from 6 hrs</span></div>
                </div>
            </div>

            <div class="f-panel" data-panel="1">
                <div>
                    <h3>Capture visitors with <em>popups &amp; forms.</em></h3>
                    <p class="desc">Beautiful entry &amp; exit-intent popups, floating buttons, and shareable lead forms with QR codes. Embed anywhere with one line of code.</p>
                    <ul class="f-list">
                        <li><span class="tick">✓</span> Entry, exit-intent &amp; floating popups</li>
                        <li><span class="tick">✓</span> Shareable forms with QR codes</li>
                        <li><span class="tick">✓</span> Embed on any website — copy-paste one line</li>
                        <li><span class="tick">✓</span> Keep the source and UTM on every submission</li>
                    </ul>
                    <a class="btn btn-primary" style="margin-top:30px" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                </div>
                <div class="f-visual">
                    <div class="frow"><span class="fi"><x-icon name="popup" size="18" /></span><span><b>Exit-intent popup</b><small>"Wait! Get 10% off your first visit"</small></span><span class="end">+18 leads/wk</span></div>
                    <div class="frow"><span class="fi"><x-icon name="form" size="18" /></span><span><b>Lead form</b><small>Embedded on landing page</small></span><span class="end">Live</span></div>
                    <div class="frow"><span class="fi"><x-icon name="qr" size="18" /></span><span><b>QR code form</b><small>Printed on store banner</small></span><span class="end">142 scans</span></div>
                    <div class="frow"><span class="fi"><x-icon name="whatsapp" size="18" /></span><span><b>WhatsApp share</b><small>Form link sent to broadcast list</small></span><span class="end">Sent</span></div>
                </div>
            </div>

            <div class="f-panel" data-panel="2">
                <div>
                    <h3>Every lead's status, <em>at a glance.</em></h3>
                    <p class="desc">Drag-and-drop kanban board. Move leads from New → Contacted → Interested → Won. Nothing slips through the cracks.</p>
                    <ul class="f-list">
                        <li><span class="tick">✓</span> Visual drag-and-drop pipeline</li>
                        <li><span class="tick">✓</span> Custom stages for your business</li>
                        <li><span class="tick">✓</span> Follow-up reminders on every card</li>
                        <li><span class="tick">✓</span> Call tracking with Exotel / Knowlarity click-to-call</li>
                    </ul>
                    <a class="btn btn-primary" style="margin-top:30px" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                </div>
                <div class="f-visual">
                    <div class="frow"><span class="fi"><x-icon name="user-plus" size="18" /></span><span><b>New Lead</b><small>Meta lead — campaign attribution saved</small></span><span class="end">Just now</span></div>
                    <div class="frow"><span class="fi"><x-icon name="phone-call" size="18" /></span><span><b>Contacted</b><small>Call logged — 3:40</small></span><span class="end">Today</span></div>
                    <div class="frow"><span class="fi"><x-icon name="star" size="18" /></span><span><b>Interested</b><small>Site visit booked — follow-up set</small></span><span class="end">Follow-up set</span></div>
                    <div class="frow"><span class="fi"><x-icon name="trophy" size="18" /></span><span><b>Won</b><small>Deal closed — ₹85,000</small></span><span class="end">This week</span></div>
                </div>
            </div>

            <div class="f-panel" data-panel="3">
                <div>
                    <h3>WhatsApp enquiries become <em>ready-to-work leads.</em></h3>
                    <p class="desc">Capture inbound chats in your CRM, keep their campaign context, apply useful tags and automate the first response and follow-up.</p>
                    <ul class="f-list">
                        <li><span class="tick">✓</span> Click-to-WhatsApp campaign links</li>
                        <li><span class="tick">✓</span> New enquiries saved as tagged leads</li>
                        <li><span class="tick">✓</span> UTM, campaign and Meta ad referral capture</li>
                        <li><span class="tick">✓</span> Auto-replies, assignment and follow-up tasks</li>
                    </ul>
                    <a class="btn btn-primary" style="margin-top:30px" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                </div>
                <div class="f-visual">
                    <div class="frow"><span class="fi"><x-icon name="bolt" size="18" /></span><span><b>New lead at 2:04 AM</b><small>From Meta Ad — "Gym Membership"</small></span><span class="end">Trigger</span></div>
                    <div class="frow"><span class="fi"><x-icon name="whatsapp" size="18" /></span><span><b>WhatsApp auto-reply</b><small>"Hi! Thanks for your interest…"</small></span><span class="end">2:04 AM</span></div>
                    <div class="frow"><span class="fi"><x-icon name="shuffle" size="18" /></span><span><b>Auto-assigned</b><small>Round-robin → Sales teammate</small></span><span class="end">2:04 AM</span></div>
                    <div class="frow"><span class="fi"><x-icon name="calendar" size="18" /></span><span><b>Follow-up created</b><small>Call at 9:30 AM tomorrow</small></span><span class="end">Scheduled</span></div>
                </div>
            </div>

            <div class="f-panel" data-panel="4">
                <div>
                    <h3>Smarter ads, <em>lower CPL.</em></h3>
                    <p class="desc">Send conversion signals back to Meta with Conversions API and cut your cost per lead by 20–40%. See exactly which campaigns print money.</p>
                    <ul class="f-list">
                        <li><span class="tick">✓</span> Conversions API — signals back to Meta</li>
                        <li><span class="tick">✓</span> Campaign-wise conversion reports</li>
                        <li><span class="tick">✓</span> Team performance leaderboards</li>
                        <li><span class="tick">✓</span> Call logs, durations &amp; outcomes</li>
                    </ul>
                    <a class="btn btn-primary" style="margin-top:30px" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                </div>
                <div class="f-visual">
                    <div class="frow"><span class="fi"><x-icon name="send" size="18" /></span><span><b>CAPI event sent</b><small>Purchase → Meta Pixel</small></span><span class="end">Optimising</span></div>
                    <div class="frow"><span class="fi"><x-icon name="trending-down" size="18" /></span><span><b>Cost per lead</b><small>₹280 → ₹165 in 30 days</small></span><span class="end">−41%</span></div>
                    <div class="frow"><span class="fi"><x-icon name="trophy" size="18" /></span><span><b>Best campaign</b><small>"Festive Offer" — 34% conversion</small></span><span class="end">Top</span></div>
                    <div class="frow"><span class="fi"><x-icon name="mail" size="18" /></span><span><b>Weekly report</b><small>Auto-emailed every Monday</small></span><span class="end">Sent</span></div>
                </div>
            </div>
        </div>
    </section>

    {{-- ====== BENTO: UNDER THE HOOD ====== --}}
    <section class="bento-sec">
        <div class="shell" style="text-align:center">
            <span class="eyebrow reveal" style="justify-content:center">Under the hood</span>
            <h2 class="reveal d1" style="margin-top:18px">Watch your lead machine <span class="serif">at work.</span></h2>
            <p class="sub reveal d2" style="margin:18px auto 0">Not a feature list — a living dashboard. Every card below is what Lead365 does for you, all day, automatically.</p>

            <div class="bgrid">
                <div class="b b-a dark reveal d1">
                    <div class="bk">Live · Meta Lead Ads Sync</div>
                    <h3>Leads land here the second someone taps your ad.</h3>
                    <p>Facebook &amp; Instagram, synced in real-time. No CSV. No waiting.</p>
                    <div class="feed">
                        <div class="feeditem"><span class="fa"></span><span><b>New WhatsApp lead</b> · Paid social campaign</span><span class="live"></span><small>just now</small></div>
                        <div class="feeditem"><span class="fa"></span><span><b>New Meta lead</b> · Campaign video</span><span class="live"></span><small>2s ago</small></div>
                        <div class="feeditem"><span class="fa"></span><span><b>New form lead</b> · Landing page</span><span class="live"></span><small>5s ago</small></div>
                    </div>
                </div>
                <div class="b b-tall reveal d2">
                    <div class="bk">Pipeline View</div>
                    <h3>Drag. Drop. Done.</h3>
                    <p>Every lead's stage at a glance on a kanban board.</p>
                    <div class="mini-kan">
                        <div class="mk-col"><span>New</span><div class="mk-card hot"></div><div class="mk-card"></div><div class="mk-card"></div></div>
                        <div class="mk-col"><span>Won</span><div class="mk-card"></div><div class="mk-card hot"></div></div>
                    </div>
                </div>
                <div class="b b-tall reveal d3">
                    <div class="bk">Entry &amp; Exit Popups</div>
                    <h3>Catch them before they leave.</h3>
                    <p>Exit-intent popups turn quitters into leads.</p>
                    <div class="mini-pop">
                        <div class="bar" style="width:70%"></div>
                        <div class="bar" style="width:45%"></div>
                        <div class="bar" style="width:58%"></div>
                        <div class="pop"><i></i><span>Wait! Get <em>10% off</em> your first visit</span></div>
                    </div>
                </div>
                <div class="b b-wide dark reveal d1">
                    <div class="bk">Meta Conversions API</div>
                    <h3>Your cost per lead, shrinking.</h3>
                    <div class="capi-line">
                        <span class="old">₹280</span><span class="new">₹165</span><span class="drop">−41% CPL</span>
                        <div class="spark"><i></i><i></i><i></i><i></i><i></i></div>
                    </div>
                </div>
                <div class="b lime reveal d2">
                    <div class="bk">Lead Forms</div>
                    <h3>Forms that go anywhere.</h3>
                    <div class="mini-qr">
                        <div class="qr">
                            <i></i><i></i><i class="off"></i><i></i><i></i>
                            <i></i><i class="off"></i><i></i><i class="off"></i><i></i>
                            <i class="off"></i><i></i><i></i><i></i><i class="off"></i>
                            <i></i><i class="off"></i><i></i><i class="off"></i><i></i>
                            <i></i><i></i><i class="off"></i><i></i><i></i>
                        </div>
                        <small>Share as link, QR code, or straight on WhatsApp.</small>
                    </div>
                </div>
                <div class="b reveal d3">
                    <div class="bk">Call Tracking</div>
                    <h3>Every call, logged.</h3>
                    <div class="wave"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
                    <p style="margin-top:10px">Click-to-call with Exotel &amp; Knowlarity.</p>
                </div>
                <div class="b reveal d1">
                    <div class="bk">Automation</div>
                    <h3>Runs while you sleep.</h3>
                    <div class="flow">
                        <span class="fc on">New lead</span><span class="ar">→</span>
                        <span class="fc">WhatsApp reply</span><span class="ar">→</span>
                        <span class="fc">Assign agent</span>
                    </div>
                </div>
                <div class="b b-wide reveal d2">
                    <div class="bk">Reports</div>
                    <h3>Know which campaign prints money.</h3>
                    <div class="rbars">
                        <div class="rb" style="height:38%"></div>
                        <div class="rb" style="height:56%"></div>
                        <div class="rb" style="height:44%"></div>
                        <div class="rb top" style="height:100%"></div>
                        <div class="rb" style="height:68%"></div>
                    </div>
                </div>
                <div class="b reveal d3">
                    <div class="bk">Zapier &amp; REST API</div>
                    <h3>5,000+ apps, one line.</h3>
                    <div class="codeline"><span class="k">POST</span> /api/v1/leads <span class="cursor"></span></div>
                </div>
            </div>
            <a class="btn btn-primary reveal d2" style="margin-top:48px" href="{{ $trialUrl }}">Put it to work — {{ $trialCta }} <span class="arrow">→</span></a>
        </div>
    </section>

    {{-- ====== LAUNCH TIMELINE / HOW IT WORKS ====== --}}
    <section class="launch" id="how">
        <div class="shell">
            <div class="launch-grid">
                <div class="l-left">
                    <span class="eyebrow reveal" style="color:var(--lime)">Lead365 Launch</span>
                    <h2 class="reveal d1" style="margin-top:18px">{{ __('website.how_it_works.title') }} <span class="serif">{{ __('website.how_it_works.title_highlight') }}</span></h2>
                    <p class="sub reveal d2">No consultants. No onboarding calls. No developers. A timer starts when you sign up — and most businesses beat it.</p>
                    <div class="l-clock reveal d3">
                        <span class="cface" id="ldClockFace">15:00</span>
                        <small>average time to a fully live lead machine</small>
                    </div>
                </div>
                <div class="tline" id="ldTline">
                    <div class="rail"><div class="rail-fill" id="ldRailFill"></div></div>
                    <div class="titem">
                        <span class="tdot"></span>
                        <span class="min">Minute 00</span>
                        <h3>{{ __('website.how_it_works.step_1') }}</h3>
                        <p>{{ __('website.how_it_works.step_1_desc') }}</p>
                        <div class="tchips"><span>OTP login</span><span>No credit card</span></div>
                    </div>
                    <div class="titem">
                        <span class="tdot"></span>
                        <span class="min">Minute 03</span>
                        <h3>{{ __('website.how_it_works.step_2') }}</h3>
                        <p>{{ __('website.how_it_works.step_2_desc') }}</p>
                        <div class="tchips"><span>One-click OAuth</span><span>All campaigns synced</span></div>
                    </div>
                    <div class="titem">
                        <span class="tdot"></span>
                        <span class="min">Minute 08</span>
                        <h3>{{ __('website.how_it_works.step_3') }}</h3>
                        <p>{{ __('website.how_it_works.step_3_desc') }}</p>
                        <div class="tchips"><span>One line of code</span><span>Works on any site</span></div>
                    </div>
                    <div class="titem done-card">
                        <span class="tdot"></span>
                        <span class="min">Minute 15</span>
                        <h3>{{ __('website.how_it_works.step_4') }}</h3>
                        <p>{{ __('website.how_it_works.step_4_desc') }}</p>
                        <div class="tchips"><span>First lead in</span><span>Automations on</span><span>Reports tracking</span></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ====== INDUSTRIES ====== --}}
    <section class="industries" id="industries">
        <div class="shell">
            <span class="eyebrow reveal" style="color:var(--lime)">Industries</span>
            <h2 class="reveal d1" style="margin-top:18px;max-width:720px">Built for how <span class="serif">your business</span> gets leads.</h2>

            <div class="ind-tabs reveal d2" id="ldIndTabs">
                @foreach($industries as $key => $industry)
                    <button class="ind-tab {{ $loop->first ? 'active' : '' }}" data-ind="{{ $loop->index }}"><x-icon :name="$industry['icon']" size="16" /> {{ $industry['label'] }}</button>
                @endforeach
            </div>

            @foreach($industries as $key => $industry)
                <div class="ind-panel {{ $loop->first ? 'active' : '' }}" data-indp="{{ $loop->index }}">
                    <div>
                        <h3>For <em>{{ $industry['label'] }}</em></h3>
                        <p class="desc">{{ $industry['hero'] }} {{ $industry['subtitle'] }}</p>
                        <ul class="ind-list">
                            @foreach($industry['features'] as $feature)
                                <li><span class="tick">✓</span> {{ $feature['title'] }}</li>
                            @endforeach
                        </ul>
                        <a class="btn btn-lime" style="margin-top:24px" href="{{ route('website.industry', $key) }}">See the {{ $industry['label'] }} workflow →</a>
                    </div>
                    <div class="ind-card">
                        @foreach($industry['features'] as $feature)
                            <div class="ind-stat"><span class="big"><x-icon :name="$industry['icon']" size="22" /></span><small>{{ $feature['description'] }}</small></div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ====== INTEGRATIONS ====== --}}
    <section class="integrations" id="integrations">
        <div class="shell">
            <div class="orb-grid">
                <div class="orb-copy">
                    <span class="eyebrow reveal">Integrations</span>
                    <h2 class="reveal d1" style="margin-top:18px">Everything orbits <span class="serif">your pipeline.</span></h2>
                    <p class="sub reveal d2">Your ads, your WhatsApp, your phone system, your favourite apps — all wired into one place. Nothing to duct-tape together.</p>
                    <div class="orb-rows">
                        <div class="orb-row reveal d1"><span class="oi"><x-icon name="megaphone" size="19" /></span><span><b>Ad platforms</b><small>Facebook &amp; Instagram Lead Ads, Conversions API</small></span><span class="oarr">→</span></div>
                        <div class="orb-row reveal d2"><span class="oi"><x-icon name="message" size="19" /></span><span><b>Messaging</b><small>WhatsApp auto-replies, form sharing &amp; broadcasts</small></span><span class="oarr">→</span></div>
                        <div class="orb-row reveal d3"><span class="oi"><x-icon name="phone-call" size="19" /></span><span><b>Telephony</b><small>Exotel &amp; Knowlarity click-to-call with call logging</small></span><span class="oarr">→</span></div>
                        <div class="orb-row reveal d4"><span class="oi"><x-icon name="bolt" size="19" /></span><span><b>Automation</b><small>Zapier (5,000+ apps) and a full REST API</small></span><span class="oarr">→</span></div>
                    </div>
                </div>
                <div class="orb-stage reveal d2">
                    <div class="glow"></div>
                    <div class="oring o1">
                        <span class="sat" style="--a:0deg"><span class="satin"></span></span>
                        <span class="sat" style="--a:60deg"><span class="satin"></span></span>
                        <span class="sat" style="--a:120deg"><span class="satin"></span></span>
                        <span class="sat" style="--a:180deg"><span class="satin"></span></span>
                        <span class="sat" style="--a:240deg"><span class="satin"></span></span>
                        <span class="sat" style="--a:300deg"><span class="satin"></span></span>
                    </div>
                    <div class="oring o2">
                        <span class="sat" style="--a:45deg"><span class="satin"></span></span>
                        <span class="sat" style="--a:165deg"><span class="satin"></span></span>
                        <span class="sat" style="--a:285deg"><span class="satin"></span></span>
                    </div>
                    <div class="orb-hub"><span>365</span></div>
                    <div class="orb-badge b1"><span class="live"></span> Lead synced · just now</div>
                    <div class="orb-badge b2">Zap triggered · 5,000+ apps</div>
                </div>
            </div>
        </div>
    </section>

    {{-- ====== CUSTOMER TESTIMONIALS ====== --}}
    @if(count($testimonials))
    <section class="testimonials" id="testimonials">
        <div class="t-head shell">
            <span class="eyebrow reveal" style="justify-content:center">Customer stories</span>
            <h2 class="reveal d1" style="margin-top:18px">{{ __('website.testimonials_title') }}</h2>
            <p class="sub reveal d2" style="margin:16px auto 0">Real teams. Real lead workflows. Shared by the people who use Lead365.</p>
        </div>
        <div class="testimonial-grid shell">
            @foreach($testimonials as $t)
                <article class="tcard reveal {{ $loop->even ? 'd2' : 'd1' }}">
                    @if(!empty($t['rating']))<div class="stars" role="img" aria-label="{{ $t['rating'] }} out of 5 stars">{{ str_repeat('★', $t['rating']) }}</div>@endif
                    <p>“{{ $t['text'] }}”</p>
                    @if(!empty($t['metric']))<div class="t-metric">{{ $t['metric'] }}</div>@endif
                    <div class="who"><span class="avatar" style="background:#E3EDFF">{{ $t['avatar'] }}</span><span><b>{{ $t['name'] }}</b><small>{{ $t['role'] }}, {{ $t['company'] }}</small></span></div>
                </article>
            @endforeach
        </div>
    </section>
    @endif

    {{-- ====== VIDEO TESTIMONIALS ====== --}}
    @if($videoTestimonials->isNotEmpty())
    <section class="video-stories" id="video-stories">
        <div class="shell">
            <div class="video-stories-head">
                <div>
                    <span class="eyebrow reveal">Hear it from customers</span>
                    <h2 class="reveal d1" style="margin-top:18px">Good workflows. <span class="serif">Better stories.</span></h2>
                </div>
                <p class="sub reveal d2">See how teams use Lead365 to keep every campaign and conversation moving.</p>
            </div>
            <div class="video-story-grid">
                @foreach($videoTestimonials as $story)
                    <article class="video-story-card reveal {{ $loop->even ? 'd2' : 'd1' }}">
                        <div class="video-story-frame">
                            <iframe src="{{ $story->video_embed_url }}" title="{{ $story->video_caption ?: 'Video testimonial from ' . $story->client_name . ' at ' . $story->company }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                        </div>
                        <div class="video-story-body">
                            <div class="video-story-brand">
                                @if($story->logo_url)
                                    <img src="{{ $story->logo_url }}" alt="{{ $story->company }} logo" loading="lazy" decoding="async">
                                @else
                                    <span class="video-story-initials">{{ $story->initials }}</span>
                                @endif
                                <span><b>{{ $story->client_name }}</b><small>{{ $story->role ?: 'Customer' }}{{ $story->city ? ' · ' . $story->city : '' }}</small></span>
                            </div>
                            <h3>{{ $story->video_caption ?: $story->company }}</h3>
                            @if($story->quote)<p>“{{ $story->quote }}”</p>@endif
                            @if($story->metric)<span class="video-story-metric">{{ $story->metric }}</span>@endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ====== COMPARISON ====== --}}
    <section class="compare">
        <div class="shell" style="text-align:center">
            <span class="eyebrow reveal" style="justify-content:center">The Difference</span>
            <h2 class="reveal d1" style="margin-top:18px">CSV files vs legacy CRMs vs <span class="serif">Lead365.</span></h2>
            <div class="cmp-wrap reveal d2">
                <table class="cmp-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>CSV + WhatsApp groups</th>
                            <th>Legacy CRM</th>
                            <th class="hl-col">Lead365</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Meta lead arrives in system</td><td class="cmp-x">✕ Manual download</td><td class="cmp-mid">~ Needs setup &amp; connectors</td><td class="hl-col cmp-yes">✓ Auto-sync in seconds</td></tr>
                        <tr><td>Lead response time</td><td class="cmp-x">6+ hours</td><td class="cmp-mid">~ 1–2 hours</td><td class="hl-col cmp-yes">✓ 5 minutes</td></tr>
                        <tr><td>WhatsApp auto-reply</td><td class="cmp-x">✕ None</td><td class="cmp-x">✕ Paid add-on</td><td class="hl-col cmp-yes">✓ Built-in</td></tr>
                        <tr><td>Website popups &amp; forms</td><td class="cmp-x">✕ Separate tool</td><td class="cmp-x">✕ Separate tool</td><td class="hl-col cmp-yes">✓ Included</td></tr>
                        <tr><td>Conversions API to Meta</td><td class="cmp-x">✕ Impossible</td><td class="cmp-mid">~ Complex setup</td><td class="hl-col cmp-yes">✓ One click</td></tr>
                        <tr><td>Setup time</td><td class="cmp-mid">~ Chaos from day one</td><td class="cmp-x">✕ Weeks + consultants</td><td class="hl-col cmp-yes">✓ 15 minutes</td></tr>
                        <tr><td>Cost</td><td class="cmp-mid">Free (but leads leak)</td><td class="cmp-x">₹5,000+/user/month</td><td class="hl-col cmp-yes">✓ {{ $trialPriceLabel ?? '₹99' }} trial → ₹{{ number_format((float) ($siteTrial->monthly_price ?? 1999)) }}/mo</td></tr>
                    </tbody>
                </table>
            </div>
            <a class="btn btn-primary reveal d3" style="margin-top:44px" href="{{ $trialUrl }}">Make the switch — {{ $trialCta }} <span class="arrow">→</span></a>
        </div>
    </section>

    {{-- ====== PRICING ====== --}}
    <section class="pricing" id="pricing">
        <div class="shell">
            <div class="p-grid">
                <div class="p-copy">
                    <span class="eyebrow reveal">Pricing</span>
                    <h2 class="reveal d1" style="margin-top:18px">{{ __('website.pricing.title') }}</h2>
                    <p class="sub reveal d2" style="margin-top:18px">{{ __('website.pricing.subtitle') }}</p>
                    <ul class="p-points reveal d3">
                        <li><span class="tick">✓</span> No credit card required to explore</li>
                        <li><span class="tick">✓</span> Cancel anytime — no questions asked</li>
                        <li><span class="tick">✓</span> 100% refund if not satisfied</li>
                    </ul>
                </div>
                @if($siteTrial)
                <div class="price-card reveal d2">
                    <span class="offer-tag">{{ __('website.pricing.trial_badge') }}</span>
                    <div class="price-line">
                        <span class="big"><span class="cur">₹</span>{{ rtrim(rtrim(number_format((float) $siteTrial->trial_price, 2), '0'), '.') }}</span>
                        <span class="per">for {{ $siteTrial->trial_days }} days of {{ $siteTrial->name }} — full access</span>
                    </div>
                    <p class="price-desc">{{ __('website.pricing.trial_desc') }}</p>
                    <div class="inc">
                        <span><span class="tick">✓</span> 5,000 leads</span>
                        <span><span class="tick">✓</span> 10 team members</span>
                        <span><span class="tick">✓</span> Meta sync</span>
                        <span><span class="tick">✓</span> Automations</span>
                        <span><span class="tick">✓</span> Conversions API</span>
                        <span><span class="tick">✓</span> API access</span>
                    </div>
                    <a class="btn btn-lime" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                    <p class="price-foot">{{ __('website.pricing.trial_note') }} &nbsp;·&nbsp; <a href="{{ route('website.pricing') }}">See all plans &amp; features →</a></p>
                </div>
                @else
                <div class="price-card reveal d2">
                    <span class="offer-tag">See it live</span>
                    <div class="price-line"><span class="big" style="font-size:44px">Free demo</span></div>
                    <p class="price-desc">Get a guided walkthrough of Lead365 and see how it fits your lead flow.</p>
                    <a class="btn btn-lime" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                    <p class="price-foot"><a href="{{ route('website.pricing') }}">See all plans &amp; features →</a></p>
                </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ====== FAQ ====== --}}
    <section class="faq" id="faq">
        <div class="shell" style="text-align:center">
            <span class="eyebrow reveal" style="justify-content:center">FAQ</span>
            <h2 class="reveal d1" style="margin-top:18px">Questions? <span class="serif">Answered.</span></h2>
            <div class="faq-list reveal d2" style="text-align:left">
                @foreach([
                    ['q' => \App\Support\TrialOffer::text('How does the ₹99 trial work?'), 'a' => \App\Support\TrialOffer::text('Pay ₹99 once and get full access to every Pro feature for 30 days — 5,000 leads, 10 team members, Meta sync, automations, CAPI and API access. Cancel anytime before the trial ends, no questions asked. After the trial it\'s ₹1,999/month or ₹19,990/year.')],
                    ['q' => 'How fast do Meta leads appear in Lead365?', 'a' => 'Within seconds. Once you connect your Facebook page (one click), every lead from Facebook and Instagram Lead Ads syncs in real-time with an instant notification — no CSV downloads, ever.'],
                    ['q' => 'Do I need a developer to set it up?', 'a' => 'No. Signup takes your phone number and business details, Meta connects in one click, and the website popup is a single copy-paste line of code. Most businesses are fully live in under 15 minutes.'],
                    ['q' => 'Will it work with my existing website?', 'a' => 'Yes — popups and forms work on any website (WordPress, Shopify, Wix, custom code). You can also share lead forms as links, QR codes, or directly on WhatsApp without a website at all.'],
                    ['q' => 'How does the Conversions API reduce my cost per lead?', 'a' => 'Lead365 sends conversion signals (like "deal won") back to Meta, so Meta\'s algorithm learns which leads actually convert and optimises delivery towards similar people. Customers typically see a 20–40% drop in CPL.'],
                    ['q' => 'What if I need help?', 'a' => 'We reply on WhatsApp within 5 minutes during business hours. And if you\'re not satisfied, there\'s a 100% refund — no questions asked.'],
                ] as $faq)
                    <div class="faq-item">
                        <button class="faq-q">{{ $faq['q'] }}<span class="fx">+</span></button>
                        <div class="faq-a"><p>{{ $faq['a'] }}</p></div>
                    </div>
                @endforeach
            </div>
            <a class="btn btn-ghost reveal d3" style="margin-top:44px" href="https://wa.me/917275013628?text={{ urlencode('Hi! I have a question about Lead365 CRM.') }}">Still have questions? Chat on WhatsApp</a>
        </div>
    </section>

    {{-- ====== FINAL CTA ====== --}}
    <section class="final">
        <span class="watermark">365</span>
        <div style="position:relative;z-index:1">
            <h2 class="reveal">{{ __('website.cta_final.title') }}</h2>
            <p class="sub reveal d1" style="max-width:520px;margin-left:auto;margin-right:auto">{{ __('website.cta_final.subtitle', ['count' => number_format($stats['businesses'])]) }}</p>
            <div class="hero-ctas reveal d2">
                <a class="btn btn-lime" href="{{ $trialUrl }}">{{ $siteTrial ? __('website.cta_final.button') : $trialCta }} <span class="arrow">→</span></a>
                <a class="btn" style="border:1.5px solid rgba(246,244,236,.3);color:var(--cream)" href="{{ route('website.pricing') }}">See all plans</a>
            </div>
            <div class="hero-meta reveal d3">
                <span>✓ {{ $siteTrial ? $siteTrial->trial_days : 30 }}-day {{ $siteTrial->name ?? 'Pro' }} trial</span><span>✓ All features</span><span>✓ Cancel anytime</span><span>✓ 100% refund if not satisfied</span>
            </div>
        </div>
    </section>

    {{-- Demo modal --}}
    <div x-show="demoOpen" x-cloak @keydown.escape.window="demoOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
       <div class="relative w-full max-w-4xl rounded-3xl overflow-hidden bg-white shadow-2xl">
           <button type="button"
                   @click="demoOpen = false"
                   class="absolute right-4 top-4 inline-flex h-10 w-10 items-center justify-center rounded-full bg-white text-gray-600 shadow hover:bg-gray-100">
               <span class="text-2xl leading-none">×</span>
           </button>
           <div class="aspect-video bg-gray-950 text-white flex flex-col items-center justify-center px-6 py-8 text-center">
               <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-sm font-semibold">
                   ▶ 63-second demo
               </div>
               <h3 class="mt-4 text-xl font-bold">See how Meta leads sync into Lead365</h3>
               <p class="mt-2 max-w-xl text-sm text-gray-300">This demo modal shows how leads from Meta ads flow into the Lead365 pipeline and trigger faster follow-up.</p>
           </div>
           <div class="p-6">
               <p class="text-sm text-gray-600">Watch the short walkthrough to understand how Lead365 captures leads, syncs them instantly, and keeps your team on top of every conversation.</p>
           </div>
       </div>
    </div>
</div>
</x-website-layout>
