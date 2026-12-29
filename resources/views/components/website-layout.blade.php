@props([
    'title' => 'Lead365 CRM',
    'metaDescription' => '',
    'metaKeywords' => '',
    'ogTitle' => null,
    'ogDescription' => null,
    'ogImage' => null,
    'canonicalUrl' => null,
    'noindex' => false,
    'author' => \App\Services\SeoService::DEFAULT_AUTHOR_NAME,
    'schemas' => [],
    'breadcrumbs' => [],
])

@php
    $titleText = (string) $title;
    $pageTitle = str_contains($titleText, 'Lead365')
        ? $titleText
        : trim($titleText . ' | Lead365 CRM');
    $bodyThemeClasses = request()->routeIs('website.home')
        ? 'ld-marketing-body ld-home-body'
        : (request()->routeIs('blog.*') ? 'ld-blog-body' : 'ld-marketing-body');
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <x-seo-head
        :title="$pageTitle"
        :description="$metaDescription ?: 'India\'s simplest CRM that auto-syncs Meta leads, captures visitors with popups & forms, and manages everything in a visual pipeline.'"
        :keywords="$metaKeywords"
        :og-title="$ogTitle"
        :og-description="$ogDescription"
        :og-image="$ogImage"
        :canonical-url="$canonicalUrl"
        :noindex="$noindex"
        :author="$author"
        :schemas="$schemas"
        :breadcrumbs="$breadcrumbs"
    />

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link href="https://fonts.bunny.net/css?family=instrument-serif:400,400i&display=swap" rel="stylesheet" />
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-L0GW06Z08X"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-L0GW06Z08X');
        gtag('config', 'AW-18502651240');
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/marketing.css', 'resources/js/marketing.js'])
</head>
<body class="ld-site font-sans antialiased {{ $bodyThemeClasses }}">

    @include('website.partials.navbar')

    <main>
        {{ $slot }}
    </main>

    @include('website.partials.footer')

    <a class="wa-float" href="https://wa.me/917275013628?text={{ urlencode('Hi! I have a question about Lead365 CRM.') }}" target="_blank" rel="noopener" aria-label="Chat with Lead365 on WhatsApp">
        <span class="wico">
            <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20" aria-hidden="true">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
        </span>
        Chat with us — replies in 5 min
    </a>

    @stack('scripts')
</body>
</html>
