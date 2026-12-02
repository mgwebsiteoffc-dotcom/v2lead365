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

    <div class="ld-editorial-article">
        <article class="blog-article">
            <div class="ld-editorial-hero ld-editorial-article-hero">
                <div class="shell">

                    <nav class="ld-editorial-crumbs" aria-label="Breadcrumb">
                        <a href="{{ route('blog.index') }}">← Blog</a>
                        @if($post->category)
                            <span aria-hidden="true">/</span>
                            <a href="{{ route('blog.category', $post->category->slug) }}">{{ $post->category->name }}</a>
                        @endif
                    </nav>
                    <header>
                        <h1>{{ $post->title }}</h1>
                        @if($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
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
                            <div class="ld-article-tags">
                                @foreach($post->tags as $tag)
                                    <a href="{{ route('blog.index', ['tag' => $tag]) }}">#{{ $tag }}</a>
                                @endforeach
                            </div>
                        @endif
                    </header>
                </div>
            </div>
            <div class="shell ld-editorial-reading">

                <figure class="ld-editorial-cover">
                    @include('website.blog.partials.cover', ['prominent' => true])
                    @if($post->featured_image && $post->featured_image_alt)
                        <figcaption>{{ $post->featured_image_alt }}</figcaption>
                    @endif
                </figure>

                @include('website.blog.partials.share-buttons', ['position' => 'top'])

                <div class="ld-prose">
                    {!! $post->body !!}
                </div>

                @include('website.blog.partials.share-buttons', ['position' => 'bottom'])

                @if(!empty($faqItems))
                    <section class="ld-editorial-faq" aria-labelledby="article-faq-heading">
                        <h2 id="article-faq-heading">Frequently asked questions</h2>
                        @foreach($faqItems as $faq)
                            <details>
                                <summary>{{ $faq['name'] ?? $faq['q'] ?? '' }}</summary>
                                <p>{{ $faq['acceptedAnswer']['text'] ?? $faq['a'] ?? '' }}</p>
                            </details>
                        @endforeach
                    </section>
                @endif

                <div class="author-box" style="margin:36px 0">
                    <span class="avatar" style="background:#E3EDFF">{{ strtoupper(substr($post->author_name ?: \App\Services\SeoService::DEFAULT_AUTHOR_NAME, 0, 1)) }}</span>
                    <div>
                        <b>{{ $post->author_name ?: \App\Services\SeoService::DEFAULT_AUTHOR_NAME }}</b>
                        <p>{{ \App\Services\SeoService::DEFAULT_AUTHOR_DESCRIPTION }} <a href="{{ route('website.about') }}">About Lead365</a></p>
                    </div>
                </div>

                <div class="price-card ld-editorial-cta">
                    <h2>Give every lead a next step.</h2>
                    <p>{{ $siteTrial ? 'Try Lead365 ' . $siteTrial->name . ' for just ' . $trialPriceLabel . '.' : 'See Lead365 in action with a free demo.' }} {{ $siteTrial ? 'All features, ' . $siteTrial->trial_days . ' days, cancel anytime.' : 'No obligation.' }}</p>
                    <a href="{{ $trialUrl }}" class="btn btn-lime">{{ $trialCta }} <span class="arrow">→</span></a>
                </div>

                <div style="text-align:center">
                    <a href="{{ route('blog.index') }}" style="font-size:14px;font-weight:600;color:var(--green-700)">&larr; Back to all articles</a>
                </div>
            </div>
        </article>

        @include('website.blog.partials.share-buttons', ['position' => 'floating'])

        @if($relatedPosts->isNotEmpty())
            <section class="ld-editorial-feed shell" aria-labelledby="related-articles-heading">
                <h2 id="related-articles-heading">Keep reading</h2>
                <div class="blog-grid">
                    @foreach($relatedPosts as $related)
                        @include('website.blog.partials.card', ['post' => $related])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-website-layout>
