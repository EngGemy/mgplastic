@php
    // Cache-buster. On cPanel split deploys public_path() is not the web root, so fall back
    // to this file's mtime (it changes on every deploy) instead of an empty "?v=".
    $ver = static fn (string $file) => @filemtime(public_path($file)) ?: (@filemtime(__FILE__) ?: 1);
    $seoTitle = trim($__env->yieldContent('title', 'MG'));
    $seoDesc = trim($__env->yieldContent('description', ''));
    $ogImage = $logoUrl ?? null;
    $canonical = trim($__env->yieldContent('canonical', url('/')));
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#071737">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDesc }}">
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="ar_LY">
<meta property="og:site_name" content="{{ $c['brand']['name'] ?? 'MG' }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDesc }}">
<meta property="og:url" content="{{ $canonical }}">
@if ($ogImage)
<meta property="og:image" content="{{ $ogImage }}">
<meta name="twitter:image" content="{{ $ogImage }}">
@endif
<meta name="twitter:card" content="summary">
<link rel="icon" href="{{ $logoUrl ?? asset('favicon.ico') }}">
{{-- Fonts are self-hosted: no render-blocking third-party stylesheet. --}}
<link rel="preload" href="{{ asset('fonts/NotoKufiArabic-arabic.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('fonts/IBMPlexSansArabic-arabic-400.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ $ver('css/fonts.css') }}">
<link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ $ver('css/home.css') }}">
<link rel="stylesheet" href="{{ asset('css/home-extra.css') }}?v={{ $ver('css/home-extra.css') }}">
<noscript><style>#splash{display:none}[data-rv]{opacity:1;transform:none}</style></noscript>
@isset($c)
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => $c['brand']['name'] ?? 'MG',
    'alternateName' => $c['brand']['footer_sub'] ?? null,
    'url' => url('/'),
    'logo' => $ogImage,
    'email' => $c['contact']['email'] ?? null,
    'telephone' => $c['contact']['phone_display'] ?? null,
    'description' => $seoDesc,
    'address' => filled($c['contact']['address'] ?? null) ? ['@type' => 'PostalAddress', 'streetAddress' => $c['contact']['address'], 'addressCountry' => 'LY'] : null,
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endisset
@stack('head')
</head>
<body>
@yield('content')

@stack('scripts')
</body>
</html>
