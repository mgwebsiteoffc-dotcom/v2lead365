@foreach ($groups as $group)
    <p class="px-2 pb-1 pt-3 text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ $group['label'] }}</p>
    @foreach ($group['articles'] as $item)
        @php $current = $item['slug'] === $article['slug']; @endphp
        <a href="{{ route('help-center.show', $item['slug']) }}"
           @if ($current) aria-current="page" @endif
           class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm {{ $current ? 'bg-blue-50 font-semibold text-blue-700' : 'text-gray-600 hover:bg-gray-50' }}">
            <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0 text-gray-400" />
            <span class="truncate">{{ $item['title'] }}</span>
        </a>
    @endforeach
@endforeach
