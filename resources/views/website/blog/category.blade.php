<x-website-layout
    :title="$category->meta_title ?: $category->name . ' — Lead365 Blog'"
    :meta-description="$category->meta_description ?: 'Articles about ' . $category->name . ' for Indian businesses using Lead365 CRM.'"
    :breadcrumbs="[
        ['name' => 'Home', 'url' => route('website.home')],
        ['name' => 'Blog', 'url' => route('blog.index')],
        ['name' => $category->name],
    ]"
>

    <div class="ld-site">
        <section class="page-hero">
            <div class="shell">
                <a href="{{ route('blog.index') }}" style="font-size:13px;font-weight:600;color:var(--green-700)">&larr; All Posts</a>
                <h1 style="margin-top:14px">{{ $category->name }}</h1>
                @if($category->description)
                    <p class="sub">{{ $category->description }}</p>
                @endif
            </div>
        </section>

        <section class="pricing" style="padding-top:0">
            <div class="shell">
                <div class="blog-grid">
                    @forelse($posts as $post)
                        <article class="blog-card reveal">
                            <a href="{{ route('blog.show', $post->slug) }}" class="thumb">
                                <img src="{{ $post->image_url }}" alt="{{ $post->featured_image_alt ?: $post->title }}" loading="lazy">
                            </a>
                            <div class="body">
                                <a href="{{ route('blog.show', $post->slug) }}">
                                    <h2>{{ $post->title }}</h2>
                                </a>
                                <p>{{ $post->excerpt ?: Str::limit(strip_tags($post->body), 120) }}</p>
                                <div class="post-meta">
                                    <span>{{ $post->published_at?->format('d M Y') }}</span>
                                    <span>{{ $post->reading_time }} min read</span>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div style="grid-column:1/-1;text-align:center;padding:60px 0">
                            <p class="sub" style="margin:0 auto 16px">No posts in this category yet.</p>
                            <a href="{{ route('blog.index') }}" class="btn btn-ghost">View all posts</a>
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
