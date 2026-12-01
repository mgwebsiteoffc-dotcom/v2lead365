<x-website-layout
    title="Blog — Lead365 CRM"
    meta-description="Tips, guides, and strategies for Indian businesses to capture and convert more leads from Meta Ads, WhatsApp, and website visitors."
    :schemas="[\App\Services\SeoService::organizationSchema()]"
    :breadcrumbs="[['name' => 'Home', 'url' => route('website.home')], ['name' => 'Blog']]"
>

    <div class="ld-site">
        <section class="page-hero" style="padding-bottom:0">
            <div class="shell">
                <h1>The Lead365 <span class="serif">Blog.</span></h1>
                <p class="sub">Tips and strategies for Indian businesses running Meta Ads</p>

                <form method="GET" action="{{ route('blog.index') }}" class="search-bar" style="margin-top:32px">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search articles...">
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>
            </div>
        </section>

        <section class="pricing" style="padding-top:0" id="popular">
            <div class="shell">
                <div class="chips" style="justify-content:center;margin-top:28px;margin-bottom:44px">
                    <a href="{{ route('blog.index') }}" class="chip {{ !request('category') && !request('tag') ? 'active' : '' }}">All Posts</a>
                    @foreach($categories as $cat)
                        <a href="{{ route('blog.index', ['category' => $cat->slug]) }}" class="chip {{ request('category') === $cat->slug ? 'active' : '' }}">
                            {{ $cat->name }} ({{ $cat->published_posts_count }})
                        </a>
                    @endforeach
                </div>

                @if($featuredPosts->isNotEmpty() && !request('category') && !request('tag') && !request('search'))
                    <div style="margin-bottom:48px">
                        <span class="eyebrow">Featured</span>
                        <div class="blog-grid" style="margin-top:20px">
                            @foreach($featuredPosts as $featured)
                                <article class="blog-card reveal">
                                    <a href="{{ route('blog.show', $featured->slug) }}" class="thumb">
                                        <img src="{{ $featured->image_url }}" alt="{{ $featured->featured_image_alt ?: $featured->title }}" loading="lazy">
                                        <span class="featured-badge">Featured</span>
                                    </a>
                                    <div class="body">
                                        @if($featured->category)
                                            <span class="cat">{{ $featured->category->name }}</span>
                                        @endif
                                        <a href="{{ route('blog.show', $featured->slug) }}">
                                            <h3>{{ $featured->title }}</h3>
                                        </a>
                                        <p>{{ $featured->excerpt ?: Str::limit(strip_tags($featured->body), 120) }}</p>
                                        <div class="post-meta">
                                            <span>{{ $featured->published_at?->format('d M Y') }}</span>
                                            <span>{{ $featured->reading_time }} min read</span>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(request('search') || request('category') || request('tag'))
                    <div style="margin-bottom:24px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-size:14px">
                        <span class="sub" style="margin:0">Showing results for:</span>
                        @if(request('search'))
                            <span class="chip active">"{{ request('search') }}"</span>
                        @endif
                        @if(request('category'))
                            <span class="chip active">{{ request('category') }}</span>
                        @endif
                        @if(request('tag'))
                            <span class="chip active">#{{ request('tag') }}</span>
                        @endif
                        <a href="{{ route('blog.index') }}" style="font-size:12.5px;color:var(--muted)">Clear</a>
                    </div>
                @endif

                <div class="blog-grid">
                    @forelse($posts as $post)
                        <article class="blog-card reveal">
                            <a href="{{ route('blog.show', $post->slug) }}" class="thumb">
                                <img src="{{ $post->image_url }}" alt="{{ $post->featured_image_alt ?: $post->title }}" loading="lazy">
                            </a>
                            <div class="body">
                                @if($post->category)
                                    <a href="{{ route('blog.category', $post->category->slug) }}" class="cat">{{ $post->category->name }}</a>
                                @endif
                                <a href="{{ route('blog.show', $post->slug) }}">
                                    <h2>{{ $post->title }}</h2>
                                </a>
                                <p>{{ $post->excerpt ?: Str::limit(strip_tags($post->body), 150) }}</p>

                                @if($post->tags && count($post->tags) > 0)
                                    <div class="tags">
                                        @foreach(array_slice($post->tags, 0, 3) as $tag)
                                            <a href="{{ route('blog.index', ['tag' => $tag]) }}">#{{ $tag }}</a>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="post-meta">
                                    <span>{{ $post->author_name ?: \App\Services\SeoService::DEFAULT_AUTHOR_NAME }}</span>
                                    <span>{{ $post->published_at?->format('d M Y') }} &middot; {{ $post->reading_time }} min</span>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div style="grid-column:1/-1;text-align:center;padding:60px 0">
                            <h3 style="font-size:20px;font-weight:800;color:var(--green-950);margin-bottom:8px">
                                @if(request('search'))
                                    No results for "{{ request('search') }}"
                                @else
                                    No blog posts yet
                                @endif
                            </h3>
                            <p class="sub" style="margin:0 auto 16px">
                                @if(request('search'))
                                    Try different search terms
                                @else
                                    Check back soon for tips on lead generation.
                                @endif
                            </p>
                            @if(request('search') || request('category'))
                                <a href="{{ route('blog.index') }}" class="btn btn-ghost">View all posts</a>
                            @endif
                        </div>
                    @endforelse
                </div>

                @if($posts->hasPages())
                    <div style="margin-top:40px">{{ $posts->links() }}</div>
                @endif
            </div>
        </section>
    </div>
</x-website-layout>
