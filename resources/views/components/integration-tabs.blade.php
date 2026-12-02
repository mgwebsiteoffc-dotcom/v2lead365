@props(['group'])
@php
    $groups = [
        'google' => [
            'title' => 'Google Ads',
            'tabs' => [
                ['route' => 'google-ads.index', 'label' => '🔍 Lead Capture'],
                ['route' => 'google-conversions.index', 'label' => '📡 Conversions'],
            ],
        ],
        'whatsapp' => [
            'title' => 'WhatsApp',
            'tabs' => [
                ['route' => 'whatify.index', 'label' => '📲 Whatify'],
                ['route' => 'aisensy.index', 'label' => '🟢 AiSensy'],
                ['route' => 'whatsapp-business.index', 'label' => '⭐ Your number (WABA)'],
            ],
        ],
        'meta' => [
            'title' => 'Meta',
            'tabs' => [
                ['route' => 'meta.index', 'label' => '📘 Lead Capture'],
                ['route' => 'capi.index', 'label' => '📡 Conversions API'],
                ['route' => 'stage-events.index', 'label' => '🔗 Stage Events'],
            ],
        ],
    ];
    $g = $groups[$group];
@endphp
<div style="margin-bottom: 1.5rem;">
    <a href="{{ route('api-tokens.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-3">← Integrations</a>
    <div class="flex flex-wrap gap-1 border-b border-gray-200">
        @foreach($g['tabs'] as $tab)
            <a href="{{ route($tab['route']) }}"
               class="px-4 py-2 text-sm font-medium -mb-px border-b-2 {{ request()->routeIs($tab['route'] . '*') ? 'border-blue-600 text-blue-700' : 'border-transparent text-gray-500 hover:text-gray-800' }}">
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
</div>
