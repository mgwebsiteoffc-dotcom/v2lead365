<div class="ld-site">
<footer>
    <div class="foot">
        <div class="foot-brand">
            <a class="logo" href="{{ route('website.home') }}">
                <img src="{{ asset('images/logo-white.png') }}" alt="Lead365" style="height:36px;width:auto;display:block">
            </a>
            <p>{{ __('website.footer.tagline') }}</p>
            <p class="by">A product by <strong>Akestech Infotech Pvt Ltd</strong></p>
            <div class="foot-contact">
                <a href="tel:+917275013628">+91 7275013628</a>
                <a href="https://wa.me/917275013628" target="_blank" rel="noopener">WhatsApp Us</a>
            </div>
        </div>

        <div class="fcols">
            <div class="fcol">
                <h4>Product</h4>
                <a href="{{ route('website.features') }}">Features</a>
                <a href="{{ route('website.pricing') }}">Pricing</a>
                <a href="{{ $trialUrl }}">{{ $trialCta }}</a>
                <a href="{{ route('website.industries') }}">Industries</a>
            </div>

            <div class="fcol">
                <h4>Use Cases</h4>
                <a href="{{ route('website.use-cases') }}">All use cases</a>
                <a href="{{ route('website.use-cases') }}#facebook-lead-ads">Facebook & Instagram Leads</a>
                <a href="{{ route('website.use-cases') }}#wordpress-website">Website & WordPress</a>
                <a href="{{ route('website.use-cases') }}#linkedin-lead-generation">LinkedIn Lead Gen</a>
                <a href="{{ route('website.use-cases') }}#whatsapp-crm">WhatsApp CRM</a>
                <a href="{{ route('website.use-cases') }}#automatic-lead-distribution">Lead Distribution</a>
            </div>

            <div class="fcol">
                <h4>Free Tools</h4>
                <a href="{{ route('website.free-tools.index') }}">All Free Tools</a>
                <a href="{{ route('website.free-tools.show', 'facebook-leads-viewer') }}">Facebook Leads Viewer</a>
                <a href="{{ route('website.free-tools.show', 'privacy-policy-generator') }}">Privacy Policy Generator</a>
                <a href="{{ route('website.free-tools.show', 'whatsapp-bulk-sender') }}">WhatsApp Bulk Sender</a>
                <a href="{{ route('website.free-tools.show', 'whatsapp-without-saving-number') }}">WhatsApp Without Saving Number</a>
                <a href="{{ route('website.free-tools.show', 'lead-capture-form') }}">Lead Capture Form Builder</a>
                <a href="{{ route('website.free-tools.show', 'linkedin-leads-viewer') }}">LinkedIn Leads Viewer</a>
                <a href="{{ route('website.free-tools.show', 'lead-distribution') }}">Lead Distribution Tool</a>
                <a href="{{ route('website.free-tools.show', 'whatsapp-auto-responder') }}">WhatsApp Auto-Responder</a>
            </div>

            <div class="fcol">
                <h4>WhatsApp Automations</h4>
                <a href="{{ route('website.whatsapp-automations.index') }}">All Automations</a>
                <a href="{{ route('website.whatsapp-automations.show', 'auto-responder') }}">Auto-Responder</a>
                <a href="{{ route('website.whatsapp-automations.show', 'campaigns') }}">WhatsApp Campaigns</a>
                <a href="{{ route('website.whatsapp-automations.show', 'chat-monitoring') }}">WhatsApp Chat Monitoring</a>
                <a href="{{ route('website.free-tools.show', 'whatsapp-auto-responder') }}">Auto-Responder Rule Builder</a>
            </div>

            <div class="fcol">
                <h4>Resources & Company</h4>
                <a href="{{ route('blog.index') }}">Sales Tips & Tricks</a>
                <a href="{{ route('blog.index') }}#popular">Popular Articles</a>
                <a href="{{ route('website.help') }}#product-updates">Product Updates</a>
                <a href="{{ route('website.reviews') }}">Customer Reviews & Stories</a>
                <a href="{{ route('website.help') }}">Help Guide</a>
                <a href="{{ route('website.about') }}">About Us</a>
                <a href="{{ route('website.careers') }}">Careers</a>
                <a href="{{ route('website.contact') }}">Contact Us</a>
                <a href="{{ route('website.cities') }}">Cities</a>
                <a href="{{ route('website.terms') }}">Terms of Service</a>
                <a href="{{ route('website.privacy') }}">Privacy Policy</a>
                <a href="{{ route('website.refund') }}">Refund Policy</a>
            </div>
        </div>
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
