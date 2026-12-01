<x-website-layout>
    <x-slot:title>Lead365 CRM — Available in Cities Across India</x-slot:title>

    <div class="ld-site">
        <section class="page-hero">
            <div class="shell">
                <h1>Lead365 CRM — across <span class="serif">India</span></h1>
                <p class="sub">The simplest CRM for Indian businesses running Meta Ads. Available in your city.</p>
            </div>
        </section>

        <section class="pricing" style="padding-top:0">
            <div class="shell">
                <div class="city-grid">
                    @php
                        $industryIcons = [
                            'real_estate' => 'home', 'coaching' => 'graduation-cap', 'healthcare' => 'heart-pulse',
                            'ecommerce' => 'shopping-bag', 'b2b_services' => 'briefcase', 'gym_fitness' => 'dumbbell',
                            'wedding_events' => 'heart', 'home_services' => 'wrench', 'digital_agency' => 'monitor',
                            'automobile' => 'car', 'insurance' => 'shield', 'restaurant' => 'utensils',
                        ];
                    @endphp
                    @foreach($cities as $slug => $city)
                        <a href="{{ route('website.city', $slug) }}" class="city-card reveal">
                            <div class="ch">
                                <span class="cpin"><x-icon name="pin" size="18" /></span>
                                <span>
                                    <b>{{ $city['name'] }}</b>
                                    <div class="cmeta">{{ $city['state'] }} • {{ $city['population'] }}</div>
                                </span>
                            </div>
                            <div class="cindus">
                                @foreach(array_slice($city['industries'], 0, 4) as $ind)
                                    <span><x-icon :name="$industryIcons[$ind] ?? 'grid'" size="12" /> {{ ucfirst(str_replace('_', ' ', $ind)) }}</span>
                                @endforeach
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center">
                                <span class="cmeta">{{ config('languages.supported.' . $city['lang'] . '.native', 'English') }} + English</span>
                                <span class="cview">View →</span>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div style="text-align:center;margin-top:44px">
                    <p class="sub" style="margin:0 auto 18px">Don't see your city? Lead365 works everywhere in India!</p>
                    <a class="btn btn-primary" href="{{ $trialUrl }}">{{ $trialCta }} <span class="arrow">→</span></a>
                </div>
            </div>
        </section>
    </div>
</x-website-layout>
