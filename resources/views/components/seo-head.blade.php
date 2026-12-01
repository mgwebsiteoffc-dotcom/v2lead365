@props([
    'title' => 'Lead365 CRM — Never Lose a Meta Ad Lead Again',
    'description' => 'India\'s simplest CRM that auto-syncs Meta leads, captures visitors with popups & forms, and manages everything in a visual pipeline. Start ' . (\App\Support\TrialOffer::plan()?->trial_price_label ?? '₹99') . ' trial.',
    'keywords' => 'CRM India, Meta Ads CRM, Facebook Lead Ads, lead management, pipeline CRM, WhatsApp CRM, Lead365',
    'ogTitle' => null,
    'ogDescription' => null,
    'ogImage' => null,
    'canonicalUrl' => null,
    'noindex' => false,
    'author' => \App\Services\SeoService::DEFAULT_AUTHOR_NAME,
    'schemas' => [],
    'breadcrumbs' => [],
])

{{-- Primary Meta --}}
<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<meta name="keywords" content="{{ $keywords }}">

{{-- Canonical --}}
<link rel="canonical" href="{{ $canonicalUrl ?: url()->current() }}">

{{-- Robots --}}
@if($noindex)
    <meta name="robots" content="noindex, nofollow">
@else
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
@endif

{{-- Open Graph --}}
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $ogTitle ?: $title }}">
<meta property="og:description" content="{{ $ogDescription ?: $description }}">
<meta property="og:image" content="{{ $ogImage ?: asset('images/og-default.png') }}">
<meta property="og:url" content="{{ $canonicalUrl ?: url()->current() }}">
<meta property="og:site_name" content="Lead365 CRM">
<meta property="og:locale" content="en_IN">

{{-- Twitter --}}
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $ogTitle ?: $title }}">
<meta name="twitter:description" content="{{ $ogDescription ?: $description }}">
<meta name="twitter:image" content="{{ $ogImage ?: asset('images/og-default.png') }}">

{{-- Additional --}}
<meta name="author" content="{{ $author }}">
<meta name="geo.region" content="IN">
<meta name="language" content="{{ app()->getLocale() }}">
<link rel="alternate" hreflang="en" href="{{ url()->current() }}">
<link rel="alternate" hreflang="en-IN" href="{{ url()->current() }}">
<link rel="alternate" hreflang="x-default" href="{{ url()->current() }}">

{{-- Schema.org JSON-LD --}}
@foreach($schemas as $schema)
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}</script>
@endforeach

{{-- Breadcrumb Schema --}}
@if(!empty($breadcrumbs))
    <script type="application/ld+json">{!! json_encode(\App\Services\SeoService::breadcrumbSchema($breadcrumbs), JSON_UNESCAPED_SLASHES) !!}</script>
@endif
