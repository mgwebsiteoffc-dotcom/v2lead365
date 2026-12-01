<x-website-layout
    :title="$post->seo_title"
    :meta-description="$post->seo_description"
    :meta-keywords="$post->meta_keywords ?? ''"
    :og-title="$post->og_title ?: $post->title"
    :og-description="$post->og_description ?: $post->seo_description"
    :og-image="$post->image_url"
    :canonical-url="$post->canonical_url ?: $post->url"
    :noindex="$post->noindex"
    :author="$post->author_name ?: \App\Services\SeoService::DEFAULT_AUTHOR_NAME"
    :schemas="$schemas"
    :breadcrumbs="$breadcrumbs"
>

    <div class="ld-site">
        <article class="blog-article" style="padding:150px 24px 60px">
            <div class="shell" style="max-width:820px">

                <nav style="font-size:13px;color:var(--muted);margin-bottom:28px;display:flex;flex-wrap:wrap;align-items:center;gap:6px">
                    <a href="{{ route('website.home') }}" style="color:var(--green-700)">Home</a>
                    <span>/</span>
                    <a href="{{ route('blog.index') }}" style="color:var(--green-700)">Blog</a>
                    @if($post->category)
                        <span>/</span>
                        <a href="{{ route('blog.category', $post->category->slug) }}" style="color:var(--green-700)">{{ $post->category->name }}</a>
                    @endif
                    <span>/</span>
                    <span>{{ Str::limit($post->title, 40) }}</span>
                </nav>

                <header>
                    @if($post->category)
                        <a href="{{ route('blog.category', $post->category->slug) }}" class="cat">{{ $post->category->name }}</a>
                    @endif

                    <h1 style="text-align:left;margin:14px 0 0;max-width:none">{{ $post->title }}</h1>

                    <div class="post-meta">
                        <span class="who">
                            <span class="avatar" style="background:#E3EDFF">{{ strtoupper(substr($post->author_name ?: \App\Services\SeoService::DEFAULT_AUTHOR_NAME, 0, 1)) }}</span>
                            {{ $post->author_name ?: \App\Services\SeoService::DEFAULT_AUTHOR_NAME }}
                        </span>
                        <span>{{ $post->published_at?->format('d M Y') }}</span>
                        <span>{{ $post->reading_time }} min read</span>
                        <span>{{ number_format($post->views_count) }} views</span>
                    </div>

                    @if($post->tags && count($post->tags) > 0)
                        <div class="tags" style="margin-top:18px">
                            @foreach($post->tags as $tag)
                                <a href="{{ route('blog.index', ['tag' => $tag]) }}">#{{ $tag }}</a>
                            @endforeach
                        </div>
                    @endif
                </header>

                @if($post->featured_image)
                    <figure style="margin:36px 0">
                        <img src="{{ $post->image_url }}" alt="{{ $post->featured_image_alt ?: $post->title }}" loading="eager">
                        @if($post->featured_image_alt)
                            <figcaption>{{ $post->featured_image_alt }}</figcaption>
                        @endif
                    </figure>
                @endif

                @include('website.blog.partials.share-buttons', ['position' => 'top'])

                <div class="ld-prose">
                    {!! $post->body !!}
                </div>

                @include('website.blog.partials.share-buttons', ['position' => 'bottom'])

                @if(!empty($faqItems))
                    <div style="margin:44px 0">
                        <h2 style="margin-bottom:20px">Frequently Asked <span class="serif">Questions.</span></h2>
                        <div class="faq-list" style="margin-top:0">
                            @foreach($faqItems as $faq)
                                @php
                                    $question = $faq['name'] ?? $faq['q'] ?? '';
                                    $answer = $faq['acceptedAnswer']['text'] ?? $faq['a'] ?? '';
                                @endphp
                                <div class="faq-item">
                                    <button class="faq-q">{{ $question }}<span class="fx">+</span></button>
                                    <div class="faq-a"><p>{{ $answer }}</p></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="author-box" style="margin:36px 0">
                    <span class="avatar" style="background:#E3EDFF">{{ strtoupper(substr($post->author_name ?: \App\Services\SeoService::DEFAULT_AUTHOR_NAME, 0, 1)) }}</span>
                    <div>
                        <b>{{ $post->author_name ?: \App\Services\SeoService::DEFAULT_AUTHOR_NAME }}</b>
                        <p>{{ \App\Services\SeoService::DEFAULT_AUTHOR_DESCRIPTION }} <a href="{{ route('website.about') }}">About Lead365</a></p>
                    </div>
                </div>

                <div class="price-card" style="text-align:center;margin:36px 0">
                    <h3 style="font-size:24px;font-weight:800;color:var(--cream)">Ready to Stop Losing Leads?</h3>
                    <p style="color:rgba(246,244,236,.65);margin:12px auto 24px;max-width:420px">{{ $siteTrial ? 'Try Lead365 ' . $siteTrial->name . ' for just ' . $trialPriceLabel . '.' : 'See Lead365 in action with a free demo.' }} {{ $siteTrial ? 'All features, ' . $siteTrial->trial_days . ' days, cancel anytime.' : 'No obligation.' }}</p>
                    <a href="{{ $trialUrl }}" class="btn btn-lime">{{ $trialCta }} <span class="arrow">→</span></a>
                </div>

                @if($relatedPosts->isNotEmpty())
                    <div style="margin:36px 0">
                        <h3 style="font-size:20px;font-weight:800;color:var(--green-950);margin-bottom:20px">Related Articles</h3>
                        <div class="related-grid">
                            @foreach($relatedPosts as $related)
                                <a href="{{ route('blog.show', $related->slug) }}" class="related-card">
                                    <div class="thumb"><img src="{{ $related->image_url }}" alt="{{ $related->title }}" loading="lazy"></div>
                                    <div class="body">
                                        <h4>{{ $related->title }}</h4>
                                        <div class="post-meta">
                                            <span>{{ $related->published_at?->format('d M Y') }}</span>
                                            <span>{{ $related->reading_time }} min</span>
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div style="text-align:center">
                    <a href="{{ route('blog.index') }}" style="font-size:14px;font-weight:600;color:var(--green-700)">&larr; Back to all articles</a>
                </div>
            </div>
        </article>

        {{-- Floating Share Bar (Desktop) --}}
        <div class="share-float" x-data="{ show: false }"
             x-init="window.addEventListener('scroll', () => { show = window.scrollY > 400 })"
             x-show="show" x-transition x-cloak>
            <a href="https://wa.me/?text={{ urlencode($post->title . ' ' . $post->url) }}" target="_blank" title="Share on WhatsApp">WA</a>
            <a href="https://twitter.com/intent/tweet?text={{ urlencode($post->title) }}&url={{ urlencode($post->url) }}" target="_blank" title="Share on X">𝕏</a>
            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($post->url) }}" target="_blank" title="Share on LinkedIn">in</a>
            <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($post->url) }}" target="_blank" title="Share on Facebook">f</a>
            <button onclick="navigator.clipboard.writeText('{{ $post->url }}'); this.textContent='OK'; setTimeout(() => this.textContent='Copy', 2000)" title="Copy link">Copy</button>
        </div>
    </div>
</x-website-layout>
