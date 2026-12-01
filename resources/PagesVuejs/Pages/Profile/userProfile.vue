<script setup>
import { computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { avatarUrl } from '@resources/plugins/DadosUser.js';
import { useTheme } from '@PagesVuejs/composables/useTheme.js';

const page = usePage();
const currentUser = computed(() => page.props.auth?.user || {});
const profile = useForm({ name: currentUser.value.name || '', email: currentUser.value.email || '' });
const password = useForm({ current_password: '', password: '', password_confirmation: '' });
const passwordFields = [
    { key: 'current_password', label: 'Senha atual', autocomplete: 'current-password' },
    { key: 'password', label: 'Nova senha', autocomplete: 'new-password' },
    { key: 'password_confirmation', label: 'Confirmar nova senha', autocomplete: 'new-password' },
];
const { theme, setTheme } = useTheme();
const saveProfile = () => profile.patch(route('profile.update'), { preserveScroll: true });
const savePassword = () => password.put(route('password.update'), {
    preserveScroll: true,
    onSuccess: () => password.reset(),
});
</script>

<template>
    <AppHead title="Meu perfil" />
    <div class="profile-screen">
    <LayoutIndexPages>
        <div class="profile-page">
            <header class="profile-heading">
                <div><h1>Meu perfil</h1><p>Gerencie seus dados, sua senha e a aparência da aplicação.</p></div>
                <Link :href="route('index.home')" class="profile-button">Voltar ao início</Link>
            </header>
            <div class="profile-grid">
                <aside class="profile-identity glass-panel" aria-label="Resumo do perfil">
                    <img :src="avatarUrl" alt="Foto do perfil" width="88" height="88" />
                    <h2>{{ currentUser.name }}</h2>
                    <p>{{ currentUser.email }}</p>
                </aside>
                <div class="profile-sections">
                    <section class="profile-panel glass-panel" aria-labelledby="personal-title">
                        <h2 id="personal-title">Dados pessoais</h2>
                        <p class="profile-description">Atualize o nome e o e-mail da sua conta.</p>
                        <form @submit.prevent="saveProfile">
                            <div class="profile-field">
                                <label for="profile-name">Nome completo</label>
                                <input id="profile-name" v-model="profile.name" type="text" autocomplete="name" maxlength="255" required :aria-invalid="!!profile.errors.name" :aria-describedby="profile.errors.name ? 'profile-name-error' : undefined" />
                                <p v-if="profile.errors.name" id="profile-name-error" class="profile-error" role="alert">{{ profile.errors.name }}</p>
                            </div>
                            <div class="profile-field">
                                <label for="profile-email">E-mail</label>
                                <input id="profile-email" v-model="profile.email" type="email" autocomplete="email" maxlength="255" required :aria-invalid="!!profile.errors.email" :aria-describedby="profile.errors.email ? 'profile-email-error' : undefined" />
                                <p v-if="profile.errors.email" id="profile-email-error" class="profile-error" role="alert">{{ profile.errors.email }}</p>
                            </div>
                            <div class="profile-actions">
                                <button class="profile-button profile-button--primary" :disabled="profile.processing">{{ profile.processing ? 'Salvando…' : 'Salvar dados' }}</button>
                                <span v-if="profile.recentlySuccessful" role="status">Dados atualizados.</span>
                            </div>
                        </form>
                    </section>
                    <section class="profile-panel glass-panel" aria-labelledby="password-title">
                        <h2 id="password-title">Segurança da conta</h2>
                        <p class="profile-description">Confirme sua senha atual para definir uma nova senha.</p>
                        <form @submit.prevent="savePassword">
                            <div v-for="field in passwordFields" :key="field.key" class="profile-field">
                                <label :for="'profile-' + field.key">{{ field.label }}</label>
                                <input :id="'profile-' + field.key" v-model="password[field.key]" type="password" :autocomplete="field.autocomplete" :minlength="field.key === 'current_password' ? undefined : 8" required :aria-invalid="!!password.errors[field.key]" :aria-describedby="password.errors[field.key] ? field.key + '-error' : undefined" />
                                <p v-if="password.errors[field.key]" :id="field.key + '-error'" class="profile-error" role="alert">{{ password.errors[field.key] }}</p>
                            </div>
                            <div class="profile-actions">
                                <button class="profile-button profile-button--primary" :disabled="password.processing">{{ password.processing ? 'Atualizando…' : 'Atualizar senha' }}</button>
                                <span v-if="password.recentlySuccessful" role="status">Senha atualizada.</span>
                            </div>
                        </form>
                    </section>
                    <section class="profile-panel glass-panel" aria-labelledby="preferences-title">
                        <h2 id="preferences-title">Aparência</h2>
                        <p class="profile-description">Escolha o tema da aplicação neste navegador.</p>
                        <div class="profile-field mb-0">
                            <label for="profile-theme">Tema</label>
                            <select id="profile-theme" :value="theme" @change="setTheme($event.target.value)">
                                <option value="light">Claro</option><option value="dark">Escuro</option>
                            </select>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </LayoutIndexPages>
    </div>
</template>

<style scoped>
.profile-screen { display: flow-root; min-height: 100vh; background: radial-gradient(900px 420px at 12% 0%, rgba(0, 80, 160, .15), transparent 60%), var(--surface); color: var(--text); }
.profile-screen :deep(.icon-bar) { background: var(--surface-raised); border-color: var(--border); }
.profile-screen :deep(.icon-bar a), .profile-screen :deep(.icon-bar a label) { color: var(--text-muted); }
.profile-screen :deep(.icon-bar .active), .profile-screen :deep(.icon-bar .active label) { color: var(--accent-strong) !important; }
.profile-page { padding: 28px 0 40px; color: var(--text); }
.profile-heading { display: flex; align-items: center; justify-content: space-between; gap: 20px; margin-bottom: 24px; }
.profile-heading h1 { margin: 0 0 6px; font-size: clamp(1.6rem, 4vw, 2rem); font-weight: 700; letter-spacing: -0.025em; }
.profile-heading p, .profile-description { margin: 0; color: var(--text-muted); font-size: .9375rem; }
.profile-grid { display: grid; grid-template-columns: minmax(220px, 300px) minmax(0, 1fr); gap: 24px; align-items: start; }
.profile-identity { padding: 32px 24px; text-align: center; overflow-wrap: anywhere; }
.profile-identity img { border: 3px solid var(--border); border-radius: 50%; object-fit: cover; margin-bottom: 18px; }
.profile-identity h2 { margin-bottom: 8px; font-size: 1.25rem; font-weight: 700; }
.profile-identity p { margin: 0; color: var(--text-muted); font-size: .9rem; }
.profile-sections { display: grid; gap: 20px; min-width: 0; }
.profile-panel { padding: 28px; }
.profile-panel h2 { margin: 0 0 8px; font-size: 1.15rem; font-weight: 650; }
.profile-description { margin-bottom: 24px; }
.profile-field { display: grid; gap: 8px; margin-bottom: 18px; }
.profile-field label { font-size: .9375rem; font-weight: 600; }
.profile-field input, .profile-field select { width: 100%; min-width: 0; min-height: 48px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; background: var(--surface-raised); color: var(--text); font-size: 1rem; }
.profile-field input:focus, .profile-field select:focus { border-color: var(--accent-strong); }
.profile-field input[aria-invalid="true"] { border-color: var(--error); }
.profile-field input:focus-visible, .profile-field select:focus-visible, .profile-button:focus-visible { outline: 2px solid var(--focus); outline-offset: 3px; }
.profile-error { margin: 0; color: var(--error); font-size: .875rem; }
.profile-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 14px; }
.profile-actions span { color: var(--text-muted); font-size: .875rem; }
.profile-button { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 10px 18px; border: 1px solid var(--border); border-radius: 10px; background: var(--surface-glass); color: var(--text); font-size: .9375rem; font-weight: 600; text-decoration: none; cursor: pointer; flex-shrink: 0; }
.profile-button:hover { border-color: var(--accent-strong); }
.profile-button--primary { background: var(--accent); border-color: var(--accent); color: var(--on-accent); }
.profile-button--primary:hover { background: var(--accent-strong); }
.profile-button:disabled { opacity: .65; cursor: wait; }
@media (max-width: 767.98px) {
    .profile-page { padding-top: 18px; }
    .profile-heading { align-items: flex-start; flex-direction: column; }
    .profile-grid { grid-template-columns: minmax(0, 1fr); gap: 20px; }
    .profile-panel { padding: 22px 20px; }
    .profile-identity { padding: 24px 20px; }
}
</style>
