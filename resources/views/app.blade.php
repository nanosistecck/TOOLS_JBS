<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title inertia>{{ config('site.title') }}</title>
    @include('partials.site-meta')
    <meta name="theme-color" content="#ffffff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="icon" type="image/svg+xml" href="/icons/tools-forms.svg">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/tools-forms-180.png">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">

    <!-- CSS Global -->
    @include('AssetsGlobal/globalCss')

    <!-- Analytics -->
    @include('configApp/analytics')

    <!-- Tema aplicado antes da hidratação para evitar flash de tela -->
    <script>
        (function () {
            var saved = null;
            try { saved = localStorage.getItem('tocare.theme'); } catch (e) {}
            var theme = saved === 'light' || saved === 'dark'
                ? saved
                : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
            var meta = document.querySelector('meta[name="theme-color"]');
            if (meta) {
                meta.setAttribute('content', theme === 'dark' ? '#0b1220' : '#ffffff');
            }
        })();
    </script>

    @inertiaHead
    <!-- Scripts principais -->
    @routes
    @vite(['resources/js/config/app.js', "resources/PagesVuejs/{$page['component']}.vue"])
    
</head>
<body>
    @inertia

    <noscript>
        <p>O Tools Forms oferece formulários e geração de documentos para escritório. Ative o JavaScript para acessar as ferramentas.</p>
    </noscript>
    <footer class="text-center py-3"><a href="{{ route('site.about') }}">Sobre o Tools Forms</a></footer>

    @include('AssetsGlobal/globalJs')
</body>
</html>
