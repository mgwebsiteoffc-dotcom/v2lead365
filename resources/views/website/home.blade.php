<x-website-layout
    title="Lead365 CRM | Simple CRM for Indian SMBs & MSMEs"
    :meta-description="\App\Support\TrialOffer::text('The simple, affordable CRM for Indian SMBs and MSMEs. Bring Meta lead ads, WhatsApp enquiries and website forms into one shared pipeline, keep campaign context and ownership, and follow up faster with Lead365.')"
    meta-keywords="CRM India, lead management CRM, Meta lead ads, WhatsApp CRM, lead follow-up automation, Lead365"
    :schemas="$schemas"
>
    @php
        $logoClients = $clientStories->filter(fn ($client) => filled($client->logo_url))->values();
        $industryHighlights = array_slice($industries, 0, 4, true);
        $businesses = max(0, (int) ($stats['businesses'] ?? 0));
        $leadsCaptured = max(0, (int) ($stats['leads_captured'] ?? 0));
        $homePlans = $plans->take(3);

        // Placeholder stories, shown only until real customer stories are published
        // in Super Admin → Website Stories. Replace them before going live.
        $placeholderStories = [
            ['name' => 'Aditi Sharma', 'company' => 'Sharma Properties', 'role' => 'Founder', 'city' => 'Pune', 'industry' => 'Real estate', 'avatar' => 'AS', 'rating' => 5, 'metric' => '3× faster first response', 'text' => 'Meta leads used to sit in a spreadsheet until evening. Now they are on the board with the campaign name within minutes, and my team calls back while the buyer is still interested.'],
            ['name' => 'Rohit Mehta', 'company' => 'Mehta Classes', 'role' => 'Director', 'city' => 'Jaipur', 'industry' => 'Coaching', 'avatar' => 'RM', 'rating' => 5, 'metric' => '40% more admission calls', 'text' => 'Every enquiry gets an owner and a follow-up date. Nothing falls through, and I can finally see which Facebook ad actually brings admissions.'],
            ['name' => 'Dr. Neha Kulkarni', 'company' => 'Kulkarni Dental Clinic', 'role' => 'Practice head', 'city' => 'Nagpur', 'industry' => 'Healthcare', 'avatar' => 'NK', 'rating' => 5, 'metric' => 'Same-day appointments', 'text' => 'WhatsApp enquiries and website forms land in one inbox. Our front desk books appointments the same day instead of chasing numbers from three different apps.'],
            ['name' => 'Karan Singh', 'company' => 'Singh Motors', 'role' => 'Sales manager', 'city' => 'Lucknow', 'industry' => 'Automotive', 'avatar' => 'KS', 'rating' => 4, 'metric' => '1 pipeline for 6 reps', 'text' => 'Six sales reps, one pipeline. Test-drive bookings stopped getting double-assigned, and the weekly review takes ten minutes instead of an hour.'],
            ['name' => 'Priya Nair', 'company' => 'Nair Interiors', 'role' => 'Co-founder', 'city' => 'Kochi', 'industry' => 'Interior design', 'avatar' => 'PN', 'rating' => 5, 'metric' => 'Zero missed follow-ups', 'text' => 'The follow-up reminders alone paid for it. Clients get a call on the day we promised, every single time.'],
            ['name' => 'Vikram Joshi', 'company' => 'Joshi Fitness', 'role' => 'Owner', 'city' => 'Indore', 'industry' => 'Fitness', 'avatar' => 'VJ', 'rating' => 5, 'metric' => '3 lead sources, 1 view', 'text' => 'Instagram leads, WhatsApp and our website form all show up together with the source attached. I finally know where the ad budget should go.'],
        ];
        $stories = count($testimonials) ? $testimonials : $placeholderStories;
        $featuredTestimonials = array_slice($stories, 0, 6);

        $comparisonRows = [
            ['Lead capture', 'Copy-paste from Ads Manager and chat screenshots', 'Auto-synced from Meta, WhatsApp and website forms'],
            ['Follow-ups', 'Reminders in someone\'s head or a notebook', 'Assigned, dated and visible on the pipeline'],
            ['Ownership', '"Who was handling this lead?"', 'Every lead has one clear owner'],
            ['Source context', 'Lost after the first message', 'Campaign and UTM details stay with the lead'],
            ['Team visibility', 'Each rep keeps a separate sheet', 'One shared pipeline for the whole team'],
            ['Reporting', 'Counting rows at month end', 'A live view of what converts'],
        ];

        $integrations = [
            ['facebook', 'Meta Lead Ads', 'Real-time lead sync'],
            ['whatsapp', 'WhatsApp Business', 'Enquiries and follow-ups'],
            ['form', 'Website forms', 'Embeddable forms and widgets'],
            ['table', 'Google Sheets', 'Two-way lead sync'],
            ['shopping-cart', 'Shopify', 'Orders become leads'],
            ['shopping-bag', 'WooCommerce', 'Store enquiries in the CRM'],
            ['braces', 'REST API', 'Webhooks and custom flows'],
            ['upload', 'CSV import', 'Bring existing leads along'],
        ];

        $trustPoints = [
            ['lock', 'Secure access', 'Sign-in, roles and permissions for every teammate.'],
            ['user-check', 'Clear ownership', 'Each lead shows who owns it and what happens next.'],
            ['download', 'Your data stays yours', 'Export leads and reports whenever you need them.'],
            ['headset', 'Human support', 'WhatsApp help from the Lead365 team, replies in about 5 minutes.'],
        ];
    @endphp

    <div class="ld-site l365-home">
        {{-- ============================================================
            HERO
        ============================================================ --}}
        <section class="l365-hero" aria-labelledby="l365-hero-title">
            <div class="l365-hero-grid" aria-hidden="true"></div>
            <div class="l365-hero-glow" aria-hidden="true"></div>
            <div class="shell l365-hero-layout">
                <div class="l365-hero-copy reveal in">
                    <span class="l365-eyebrow"><i></i> Simple, affordable CRM for Indian SMBs &amp; MSMEs</span>
                    <h1 id="l365-hero-title">Stop losing leads. <span>Start closing them.</span></h1>
                    <p class="l365-hero-lede">Lead365 is a simple CRM that brings Meta ads, WhatsApp and website leads into one shared pipeline, so a small team always knows who owns each lead and what to do next. Set up in about 30 minutes. No credit card needed.</p>
                    <div class="l365-hero-actions">
                        <a class="l365-button l365-button-primary" href="{{ $trialUrl }}">{{ $trialCta }} <x-icon name="arrow-up-right" :size="15"/></a>
                        <a class="l365-button l365-button-secondary" href="{{ route('website.contact') }}"><span class="l365-play" aria-hidden="true"><x-icon name="play" :size="9"/></span> Schedule a demo</a>
                    </div>
                    <div class="l365-hero-microcopy">
                        <span><x-icon name="check" :size="12"/> Free 14-day trial</span>
                        <span><x-icon name="check" :size="12"/> No credit card needed</span>
                        <span><x-icon name="check" :size="12"/> Cancel anytime</span>
                    </div>
                    <div class="l365-hero-trust">
                        <div class="l365-hero-avatars" aria-hidden="true"><span>AS</span><span>RM</span><span>NK</span><span>KS</span><span>PN</span></div>
                        <div class="l365-hero-trust-copy">
                            <span class="l365-stars" aria-hidden="true">@for($i = 0; $i < 5; $i++)<x-icon name="star" :size="12"/>@endfor</span>
                            <small>Trusted by <b>{{ number_format($businesses, 0, '.', ',') }}+</b> businesses across India</small>
                        </div>
                    </div>
                </div>

                <div class="l365-hero-visual reveal d2" aria-label="Illustration of the Lead365 sales pipeline">
                    <div class="l365-visual-aura" aria-hidden="true"></div>
                    <div class="l365-app-window">
                        <div class="l365-app-chrome">
                            <div class="l365-window-dots" aria-hidden="true"><i></i><i></i><i></i></div>
                            <span class="l365-window-address">app.lead365.in <b>·</b> Sales workspace</span>
                            <span class="l365-window-status"><i></i> Live demo</span>
                        </div>
                        <div class="l365-app-body">
                            <aside class="l365-app-rail" aria-hidden="true">
                                <b class="l365-rail-mark">L</b>
                                <span class="is-current"><x-icon name="dashboard" :size="12"/></span><span><x-icon name="users" :size="12"/></span><span><x-icon name="workflow" :size="12"/></span><span><x-icon name="table" :size="12"/></span><span><x-icon name="settings" :size="12"/></span>
                                <i class="l365-rail-avatar">AK</i>
                            </aside>
                            <div class="l365-app-content">
                                <div class="l365-app-heading">
                                    <div><small>SALES WORKSPACE</small><h2>Lead pipeline</h2></div>
                                    <span class="l365-add-lead"><x-icon name="plus" :size="10"/> <span>Add lead</span></span>
                                </div>
                                <div class="l365-app-stats">
                                    <div><small>Open leads</small><b>126</b><span>Across 3 stages</span></div>
                                    <div><small>Follow-ups due</small><b>08</b><span>Keep the day moving</span></div>
                                    <div class="l365-app-stat-highlight"><small>Sources tracked</small><b>04</b><span>One shared view</span></div>
                                </div>
                                <div class="l365-pipeline-board">
                                    <div class="l365-pipeline-column">
                                        <div class="l365-pipeline-label"><span><i class="l365-dot-purple"></i> New enquiry</span><b>3</b></div>
                                        <article class="l365-lead-card"><span class="l365-lead-avatar l365-avatar-lilac">MP</span><span><b>Maya Patel</b><small>Home enquiry</small></span><i class="l365-source-mark">M</i><em>2m</em></article>
                                        <article class="l365-lead-card"><span class="l365-lead-avatar l365-avatar-peach">RK</span><span><b>Rohan Kumar</b><small>Course enquiry</small></span><i class="l365-source-mark l365-source-whatsapp">W</i><em>8m</em></article>
                                    </div>
                                    <div class="l365-pipeline-column">
                                        <div class="l365-pipeline-label"><span><i class="l365-dot-blue"></i> In conversation</span><b>5</b></div>
                                        <article class="l365-lead-card"><span class="l365-lead-avatar l365-avatar-blue">AS</span><span><b>Amir Shah</b><small>Site visit booked</small></span><i class="l365-source-mark">M</i><em>Today</em></article>
                                        <article class="l365-lead-card l365-lead-muted"><span class="l365-lead-avatar l365-avatar-mint">NV</span><span><b>Nisha Verma</b><small>Follow-up today</small></span><i class="l365-source-mark l365-source-form">F</i><em>Due</em></article>
                                    </div>
                                    <div class="l365-pipeline-column l365-pipeline-won">
                                        <div class="l365-pipeline-label"><span><i class="l365-dot-green"></i> Moving forward</span><b>2</b></div>
                                        <article class="l365-lead-card"><span class="l365-lead-avatar l365-avatar-green">DS</span><span><b>Dev Sharma</b><small>Proposal shared</small></span><i class="l365-source-mark l365-source-form">F</i><em>1h</em></article>
                                        <div class="l365-next-step"><span><x-icon name="arrow-right" :size="11"/></span><small>Every lead has a clear owner and next step.</small></div>
                                    </div>
                                </div>
                                <div class="l365-app-bottom"><span><i></i> Lead source captured</span><span>Campaign · Owner · Next step <b>•••</b></span></div>
                            </div>
                        </div>
                    </div>
                    <div class="l365-toast l365-toast-message"><span class="l365-toast-icon"><x-icon name="whatsapp" :size="13"/></span><span><b>New WhatsApp enquiry</b><small>Campaign details saved · just now</small></span><i><x-icon name="arrow-up-right" :size="12"/></i></div>
                    <div class="l365-toast l365-toast-assignment"><span class="l365-toast-avatar">AK</span><span><b>Assigned to your team</b><small>Follow-up is on the board</small></span><i><x-icon name="check" :size="12"/></i></div>
                </div>
            </div>
        </section>

        {{-- ============================================================
            PROOF: CHANNELS + CLIENT LOGOS
        ============================================================ --}}
        <section class="l365-proof" aria-label="Businesses that use Lead365">
            <div class="shell">
                <p class="l365-proof-title">Trusted by <b>{{ number_format($businesses, 0, '.', ',') }}+</b> growing businesses across India</p>
                @if($logoClients->isNotEmpty())
                    <div class="l365-logo-wall l365-logo-marquee" aria-label="Lead365 customers">
                        <div class="l365-logo-track" style="--l365-logo-speed: {{ max(28, $logoClients->count() * 7) }}s">
                            @for($copy = 0; $copy < 2; $copy++)
                                <div class="l365-logo-set" @if($copy === 1) aria-hidden="true" @endif>
                                    {{-- Repeat a short list so the strip always fills the width --}}
                                    @for($rep = 0; $rep < max(1, (int) ceil(6 / max(1, $logoClients->count()))); $rep++)
                                        @foreach($logoClients as $client)
                                            <span class="l365-logo-item"><img src="{{ $client->logo_url }}" alt="{{ $client->company }} uses Lead365" loading="lazy" decoding="async"></span>
                                        @endforeach
                                    @endfor
                                </div>
                            @endfor
                        </div>
                    </div>
                @endif
                <div class="l365-channel-strip">
                    <span class="l365-channel-strip-label">Captures leads from</span>
                    <span><i class="l365-channel-symbol l365-channel-meta"><x-icon name="facebook" :size="13"/></i> Meta Lead Ads</span>
                    <span><i class="l365-channel-symbol l365-channel-wa"><x-icon name="whatsapp" :size="13"/></i> WhatsApp</span>
                    <span><i class="l365-channel-symbol l365-channel-web"><x-icon name="form" :size="13"/></i> Website forms</span>
                    <span><i class="l365-channel-symbol l365-channel-api"><x-icon name="braces" :size="13"/></i> Integrations &amp; API</span>
                </div>
            </div>
        </section>

        {{-- ============================================================
            STATS BAND
        ============================================================ --}}
        <section class="l365-stats" aria-label="Lead365 in numbers">
            <div class="shell">
                <div class="l365-stats-grid">
                    <div class="l365-stat reveal">
                        <b class="counter" data-target="{{ $businesses }}" data-suffix="+">{{ number_format($businesses, 0, '.', ',') }}+</b>
                        <span>businesses run their daily follow-up on Lead365</span>
                    </div>
                    <div class="l365-stat reveal d1">
                        <b class="counter" data-target="{{ $leadsCaptured }}" data-suffix="+">{{ number_format($leadsCaptured, 0, '.', ',') }}+</b>
                        <span>leads captured from ads, WhatsApp and website forms</span>
                    </div>
                    <div class="l365-stat reveal d2">
                        <b>5 min</b>
                        <span>typical reply time when you message our team on WhatsApp</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- ============================================================
            HOW IT WORKS (LEAD FLOW)
        ============================================================ --}}
        <section class="l365-flow-section" id="lead-flow" aria-labelledby="l365-flow-title">
            <div class="shell">
                <header class="l365-section-heading reveal">
                    <span class="l365-section-kicker">From first touch to next step</span>
                    <h2 id="l365-flow-title">No more leads falling <span>between the cracks.</span></h2>
                    <p>One connected path helps your team see what came in, who owns it, and what should happen next.</p>
                </header>
                <div class="l365-flow-diagram reveal d1">
                    <div class="l365-flow-sources">
                        <div class="l365-flow-label">LEADS COME FROM</div>
                        <div class="l365-flow-source"><i class="l365-channel-symbol l365-channel-meta"><x-icon name="facebook" :size="13"/></i><span><b>Meta Lead Ads</b><small>Campaign source saved</small></span><i class="l365-flow-check"><x-icon name="check" :size="11"/></i></div>
                        <div class="l365-flow-source"><i class="l365-channel-symbol l365-channel-wa"><x-icon name="whatsapp" :size="13"/></i><span><b>WhatsApp</b><small>Enquiry captured</small></span><i class="l365-flow-check"><x-icon name="check" :size="11"/></i></div>
                        <div class="l365-flow-source"><i class="l365-channel-symbol l365-channel-web"><x-icon name="form" :size="13"/></i><span><b>Website forms</b><small>Details sent to CRM</small></span><i class="l365-flow-check"><x-icon name="check" :size="11"/></i></div>
                    </div>
                    <div class="l365-flow-link" aria-hidden="true"><i></i><i></i><i></i></div>
                    <div class="l365-flow-hub">
                        <span class="l365-hub-overline">ONE SHARED PIPELINE</span>
                        <div class="l365-hub-icon"><span>365</span></div>
                        <h3>Lead365 CRM</h3>
                        <p>Source · Conversation · Owner · Next step</p>
                        <div class="l365-hub-status"><i></i> Everything in context</div>
                    </div>
                    <div class="l365-flow-link l365-flow-link-out" aria-hidden="true"><i></i><i></i><i></i></div>
                    <div class="l365-flow-outcome">
                        <div class="l365-flow-label">YOUR TEAM CAN</div>
                        <div class="l365-outcome-card"><i class="l365-outcome-icon"><x-icon name="trending-up" :size="15"/></i><span><b>Respond sooner</b><small>Keep the conversation moving</small></span></div>
                        <div class="l365-outcome-card"><i class="l365-outcome-icon l365-outcome-icon-purple"><x-icon name="user-check" :size="15"/></i><span><b>Assign ownership</b><small>Know who is following up</small></span></div>
                        <div class="l365-outcome-card"><i class="l365-outcome-icon l365-outcome-icon-peach"><x-icon name="target" :size="15"/></i><span><b>See what converts</b><small>Keep campaign context attached</small></span></div>
                    </div>
                </div>
                <div class="l365-flow-note"><span>01</span> Capture <b><x-icon name="arrow-right" :size="12"/></b> Organize <b><x-icon name="arrow-right" :size="12"/></b> Follow up <b><x-icon name="arrow-right" :size="12"/></b> Grow</div>
            </div>
        </section>

        {{-- ============================================================
            PLATFORM AT A GLANCE (BENTO)
        ============================================================ --}}
        <section class="l365-platform" aria-labelledby="l365-platform-title">
            <div class="shell">
                <header class="l365-section-heading reveal">
                    <span class="l365-section-kicker">Platform at a glance</span>
                    <h2 id="l365-platform-title">Everything a sales team needs. <span>Nothing it doesn't.</span></h2>
                    <p>Sales, day-to-day work and payroll in one workspace. Turn on what your team needs this week, add the rest when you are ready.</p>
                </header>
                <div class="l365-bento">
                    <article class="l365-bento-card l365-bento-wide reveal">
                        <div class="l365-bento-icon"><x-icon name="inbox" :size="20"/></div>
                        <h3>One inbox for every lead</h3>
                        <p>Meta lead ads, WhatsApp enquiries and website forms arrive in a single inbox, with campaign, source and UTM details attached to each conversation.</p>
                        <ul class="l365-bento-chips" aria-label="Connected lead sources">
                            <li><x-icon name="facebook" :size="12"/> Meta Lead Ads</li>
                            <li><x-icon name="whatsapp" :size="12"/> WhatsApp</li>
                            <li><x-icon name="form" :size="12"/> Website forms</li>
                            <li><x-icon name="braces" :size="12"/> API &amp; webhooks</li>
                        </ul>
                    </article>
                    <article class="l365-bento-card reveal d1">
                        <div class="l365-bento-icon"><x-icon name="pipeline" :size="20"/></div>
                        <h3>Visual pipeline</h3>
                        <p>Move leads across stages, see what is new and what is stuck, and keep the whole team on the same board.</p>
                    </article>
                    <article class="l365-bento-card reveal d2">
                        <div class="l365-bento-icon"><x-icon name="workflow" :size="20"/></div>
                        <h3>Automated follow-up</h3>
                        <p>Route new leads to the right rep and trigger WhatsApp follow-ups with a simple workflow builder.</p>
                    </article>
                    <article class="l365-bento-card reveal">
                        <div class="l365-bento-icon"><x-icon name="popup" :size="20"/></div>
                        <h3>Forms &amp; popups</h3>
                        <p>Capture website visitors with embeddable forms and widgets that write straight into the CRM.</p>
                    </article>
                    <article class="l365-bento-card reveal d1">
                        <div class="l365-bento-icon"><x-icon name="chart" :size="20"/></div>
                        <h3>Reports &amp; attribution</h3>
                        <p>See which campaigns, sources and reps turn enquiries into customers, without exporting a thing.</p>
                    </article>
                    <article class="l365-bento-card l365-bento-wide l365-bento-wide-last reveal d2">
                        <div class="l365-bento-icon"><x-icon name="users" :size="20"/></div>
                        <h3>Team &amp; roles</h3>
                        <p>Give every teammate the right access, a clear set of leads and follow-ups that stay visible to everyone.</p>
                    </article>
                </div>
                @php
                    $moreFeatures = [
                        ['invoices-quotations', 'Invoices & quotations'],
                        ['task-management', 'Tasks'],
                        ['project-management', 'Projects'],
                        ['service-management', 'Service jobs'],
                        ['modular-workspace', 'Modules & dashboard'],
                        ['calendar', 'Calendar'],
                        ['meetings-reminders', 'Meetings & reminders'],
                        ['target-management', 'Targets'],
                        ['bulk-campaigns', 'Campaigns'],
                        ['greetings', 'Greetings'],
                        ['team-chat', 'Team chat'],
                        ['notes', 'Notes'],
                        ['hiring', 'Hiring'],
                        ['attendance-hrms', 'Attendance & leave'],
                        ['payroll', 'Payroll'],
                    ];
                @endphp
                <nav class="l365-more" aria-label="More features inside Lead365">
                    <span>Also inside Lead365</span>
                    @foreach ($moreFeatures as [$slug, $label])
                        <a href="{{ route('website.feature', $slug) }}">{{ $label }}</a>
                    @endforeach
                </nav>
                <a class="l365-inline-cta" href="{{ route('website.features') }}">Explore all {{ count($moreFeatures) + 6 }} features <x-icon name="arrow-right" :size="16"/></a>
            </div>
        </section>

        {{-- ============================================================
            ONE CRM FOR EVERY ROLE
        ============================================================ --}}
        <section class="l365-roles" aria-labelledby="l365-roles-title">
            <div class="shell">
                <header class="l365-section-heading reveal">
                    <span class="l365-section-kicker">Built for the whole team</span>
                    <h2 id="l365-roles-title">One CRM for <span>every role in your business.</span></h2>
                    <p>From capturing leads to following up and reporting, Lead365 works for everyone who touches a customer conversation.</p>
                </header>
                <div class="l365-roles-box reveal d1" data-l365-tabs>
                    <div class="l365-role-tabs" role="tablist" aria-label="Lead365 by role">
                        <button type="button" class="l365-role-tab is-active" role="tab" aria-selected="true" data-role-tab="sales"><i aria-hidden="true"><x-icon name="trending-up" :size="16"/></i> Sales</button>
                        <button type="button" class="l365-role-tab" role="tab" aria-selected="false" data-role-tab="marketing"><i aria-hidden="true"><x-icon name="megaphone" :size="16"/></i> Marketing</button>
                        <button type="button" class="l365-role-tab" role="tab" aria-selected="false" data-role-tab="founder"><i aria-hidden="true"><x-icon name="briefcase" :size="16"/></i> Founder</button>
                        <button type="button" class="l365-role-tab" role="tab" aria-selected="false" data-role-tab="operations"><i aria-hidden="true"><x-icon name="workflow" :size="16"/></i> Operations</button>
                    </div>
                    <div class="l365-role-panels">
                        <div class="l365-role-panel is-active" data-role-panel="sales" role="tabpanel">
                            <div class="l365-role-copy">
                                <h3>Know who to call next, every morning.</h3>
                                <p>Open one board, see the follow-ups due today, and call back while the buyer is still interested.</p>
                                <ul>
                                    <li><x-icon name="check" :size="12"/> Full pipeline visibility across stages</li>
                                    <li><x-icon name="check" :size="12"/> Follow-up reminders with a clear owner</li>
                                    <li><x-icon name="check" :size="12"/> WhatsApp and call context on every lead</li>
                                    <li><x-icon name="check" :size="12"/> Site visits and demos booked without double-booking</li>
                                </ul>
                                <a class="l365-text-link" href="{{ route('website.feature', 'visual-pipeline') }}">See the sales workspace <x-icon name="arrow-right" :size="14"/></a>
                            </div>
                            <div class="l365-role-visual" aria-hidden="true">
                                <div class="l365-role-card"><span class="l365-role-card-icon"><x-icon name="bell" :size="14"/></span><span><b>3 follow-ups due today</b><small>Maya, Rohan, Nisha</small></span></div>
                                <div class="l365-role-card"><span class="l365-role-card-icon l365-role-card-icon-green"><x-icon name="phone-call" :size="14"/></span><span><b>Call logged</b><small>Amir Shah · 4 min · Site visit confirmed</small></span></div>
                                <div class="l365-role-card"><span class="l365-role-card-icon l365-role-card-icon-blue"><x-icon name="calendar-check" :size="14"/></span><span><b>Demo scheduled</b><small>Tomorrow, 11:30 am</small></span></div>
                            </div>
                        </div>
                        <div class="l365-role-panel" data-role-panel="marketing" role="tabpanel" hidden>
                            <div class="l365-role-copy">
                                <h3>Prove which ads bring real enquiries.</h3>
                                <p>Campaign, ad set and UTMs stay attached to every lead, so spend follows performance, not guesswork.</p>
                                <ul>
                                    <li><x-icon name="check" :size="12"/> Meta Lead Ads synced in real time</li>
                                    <li><x-icon name="check" :size="12"/> Website popups, widgets and forms</li>
                                    <li><x-icon name="check" :size="12"/> Source and campaign attribution on every lead</li>
                                    <li><x-icon name="check" :size="12"/> Reports that show what converts</li>
                                </ul>
                                <a class="l365-text-link" href="{{ route('website.feature', 'meta-lead-ads') }}">Explore lead capture <x-icon name="arrow-right" :size="14"/></a>
                            </div>
                            <div class="l365-role-visual" aria-hidden="true">
                                <div class="l365-role-card"><span class="l365-role-card-icon"><x-icon name="facebook" :size="14"/></span><span><b>New lead from Meta</b><small>Summer Offer · Form · 2 minutes ago</small></span></div>
                                <div class="l365-role-card"><span class="l365-role-card-icon l365-role-card-icon-blue"><x-icon name="popup" :size="14"/></span><span><b>Popup captured a visitor</b><small>Homepage exit-intent · UTM saved</small></span></div>
                                <div class="l365-role-card"><span class="l365-role-card-icon l365-role-card-icon-green"><x-icon name="chart" :size="14"/></span><span><b>Campaign report ready</b><small>Cost per qualified lead by ad set</small></span></div>
                            </div>
                        </div>
                        <div class="l365-role-panel" data-role-panel="founder" role="tabpanel" hidden>
                            <div class="l365-role-copy">
                                <h3>See the whole pipeline without asking anyone.</h3>
                                <p>One shared view of what came in, who owns it and what happens next, so reviews take minutes, not hours.</p>
                                <ul>
                                    <li><x-icon name="check" :size="12"/> One shared pipeline for the whole team</li>
                                    <li><x-icon name="check" :size="12"/> Clear ownership on every lead</li>
                                    <li><x-icon name="check" :size="12"/> Export leads and reports anytime</li>
                                    <li><x-icon name="check" :size="12"/> Roles and permissions for every teammate</li>
                                </ul>
                                <a class="l365-text-link" href="{{ route('website.pricing') }}">See plans for your team <x-icon name="arrow-right" :size="14"/></a>
                            </div>
                            <div class="l365-role-visual" aria-hidden="true">
                                <div class="l365-role-card"><span class="l365-role-card-icon"><x-icon name="users" :size="14"/></span><span><b>6 reps, 1 pipeline</b><small>Everyone sees the same board</small></span></div>
                                <div class="l365-role-card"><span class="l365-role-card-icon l365-role-card-icon-blue"><x-icon name="shield-check" :size="14"/></span><span><b>Roles &amp; permissions</b><small>Managers see all, reps see their own</small></span></div>
                                <div class="l365-role-card"><span class="l365-role-card-icon l365-role-card-icon-green"><x-icon name="download" :size="14"/></span><span><b>Export ready</b><small>Leads and reports, whenever you need</small></span></div>
                            </div>
                        </div>
                        <div class="l365-role-panel" data-role-panel="operations" role="tabpanel" hidden>
                            <div class="l365-role-copy">
                                <h3>Let the routine work run itself.</h3>
                                <p>Route new leads to the right person, trigger WhatsApp follow-ups, and keep every record tidy without manual steps.</p>
                                <ul>
                                    <li><x-icon name="check" :size="12"/> Round-robin assignment for new leads</li>
                                    <li><x-icon name="check" :size="12"/> Automated WhatsApp replies and follow-ups</li>
                                    <li><x-icon name="check" :size="12"/> Stage-based triggers and webhooks</li>
                                    <li><x-icon name="check" :size="12"/> Duplicate detection on incoming leads</li>
                                </ul>
                                <a class="l365-text-link" href="{{ route('website.whatsapp-automations.index') }}">Explore automations <x-icon name="arrow-right" :size="14"/></a>
                            </div>
                            <div class="l365-role-visual" aria-hidden="true">
                                <div class="l365-role-card"><span class="l365-role-card-icon"><x-icon name="bolt" :size="14"/></span><span><b>Workflow ran</b><small>New lead → assigned to Rohan</small></span></div>
                                <div class="l365-role-card"><span class="l365-role-card-icon l365-role-card-icon-green"><x-icon name="whatsapp" :size="14"/></span><span><b>WhatsApp reply sent</b><small>Template: Thank you, we will call you shortly</small></span></div>
                                <div class="l365-role-card"><span class="l365-role-card-icon l365-role-card-icon-blue"><x-icon name="sync" :size="14"/></span><span><b>Sync complete</b><small>Meta forms refreshed · 0 duplicates</small></span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ============================================================
            PRODUCT STORY: THREE CHAPTERS
        ============================================================ --}}
        <section class="l365-product-section" id="platform" aria-labelledby="l365-product-title">
            <div class="shell">
                <header class="l365-section-heading l365-section-heading-left reveal">
                    <span class="l365-section-kicker">Built for the way sales teams work</span>
                    <h2 id="l365-product-title">The right tools. <span>In the right order.</span></h2>
                    <p>Lead365 connects the small daily actions that make a big difference to your sales pipeline.</p>
                </header>

                <article class="l365-feature-row reveal">
                    <div class="l365-feature-copy">
                        <span class="l365-feature-number">01 <i>— CAPTURE &amp; CONTEXT</i></span>
                        <h3>Know where every lead came from.</h3>
                        <p>Bring new enquiries into one inbox with the channel, campaign, and useful details attached, so your team starts with context instead of guesswork.</p>
                        <ul>
                            <li>Meta Lead Ads and website enquiries</li>
                            <li>WhatsApp conversations and campaign links</li>
                            <li>UTM and source details alongside the lead</li>
                        </ul>
                        <a class="l365-text-link" href="{{ route('website.feature', 'meta-lead-ads') }}">Explore lead capture <x-icon name="arrow-right" :size="16"/></a>
                    </div>
                    <div class="l365-feature-visual l365-attribution-visual" aria-label="Campaign attribution example">
                        <div class="l365-visual-card l365-campaign-card">
                            <div class="l365-mini-card-heading"><span><i class="l365-mini-mark"><x-icon name="facebook" :size="12"/></i><b>Campaign activity</b></span><small><i></i> Live</small></div>
                            <div class="l365-campaign-flow">
                                <div class="l365-campaign-node"><span>AD CLICK</span><b>Summer enquiry campaign</b><small>Facebook · Lead ad</small></div>
                                <i class="l365-campaign-arrow"><x-icon name="chevron-down" :size="14"/></i>
                                <div class="l365-campaign-node l365-campaign-node-chat"><span>NEW CONVERSATION</span><b>WhatsApp enquiry</b><small>Contact saved to pipeline</small></div>
                            </div>
                            <div class="l365-campaign-tags"><span>utm_source: facebook</span><span>campaign: summer_offer</span><span>owner: sales team</span></div>
                        </div>
                        <div class="l365-floating-label"><i><x-icon name="check" :size="10"/></i> Source attached</div>
                    </div>
                </article>

                <article class="l365-feature-row l365-feature-row-reverse reveal">
                    <div class="l365-feature-copy">
                        <span class="l365-feature-number">02 <i>— ROUTING &amp; FOLLOW-UP</i></span>
                        <h3>Make the next step easy to see.</h3>
                        <p>Give your team a clear view of new enquiries, follow-ups, and ownership. Set up workflows to keep the right conversation moving.</p>
                        <ul>
                            <li>Assign leads to the right teammate</li>
                            <li>Organize work in a visual pipeline</li>
                            <li>Keep follow-up tasks close to the lead</li>
                        </ul>
                        <a class="l365-text-link" href="{{ route('website.whatsapp-automations.index') }}">Explore automations <x-icon name="arrow-right" :size="16"/></a>
                    </div>
                    <div class="l365-feature-visual l365-automation-visual" aria-label="Lead follow-up workflow example">
                        <div class="l365-automation-board">
                            <div class="l365-automation-title"><span><i></i> WORKFLOW BUILDER</span><b>Lead follow-up</b></div>
                            <div class="l365-automation-node"><i class="l365-node-icon l365-node-trigger"><x-icon name="bolt" :size="13"/></i><span><small>WHEN</small><b>A new lead arrives</b></span><i class="l365-node-check"><x-icon name="check" :size="10"/></i></div>
                            <div class="l365-automation-connector"><i></i></div>
                            <div class="l365-automation-node"><i class="l365-node-icon l365-node-assign"><x-icon name="user-check" :size="13"/></i><span><small>THEN</small><b>Assign to sales team</b></span><i class="l365-node-check"><x-icon name="check" :size="10"/></i></div>
                            <div class="l365-automation-connector"><i></i></div>
                            <div class="l365-automation-node"><i class="l365-node-icon l365-node-message"><x-icon name="message-circle" :size="13"/></i><span><small>NEXT</small><b>Prepare a WhatsApp follow-up</b></span><i class="l365-node-check"><x-icon name="check" :size="10"/></i></div>
                            <div class="l365-automation-footer"><span><i></i> 3 steps in this workflow</span><span>View details <x-icon name="arrow-right" :size="10"/></span></div>
                        </div>
                    </div>
                </article>

                <article class="l365-feature-row reveal">
                    <div class="l365-feature-copy">
                        <span class="l365-feature-number">03 <i>— PIPELINE &amp; INSIGHT</i></span>
                        <h3>See progress, not just activity.</h3>
                        <p>Give everyone a shared picture of what is new, what needs attention, and where conversations are moving, without another spreadsheet.</p>
                        <ul>
                            <li>Visual stages for the whole team</li>
                            <li>Lead and campaign details in one place</li>
                            <li>Follow-up status at a glance</li>
                        </ul>
                        <a class="l365-text-link" href="{{ route('website.feature', 'visual-pipeline') }}">See the pipeline <x-icon name="arrow-right" :size="16"/></a>
                    </div>
                    <div class="l365-feature-visual l365-insight-visual" aria-label="Lead pipeline overview example">
                        <div class="l365-insight-card">
                            <div class="l365-insight-header"><span><small>OVERVIEW</small><b>Pipeline snapshot</b></span><span class="l365-insight-filter">This month <x-icon name="chevron-down" :size="11"/></span></div>
                            <div class="l365-insight-total"><b>Lead activity</b><span>All sources <i class="l365-insight-dot"></i></span></div>
                            <svg class="l365-chart" viewBox="0 0 520 170" role="img" aria-label="Illustrative upward trend chart">
                                <defs><linearGradient id="lead365-chart-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#9875e8" stop-opacity=".26"/><stop offset="1" stop-color="#9875e8" stop-opacity="0"/></linearGradient></defs>
                                <path d="M0 138 C32 132 48 111 77 117 S119 132 148 100 S187 103 215 88 S258 101 286 72 S326 81 355 61 S397 69 425 40 S477 56 520 18 L520 170 L0 170Z" fill="url(#lead365-chart-fill)"/>
                                <path d="M0 138 C32 132 48 111 77 117 S119 132 148 100 S187 103 215 88 S258 101 286 72 S326 81 355 61 S397 69 425 40 S477 56 520 18" fill="none" stroke="#8462dc" stroke-width="4" stroke-linecap="round"/>
                                <circle cx="425" cy="40" r="6" fill="#fff" stroke="#8462dc" stroke-width="4"/>
                            </svg>
                            <div class="l365-chart-labels"><span>Week 1</span><span>Week 2</span><span>Week 3</span><span>Week 4</span></div>
                            <div class="l365-insight-footer"><span><i class="l365-insight-dot"></i> New leads</span><span><i class="l365-insight-dot l365-insight-dot-soft"></i> Follow-ups</span><b>View reports <x-icon name="arrow-up-right" :size="10"/></b></div>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        {{-- ============================================================
            COMPARISON: OLD WAY VS LEAD365
        ============================================================ --}}
        <section class="l365-compare" aria-labelledby="l365-compare-title">
            <div class="shell">
                <header class="l365-section-heading reveal">
                    <span class="l365-section-kicker">Why teams switch</span>
                    <h2 id="l365-compare-title">Spreadsheets and chat threads weren't built <span>for follow-up.</span></h2>
                    <p>Most lost leads are not lost at the ad. They are lost in the hand-off between the ad, the chat, and whoever was supposed to call back.</p>
                </header>
                <div class="l365-compare-wrap reveal d1">
                    <table class="l365-compare-table">
                        <caption class="sr-only">How a spreadsheet-and-chat workflow compares with Lead365</caption>
                        <thead>
                            <tr>
                                <th scope="col">What your team needs</th>
                                <th scope="col"><span class="l365-cmp-head l365-cmp-old">Spreadsheets + WhatsApp</span></th>
                                <th scope="col"><span class="l365-cmp-head l365-cmp-new">With Lead365</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($comparisonRows as $row)
                                <tr>
                                    <th scope="row">{{ $row[0] }}</th>
                                    <td data-label="Spreadsheets + WhatsApp"><i class="l365-cmp-mark l365-cmp-no"><x-icon name="x" :size="12"/></i><span>{{ $row[1] }}</span></td>
                                    <td data-label="With Lead365"><i class="l365-cmp-mark l365-cmp-yes"><x-icon name="check" :size="12"/></i><span>{{ $row[2] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- ============================================================
            INDUSTRY WORKFLOWS
        ============================================================ --}}
        @if(!empty($industryHighlights))
            <section class="l365-solutions" id="solutions" aria-labelledby="l365-solutions-title">
                <div class="shell">
                    <header class="l365-section-heading reveal">
                        <span class="l365-section-kicker">Made for your kind of sales</span>
                        <h2 id="l365-solutions-title">Different businesses. <span>One clearer pipeline.</span></h2>
                        <p>Start with a workflow that feels familiar to your team, then make it your own.</p>
                    </header>
                    <div class="l365-solution-grid">
                        @foreach($industryHighlights as $slug => $industry)
                            <a class="l365-solution-card reveal {{ $loop->even ? 'd2' : 'd1' }}" href="{{ route('website.industry', $slug) }}">
                                <span class="l365-solution-icon" aria-hidden="true"><x-icon :name="$industry['icon'] ?? 'briefcase'" :size="17"/></span>
                                <span class="l365-solution-label">WORKFLOWS FOR</span>
                                <h3>{{ $industry['label'] }}</h3>
                                <p>{{ $industry['hero'] }}</p>
                                <span class="l365-solution-link">See the workflow <b><x-icon name="arrow-right" :size="14"/></b></span>
                            </a>
                        @endforeach
                    </div>
                    <a class="l365-inline-cta" href="{{ route('website.industries') }}">Explore all industries <x-icon name="arrow-right" :size="16"/></a>
                </div>
            </section>
        @endif

        {{-- ============================================================
            INTEGRATIONS
        ============================================================ --}}
        <section class="l365-integrations" aria-labelledby="l365-integrations-title">
            <div class="shell">
                <header class="l365-integrations-head reveal">
                    <div>
                        <span class="l365-section-kicker">Connect your stack</span>
                        <h2 id="l365-integrations-title">Works with the tools <span>you already use.</span></h2>
                    </div>
                    <p>Connect each lead source once. Every new enquiry lands in Lead365 with its context intact, and your existing leads come along with CSV import.</p>
                </header>
                <ul class="l365-integration-grid">
                    @foreach($integrations as $integration)
                        <li class="l365-integration reveal {{ $loop->even ? 'd1' : '' }}">
                            <span class="l365-integration-icon"><x-icon :name="$integration[0]" :size="18"/></span>
                            <span class="l365-integration-copy"><b>{{ $integration[1] }}</b><small>{{ $integration[2] }}</small></span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- ============================================================
            CUSTOMER STORIES
        ============================================================ --}}
        <section class="l365-customer-stories" id="customers" aria-labelledby="l365-customer-title">
            <div class="shell">
                <header class="l365-section-heading reveal">
                    <span class="l365-section-kicker">Customer stories</span>
                    <h2 id="l365-customer-title">Built around real <span>sales conversations.</span></h2>
                    <p>Hear from teams using Lead365 to keep every enquiry and follow-up together.</p>
                </header>
                <div class="l365-quote-grid">
                    @foreach($featuredTestimonials as $story)
                        <article class="l365-quote-card reveal {{ $loop->even ? 'd2' : 'd1' }}">
                            <div class="l365-quote-top">
                                <span class="l365-quote-icon" aria-hidden="true"><x-icon name="quote" :size="18"/></span>
                                @if(!empty($story['rating']))<span class="l365-quote-stars" role="img" aria-label="{{ $story['rating'] }} out of 5 stars">@for($i = 0; $i < min(5, max(0, (int) $story['rating'])); $i++)<x-icon name="star" :size="13"/>@endfor</span>@endif
                            </div>
                            <blockquote>{{ $story['text'] }}</blockquote>
                            @if(!empty($story['metric']))<span class="l365-quote-metric"><x-icon name="trending-up" :size="11"/> {{ $story['metric'] }}</span>@endif
                            <div class="l365-quote-author"><span aria-hidden="true">{{ $story['avatar'] }}</span><div><b>{{ $story['name'] }}</b><small>{{ $story['role'] }} · {{ $story['company'] }}@if(!empty($story['city'])) · {{ $story['city'] }}@endif</small></div></div>
                        </article>
                    @endforeach
                </div>
                <a class="l365-inline-cta" href="{{ route('website.reviews') }}">More customer stories <x-icon name="arrow-right" :size="16"/></a>
            </div>
        </section>

        @if($videoTestimonials->isNotEmpty())
            <section class="l365-video-section" aria-labelledby="l365-video-title">
                <div class="shell">
                    <div class="l365-video-heading reveal">
                        <div><span class="l365-section-kicker">In their own words</span><h2 id="l365-video-title">See Lead365 in <span>real workflows.</span></h2></div>
                        <a class="l365-text-link" href="{{ route('website.reviews') }}">All customer stories <x-icon name="arrow-right" :size="16"/></a>
                    </div>
                    <div class="l365-video-grid">
                        @foreach($videoTestimonials->take(3) as $story)
                            <article class="l365-video-card reveal {{ $loop->even ? 'd2' : 'd1' }}">
                                <div class="l365-video-frame"><iframe src="{{ $story->video_embed_url }}" title="{{ $story->video_caption ?: 'Customer story from ' . $story->client_name . ' at ' . $story->company }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>
                                <div class="l365-video-caption"><span><b>{{ $story->company }}</b><small>{{ $story->client_name }}{{ $story->role ? ' · ' . $story->role : '' }}</small></span><span aria-hidden="true"><x-icon name="arrow-up-right" :size="14"/></span></div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ============================================================
            TRUST / SECURITY STRIP
        ============================================================ --}}
        <section class="l365-trust" aria-labelledby="l365-trust-title">
            <div class="shell l365-support">
                <div class="l365-support-copy reveal">
                    <span class="l365-section-kicker">Support included</span>
                    <h2 id="l365-trust-title">Do it all, <span>but never do it alone.</span></h2>
                    <p>Every Lead365 plan comes with real people on WhatsApp, a clear setup path, and your data firmly in your hands.</p>
                    <ul class="l365-support-list">
                        @foreach($trustPoints as $point)
                            <li class="reveal d{{ $loop->index }}"><span class="l365-support-icon"><x-icon :name="$point[0]" :size="18"/></span><span><b>{{ $point[1] }}</b><small>{{ $point[2] }}</small></span></li>
                        @endforeach
                    </ul>
                </div>
                <div class="l365-support-stats">
                    <div class="l365-support-stat reveal d1">
                        <b class="counter" data-target="{{ $businesses }}" data-suffix="+">{{ number_format($businesses, 0, '.', ',') }}+</b>
                        <span>businesses run their daily follow-up on Lead365</span>
                    </div>
                    <div class="l365-support-stat reveal d2">
                        <b class="counter" data-target="{{ $leadsCaptured }}" data-suffix="+">{{ number_format($leadsCaptured, 0, '.', ',') }}+</b>
                        <span>leads captured from ads, WhatsApp and website forms</span>
                    </div>
                    <div class="l365-support-stat l365-support-stat-accent reveal d3">
                        <b>5 min</b>
                        <span>typical reply time when you message our team on WhatsApp</span>
                    </div>
                    <a class="l365-support-contact reveal d3" href="https://wa.me/917275013628?text={{ urlencode('Hi! I would like to see how Lead365 works.') }}" target="_blank" rel="noopener"><span class="l365-play" aria-hidden="true"><x-icon name="whatsapp" :size="12"/></span> Chat with the team on WhatsApp</a>
                </div>
            </div>
        </section>

        {{-- ============================================================
            PRICING TEASER
        ============================================================ --}}
        @if($homePlans->isNotEmpty())
            <section class="l365-pricing" id="pricing" aria-labelledby="l365-pricing-title">
                <div class="shell">
                    <header class="l365-section-heading reveal">
                        <span class="l365-section-kicker">Pricing</span>
                        <h2 id="l365-pricing-title">Simple plans that grow <span>with your pipeline.</span></h2>
                        <p>Start on the plan that fits today. Upgrade when your team and lead volume do.</p>
                    </header>
                    <div class="l365-plan-grid">
                        @foreach($homePlans as $plan)
                            @php
                                $isPopular = $plan->slug === 'pro';
                                $leadsLabel = $plan->leads_limit === -1 ? 'Unlimited' : number_format((int) $plan->leads_limit, 0, '.', ',') ;
                                $usersLabel = $plan->users_limit === -1 ? 'Unlimited' : (string) $plan->users_limit;
                                $formsLabel = $plan->forms_limit === -1 ? 'Unlimited' : (string) $plan->forms_limit;
                                $widgetsLabel = $plan->widgets_limit === -1 ? 'Unlimited' : (string) $plan->widgets_limit;
                            @endphp
                            <article class="l365-plan-card reveal {{ $isPopular ? 'is-popular' : '' }} {{ $loop->even ? 'd1' : '' }}">
                                @if($isPopular)<span class="l365-plan-badge"><x-icon name="sparkles" :size="12"/> Most popular</span>@endif
                                <div class="l365-plan-head">
                                    <h3>{{ $plan->name }}</h3>
                                    <p>{{ $plan->description }}</p>
                                </div>
                                <div class="l365-plan-price">
                                    <b>{{ $plan->formatted_monthly_price }}</b>
                                    <span>{{ $plan->monthly_price > 0 ? '/month' : 'forever' }}</span>
                                </div>
                                @if($plan->annual_savings > 0)
                                    <small class="l365-plan-save">Save {{ $plan->annual_savings_percent }}% billed annually</small>
                                @else
                                    <small class="l365-plan-save">No credit card to start</small>
                                @endif
                                <ul class="l365-plan-list">
                                    <li><i><x-icon name="check" :size="11"/></i>{{ $leadsLabel }} leads</li>
                                    <li><i><x-icon name="check" :size="11"/></i>{{ $usersLabel }} team members</li>
                                    <li><i><x-icon name="check" :size="11"/></i>{{ $formsLabel }} forms</li>
                                    <li><i><x-icon name="check" :size="11"/></i>{{ $widgetsLabel }} widgets</li>
                                </ul>
                                <a class="l365-button {{ $isPopular ? 'l365-button-primary' : 'l365-button-outline' }}" href="{{ route('website.pricing') }}">Choose {{ $plan->name }} <x-icon name="arrow-right" :size="14"/></a>
                            </article>
                        @endforeach
                    </div>
                    <a class="l365-inline-cta" href="{{ route('website.pricing') }}">Compare all plans <x-icon name="arrow-right" :size="16"/></a>
                </div>
            </section>
        @endif

        {{-- ============================================================
            DEMO REQUEST
        ============================================================ --}}
        <section class="l365-demo-section" id="demo" aria-labelledby="l365-demo-title">
            <div class="shell l365-demo-layout">
                <div class="l365-demo-copy reveal">
                    <span class="l365-section-kicker">Make your next move</span>
                    <h2 id="l365-demo-title">Let's build a better <span>lead journey.</span></h2>
                    <p>Tell us a little about your team. We'll help you see how Lead365 can fit the way you already sell.</p>
                    <ul class="l365-demo-points">
                        <li><i aria-hidden="true"><x-icon name="check" :size="10"/></i> A walkthrough shaped around your workflow</li>
                        <li><i aria-hidden="true"><x-icon name="check" :size="10"/></i> Straight answers about setup and pricing</li>
                        <li><i aria-hidden="true"><x-icon name="check" :size="10"/></i> No pressure to change your process overnight</li>
                    </ul>
                    <div class="l365-demo-contact"><span>Prefer a quick chat?</span><a href="https://wa.me/917275013628?text={{ urlencode('Hi! I would like to see how Lead365 can help my team manage leads.') }}" target="_blank" rel="noopener noreferrer">Talk to us on WhatsApp <x-icon name="arrow-up-right" :size="13"/></a></div>
                </div>
                <div class="l365-demo-form-card reveal d2">
                    <div class="l365-form-heading"><span class="l365-form-icon"><x-icon name="calendar-check" :size="17"/></span><span><b>Talk to the Lead365 team</b><small>Share your details and what you need.</small></span></div>
                    @if(session('success'))<div class="l365-form-success">{{ session('success') }}</div>@endif
                    <form action="{{ route('website.contact.submit') }}" method="POST" class="l365-demo-form">
                        @csrf
                        <input type="hidden" name="subject" value="Lead365 product walkthrough request">
                        <label for="l365-contact-name">Your name</label>
                        <input id="l365-contact-name" name="name" type="text" value="{{ old('name') }}" placeholder="e.g. Aditi Sharma" autocomplete="name" required>
                        @error('name')<small class="l365-form-error">{{ $message }}</small>@enderror
                        <label for="l365-contact-email">Work email</label>
                        <input id="l365-contact-email" name="email" type="email" value="{{ old('email') }}" placeholder="you@company.com" autocomplete="email" required>
                        @error('email')<small class="l365-form-error">{{ $message }}</small>@enderror
                        <label for="l365-contact-phone">Phone number <span>Optional</span></label>
                        <input id="l365-contact-phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="+91" autocomplete="tel">
                        @error('phone')<small class="l365-form-error">{{ $message }}</small>@enderror
                        <label for="l365-contact-message">What would you like to improve?</label>
                        <textarea id="l365-contact-message" name="message" rows="3" placeholder="Tell us where leads get stuck today..." required>{{ old('message') }}</textarea>
                        @error('message')<small class="l365-form-error">{{ $message }}</small>@enderror
                        <button class="l365-button l365-button-primary" type="submit">Request a walkthrough <x-icon name="arrow-up-right" :size="14"/></button>
                        <small class="l365-form-note">Your details are only used to respond to this request.</small>
                    </form>
                </div>
            </div>
        </section>

        {{-- ============================================================
            FAQ
        ============================================================ --}}
        <section class="l365-faq-section" id="faq" aria-labelledby="l365-faq-title">
            <div class="shell">
                <header class="l365-section-heading reveal">
                    <span class="l365-section-kicker">Frequently asked questions</span>
                    <h2 id="l365-faq-title">A few things you <span>might be wondering.</span></h2>
                </header>
                <div class="l365-faq-grid">
                    @foreach([
                        ['q' => 'What is Lead365?', 'a' => 'Lead365 is a CRM for capturing, organizing, and following up with sales leads from channels like Meta Lead Ads, WhatsApp, and website forms. Small teams use it to replace scattered spreadsheets and chat threads with one shared pipeline.'],
                        ['q' => 'Who is Lead365 built for?', 'a' => 'Businesses with one to twenty people on sales: real estate teams, coaching institutes, clinics, D2C brands, and B2B service companies that get leads from Meta ads, WhatsApp and their website and need faster, more accountable follow-up.'],
                        ['q' => 'Which lead sources can I connect?', 'a' => 'Lead365 supports Meta Lead Ads, website forms and widgets, WhatsApp enquiry workflows, and integrations through available connectors and APIs. Your exact setup depends on the channels you already use.'],
                        ['q' => 'Can I import my existing leads from a spreadsheet or another CRM?', 'a' => 'Yes. Bring your current leads in with a CSV import, map the columns once, and keep going. Our team will help you with the import on WhatsApp if you would rather not do it alone.'],
                        ['q' => 'Can I assign leads to my team?', 'a' => 'Yes. Use your pipeline and assignment workflows to give leads a clear owner and keep follow-up visible to the team, including round-robin distribution for new enquiries.'],
                        ['q' => 'Do I need a credit card to try it?', 'a' => 'No. The trial needs no credit card and you can cancel anytime. Your data stays available if you decide to come back later.'],
                        ['q' => 'Do I need a developer to get started?', 'a' => 'Most teams can set up their workspace without a developer. Website widgets may need a short install step, depending on how your site is managed.'],
                        ['q' => 'Can I keep campaign and UTM details?', 'a' => 'Lead365 can keep available source, campaign, and UTM context with the lead so your team can understand where an enquiry started and which ads actually convert.'],
                        ['q' => 'Is my customer data safe?', 'a' => 'Access is protected by sign-in, roles and permissions, and your leads and reports can be exported whenever you need them. Your data stays yours.'],
                        ['q' => 'What kind of support do I get?', 'a' => 'WhatsApp support from the Lead365 team with replies in about five minutes, help with setup and imports, and a help center for everyday questions.'],
                        ['q' => 'Does Lead365 work on a phone?', 'a' => 'Lead365 runs in the browser, so your team can check the pipeline, update a lead or log a follow-up from a phone, tablet or laptop without installing anything.'],
                        ['q' => 'How can I see plans and pricing?', 'a' => 'Visit the pricing page for current plans and trial details. You can also request a walkthrough and ask our team about the right setup for your team size.'],
                    ] as $faq)
                        <details class="l365-faq-item reveal {{ $loop->index >= 6 ? 'l365-faq-more' : '' }}">
                            <summary>{{ $faq['q'] }}<span aria-hidden="true"><x-icon name="plus" :size="14"/></span></summary>
                            <p>{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
                <div class="l365-faq-actions">
                    <button type="button" class="l365-button l365-button-secondary l365-faq-toggle" data-l365-faq-toggle aria-expanded="false">View more questions <x-icon name="chevron-down" :size="14"/></button>
                    <div class="l365-faq-help"><span>Still have a question?</span><a href="{{ route('website.contact') }}">Talk to our team <x-icon name="arrow-up-right" :size="13"/></a></div>
                </div>
            </div>
        </section>

        {{-- ============================================================
            FINAL CTA
        ============================================================ --}}
        <section class="l365-final-cta">
            <div class="l365-final-glow" aria-hidden="true"></div>
            <div class="shell l365-final-inner reveal">
                <span class="l365-section-kicker">Less chasing. More clarity.</span>
                <h2>Start following up better today. <span>Setup takes about 30 minutes.</span></h2>
                <p>Bring every enquiry into one lead journey with Lead365, and give your team a clear next step on every lead.</p>
                <div class="l365-final-actions">
                    <a class="l365-button l365-button-primary" href="{{ $trialUrl }}">{{ $trialCta }} <x-icon name="arrow-up-right" :size="15"/></a>
                    <a class="l365-button l365-button-outline" href="{{ route('website.contact') }}"><span class="l365-play" aria-hidden="true"><x-icon name="play" :size="9"/></span> Schedule a demo</a>
                    <a class="l365-final-link" href="{{ route('website.pricing') }}">See plans &amp; pricing <x-icon name="arrow-right" :size="13"/></a>
                </div>
                <p class="l365-final-meta"><span><x-icon name="check" :size="12"/> No credit card needed</span><i></i><span><x-icon name="check" :size="12"/> Cancel anytime</span><i></i><span><x-icon name="check" :size="12"/> Setup in about 30 minutes</span></p>
            </div>
        </section>
    </div>
</x-website-layout>
