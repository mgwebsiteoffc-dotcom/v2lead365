@props(['style' => 'dropdown'])

@php
    $current = app()->getLocale();
    $languages = config('languages.supported', []);
@endphp

@if($style === 'dropdown')
    <div x-data="{ open: false }" class="relative">
        <button @click="open = !open" class="flex items-center gap-1.5 text-sm text-gray-600 hover:text-gray-900 px-2 py-1 rounded-lg hover:bg-gray-50">
            <span>{{ $languages[$current]['flag'] ?? '' }}</span>
            <span class="hidden sm:inline">{{ $languages[$current]['native'] ?? 'English' }}</span>
            <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        <div x-show="open" x-cloak @click.away="open = false" x-transition
             class="absolute right-0 mt-1 w-48 bg-white rounded-xl shadow-lg border border-gray-100 py-1 z-50">
            @foreach($languages as $code => $lang)
                <a href="{{ route('website.set-language', $code) }}"
                   class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-gray-50 {{ $current === $code ? 'bg-blue-50 text-blue-700 font-medium' : 'text-gray-600' }}">
                    <span>{{ $lang['flag'] }}</span>
                    <span>{{ $lang['native'] }}</span>
                    @if($current === $code)
                        <span class="ml-auto text-blue-500 text-xs"><x-icon name="check" class="h-4 w-4" /></span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
@elseif($style === 'inline')
    <div class="flex flex-wrap gap-2">
        @foreach($languages as $code => $lang)
            <a href="{{ route('website.set-language', $code) }}"
               class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors
                      {{ $current === $code ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                {{ $lang['flag'] }} {{ $lang['native'] }}
            </a>
        @endforeach
    </div>
@endif