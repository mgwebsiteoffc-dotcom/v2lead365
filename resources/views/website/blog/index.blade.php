<x-website-layout
    title="Blog — Lead365 CRM"
    meta-description="Tips, guides, and strategies for Indian businesses to capture and convert more leads from Meta Ads, WhatsApp, and website visitors."
    :schemas="[\App\Services\SeoService::organizationSchema()]"
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'Blog']]"
>
    @php
        $filters = request()->only(['category', 'tag', 'search']);
        $hasFilters = collect($filters)->filter()->isNotEmpty();
    @endphp
    <section class="ld-editorial-hero">
        <div class="shell">
            <span class="eyebrow">The Lead365 blog</span>
            <h1>Field notes for <em>sales teams.</em></h1>
            <p>Practical guides on capturing leads, following up on WhatsApp, and making more of the enquiries you already get.</p>
            <form method="GET" action="{{ route('blog.index') }}" class="ld-editorial-search" role="search" aria-label="Blog">
                @foreach(['category', 'tag'] as $key)
                    @if(request($key))<input type="hidden" name="{{ $key }}" value="{{ request($key) }}">@endif
                @endforeach
                <label class="sr-only" for="article-search">Search articles</label>
                <input id="article-search" type="search" name="search" value="{{ request('search') }}" placeholder="Search articles…">
                <button type="submit" class="btn btn-primary">Search</button>
            </form>
        </div>
    </section>

    <section class="ld-editorial-feed shell" aria-labelledby="blog-feed-heading">
        <nav class="ld-editorial-topics" aria-label="Blog topics">
            <a href="{{ route('blog.index', Arr::except($filters, ['category', 'tag'])) }}" @if(!request('category') && !request('tag')) aria-current="true" @endif>All topics</a>
            @foreach($categories as $cat)
                <a href="{{ route('blog.index', array_merge($filters, ['category' => $cat->slug])) }}" @if(request('category') === $cat->slug) aria-current="true" @endif>{{ $cat->name }} <span>{{ $cat->published_posts_count }}</span></a>
            @endforeach
        </nav>

        @if($featuredPosts->isNotEmpty() && $posts->onFirstPage())
            <section aria-labelledby="blog-featured-heading" class="ld-editorial-picks">
                <h2 id="blog-featured-heading">Editor’s picks</h2>
                <div class="blog-grid">
                    @foreach($featuredPosts as $featured)
                        @include('website.blog.partials.card', ['post' => $featured, 'featured' => true, 'spotlight' => $loop->first])
                    @endforeach
                </div>
            </section>
        @endif

        <div class="ld-editorial-feed-title">
            <h2 id="blog-feed-heading">{{ $hasFilters ? 'Filtered articles' : 'Latest articles' }}</h2>
            @if($hasFilters)<a href="{{ route('blog.index') }}">Clear filters ×</a>@endif
        </div>
        @if(request('search') || request('tag'))
            <p class="ld-editorial-query">
                @if(request('search')) Search: “{{ request('search') }}” @endif
                @if(request('tag')) <span>#{{ request('tag') }}</span> @endif
            </p>
        @endif
        <div class="blog-grid">
            @forelse($posts as $post)
                @include('website.blog.partials.card', ['post' => $post])
            @empty
                <div class="ld-editorial-empty">
                    <h3>{{ $hasFilters ? 'No matching articles' : 'No more articles yet' }}</h3>
                    <p>{{ $hasFilters ? 'Try another search or browse all topics.' : 'Check back for more guides and sales tips.' }}</p>
                </div>
            @endforelse
        </div>
        @if($posts->hasPages())<div class="ld-editorial-pagination">{{ $posts->links() }}</div>@endif
    </section>
</x-website-layout>
