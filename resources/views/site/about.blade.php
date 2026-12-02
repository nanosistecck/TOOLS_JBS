<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <title>{{ config('site.title') }}</title>
    @include('partials.site-meta')
    <link rel="icon" type="image/svg+xml" href="/icons/tools-forms.svg">
    <link rel="manifest" href="{{ url('/manifest.webmanifest') }}">

    <!-- Tema aplicado antes da hidratação para evitar flash de tela -->
    <script>
        (function () {
            var saved = null;
            try { saved = localStorage.getItem('tocare.theme'); } catch (e) {}
            var theme = saved === 'light' || saved === 'dark'
                ? saved
                : 'light';
            document.documentElement.setAttribute('data-theme', theme);
            var meta = document.querySelector('meta[name="theme-color"]');
            if (meta) {
                meta.setAttribute('content', theme === 'dark' ? '#0b1220' : '#ffffff');
            }
        })();
    </script>
    <style>
        :root { color-scheme: light; --ink: #183348; --muted: #405b70; --paper: #f3f6f8; --line: #ccd7df; --accent: #075c90; }
        /* Tema escuro via tokens semânticos, igual ao shell global (app.css). */
        html[data-theme="dark"] { color-scheme: dark; --ink: #e8eef8; --muted: #a9b8cd; --paper: #0b1220; --line: rgba(166, 196, 235, 0.2); --accent: #7fb4ff; }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--paper); color: var(--ink); font: 18px/1.65 'Segoe UI', sans-serif; }
        header, main, footer { max-width: 960px; margin: auto; padding: 24px; }
        header { display: flex; align-items: center; justify-content: space-between; gap: 24px; border-bottom: 1px solid var(--line); }
        .brand { font-size: 1.3rem; font-weight: 700; }
        a { color: var(--accent); text-underline-offset: 4px; }
        a:focus-visible { outline: 3px solid var(--accent); outline-offset: 5px; }
        header a, .access { display: inline-flex; align-items: center; min-height: 44px; }
        main { padding-top: 56px; padding-bottom: 56px; }
        h1 { max-width: 18ch; font-size: clamp(2rem, 5vw, 3.4rem); line-height: 1.15; letter-spacing: -0.035em; margin: 0 0 24px; }
        p { max-width: 68ch; }
        .intro { font-size: 1.15rem; color: var(--muted); }
        section { margin-top: 40px; }
        h2 { font-size: 1.35rem; line-height: 1.3; }
        li { margin-block: 12px; }
        .access { padding: 10px 22px; background: var(--accent); color: var(--paper); border-radius: 6px; text-decoration: none; font-weight: 600; }
        html[data-theme="dark"] .access { background: var(--accent); color: var(--paper); }
        footer { border-top: 1px solid var(--line); color: var(--muted); font-size: 1rem; }
        @media (max-width: 480px) { header, main, footer { padding-inline: 20px; } main { padding-top: 36px; } }
    </style>
</head>
<body>
    <header><span class="brand">Tools Forms</span><a href="{{ route('login') }}">Entrar</a></header>
    <main>
        <h1>Formulários e documentos para o trabalho de escritório.</h1>
        <p class="intro">O Tools Forms é uma aplicação web de produtividade administrativa desenvolvida pela Nanosistecck. Reúne ferramentas para preencher formulários, gerar documentos Word e organizar modelos de documentos.</p>
        <a class="access" href="{{ route('login') }}">Acessar ferramentas</a>
        <section aria-labelledby="features-title">
            <h2 id="features-title">O que você pode fazer</h2>
            <ul>
                <li>Preencher formulários para gerar documentos administrativos, como declarações de conformidade.</li>
                <li>Cadastrar e gerenciar modelos Word usados na geração de documentos.</li>
                <li>Consultar o histórico de documentos gerados pela sua conta.</li>
                <li>Organizar dados de produtores e propriedades para uso nos formulários.</li>
            </ul>
        </section>
        <section aria-labelledby="access-title">
            <h2 id="access-title">Acesso à aplicação</h2>
            <p>As ferramentas, os modelos e o histórico de documentos exigem autenticação. Esta página apresenta a finalidade do serviço sem expor documentos ou dados das contas.</p>
        </section>
    </main>
    <footer>Tools Forms — Ferramentas de produtividade administrativa. Desenvolvido por Nanosistecck.</footer>
</body>
</html>
