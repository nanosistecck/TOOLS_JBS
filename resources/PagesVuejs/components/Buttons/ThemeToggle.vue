<script setup>
import { useTheme } from '@PagesVuejs/composables/useTheme.js';

const { theme, toggleTheme } = useTheme();

// Nome estável: aria-pressed comunica o estado, então o rótulo não pode mudar com ele.
</script>

<template>
    <button
        type="button"
        class="theme-toggle glass-panel"
        aria-label="Tema escuro"
        title="Tema escuro"
        :aria-pressed="theme === 'dark'"
        @click="toggleTheme"
    >
        <span class="material-symbols-outlined" aria-hidden="true">
            {{ theme === 'dark' ? 'light_mode' : 'dark_mode' }}
        </span>
    </button>
</template>

<style scoped>
.theme-toggle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    flex: 0 0 44px;
    padding: 0;
    color: var(--text);
    cursor: pointer;
    transition: transform 160ms ease, border-color 160ms ease, background 160ms ease;
}

.theme-toggle:hover {
    transform: translateY(-1px);
    border-color: var(--accent-strong);
}

.theme-toggle:focus-visible {
    outline: 2px solid var(--focus);
    outline-offset: 3px;
}

.theme-toggle .material-symbols-outlined {
    font-size: 22px;
}
</style>
