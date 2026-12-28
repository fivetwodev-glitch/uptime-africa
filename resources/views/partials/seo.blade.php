@php
    $seoBase = rtrim((string) config('app.url'), '/');
    $seoPath = request()->path() === '/' ? '/' : '/'.request()->path();
    $seoUrl = $seoBase.$seoPath;
    $seoTitle = trim(View::yieldContent('title')) !== ''
        ? trim(View::yieldContent('title')).' · '.config('app.name')
        : config('app.name');
    $seoDescription = trim(View::yieldContent('description')) ?: 'Uptimaafrica surveille les sites web de vos clients 24 h/24 et vous alerte par email et WhatsApp dès qu\'un site tombe. Pour les agences web d\'Afrique francophone, abonnements en FCFA.';
@endphp
<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="@yield('robots', 'index, follow')">
<link rel="canonical" href="{{ $seoUrl }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:locale" content="fr_FR">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoUrl }}">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<meta name="theme-color" content="#0a1733">
@stack('structured-data')
