<script setup>
import { Link } from '@inertiajs/vue3';

// Os atalhos abaixo são provisórios: a vitrine terá ferramentas reais no futuro.
// Cada item marcado com data-removable está inventariado no checkpoint 2026-11-29.
</script>

<style scoped>
.indexpage {
    display: flow-root;
    min-height: 100vh;
    padding-bottom: 8px;
    color: var(--text);
    background:
        radial-gradient(1100px 420px at 15% -12%, rgba(0, 80, 160, 0.10), transparent 62%),
        var(--surface);
}

.home-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 4px;
}

.home-eyebrow {
    margin: 0 0 4px;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--accent-strong);
}

.home-title {
    margin: 0;
    font-size: clamp(1.5rem, 4vw, 2rem);
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -0.02em;
    color: var(--text);
}

.home-subtitle {
    margin: 6px 0 0;
    font-size: 0.9375rem;
    line-height: 1.5;
    color: var(--text-muted);
}

.tools-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr));
    gap: var(--space);
    margin-top: 24px;
}

.tool-card,
.add-card {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: center;
    min-height: 132px;
    padding: 24px;
    overflow: hidden;
    text-decoration: none;
    color: var(--text);
    transition: transform 180ms ease, border-color 180ms ease, box-shadow 180ms ease;
}

.tool-card::before {
    content: "";
    position: absolute;
    inset: 0 0 auto 0;
    height: 3px;
    background: linear-gradient(90deg, var(--accent), var(--accent-strong));
}

.tool-card:hover,
.add-card:hover {
    transform: translateY(-2px);
    border-color: var(--accent-strong);
}

.tool-card:focus-visible,
.add-card:focus-visible {
    outline: 2px solid var(--focus);
    outline-offset: 3px;
}

.tool-title {
    font-size: 1.125rem;
    font-weight: 700;
    line-height: 1.35;
    color: var(--text);
}

.tool-subtitle {
    margin-top: 8px;
    font-size: 0.875rem;
    line-height: 1.5;
    color: var(--text-muted);
}

.add-card {
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-style: dashed;
    color: var(--text-muted);
}

.add-card svg {
    width: 32px;
    height: 32px;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    fill: none;
}

.add-card span {
    font-size: 0.875rem;
    font-weight: 600;
}

/* A navegação existente tem cores fixas; dentro da home ela segue o tema. */
.indexpage :deep(.TobnavBar .navbar) {
    background-color: var(--surface-raised);
    border-bottom-color: var(--border);
}

.indexpage :deep(.app-logo) {
    color: var(--text) !important;
}

.indexpage :deep(.icon-bar) {
    background-color: var(--surface-glass);
    border-top-color: var(--border);
}

.indexpage :deep(.icon-bar a),
.indexpage :deep(.icon-bar a label) {
    color: var(--text-muted);
}

.indexpage :deep(.icon-bar .active),
.indexpage :deep(.icon-bar .active label) {
    color: var(--nav-active) !important;
}

@media (max-width: 575.98px) {
    .indexpage {
        background: var(--surface);
    }

    .tools-grid {
        grid-template-columns: 1fr;
        gap: 16px;
        margin-top: 20px;
    }

    .tool-card,
    .add-card {
        min-height: 96px;
        padding: 20px;
    }

    .home-subtitle {
        font-size: 0.875rem;
    }
}
</style>

<template>
    <AppHead title="Inicio" />

    <div class="indexpage">
        <LayoutIndexPages>
            <header class="home-header">
                <div>
                    <p class="home-eyebrow">Tools Forms</p>
                    <h1 class="home-title">Ferramentas</h1>
                    <p class="home-subtitle">Automações para o seu escritório</p>
                </div>
                <ThemeToggle />
            </header>

            <section class="tools-grid" aria-label="Ferramentas disponíveis">
                <!-- Removível: atalho provisório até existir uma vitrine de ferramentas. -->
                <Link
                    :href="route('editarword.page')"
                    class="tool-card glass-panel"
                    data-removable="atalho-temporario"
                >
                    <span class="tool-title">Modelo B e Carta de Garantia</span>
                    <span class="tool-subtitle">Preencher documento Word automaticamente</span>
                </Link>

                <!-- Removível: atalho provisório até existir uma vitrine de ferramentas. -->
                <Link
                    :href="route('conformidade.index')"
                    class="tool-card glass-panel"
                    data-removable="atalho-temporario"
                >
                    <span class="tool-title">DECLARAÇÃO DE CONFORMIDADE (NÃO TEM BRUCELOSE)</span>
                    <span class="tool-subtitle">Preencher documento Word automaticamente</span>
                </Link>

                <!-- Removível: placeholder "nova ferramenta" ainda sem destino. -->
                <a
                    href="/addferramenta"
                    class="add-card glass-panel"
                    data-removable="card-adicionar"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    <span>Nova ferramenta</span>
                </a>
            </section>
        </LayoutIndexPages>
    </div>
</template>
