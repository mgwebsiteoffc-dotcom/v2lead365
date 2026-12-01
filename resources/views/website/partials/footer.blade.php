<div class="ld-site">
<footer class="ld-footer">
    <div class="foot">
        <div class="foot-brand">
            <a class="logo" href="{{ route('website.home') }}" aria-label="Lead365 home">
                <img src="{{ asset('images/logo-white.png') }}" alt="Lead365" width="176" height="48" loading="lazy">
            </a>
            <p>{{ __('website.footer.tagline') }}</p>
            <p class="by">A product by <strong>Akestech Infotech Pvt Ltd</strong></p>
            <div class="foot-contact">
                <a href="tel:+917275013628">+91 7275013628</a>
                <a href="https://wa.me/917275013628" target="_blank" rel="noopener">WhatsApp Us <span aria-hidden="true">↗</span></a>
            </div>
        </div>

        <nav class="fcols" aria-label="Footer navigation">
            <div class="fcol">
                <h4>Platform</h4>
                <a href="{{ route('website.features') }}">Explore features</a>
                <a href="{{ route('website.pricing') }}">Pricing</a>
                <a href="{{ route('website.free-tools.index') }}">Free tools</a>
                <a href="{{ route('website.whatsapp-automations.index') }}">WhatsApp workflows</a>
                <a class="footer-cta-link" href="{{ $trialUrl }}">{{ $trialCta }} <span aria-hidden="true">→</span></a>
            </div>

            <div class="fcol">
                <h4>Solutions</h4>
                <a href="{{ route('website.use-cases') }}">All use cases</a>
                <a href="{{ route('website.industries') }}">Industries</a>
                <a href="{{ route('website.use-cases') }}#facebook-lead-ads">Meta Lead Ads</a>
                <a href="{{ route('website.use-cases') }}#wordpress-website">Website lead capture</a>
                <a href="{{ route('website.use-cases') }}#whatsapp-crm">WhatsApp CRM</a>
                <a href="{{ route('website.use-cases') }}#automatic-lead-distribution">Lead distribution</a>
            </div>

            <div class="fcol">
                <h4>Learn &amp; support</h4>
                <a href="{{ route('website.reviews') }}">Customer stories</a>
                <a href="{{ route('website.help') }}">Help center</a>
                <a href="{{ route('website.help') }}#product-updates">Product updates</a>
                <a href="{{ route('blog.index') }}">Blog &amp; sales insights</a>
            </div>

            <div class="fcol">
                <h4>Company</h4>
                <a href="{{ route('website.about') }}">About Lead365</a>
                <a href="{{ route('website.careers') }}">Careers</a>
                <a href="{{ route('website.contact') }}">Contact</a>
                <a href="{{ route('website.cities') }}">Cities</a>
                <a href="{{ route('website.terms') }}">Terms of service</a>
                <a href="{{ route('website.privacy') }}">Privacy policy</a>
                <a href="{{ route('website.refund') }}">Refund policy</a>
            </div>
        </nav>
    </div>

    <div class="foot-cities">
        <h4>Available Cities</h4>
        <div class="city-chips">
            @foreach(config('languages.cities', []) as $citySlug => $city)
                <a href="{{ route('website.city', $citySlug) }}">{{ $city['name'] }}</a>
            @endforeach
        </div>
    </div>

    <div class="foot-bottom">
        <div class="fb-left">
            <p>{{ str_replace(':year', date('Y'), __('website.footer.copyright')) }} — A product by <strong>Akestech Infotech Pvt Ltd</strong></p>
            <p class="fb-sub">All rights reserved.</p>
        </div>
        <div class="fb-right">
            <a href="tel:+917275013628">7275013628</a>
            <a href="https://wa.me/917275013628" target="_blank" rel="noopener">WhatsApp</a>
            <span>{{ __('website.footer.made_in') }}</span>
        </div>
    </div>
</footer>
</div>
