<div class="ld-site">
<footer class="ld-footer">
    {{-- CTA band: the footer starts with the next step, like Bigin's "Next steps" --}}
    <div class="foot-cta">
        <div class="foot-cta-inner">
            <div class="foot-cta-copy">
                <span class="foot-cta-kicker">Ready when you are</span>
                <h2>Start following up better today. Setup takes about 30 minutes.</h2>
                <p>No credit card needed. Cancel anytime.</p>
            </div>
            <div class="foot-cta-actions">
                <a class="foot-btn foot-btn-primary" href="{{ $trialUrl }}">{{ $trialCta }} <x-icon name="arrow-up-right" :size="15"/></a>
                <a class="foot-btn foot-btn-ghost" href="{{ route('website.contact') }}"><span class="foot-btn-play" aria-hidden="true"><x-icon name="play" :size="9"/></span> Schedule a demo</a>
            </div>
        </div>
    </div>

    <div class="foot">
        <div class="foot-brand">
            <a class="logo" href="{{ route('website.home') }}" aria-label="Lead365 home">
                <img src="{{ asset('images/logo-white.png') }}" alt="Lead365" width="176" height="48" loading="lazy">
            </a>
            <p>{{ __('website.footer.tagline') }}</p>
            <div class="foot-contact">
                <a href="tel:+917275013628"><i aria-hidden="true"><x-icon name="phone-call" :size="15"/></i><span><small>Call sales &amp; support</small>+91 72750 13628</span></a>
                <a href="https://wa.me/917275013628?text={{ urlencode('Hi! I would like to know more about Lead365 CRM.') }}" target="_blank" rel="noopener"><i aria-hidden="true"><x-icon name="whatsapp" :size="15"/></i><span><small>WhatsApp us</small>Replies in about 5 minutes</span></a>
            </div>
            <div class="foot-badges">
                <span><x-icon name="shield-check" :size="14"/> Data stays yours</span>
                <span><x-icon name="headset" :size="14"/> Human support</span>
                <span><x-icon name="flag" :size="14"/> Made in India</span>
            </div>
            {{-- Startup / India badges. Drop a PNG at public/images/badges/<key>.png to replace a text tile with the official logo. --}}
            <ul class="foot-startup-badges" aria-label="Programmes and initiatives">
                @foreach(['startup-india' => ['Startup India', 'rocket'], 'vocal-for-local' => ['Vocal for Local', 'heart'], 'make-in-india' => ['Make in India', 'flag'], 'msme-friendly' => ['Built for MSMEs', 'briefcase']] as $badgeKey => $badge)
                    <li>
                        @if(file_exists(public_path('images/badges/' . $badgeKey . '.png')))
                            <img src="{{ asset('images/badges/' . $badgeKey . '.png') }}" alt="{{ $badge[0] }} badge" loading="lazy" decoding="async">
                        @else
                            <span class="foot-badge-tile"><i aria-hidden="true"><x-icon :name="$badge[1]" :size="15"/></i>{{ $badge[0] }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        <nav class="fcols" aria-label="Footer navigation">
            <div class="fcol">
                <h4>Platform</h4>
                <a href="{{ route('website.features') }}">All features</a>
                <a href="{{ route('website.feature', 'meta-lead-ads') }}">Meta Lead Ads sync</a>
                <a href="{{ route('website.feature', 'website-popups') }}">Popups &amp; widgets</a>
                <a href="{{ route('website.feature', 'form-builder') }}">Form builder</a>
                <a href="{{ route('website.feature', 'visual-pipeline') }}">Visual pipeline</a>
                <a href="{{ route('website.feature', 'modular-workspace') }}">Modules &amp; dashboard</a>
                <a href="{{ route('website.feature', 'invoices-quotations') }}">Invoices &amp; quotations</a>
                <a href="{{ route('website.feature', 'task-management') }}">Tasks &amp; projects</a>
                <a href="{{ route('website.feature', 'payroll') }}">Payroll &amp; HR</a>
                <a href="{{ route('website.whatsapp-automations.index') }}">WhatsApp workflows</a>
                <a href="{{ route('website.free-tools.index') }}">Free tools</a>
            </div>

            <div class="fcol">
                <h4>Solutions</h4>
                <a href="{{ route('website.industry', 'real_estate') }}">Real estate</a>
                <a href="{{ route('website.industry', 'coaching') }}">Education &amp; coaching</a>
                <a href="{{ route('website.industry', 'healthcare') }}">Healthcare &amp; clinics</a>
                <a href="{{ route('website.industry', 'ecommerce') }}">D2C &amp; e-commerce</a>
                <a href="{{ route('website.industry', 'b2b_services') }}">B2B services</a>
                <a href="{{ route('website.use-cases') }}">All use cases</a>
                <a href="{{ route('website.cities') }}">Cities we serve</a>
            </div>

            <div class="fcol">
                <h4>Resources</h4>
                <a href="{{ route('blog.index') }}">Blog &amp; sales insights</a>
                <a href="{{ route('website.help') }}">Help center</a>
                <a href="{{ route('website.help') }}#product-updates">Product updates</a>
                <a href="{{ route('website.reviews') }}">Customer stories</a>
                <a href="{{ route('website.whatsapp-automations.index') }}">WhatsApp playbooks</a>
            </div>

            <div class="fcol">
                <h4>Company</h4>
                <a href="{{ route('website.about') }}">About Lead365</a>
                <a href="{{ route('website.careers') }}">Careers</a>
                <a href="{{ route('website.contact') }}">Contact us</a>
                <a href="{{ route('website.reviews') }}">Reviews</a>
            </div>

            <div class="fcol fcol-cta">
                <h4>Get started</h4>
                <a class="footer-cta-link" href="{{ $trialUrl }}">{{ $trialCta }} <span aria-hidden="true">→</span></a>
                <a href="{{ route('website.contact') }}">Schedule a demo</a>
                <a href="{{ route('website.pricing') }}">See pricing</a>
                <a href="https://wa.me/917275013628?text={{ urlencode('Hi! I would like to see a demo of Lead365 CRM.') }}" target="_blank" rel="noopener">Talk on WhatsApp</a>
                <a href="{{ route('login') }}">Log in</a>
            </div>
        </nav>
    </div>

    <div class="foot-cities">
        <h4>Available cities</h4>
        <div class="city-chips">
            @foreach(config('languages.cities', []) as $citySlug => $city)
                <a href="{{ route('website.city', $citySlug) }}">{{ $city['name'] }}</a>
            @endforeach
        </div>
    </div>

    <div class="foot-bottom">
        <div class="fb-left">
            <p>{{ str_replace(':year', date('Y'), __('website.footer.copyright')) }} — A product by <strong>Akestech Infotech Pvt Ltd</strong></p>
            <nav class="fb-legal" aria-label="Legal">
                <a href="{{ route('website.terms') }}">Terms of service</a>
                <a href="{{ route('website.privacy') }}">Privacy policy</a>
                <a href="{{ route('website.refund') }}">Refund policy</a>
                <a href="{{ route('sitemap') }}">Sitemap</a>
            </nav>
        </div>
        <div class="fb-right">
            <a href="tel:+917275013628"><i aria-hidden="true"><x-icon name="phone-call" :size="13"/></i> +91 72750 13628</a>
            <a href="https://wa.me/917275013628" target="_blank" rel="noopener"><i aria-hidden="true"><x-icon name="whatsapp" :size="13"/></i> WhatsApp</a>
            <span class="fb-made">{{ __('website.footer.made_in') }}</span>
        </div>
    </div>
</footer>
</div>
