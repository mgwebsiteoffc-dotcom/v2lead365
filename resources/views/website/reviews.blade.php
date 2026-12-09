<x-website-layout
    title="Lead365 Customer Reviews & Stories"
    meta-description="Read published customer quotes and stories from teams using Lead365."
    meta-keywords="Lead365 reviews, customer stories, CRM testimonials India"
    :schemas="$stories->isNotEmpty() ? [\App\Services\SeoService::organizationSchema()] : []"
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'Customer Reviews']]"
>
    <div class="ld-site ft-page">
        <section class="page-hero ft-hero">
            <div class="shell">
                <span class="eyebrow" style="justify-content:center">Customer stories</span>
                <h1>What teams say about <span class="serif">working with Lead365.</span></h1>
                <p class="sub">Only customer stories published by the Lead365 team appear here.</p>
            </div>
        </section>

        <section class="ft-section">
            <div class="shell">
                @if($stories->isNotEmpty())
                    <div class="ft-review-grid">
                        @foreach($stories as $story)
                            <article class="ft-review-card">
                                <div class="ft-review-head">
                                    @if($story->logo_url)
                                        <img src="{{ $story->logo_url }}" alt="{{ $story->company }} logo" loading="lazy" decoding="async">
                                    @else
                                        <span class="ft-review-initials" aria-hidden="true">{{ $story->initials }}</span>
                                    @endif
                                    <div><strong>{{ $story->company }}</strong><small>{{ collect([$story->role, $story->city])->filter()->join(' · ') }}</small></div>
                                </div>
                                @if($story->rating)
                                    <div class="ft-review-rating" aria-label="{{ $story->rating }} out of 5 stars">@for($star = 0; $star < min(5, max(0, $story->rating)); $star++)<x-icon name="star" class="h-4 w-4 inline" />@endfor</div>
                                @endif
                                @if($story->quote)
                                    <blockquote>“{{ $story->quote }}”</blockquote>
                                @endif
                                @if($story->metric)
                                    <span class="ft-review-metric">{{ $story->metric }}</span>
                                @endif
                                <p class="ft-review-byline">{{ $story->client_name }}@if($story->industry) · {{ $story->industry }}@endif</p>
                                @if($story->video_embed_url)
                                    <a class="ft-card-link" href="{{ $story->video_url }}" target="_blank" rel="noopener noreferrer">Watch customer story <span aria-hidden="true"></span></a>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="ft-empty-page">
                        <span aria-hidden="true"><x-icon name="message-circle" class="h-4 w-4" /></span>
                        <h2>Customer stories are being prepared</h2>
                        <p>Published reviews and testimonials will appear here when the Lead365 team approves them.</p>
                        <a class="btn btn-ghost" href="{{ route('website.contact') }}">Contact Lead365 <span class="arrow">→</span></a>
                    </div>
                @endif
            </div>
        </section>
    </div>
</x-website-layout>
