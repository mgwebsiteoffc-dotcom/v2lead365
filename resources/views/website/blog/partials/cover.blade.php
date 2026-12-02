@if($post->featured_image)
    <img src="{{ $post->image_url }}" alt="{{ $post->featured_image_alt ?: $post->title }}" loading="{{ ($prominent ?? false) ? 'eager' : 'lazy' }}" decoding="async">
@else
    <div class="ld-editorial-art ld-editorial-art-{{ $post->id % 3 }}" aria-hidden="true">
        <span>LEAD365 / FIELD NOTES</span>
        <svg viewBox="0 0 240 155" fill="none" aria-hidden="true">
            <circle cx="120" cy="78" r="66" stroke="currentColor" stroke-opacity=".25"/>
            <circle cx="120" cy="78" r="48" stroke="currentColor" stroke-opacity=".25"/>
            <path d="M29 78h182M120 8v139" stroke="currentColor" stroke-opacity=".22" stroke-dasharray="3 5"/>
            <rect x="77" y="43" width="86" height="69" rx="13" fill="white" stroke="currentColor" stroke-width="2"/>
            <path d="M95 91l17-17 13 8 19-23m-13 0h13v13" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="51" cy="78" r="7" fill="currentColor"/><circle cx="189" cy="78" r="7" fill="currentColor"/>
        </svg>
    </div>
@endif
