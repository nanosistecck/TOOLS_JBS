
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <!-- Título fixo -->
    <title inertia>{{ config('app.name', 'Tools Forms - Micro SaaS para Escritórios') }}</title>

    <!-- ======================================================
         🔥 SEO ESSENCIAL (FIXO)
    ======================================================= -->
    <meta name="title" content="Tools Forms - Micro SaaS para Escritórios">
    <meta name="description" content="Tools Forms é um micro SaaS em formato de Web App que oferece ferramentas inteligentes para serviços administrativos e de escritório, formulários automáticos, documentos, organização e produtividade corporativa.">
    <meta name="keywords" content="micro saas, forms, escritório, automação, formulários online, produtividade, workflow, documentos, ferramentas corporativas, web app, serviços administrativos">

    <meta name="application-name" content="Tools Forms">
    <meta name="category" content="Business Software, Office Productivity">
    <meta name="classification" content="Business, SaaS, Office Tools">
    <meta name="subject" content="Micro SaaS Web App para serviços de escritório">
    <meta name="rating" content="safe for work">
    <meta name="robots" content="index, follow">

    <meta name="author" content="Nanosistecck">
    <meta name="owner" content="Tools Forms">
    <meta name="copyright" content="2025 Tools Forms">

    <!-- ======================================================
         🔵 OPEN GRAPH (FIXO)
    ======================================================= -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="Tools Forms - Micro SaaS para Escritórios">
    <meta property="og:description" content="Web App com ferramentas automatizadas para serviços de escritório: formulários, documentos, organização, produtividade e fluxos de trabalho.">
    <meta property="og:site_name" content="Tools Forms">
    <meta property="og:url" content="https://toolsforms.com.br/">
    <meta property="og:image" content="/pwa-512x512.png">

    <!-- ======================================================
         🐦 TWITTER CARDS (FIXO)
    ======================================================= -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Tools Forms - Micro SaaS para Escritórios">
    <meta name="twitter:description" content="Ferramentas e automações para serviços administrativos e escritório. Web App moderno e eficiente.">
    <meta name="twitter:image" content="/pwa-512x512.png">

    <!-- ======================================================
         📱 PWA
    ======================================================= -->
    <meta name="theme-color" content="#ffffff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">

    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="icon" href="/favicon.ico">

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

    <!-- Scripts principais -->
    @routes
    @vite(['resources/js/config/app.js', "resources/PagesVuejs/{$page['component']}.vue"])
    @inertiaHead
</head>
<body>
    @inertia
    @include('AssetsGlobal/globalJs')
</body>
</html>
