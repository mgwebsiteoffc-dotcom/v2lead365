<x-website-layout
    :title="$category->meta_title ?: $category->name . ' — Lead365 Blog'"
    :meta-description="$category->meta_description ?: 'Articles about ' . $category->name . ' for Indian businesses using Lead365 CRM.'"
    :breadcrumbs="[
        ['name' => 'Home', 'url' => route('website.home')],
        ['name' => 'Blog', 'url' => route('blog.index')],
        ['name' => $category->name],
    ]"
>

    <section class="ld-editorial-hero">
        <div class="shell">
            <a class="ld-editorial-back" href="{{ route('blog.index') }}">← All articles</a>
            <div><span class="eyebrow">Browse by topic</span></div>
            <h1>{{ $category->name }}</h1>
            @if($category->description)<p>{{ $category->description }}</p>@endif
        </div>
    </section>
    <section class="ld-editorial-feed shell" aria-labelledby="blog-category-heading">
        <h2 id="blog-category-heading">Latest in {{ $category->name }}</h2>
        <div class="blog-grid">
            @forelse($posts as $post)
                @include('website.blog.partials.card', ['post' => $post])
            @empty
                <div class="ld-editorial-empty">
                    <p>No articles in this topic yet.</p>
                    <a href="{{ route('blog.index') }}" class="btn btn-ghost">Browse all articles</a>
                </div>
            @endforelse
        </div>
        @if($posts->hasPages())<div class="ld-editorial-pagination">{{ $posts->links() }}</div>@endif
    </section>
</x-website-layout>
