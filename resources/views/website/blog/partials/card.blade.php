<article class="blog-card ld-editorial-card {{ ($spotlight ?? false) ? 'ld-editorial-spotlight' : '' }}">
    <a href="{{ $post->url }}" class="thumb" tabindex="-1" aria-hidden="true">
        @include('website.blog.partials.cover', ['post' => $post, 'prominent' => $spotlight ?? false])
    </a>
    <div class="body">
        <div class="ld-editorial-labels">
            @if($featured ?? false)<span class="ld-editorial-featured">Featured</span>@endif
            @if($post->category)<a href="{{ route('blog.category', $post->category->slug) }}" class="cat">{{ $post->category->name }}</a>@endif
        </div>
        <h3><a href="{{ $post->url }}">{{ $post->title }}</a></h3>
        <p>{{ $post->excerpt ?: Str::limit(strip_tags($post->body), 150) }}</p>
        @if(!empty($post->tags))
            <div class="tags">
                @foreach(array_slice($post->tags, 0, 3) as $tag)
                    <a href="{{ route('blog.index', ['tag' => $tag]) }}">#{{ $tag }}</a>
                @endforeach
            </div>
        @endif
        <div class="post-meta">
            <span>{{ $post->author_name ?: \App\Services\SeoService::DEFAULT_AUTHOR_NAME }}</span>
            <span>{{ $post->published_at?->format('d M Y') }} · {{ $post->reading_time }} min read</span>
        </div>
    </div>
</article>
