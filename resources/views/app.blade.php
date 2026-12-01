<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <!-- Título fixo -->
    <title inertia>{{ config('app.name', 'Tools Forms - Micro SaaS para Escritórios') }}</title>

    <!-- ======================================================
         🔥 SEO ESSENCIAL & CATEGORIZAÇÃO CORPORATIVA
    ======================================================= -->
    <meta name="title" content="Tools Forms - Micro SaaS para Escritórios">
    <meta name="description" content="Tools Forms é um micro SaaS em formato de Web App que oferece ferramentas inteligentes para serviços administrativos e de escritório, formulários automáticos, documentos, organização e produtividade corporativa.">
    <meta name="keywords" content="micro saas, forms, escritório, automação, formulários online, produtividade, workflow, documentos, ferramentas corporativas, web app, serviços administrativos, business, enterprise">

    <meta name="application-name" content="Tools Forms">
    <meta name="category" content="Business, Information Technology, Office Productivity">
    <meta name="classification" content="Business, SaaS, Office Tools, Corporate Software">
    <meta name="subject" content="Micro SaaS Web App para serviços de escritório">
    <meta name="rating" content="general">
    <meta name="robots" content="index, follow">
    <meta name="distribution" content="global">
    <meta name="revisit-after" content="7 days">

    <meta name="author" content="Nanosistecck">
    <meta name="owner" content="Tools Forms">
    <meta name="copyright" content="2025 Tools Forms">
    <link rel="canonical" href="https://nanosistecck.com.br">

    <!-- ======================================================
         🏢 DADOS ESTRUTURADOS (AJUDA ROBÔS DE FIREWALL A LER A CATEGORIA)
    ======================================================= -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "WebApplication",
      "name": "Tools Forms",
      "url": "https://nanosistecck.com.br",
      "applicationCategory": "BusinessApplication",
      "operatingSystem": "Web",
      "description": "Web App corporativo com ferramentas inteligentes para serviços administrativos, formulários automáticos e produtividade de escritório.",
      "author": {
        "@type": "Organization",
        "name": "Nanosistecck"
      }
    }
    </script>

    <!-- ======================================================
         🔵 OPEN GRAPH (FIXO)
    ======================================================= -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="Tools Forms - Micro SaaS para Escritórios">
    <meta property="og:description" content="Web App com ferramentas automatizadas para serviços de escritório: formulários, documentos, organização, produtividade e fluxos de trabalho.">
    <meta property="og:site_name" content="Tools Forms">
    <meta property="og:url" content="https://nanosistecck.com.br">
    <meta property="og:image" content="https://nanosistecck.com.brpwa-512x512.png">

    <!-- ======================================================
         🐦 TWITTER CARDS (FIXO)
    ======================================================= -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Tools Forms - Micro SaaS para Escritórios">
    <meta name="twitter:description" content="Ferramentas e automações para serviços administrativos e escritório. Web App moderno e eficiente.">
    <meta name="twitter:image" content="https://nanosistecck.com.brpwa-512x512.png">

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

    <!-- Scripts principais @inertiaHead-->
    @routes
    @vite(['resources/js/config/app.js', "resources/PagesVuejs/{$page['component']}.vue"])
    
</head>
<body>
    @inertia

     <!-- Texto visível apenas para robôs de categorização (Forcepoint/Firewalls) -->
    <noscript>
        <h1>Tools Forms - Plataforma Corporativa e Automação de Escritório</h1>
        <p>Sistema empresarial (SaaS) desenvolvido pela Nanosistecck para gestão de formulários internos, documentos administrativos, fluxos de trabalho e produtividade corporativa.</p>
    </noscript>
    
    @include('AssetsGlobal/globalJs')
</body>
</html>
