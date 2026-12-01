<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { avatarUrl } from '@resources/plugins/DadosUser.js';

const page = usePage();
const currentUser = computed(() => page.props.auth?.user);
const dialog = ref(null);
let previousOverflow = '';
let locked = false;
const restoreScroll = () => {
    if (locked) document.body.style.overflow = previousOverflow;
    locked = false;
};
const close = () => { dialog.value?.close(); restoreScroll(); };
const ExecuteUserModal = () => {
    if (!dialog.value || dialog.value.open) return;
    previousOverflow = document.body.style.overflow;
    dialog.value.showModal();
    document.body.style.overflow = 'hidden';
    locked = true;
};
const logout = () => { close(); router.post(route('logout')); };
watch(() => page.url, close);
onBeforeUnmount(() => { close(); });
defineExpose({ ExecuteUserModal });
</script>

<template>
    <Teleport to="body">
        <dialog ref="dialog" class="user-dialog glass-panel" aria-label="Menu do usuário" @close="restoreScroll" @click="(event) => { if (event.target === dialog) close(); }">
            <div class="user-dialog-header">
                <h2>Minha conta</h2>
                <button type="button" class="user-dialog-close" aria-label="Fechar menu do usuário" autofocus @click="close"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
            </div>
            <div v-if="currentUser" class="user-dialog-identity">
                <img :src="avatarUrl" alt="Foto do perfil" width="52" height="52" />
                <div><h3>{{ currentUser.name }}</h3><p>{{ currentUser.email }}</p></div>
            </div>
            <nav class="user-dialog-actions" aria-label="Opções da conta">
                <template v-if="currentUser">
                    <Link :href="route('profile.edit')" @click="close"><span class="material-symbols-outlined" aria-hidden="true">manage_accounts</span>Meu perfil</Link>
                    <button type="button" class="user-dialog-logout" @click="logout"><span class="material-symbols-outlined" aria-hidden="true">logout</span>Sair da conta</button>
                </template>
                <template v-else>
                    <Link :href="route('login')" @click="close">Entrar</Link>
                    <Link :href="route('register')" @click="close">Criar conta</Link>
                </template>
            </nav>
        </dialog>
    </Teleport>
</template>

<style scoped>
.user-dialog { width: min(420px, calc(100% - 32px)); max-height: calc(100dvh - 48px); margin: auto; padding: 24px; color: var(--text); background: var(--surface-raised); overflow: auto; }
.user-dialog::backdrop { background: rgba(3, 12, 27, .6); backdrop-filter: blur(5px); }
.user-dialog-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
.user-dialog-header h2 { margin: 0; font-size: 1.2rem; font-weight: 700; }
.user-dialog-close { display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; padding: 0; border: 1px solid var(--border); border-radius: 10px; background: transparent; color: var(--text-muted); cursor: pointer; }
.user-dialog-identity { display: flex; align-items: center; gap: 14px; padding-bottom: 22px; border-bottom: 1px solid var(--border); margin-bottom: 12px; }
.user-dialog-identity img { flex: 0 0 52px; border-radius: 50%; object-fit: cover; border: 2px solid var(--border); }
.user-dialog-identity div { min-width: 0; overflow-wrap: anywhere; }
.user-dialog-identity h3 { font-size: 1rem; font-weight: 650; margin: 0 0 4px; }
.user-dialog-identity p { color: var(--text-muted); font-size: .875rem; margin: 0; }
.user-dialog-actions { display: grid; gap: 6px; }
.user-dialog-actions a, .user-dialog-actions button { display: flex; align-items: center; gap: 12px; width: 100%; min-height: 48px; padding: 10px 12px; border: 0; border-radius: 10px; background: transparent; color: var(--text); text-decoration: none; font-size: .9375rem; text-align: left; cursor: pointer; }
.user-dialog-actions .user-dialog-logout { color: var(--error); }
.user-dialog-actions a:hover, .user-dialog-actions button:hover, .user-dialog-close:hover { background: var(--surface-glass); }
.user-dialog-actions a:focus-visible, .user-dialog-actions button:focus-visible, .user-dialog-close:focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }
@media (max-width: 575.98px) {
    .user-dialog { width: 100%; max-width: none; max-height: 85dvh; margin: auto 0 0; padding: 20px 20px max(20px, env(safe-area-inset-bottom)); border-bottom: 0; border-radius: 20px 20px 0 0; }
}
</style>
