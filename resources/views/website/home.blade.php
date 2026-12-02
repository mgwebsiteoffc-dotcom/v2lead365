<x-website-layout
    title="Lead365 CRM | Every Lead Gets a Next Step"
    :meta-description="\App\Support\TrialOffer::text('Bring Meta leads, WhatsApp enquiries, and website forms into one CRM. Keep campaign context, ownership, and follow-up together with Lead365.')"
    meta-keywords="CRM India, lead management CRM, Meta lead ads, WhatsApp CRM, lead follow-up automation, Lead365"
    :schemas="$schemas"
>
    @php
        $logoClients = $clientStories->filter(fn ($client) => filled($client->logo_url))->values();
        $industryHighlights = array_slice($industries, 0, 4, true);
        $featuredTestimonials = array_slice($testimonials, 0, 3);
    @endphp

    <div class="ld-site l365-home">
        <section class="l365-hero" aria-labelledby="l365-hero-title">
            <div class="l365-hero-grid" aria-hidden="true"></div>
            <div class="l365-hero-glow" aria-hidden="true"></div>
            <div class="shell l365-hero-layout">
                <div class="l365-hero-copy reveal in">
                    <span class="l365-eyebrow l365-eyebrow-light"><i></i> The lead-to-sale workspace</span>
                    <h1 id="l365-hero-title">Every lead gets a <span>next step.</span></h1>
                    <p>Bring Meta ads, WhatsApp enquiries, and website forms into one clear pipeline. Give your team the context and follow-up to move every conversation forward.</p>
                    <div class="l365-hero-actions">
                        <a class="l365-button l365-button-primary" href="{{ $trialUrl }}">{{ $trialCta }} <span aria-hidden="true">↗</span></a>
                        <a class="l365-button l365-button-quiet" href="#lead-flow"><span class="l365-play" aria-hidden="true">▶</span> See how it works</a>
                    </div>
                    <div class="l365-hero-promises" aria-label="Lead365 benefits">
                        <span><i aria-hidden="true">✓</i> One shared pipeline</span>
                        <span><i aria-hidden="true">✓</i> Lead source stays attached</span>
                        <span><i aria-hidden="true">✓</i> Follow-ups in one place</span>
                    </div>
                </div>

                <div class="l365-hero-visual reveal d2" aria-label="Illustration of the Lead365 sales pipeline">
                    <div class="l365-visual-aura" aria-hidden="true"></div>
                    <div class="l365-orbit l365-orbit-one" aria-hidden="true"></div>
                    <div class="l365-orbit l365-orbit-two" aria-hidden="true"></div>
                    <div class="l365-app-window">
                        <div class="l365-app-chrome">
                            <div class="l365-window-dots" aria-hidden="true"><i></i><i></i><i></i></div>
                            <span class="l365-window-address">app.lead365.in <b>·</b> Sales workspace</span>
                            <span class="l365-window-status"><i></i> Demo workspace</span>
                        </div>
                        <div class="l365-app-body">
                            <aside class="l365-app-rail" aria-hidden="true">
                                <b class="l365-rail-mark">L</b>
                                <span class="is-current">▦</span><span>◉</span><span>⌁</span><span>▤</span><span>⚙</span>
                                <i class="l365-rail-avatar">AK</i>
                            </aside>
                            <div class="l365-app-content">
                                <div class="l365-app-heading">
                                    <div><small>SALES WORKSPACE</small><h2>Lead pipeline</h2></div>
                                    <span class="l365-add-lead">＋ <span>Add lead</span></span>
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
                                        <div class="l365-next-step"><span>↗</span><small>Every lead has a clear owner and next step.</small></div>
                                    </div>
                                </div>
                                <div class="l365-app-bottom"><span><i></i> Lead source captured</span><span>Campaign · Owner · Next step <b>•••</b></span></div>
                            </div>
                        </div>
                    </div>
                    <div class="l365-toast l365-toast-message"><span class="l365-toast-icon">W</span><span><b>New WhatsApp enquiry</b><small>Campaign details saved · just now</small></span><i>↗</i></div>
                    <div class="l365-toast l365-toast-assignment"><span class="l365-toast-avatar">AK</span><span><b>Assigned to your team</b><small>Follow-up is on the board</small></span><i>✓</i></div>
                    <div class="l365-visual-caption"><span><i></i> CAPTURE</span><b>→</b><span><i></i> ASSIGN</span><b>→</b><span><i></i> FOLLOW UP</span></div>
                </div>
            </div>
        </section>

        <section class="l365-proof" aria-label="Lead365 channels and product highlights">
            <div class="shell">
                <div class="l365-proof-intro">
                    <span class="l365-section-kicker">A calmer way to manage inbound sales</span>
                    <p>All your lead channels, in the same conversation.</p>
                </div>
                <div class="l365-channel-list" aria-label="Lead sources">
                    <span><i class="l365-channel-symbol l365-channel-meta">f</i> Meta Lead Ads</span>
                    <span><i class="l365-channel-symbol l365-channel-wa">◉</i> WhatsApp</span>
                    <span><i class="l365-channel-symbol l365-channel-web">⌘</i> Website forms</span>
                    <span><i class="l365-channel-symbol l365-channel-api">↗</i> Integrations &amp; API</span>
                </div>
                @if($logoClients->isNotEmpty())
                    <div class="l365-client-logos">
                        <p>Chosen by growing teams</p>
                        <div class="l365-logo-window" aria-label="Lead365 client logos">
                            <div class="l365-logo-track" style="--l365-logo-speed: {{ max(22, $logoClients->count() * 5) }}s">
                                @for($copy = 0; $copy < 2; $copy++)
                                    <div class="l365-logo-set" @if($copy === 1) aria-hidden="true" @endif>
                                        @foreach($logoClients as $client)
                                            <span class="l365-client-logo"><img src="{{ $client->logo_url }}" alt="{{ $client->company }}" loading="lazy" decoding="async"></span>
                                        @endforeach
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>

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
                        <div class="l365-flow-source"><i class="l365-channel-symbol l365-channel-meta">f</i><span><b>Meta Lead Ads</b><small>Campaign source saved</small></span><i class="l365-flow-check">✓</i></div>
                        <div class="l365-flow-source"><i class="l365-channel-symbol l365-channel-wa">◉</i><span><b>WhatsApp</b><small>Enquiry captured</small></span><i class="l365-flow-check">✓</i></div>
                        <div class="l365-flow-source"><i class="l365-channel-symbol l365-channel-web">⌘</i><span><b>Website forms</b><small>Details sent to CRM</small></span><i class="l365-flow-check">✓</i></div>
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
                        <div class="l365-outcome-card"><i class="l365-outcome-icon">↗</i><span><b>Respond sooner</b><small>Keep the conversation moving</small></span></div>
                        <div class="l365-outcome-card"><i class="l365-outcome-icon l365-outcome-icon-purple">◎</i><span><b>Assign ownership</b><small>Know who is following up</small></span></div>
                        <div class="l365-outcome-card"><i class="l365-outcome-icon l365-outcome-icon-peach">⌁</i><span><b>See what converts</b><small>Keep campaign context attached</small></span></div>
                    </div>
                </div>
                <div class="l365-flow-note"><span>01</span> Capture <b>→</b> Organize <b>→</b> Follow up <b>→</b> Grow</div>
            </div>
        </section>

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
                        <p>Bring new enquiries into one inbox with the channel, campaign, and useful details attached—so your team starts with context, not guesswork.</p>
                        <ul><li>Meta Lead Ads and website enquiries</li><li>WhatsApp conversations and campaign links</li><li>UTM and source details alongside the lead</li></ul>
                        <a class="l365-text-link" href="{{ route('website.features') }}">Explore lead capture <span>→</span></a>
                    </div>
                    <div class="l365-feature-visual l365-attribution-visual" aria-label="Campaign attribution example">
                        <div class="l365-visual-card l365-campaign-card">
                            <div class="l365-mini-card-heading"><span><i class="l365-mini-mark">f</i><b>Campaign activity</b></span><small><i></i> Live</small></div>
                            <div class="l365-campaign-flow"><div class="l365-campaign-node"><span>AD CLICK</span><b>Summer enquiry campaign</b><small>Facebook · Lead ad</small></div><i class="l365-campaign-arrow">↓</i><div class="l365-campaign-node l365-campaign-node-chat"><span>NEW CONVERSATION</span><b>WhatsApp enquiry</b><small>Contact saved to pipeline</small></div></div>
                            <div class="l365-campaign-tags"><span>utm_source: facebook</span><span>campaign: summer_offer</span><span>owner: sales team</span></div>
                        </div>
                        <div class="l365-floating-label"><i>✓</i> Source attached</div>
                    </div>
                </article>

                <article class="l365-feature-row l365-feature-row-reverse reveal">
                    <div class="l365-feature-copy">
                        <span class="l365-feature-number">02 <i>— ROUTING &amp; FOLLOW-UP</i></span>
                        <h3>Make the next step easy to see.</h3>
                        <p>Give your team a clear view of new enquiries, follow-ups, and ownership. Set up workflows to keep the right conversation moving.</p>
                        <ul><li>Assign leads to the right teammate</li><li>Organize work in a visual pipeline</li><li>Keep follow-up tasks close to the lead</li></ul>
                        <a class="l365-text-link" href="{{ route('website.whatsapp-automations.index') }}">Explore automations <span>→</span></a>
                    </div>
                    <div class="l365-feature-visual l365-automation-visual" aria-label="Lead follow-up workflow example">
                        <div class="l365-automation-board">
                            <div class="l365-automation-title"><span><i></i> WORKFLOW BUILDER</span><b>Lead follow-up</b></div>
                            <div class="l365-automation-node"><i class="l365-node-icon l365-node-trigger">✦</i><span><small>WHEN</small><b>A new lead arrives</b></span><i class="l365-node-check">✓</i></div>
                            <div class="l365-automation-connector"><i></i></div>
                            <div class="l365-automation-node"><i class="l365-node-icon l365-node-assign">↗</i><span><small>THEN</small><b>Assign to sales team</b></span><i class="l365-node-check">✓</i></div>
                            <div class="l365-automation-connector"><i></i></div>
                            <div class="l365-automation-node"><i class="l365-node-icon l365-node-message">◉</i><span><small>NEXT</small><b>Prepare a WhatsApp follow-up</b></span><i class="l365-node-check">✓</i></div>
                            <div class="l365-automation-footer"><span><i></i> 3 steps in this workflow</span><span>View details →</span></div>
                        </div>
                    </div>
                </article>

                <article class="l365-feature-row reveal">
                    <div class="l365-feature-copy">
                        <span class="l365-feature-number">03 <i>— PIPELINE &amp; INSIGHT</i></span>
                        <h3>See progress, not just activity.</h3>
                        <p>Give everyone a shared picture of what is new, what needs attention, and where conversations are moving—without another spreadsheet.</p>
                        <ul><li>Visual stages for the whole team</li><li>Lead and campaign details in one place</li><li>Follow-up status at a glance</li></ul>
                        <a class="l365-text-link" href="{{ route('website.features') }}">See the platform <span>→</span></a>
                    </div>
                    <div class="l365-feature-visual l365-insight-visual" aria-label="Lead pipeline overview example">
                        <div class="l365-insight-card">
                            <div class="l365-insight-header"><span><small>OVERVIEW</small><b>Pipeline snapshot</b></span><span class="l365-insight-filter">This month⌄</span></div>
                            <div class="l365-insight-total"><b>Lead activity</b><span>All sources <i>●</i></span></div>
                            <svg class="l365-chart" viewBox="0 0 520 170" role="img" aria-label="Illustrative upward trend chart">
                                <defs><linearGradient id="lead365-chart-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#9875e8" stop-opacity=".26"/><stop offset="1" stop-color="#9875e8" stop-opacity="0"/></linearGradient></defs>
                                <path d="M0 138 C32 132 48 111 77 117 S119 132 148 100 S187 103 215 88 S258 101 286 72 S326 81 355 61 S397 69 425 40 S477 56 520 18 L520 170 L0 170Z" fill="url(#lead365-chart-fill)"/>
                                <path d="M0 138 C32 132 48 111 77 117 S119 132 148 100 S187 103 215 88 S258 101 286 72 S326 81 355 61 S397 69 425 40 S477 56 520 18" fill="none" stroke="#8462dc" stroke-width="4" stroke-linecap="round"/>
                                <circle cx="425" cy="40" r="6" fill="#fff" stroke="#8462dc" stroke-width="4"/>
                            </svg>
                            <div class="l365-chart-labels"><span>Week 1</span><span>Week 2</span><span>Week 3</span><span>Week 4</span></div>
                            <div class="l365-insight-footer"><span><i class="l365-insight-dot"></i> New leads</span><span><i class="l365-insight-dot l365-insight-dot-soft"></i> Follow-ups</span><b>View reports ↗</b></div>
                        </div>
                    </div>
                </article>
            </div>
        </section>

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
                                <span class="l365-solution-icon" aria-hidden="true">{{ $loop->iteration < 3 ? '✳' : '⌁' }}</span>
                                <span class="l365-solution-label">WORKFLOWS FOR</span>
                                <h3>{{ $industry['label'] }}</h3>
                                <p>{{ $industry['hero'] }}</p>
                                <span class="l365-solution-link">See the workflow <b>→</b></span>
                            </a>
                        @endforeach
                    </div>
                    <a class="l365-inline-cta" href="{{ route('website.industries') }}">Explore all industries <span>→</span></a>
                </div>
            </section>
        @endif

        @if(count($featuredTestimonials))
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
                                @if(!empty($story['rating']))<div class="l365-quote-stars" role="img" aria-label="{{ $story['rating'] }} out of 5 stars">{{ str_repeat('★', min(5, max(0, (int) $story['rating']))) }}</div>@endif
                                <blockquote>“{{ $story['text'] }}”</blockquote>
                                @if(!empty($story['metric']))<span class="l365-quote-metric">{{ $story['metric'] }}</span>@endif
                                <div class="l365-quote-author"><span>{{ $story['avatar'] }}</span><div><b>{{ $story['name'] }}</b><small>{{ $story['role'] }} · {{ $story['company'] }}</small></div></div>
                            </article>
                        @endforeach
                    </div>
                    <a class="l365-inline-cta" href="{{ route('website.reviews') }}">More customer stories <span>→</span></a>
                </div>
            </section>
        @endif

        @if($videoTestimonials->isNotEmpty())
            <section class="l365-video-section" aria-labelledby="l365-video-title">
                <div class="shell">
                    <div class="l365-video-heading reveal">
                        <div><span class="l365-section-kicker">In their own words</span><h2 id="l365-video-title">See Lead365 in <span>real workflows.</span></h2></div>
                        <a class="l365-text-link" href="{{ route('website.reviews') }}">All customer stories <span>→</span></a>
                    </div>
                    <div class="l365-video-grid">
                        @foreach($videoTestimonials->take(3) as $story)
                            <article class="l365-video-card reveal {{ $loop->even ? 'd2' : 'd1' }}">
                                <div class="l365-video-frame"><iframe src="{{ $story->video_embed_url }}" title="{{ $story->video_caption ?: 'Customer story from ' . $story->client_name . ' at ' . $story->company }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>
                                <div class="l365-video-caption"><span><b>{{ $story->company }}</b><small>{{ $story->client_name }}{{ $story->role ? ' · ' . $story->role : '' }}</small></span><span aria-hidden="true">↗</span></div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="l365-demo-section" id="demo" aria-labelledby="l365-demo-title">
            <div class="shell l365-demo-layout">
                <div class="l365-demo-copy reveal">
                    <span class="l365-section-kicker">Make your next move</span>
                    <h2 id="l365-demo-title">Let's build a better <span>lead journey.</span></h2>
                    <p>Tell us a little about your team. We’ll help you see how Lead365 can fit the way you already sell.</p>
                    <div class="l365-demo-points">
                        <span><i>✓</i> A walkthrough shaped around your workflow</span>
                        <span><i>✓</i> Straight answers about setup and pricing</span>
                        <span><i>✓</i> No pressure to change your process overnight</span>
                    </div>
                    <div class="l365-demo-contact"><span>Prefer a quick chat?</span><a href="https://wa.me/917275013628?text={{ urlencode('Hi! I would like to see how Lead365 can help my team manage leads.') }}" target="_blank" rel="noopener noreferrer">Talk to us on WhatsApp <b>↗</b></a></div>
                </div>
                <div class="l365-demo-form-card reveal d2">
                    <div class="l365-form-heading"><span class="l365-form-icon">✦</span><span><b>Talk to the Lead365 team</b><small>Share your details and what you need.</small></span></div>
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
                        <button class="l365-button l365-button-primary" type="submit">Request a walkthrough <span aria-hidden="true">↗</span></button>
                        <small class="l365-form-note">Your details are only used to respond to this request.</small>
                    </form>
                </div>
            </div>
        </section>

        <section class="l365-faq-section" id="faq" aria-labelledby="l365-faq-title">
            <div class="shell">
                <header class="l365-section-heading reveal">
                    <span class="l365-section-kicker">Frequently asked questions</span>
                    <h2 id="l365-faq-title">A few things you <span>might be wondering.</span></h2>
                </header>
                <div class="l365-faq-grid">
                    @foreach([
                        ['q' => 'What is Lead365?', 'a' => 'Lead365 is a CRM for capturing, organizing, and following up with sales leads from channels like Meta Lead Ads, WhatsApp, and website forms.'],
                        ['q' => 'Which lead sources can I connect?', 'a' => 'Lead365 supports Meta Lead Ads, website forms and widgets, WhatsApp enquiry workflows, and integrations through available connectors and APIs. Your exact setup depends on your workspace.'],
                        ['q' => 'Can I assign leads to my team?', 'a' => 'Yes. Use your pipeline and assignment workflows to give leads a clear owner and keep follow-up visible to the team.'],
                        ['q' => 'Do I need a developer to get started?', 'a' => 'Most teams can set up their workspace without a developer. Website widgets may need a short install step, depending on how your site is managed.'],
                        ['q' => 'Can I keep campaign and UTM details?', 'a' => 'Lead365 can keep available source, campaign, and UTM context with the lead so your team can understand where an enquiry started.'],
                        ['q' => 'How can I see plans and pricing?', 'a' => 'Visit the pricing page for current plans and trial details. You can also request a walkthrough and ask our team about the right setup.'],
                    ] as $faq)
                        <details class="l365-faq-item reveal">
                            <summary>{{ $faq['q'] }}<span aria-hidden="true">+</span></summary>
                            <p>{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
                <div class="l365-faq-help"><span>Still have a question?</span><a href="{{ route('website.contact') }}">Talk to our team <b>↗</b></a></div>
            </div>
        </section>

        <section class="l365-final-cta">
            <div class="l365-final-glow" aria-hidden="true"></div>
            <div class="shell l365-final-inner reveal">
                <span class="l365-section-kicker">Less chasing. More clarity.</span>
                <h2>Make room for your <span>next great customer.</span></h2>
                <p>Bring every enquiry into one lead journey with Lead365.</p>
                <div><a class="l365-button l365-button-primary" href="{{ $trialUrl }}">{{ $trialCta }} <span aria-hidden="true">↗</span></a><a class="l365-final-link" href="{{ route('website.pricing') }}">See plans &amp; pricing</a></div>
            </div>
        </section>
    </div>
</x-website-layout>
