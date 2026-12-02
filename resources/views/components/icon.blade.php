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

    // Marketing site: actions, status and trust marks (line icons, 1.7 stroke)
    'check' => [$stroke, '<path d="M20 6 9 17l-5-5"/>'],
    'check-circle' => [$stroke, '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>'],
    'arrow-right' => [$stroke, '<path d="M5 12h14M13 6l6 6-6 6"/>'],
    'arrow-up-right' => [$stroke, '<path d="M7 17 17 7M8 7h9v9"/>'],
    'chevron-down' => [$stroke, '<path d="m6 9 6 6 6-6"/>'],
    'play' => [$fill, '<path d="M7 4.8v14.4a1 1 0 0 0 1.52.85l11.6-7.2a1 1 0 0 0 0-1.7L8.52 3.95A1 1 0 0 0 7 4.8z"/>'],
    'plus' => [$stroke, '<path d="M12 5v14M5 12h14"/>'],
    'minus' => [$stroke, '<path d="M5 12h14"/>'],
    'x' => [$stroke, '<path d="M18 6 6 18M6 6l12 12"/>'],
    'quote' => [$fill, '<path d="M16 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/><path d="M5 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/>'],
    'sparkles' => [$stroke, '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 16l.7 1.8 1.8.7-1.8.7L19 21l-.7-1.8-1.8-.7 1.8-.7z"/><path d="M5 2l.5 1.4 1.5.6-1.5.6L5 6l-.5-1.4L3 4l1.5-.6z"/>'],
    'lock' => [$stroke, '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>'],
    'shield-check' => [$stroke, '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>'],
    'badge-check' => [$stroke, '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76z"/><path d="m9 12 2 2 4-4"/>'],
    'globe' => [$stroke, '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>'],
    'headset' => [$stroke, '<path d="M3 11h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M21 11h-3a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2z"/><path d="M3 11v-1a9 9 0 0 1 18 0v1"/><path d="M21 16v2a4 4 0 0 1-4 4h-5"/>'],
    'inbox' => [$stroke, '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>'],
    'target' => [$stroke, '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>'],
    'layers' => [$stroke, '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 12 10 5 10-5"/><path d="m2 17 10 5 10-5"/>'],
    'workflow' => [$stroke, '<rect x="3" y="3" width="8" height="8" rx="2"/><path d="M7 11v4a2 2 0 0 0 2 2h4"/><rect x="13" y="13" width="8" height="8" rx="2"/>'],
    'table' => [$stroke, '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M12 3v18"/>'],
    'user-check' => [$stroke, '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/>'],
    'eye' => [$stroke, '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>'],
    'database' => [$stroke, '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>'],
    'server' => [$stroke, '<rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><path d="M6 6h.01M6 18h.01"/>'],
    'cloud' => [$stroke, '<path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/>'],
    'download' => [$stroke, '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>'],
    'upload' => [$stroke, '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>'],
    'trending-up' => [$stroke, '<path d="m22 7-8.5 8.5-5-5L2 17"/><path d="M16 7h6v6"/>'],
    'message-circle' => [$stroke, '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>'],
    'braces' => [$stroke, '<path d="M8 3H7a2 2 0 0 0-2 2v5a2 2 0 0 1-2 2 2 2 0 0 1 2 2v5c0 1.1.9 2 2 2h1M16 21h1a2 2 0 0 0 2-2v-5c0-1.1.9-2 2-2a2 2 0 0 1-2-2V5a2 2 0 0 0-2-2h-1"/>'],
    'file-spreadsheet' => [$stroke, '<path d="M14 2v6h6"/><path d="M15 13h2M15 18h2M9 13h2M9 18h2"/><path d="M3 3v16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7l-5-5H5a2 2 0 0 0-2 2z"/>'],
    'shopping-cart' => [$stroke, '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>'],
    'building-2' => [$stroke, '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2M10 6h4M10 10h4M10 14h4M10 18h4"/>'],
    'calendar-check' => [$stroke, '<path d="M8 2v4M16 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18M9 16l2 2 4-4"/>'],
    'indian-rupee' => [$stroke, '<path d="M6 3h12M6 8h12"/><path d="m6 13 8.5 8"/><path d="M6 13h3"/><path d="M9 13c6.667 0 6.667-10 0-10"/>'],
    'life-buoy' => [$stroke, '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/><path d="m4.93 4.93 4.24 4.24M14.83 9.17l4.24-4.24M14.83 14.83l4.24 4.24M9.17 14.83l-4.24 4.24"/>'],
    'award' => [$stroke, '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>'],
    'thumbs-up' => [$stroke, '<path d="M7 10v12M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/>'],
    'help-circle' => [$stroke, '<circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3M12 17h.01"/>'],
    'video' => [$stroke, '<path d="m16 13 5.2 3.1a.5.5 0 0 0 .8-.4V8.3a.5.5 0 0 0-.8-.4L16 11M2 8a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2z"/>'],
    'smartphone' => [$stroke, '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/>'],
    'flag' => [$stroke, '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><path d="M4 22v-7"/>'],

    // Admin panel: records, billing and actions (line icons, 1.7 stroke)
    'search' => [$stroke, '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>'],
    'filter' => [$stroke, '<path d="M3 5h18l-7 8v5l-4 2v-7z"/>'],
    'power' => [$stroke, '<path d="M12 3v9"/><path d="M6.3 6.3a8 8 0 1 0 11.4 0"/>'],
    'trash' => [$stroke, '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>'],
    'alert-triangle' => [$stroke, '<path d="m12 3 9.5 17H2.5z"/><path d="M12 9v5M12 17.5h.01"/>'],
    'info' => [$stroke, '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>'],
    'credit-card' => [$stroke, '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>'],
    'receipt' => [$stroke, '<path d="M5 3h14v18l-2.3-1.5L14.3 21 12 19.5 9.7 21l-2.4-1.5L5 21z"/><path d="M9 8h6M9 12h6M9 16h3"/>'],
    'building' => [$stroke, '<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M8 7h2M14 7h2M8 11h2M14 11h2M8 15h2M14 15h2M10 21v-3h4v3"/>'],
    'log-in' => [$stroke, '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M13 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/>'],
    'external-link' => [$stroke, '<path d="M14 4h6v6M20 4l-9 9"/><path d="M19 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h6"/>'],
    'user' => [$stroke, '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>'],
    'package' => [$stroke, '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/>'],
    'image' => [$stroke, '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m21 16-5-5-9 9"/>'],
    'sliders' => [$stroke, '<path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h8M16 18h4"/><circle cx="16" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="14" cy="18" r="2"/>'],
    'toggle-on' => [$stroke, '<rect x="2.5" y="7" width="19" height="10" rx="5"/><circle cx="16" cy="12" r="3" fill="currentColor"/>'],
    'toggle-off' => [$stroke, '<rect x="2.5" y="7" width="19" height="10" rx="5"/><circle cx="8" cy="12" r="3" fill="currentColor"/>'],
];

$icon = $icons[$name] ?? $icons['grid'];
[$attrs, $paths] = $icon;
@endphp
<svg width="{{ $size }}" height="{{ $size }}" viewBox="{{ $attrs['viewBox'] }}" fill="{{ $attrs['fill'] }}"
     @if(isset($attrs['stroke'])) stroke="{{ $attrs['stroke'] }}" stroke-width="{{ $attrs['stroke-width'] }}" stroke-linecap="{{ $attrs['stroke-linecap'] }}" stroke-linejoin="{{ $attrs['stroke-linejoin'] }}" @endif
     aria-hidden="true" {{ $attributes }}>{!! $paths !!}</svg>
