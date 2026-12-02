<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { navIndexFor } from '@resources/plugins/NavRouterLink.js';
import { avatarUrl } from '@resources/plugins/DadosUser.js';

const RefUserModal = ref(null);
const page = usePage();

const links = computed(() => navIndexFor(Boolean(page.props.auth?.user?.is_master)));

const openUserModal = () => {
    RefUserModal.value?.ExecuteUserModal();
};

const Active = (Nav) => (route().current(Nav.match ?? Nav.route) ? 'active' : '');
</script>

<template>
    <div class="NavBarDesktop">
        <UserModal ref="RefUserModal" />

        <nav class="navbar desktop-nav" aria-label="Navegação principal">
            <div class="container-fluid">
                <Link :href="route('index.home')" class="navbar-brand">
                    <LogoApp color="#003366" />
                </Link>

                <ul class="desktop-links">
                    <li v-for="Nav in links" :key="Nav.route">
                        <Link
                            :href="route(Nav.route)"
                            :class="['desktop-link', Active(Nav)]"
                        >
                            <span class="material-symbols-outlined" aria-hidden="true">{{ Nav.icon }}</span>
                            <span>{{ Nav.title }}</span>
                        </Link>
                    </li>
                </ul>

                <button
                    type="button"
                    class="user-avatar"
                    aria-label="Abrir menu do usuário"
                    @click="openUserModal"
                >
                    <img :src="avatarUrl" alt="Avatar do usuário" />
                </button>
            </div>
        </nav>
    </div>
</template>

<style scoped>
.desktop-nav {
    position: fixed;
    inset: -1px 0 auto 0;
    z-index: 1000;
    height: 56px;
    margin: 0;
    background: var(--surface-raised);
    border-bottom: 1px solid var(--border);
    box-shadow: 0 2px 12px rgba(9, 30, 66, 0.06);
}

.desktop-nav .container-fluid {
    display: flex;
    align-items: center;
    gap: 24px;
    height: 100%;
    padding: 0 24px;
}

.navbar-brand {
    text-decoration: none;
    flex: 0 0 auto;
}

.desktop-nav :deep(.app-logo) {
    color: var(--text) !important;
    font-size: 1.05rem;
    letter-spacing: -0.01em;
}

.desktop-links {
    display: flex;
    align-items: center;
    gap: 4px;
    margin: 0 auto 0 16px;
    padding: 0;
    list-style: none;
}

.desktop-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 44px;
    padding: 0 14px;
    border-radius: 10px;
    color: var(--text-muted);
    font-size: 0.9rem;
    font-weight: 600;
    text-decoration: none;
    transition: background 160ms ease, color 160ms ease;
}

.desktop-link:hover {
    background: var(--surface-glass);
    color: var(--text);
}

.desktop-link.active {
    color: var(--accent-strong);
    background: var(--surface-glass);
}

.desktop-link:focus-visible,
.user-avatar:focus-visible {
    outline: 2px solid var(--focus);
    outline-offset: 3px;
}

.desktop-link .material-symbols-outlined {
    font-size: 20px;
}

.user-avatar {
    display: inline-flex;
    flex: 0 0 44px;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: transparent;
    cursor: pointer;
}

.user-avatar img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid var(--border);
}
</style>
