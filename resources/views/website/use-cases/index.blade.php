<x-website-layout
    title="Lead365 Use Cases"
    meta-description="See how Lead365 supports Meta Lead Ads, TikTok and LinkedIn lead capture, WordPress forms, ClickFunnels, WhatsApp CRM, and lead distribution workflows."
    meta-keywords="CRM use cases, Meta lead ads CRM, WhatsApp CRM, website lead capture, lead distribution"
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'Use Cases']]"
>
    <div class="ld-site ft-page">
        <section class="page-hero ft-hero">
            <div class="shell">
                <span class="eyebrow" style="justify-content:center">Lead365 use cases</span>
                <h1>From the first click to <span class="serif">the next conversation.</span></h1>
                <p class="sub">Explore lead capture and follow-up workflows by channel. Direct connector availability can depend on your plan and workspace setup.</p>
            </div>
        </section>

        <section class="ft-section">
            <div class="shell">
                <div class="ft-card-grid ft-usecase-grid">
                    @foreach($useCases as $slug => $useCase)
                        <article class="ft-card ft-usecase-card" id="{{ $slug }}">
                            <span class="ft-card-icon" aria-hidden="true"><x-icon :name="$useCase['icon']" :size="22" /></span>
                            <span class="ft-card-category">Lead workflow</span>
                            <h2>{{ $useCase['title'] }}</h2>
                            <p>{{ $useCase['summary'] }}</p>
                            <div class="ft-usecase-details">
                                <p>{{ $useCase['details'] }}</p>
                                <ul>
                                    @foreach($useCase['points'] as $point)
                                        <li>{{ $point }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            @if($slug === 'automatic-lead-distribution')
                                <a class="ft-card-link" href="{{ route('website.free-tools.show', 'lead-distribution') }}">Try the free distributor <span aria-hidden="true">→</span></a>
                            @elseif($slug === 'whatsapp-crm')
                                <a class="ft-card-link" href="{{ route('website.free-tools.show', 'whatsapp-without-saving-number') }}">Open WhatsApp tool <span aria-hidden="true">→</span></a>
                            @else
                                <a class="ft-card-link" href="{{ route('website.features') }}">Explore Lead365 features <span aria-hidden="true">→</span></a>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="ft-note-section">
            <div class="shell ft-note-card">
                <div class="ft-note-icon" aria-hidden="true"><x-icon name="puzzle" class="h-4 w-4" /></div>
                <div><h2>Looking for an integration?</h2><p>Check the connectors in your Lead365 workspace or ask our team which setup is right for your source. We do not claim an official partnership with an ad platform.</p></div>
                <a class="btn btn-ghost" href="{{ route('website.contact') }}">Talk to our team <span class="arrow">→</span></a>
            </div>
        </section>
    </div>
</x-website-layout>
