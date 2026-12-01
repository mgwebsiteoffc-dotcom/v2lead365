@php
    $industryLinks = [
        'real_estate' => 'Real Estate',
        'coaching' => 'Education / Coaching',
        'healthcare' => 'Healthcare',
        'ecommerce' => 'D2C / E-commerce',
        'b2b_services' => 'B2B Services',
    ];
@endphp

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
                <h4>{{ __('website.footer.product') }}</h4>
                <a href="{{ route('website.features') }}">Features</a>
                <a href="{{ route('website.pricing') }}">Pricing</a>
                <a href="{{ route('blog.index') }}">Blog</a>
                <a href="{{ $trialUrl }}">{{ $trialCta }}</a>
                <a href="{{ route('login') }}">{{ __('website.nav.login') }}</a>
            </div>

            <div class="fcol">
                <h4>{{ __('website.footer.industries') }}</h4>
                @foreach($industryLinks as $key => $label)
                    <a href="{{ route('website.industry', $key) }}">{{ $label }}</a>
                @endforeach
                <a href="{{ route('website.industries') }}">See all industries</a>
            </div>

            <div class="fcol">
                <h4>{{ __('website.footer.legal') }}</h4>
                <a href="{{ route('website.terms') }}">{{ __('website.footer.terms') }}</a>
                <a href="{{ route('website.privacy') }}">{{ __('website.footer.privacy') }}</a>
                <a href="{{ route('website.refund') }}">{{ __('website.footer.refund') }}</a>
                <a href="{{ route('website.contact') }}">Contact Us</a>
                <a href="{{ route('website.about') }}">About Us</a>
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
