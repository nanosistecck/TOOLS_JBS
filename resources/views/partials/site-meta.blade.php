@php
    $siteUrl = rtrim(config('app.url'), '/');
    $canonical = $siteUrl . '/' . ltrim(request()->path(), '/');
    $siteTitle = config('site.title');
    $description = config('site.description');
    $image = $siteUrl . '/icons/tools-forms-512.png';
    $publicInfo = request()->routeIs('site.about');
@endphp
<meta name="description" content="{{ $description }}" inertia="description">
<meta name="application-name" content="{{ config('site.name') }}">
<meta name="category" content="{{ config('site.category') }}">
<meta name="classification" content="Business, Office Productivity, Document Management">
<meta name="author" content="{{ config('site.author') }}" inertia="author">
<meta name="robots" content="{{ $publicInfo ? 'index, follow' : 'noindex, follow' }}">
<link rel="canonical" href="{{ $canonical }}" inertia="canonical">
<meta property="og:type" content="website" inertia="og:type">
<meta property="og:locale" content="pt_BR">
<meta property="og:title" content="{{ $siteTitle }}" inertia="og:title">
<meta property="og:description" content="{{ $description }}" inertia="og:description">
<meta property="og:site_name" content="{{ config('site.name') }}" inertia="og:site_name">
<meta property="og:url" content="{{ $canonical }}" inertia="og:url">
<meta property="og:image" content="{{ $image }}" inertia="og:image">
<meta property="og:image:alt" content="Tools Forms">
<meta name="twitter:card" content="summary" inertia="twitter:card">
<meta name="twitter:title" content="{{ $siteTitle }}" inertia="twitter:title">
<meta name="twitter:description" content="{{ $description }}" inertia="twitter:description">
<meta name="twitter:image" content="{{ $image }}" inertia="twitter:image">
@if($publicInfo)
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebApplication',
    'name' => config('site.name'),
    'url' => $siteUrl,
    'description' => $description,
    'applicationCategory' => 'BusinessApplication',
    'applicationSubCategory' => 'Office Productivity',
    'operatingSystem' => 'Web',
    'inLanguage' => 'pt-BR',
    'creator' => ['@type' => 'Organization', 'name' => config('site.author')],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
