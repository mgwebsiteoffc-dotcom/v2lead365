@props(['name', 'size' => 20])
@php
$stroke = ['viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.7', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round'];
$fill = ['viewBox' => '0 0 24 24', 'fill' => 'currentColor'];

$icons = [
    // Brand marks (filled, matches the WhatsApp/social paths already used site-wide)
    'whatsapp' => [$fill, '<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>'],
    'facebook' => [$fill, '<path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>'],
    'instagram' => [$stroke, '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1" fill="currentColor" stroke="none"/>'],

    // Navigation
    'dashboard' => [$stroke, '<rect x="3.5" y="3.5" width="7.5" height="9" rx="1.2"/><rect x="13" y="3.5" width="7.5" height="5.5" rx="1.2"/><rect x="13" y="11.5" width="7.5" height="9" rx="1.2"/><rect x="3.5" y="15" width="7.5" height="5.5" rx="1.2"/>'],
    'users' => [$stroke, '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6.5 6.5-6.5s6.5 2.9 6.5 6.5"/><path d="M16 4.7a3.5 3.5 0 0 1 0 6.6M18 13.8c2 .8 3.5 3 3.5 6.2"/>'],
    'phone' => [$stroke, '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>'],
    'puzzle' => [$stroke, '<path d="M10 4.5a2 2 0 0 1 4 0V6h4a1 1 0 0 1 1 1v3.5h-1.5a2 2 0 0 0 0 4H19V19a1 1 0 0 1-1 1h-3.5v-1.5a2 2 0 0 0-4 0V20H7a1 1 0 0 1-1-1v-4H4.5a2 2 0 0 1 0-4H6V7a1 1 0 0 1 1-1h3z"/>'],
    'settings' => [$stroke, '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>'],
    'plug' => [$stroke, '<path d="M9 3v5M15 3v5"/><path d="M6.5 8h11v3.5a5.5 5.5 0 0 1-11 0z"/><path d="M12 17v4"/>'],

    // Communication
    'mail' => [$stroke, '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6.5 9 6.5 9-6.5"/>'],
    'phone-call' => [$fill, '<path d="M6.6 10.8c1.4 2.8 3.8 5.2 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.5 21 3 13.5 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1z"/>'],
    'message' => [$stroke, '<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5c-1.3 0-2.5-.3-3.6-.8L4 20l1-4.8A8.5 8.5 0 1 1 21 11.5z"/>'],
    'bell' => [$stroke, '<path d="M18 8a6 6 0 0 0-12 0c0 5-2 6-2 6h16s-2-1-2-6"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>'],
    'send' => [$stroke, '<path d="m22 2-9 20-4-9-9-4z"/><path d="M22 2 11 13"/>'],
    'megaphone' => [$stroke, '<path d="M3 10v4a1 1 0 0 0 1 1h2l4 4v-14l-4 4H4a1 1 0 0 0-1 1z"/><path d="M15 8a4.5 4.5 0 0 1 0 8"/><path d="M18 5a8 8 0 0 1 0 14"/>'],

    // Product concepts
    'sync' => [$stroke, '<path d="M20 11a8 8 0 0 0-14.9-4"/><path d="M4 5v5h5"/><path d="M4 13a8 8 0 0 0 14.9 4"/><path d="M20 19v-5h-5"/>'],
    'popup' => [$stroke, '<rect x="3.5" y="5" width="17" height="14" rx="2"/><path d="M3.5 9.5h17"/><circle cx="6.5" cy="7.2" r=".6" fill="currentColor" stroke="none"/>'],
    'form' => [$stroke, '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 3.5h6v2H9z"/><path d="M8 12h8M8 15.5h8M8 8.5h5"/>'],
    'qr' => [$stroke, '<rect x="3.5" y="3.5" width="6" height="6" rx="1"/><rect x="14.5" y="3.5" width="6" height="6" rx="1"/><rect x="3.5" y="14.5" width="6" height="6" rx="1"/><path d="M14.5 15h2.5v2.5H14.5zM19.5 14.5h1v1h-1zM14.5 19.5h1v1h-1zM19.5 19.5h1v1h-1z" fill="currentColor" stroke="none"/>'],
    'pipeline' => [$stroke, '<rect x="3" y="4" width="5" height="16" rx="1.2"/><rect x="9.5" y="8" width="5" height="12" rx="1.2"/><rect x="16" y="12" width="5" height="8" rx="1.2"/>'],
    'bolt' => [$fill, '<path d="M13 2 3 14h7l-1 8 10-12h-7z"/>'],
    'chart' => [$stroke, '<path d="M4 20V10M11 20V4M18 20v-7"/><path d="M3 20h18"/>'],
    'trending-down' => [$stroke, '<path d="m3 7 7 7 4-4 7 7"/><path d="M21 11v6h-6"/>'],
    'shuffle' => [$stroke, '<path d="m3 17 5-5-5-5"/><path d="M21 7h-6.5a4 4 0 0 0-3.4 1.9L10 11"/><path d="M21 17h-6.5a4 4 0 0 1-3.4-1.9L10 13"/><path d="m18 4 3 3-3 3"/><path d="m18 14 3 3-3 3"/>'],
    'calendar' => [$stroke, '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 9.5h17M8 3v3.5M16 3v3.5"/>'],
    'link' => [$stroke, '<path d="M9.5 14.5 14.5 9.5"/><path d="M11 6.5 13 4.5a3.5 3.5 0 1 1 5 5l-2 2"/><path d="M13 17.5 11 19.5a3.5 3.5 0 1 1-5-5l2-2"/>'],
    'rocket' => [$stroke, '<path d="M13.5 3.5c3 0 6 3 6 6.5-3.5 1-6 4-7 8l-4-4c1-4 2-6.5 5-10.5z"/><path d="M9 15 5 15.5 5.5 12"/><circle cx="14.5" cy="9.5" r="1.4"/>'],
    'star' => [$fill, '<path d="M12 2.5 14.9 9l7.1.6-5.4 4.6 1.7 6.9L12 17.7 5.7 21.1l1.7-6.9L2 9.6 9.1 9z"/>'],
    'trophy' => [$stroke, '<path d="M8 4h8v6a4 4 0 0 1-8 0z"/><path d="M8 5H5a3 3 0 0 0 3 5M16 5h3a3 3 0 0 1-3 5"/><path d="M12 14v3M9 20.5h6M9.5 17.5h5l.5 3h-6z"/>'],
    'user-plus' => [$stroke, '<circle cx="10" cy="8" r="4"/><path d="M3 20c0-3.9 3.1-7 7-7s7 3.1 7 7"/><path d="M19 8v5M16.5 10.5h5"/>'],
    'eye-off' => [$stroke, '<path d="M3 3l18 18"/><path d="M10.6 5.1a10.5 10.5 0 0 1 11.4 6.9s-1 2.3-3.1 4.2M6.4 6.4C4.2 8 3 10 3 10s3 7 9 7c1.2 0 2.3-.3 3.3-.7"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>'],
    'clock' => [$stroke, '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>'],
    'file' => [$stroke, '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M9.5 13h5M9.5 16.5h5"/>'],

    // Industries
    'home' => [$stroke, '<path d="m3.5 11 8.5-7.5 8.5 7.5"/><path d="M5.5 9.5V20h13V9.5"/><path d="M10 20v-6h4v6"/>'],
    'graduation-cap' => [$stroke, '<path d="M2 9.5 12 5l10 4.5-10 4.5z"/><path d="M6 11.7V16c0 1.4 2.7 2.8 6 2.8s6-1.4 6-2.8v-4.3"/><path d="M21 9.5v5.5"/>'],
    'heart-pulse' => [$stroke, '<path d="M12.5 20S3 14.8 3 8.6A4.6 4.6 0 0 1 12 6.5 4.6 4.6 0 0 1 21 8.6c0 1-.2 1.9-.6 2.7"/><path d="M4.5 12h3l2-3 2.5 5 2-3.5H21"/>'],
    'shopping-bag' => [$stroke, '<path d="M6.5 8h11l1 12.5h-13z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>'],
    'briefcase' => [$stroke, '<rect x="3" y="7.5" width="18" height="12" rx="2"/><path d="M8.5 7.5V6a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v1.5"/><path d="M3 12.5h18"/>'],
    'dumbbell' => [$stroke, '<path d="M6.5 9v6M4 10.5v3M17.5 9v6M20 10.5v3"/><path d="M6.5 12h11"/>'],
    'heart' => [$stroke, '<path d="M12.5 20.5S3 15 3 8.6A4.6 4.6 0 0 1 12 6.5a4.6 4.6 0 0 1 9 2.1c0 6.4-9.5 11.9-9.5 11.9z"/>'],
    'wrench' => [$stroke, '<path d="M14.7 6.3a4.5 4.5 0 0 0-6 5.8L3.5 17.3l3.2 3.2 5.2-5.2a4.5 4.5 0 0 0 5.8-6l-3 3-2.5-2.5z"/>'],
    'monitor' => [$stroke, '<rect x="3" y="4.5" width="18" height="12" rx="2"/><path d="M8 20h8M12 16.5V20"/>'],
    'car' => [$stroke, '<path d="M4 16V11l2-4.5h12L20 11v5"/><path d="M4 16h16v2.5h-3V16M7 18.5v-2.5"/><circle cx="7.5" cy="16" r="1.6"/><circle cx="16.5" cy="16" r="1.6"/>'],
    'shield' => [$stroke, '<path d="M12 3.5 19.5 6v6c0 5-3.4 7.9-7.5 9-4.1-1.1-7.5-4-7.5-9V6z"/>'],
    'utensils' => [$stroke, '<path d="M6 3v7a1.5 1.5 0 0 0 3 0V3M7.5 10V21M18 3c-1.7 0-3 2-3 5s1.3 5 3 5M18 3v18"/>'],
    'grid' => [$stroke, '<rect x="3.5" y="3.5" width="7.5" height="7.5" rx="1.2"/><rect x="13" y="3.5" width="7.5" height="7.5" rx="1.2"/><rect x="3.5" y="13" width="7.5" height="7.5" rx="1.2"/><rect x="13" y="13" width="7.5" height="7.5" rx="1.2"/>'],
    'pin' => [$fill, '<path d="M12 22s7-7.7 7-13a7 7 0 1 0-14 0c0 5.3 7 13 7 13z"/><circle cx="12" cy="9" r="2.6" fill="var(--white,#fff)" stroke="none"/>'],
    'wallet' => [$stroke, '<path d="M3 7.5A2.5 2.5 0 0 1 5.5 5h11A2.5 2.5 0 0 1 19 7.5V8H5.5A2.5 2.5 0 0 1 3 5.5z"/><rect x="3" y="8" width="18" height="12" rx="2"/><circle cx="16" cy="14" r="1.3" fill="currentColor" stroke="none"/>'],
];

$icon = $icons[$name] ?? $icons['grid'];
[$attrs, $paths] = $icon;
@endphp
<svg width="{{ $size }}" height="{{ $size }}" viewBox="{{ $attrs['viewBox'] }}" fill="{{ $attrs['fill'] }}"
     @if(isset($attrs['stroke'])) stroke="{{ $attrs['stroke'] }}" stroke-width="{{ $attrs['stroke-width'] }}" stroke-linecap="{{ $attrs['stroke-linecap'] }}" stroke-linejoin="{{ $attrs['stroke-linejoin'] }}" @endif
     aria-hidden="true" {{ $attributes }}>{!! $paths !!}</svg>
