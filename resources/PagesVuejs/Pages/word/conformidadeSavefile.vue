<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    resposta: String,
    status: String,
    arquivos: { type: Array, default: () => [] },
    UserId: Number,
    url: String,
    submissao: { type: Object, default: null },
    download_links: { type: Object, default: () => ({}) },
});

const currentEmail = usePage().props.auth?.user?.email ?? '';
const extraRecipients = usePage().props.emailRecipients ?? [];
const SendMail = useForm({ emailUser: currentEmail, emailSendSelect: 'Escolha um email' });
const sucesso = ref('');
const erro = ref('');

const ValidateEmail = computed(() => {
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return regex.test(SendMail.emailUser) ||
        (SendMail.emailSendSelect !== 'Escolha um email' && regex.test(SendMail.emailSendSelect));
});

const baixarTodos = async () => {
    for (const arquivo of props.arquivos) {
        const href = props.download_links[arquivo] || `${props.url}/${arquivo}`;
        const link = document.createElement('a');
        link.href = href;
        link.download = arquivo;
        document.body.appendChild(link);
        link.click();
        link.remove();
        await new Promise((resolve) => setTimeout(resolve, 600));
    }
};

const sendingMail = () => {
    sucesso.value = '';
    erro.value = '';
    if (!ValidateEmail.value) {
        erro.value = 'Informe um e-mail válido.';
        return;
    }
    router.post(route('conformidade.email'), SendMail, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: (response) => {
            sucesso.value = response?.message || response?.props?.message || 'Arquivos enviados com sucesso.';
        },
        onError: () => {
            erro.value = 'Não foi possível enviar os arquivos.';
        },
    });
};
</script>

<template>
<Head title="Baixar declarações" />
<div class="docs-page indexpage">
    <LayoutIndexPages>
        <div class="container-fluid py-4">
            <header class="docs-header">
                <div>
                    <p class="docs-eyebrow">Documentos</p>
                    <h1 class="docs-title mb-1">Declarações geradas</h1>
                    <p class="docs-subtitle mb-0">Baixe os arquivos ou envie por e-mail.</p>
                </div>
                <div class="docs-actions">
                    <Link :href="route('conformidade.index')" class="btn-docs">Voltar ao formulário</Link>
                </div>
            </header>

            <div v-if="submissao" class="docs-alert docs-alert--info" role="status">
                Submissão #{{ submissao.id }} — {{ submissao.producer_name }} — {{ submissao.created_at }}
            </div>
            <div v-if="sucesso" class="docs-alert docs-alert--success" role="status">{{ sucesso }}</div>
            <div v-if="erro" class="docs-alert docs-alert--error" role="alert">{{ erro }}</div>

            <section class="docs-card glass-panel docs-list">
                <div class="form-section">
                    <div class="section-head">
                        <span class="section-index">01</span>
                        <div>
                            <h2>Arquivos gerados</h2>
                            <p>As declarações prontas para download.</p>
                        </div>
                        <button type="button" class="btn-docs btn-docs--sm" :disabled="!arquivos.length" @click="baixarTodos">Baixar todos</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table docs-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Título do documento</th>
                                    <th scope="col" class="text-end">Baixar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(arquivo, index) in arquivos" :key="index">
                                    <td>{{ index + 1 }}</td>
                                    <td>{{ arquivo }}</td>
                                    <td class="text-end">
                                        <a :href="download_links[arquivo] || `${url}/${arquivo}`" class="btn-docs btn-docs--sm" :download="arquivo">Baixar</a>
                                    </td>
                                </tr>
                                <tr v-if="!arquivos.length">
                                    <td colspan="3">
                                        <div class="empty-state">Nenhuma declaração gerada ainda. Volte ao formulário e gere os arquivos.</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="docs-card glass-panel docs-email mt-4">
                <div class="form-section">
                    <div class="section-head">
                        <span class="section-index">02</span>
                        <div>
                            <h2>Enviar por e-mail</h2>
                            <p>Compartilhe as declarações com os destinatários desejados.</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6" v-if="extraRecipients.length">
                            <label for="emailSendSelect" class="form-label">Destinatários cadastrados</label>
                            <select id="emailSendSelect" class="form-select" v-model="SendMail.emailSendSelect" :disabled="SendMail.emailUser !== currentEmail">
                                <option value="Escolha um email">Escolha um email</option>
                                <option v-for="(label, email) in extraRecipients" :key="email" :value="email">{{ label }} — {{ email }}</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="emailUser" class="form-label">E-mail (padrão: sua conta)</label>
                            <input id="emailUser" type="email" class="form-control" v-model="SendMail.emailUser" :disabled="SendMail.emailSendSelect !== 'Escolha um email'">
                        </div>
                    </div>
                    <div class="docs-actions mt-3">
                        <button @click="sendingMail" type="button" class="btn-docs btn-docs--primary" :disabled="!arquivos.length">Enviar e-mail</button>
                    </div>
                </div>
            </section>
        </div>
    </LayoutIndexPages>
</div>
</template>

<style scoped>
.docs-page {
    display: flow-root;
    min-height: 100vh;
    color: var(--text);
    background:
        radial-gradient(1100px 420px at 85% -12%, rgba(0, 80, 160, 0.10), transparent 62%),
        var(--surface);
}

.docs-header {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 24px;
}

.docs-eyebrow {
    margin: 0 0 4px;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--accent-strong);
}

.docs-title {
    margin: 0;
    font-size: clamp(1.5rem, 4vw, 2rem);
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -0.02em;
    color: var(--text);
}

.docs-subtitle {
    color: var(--text-muted);
}

.docs-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.btn-docs {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 44px;
    padding: 0 16px;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: transparent;
    color: var(--text);
    font-size: 0.875rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: background 160ms ease, border-color 160ms ease, transform 160ms ease;
}

.btn-docs:hover {
    background: var(--surface-glass);
    border-color: var(--accent-strong);
    transform: translateY(-1px);
}

.btn-docs:focus-visible {
    outline: 2px solid var(--focus);
    outline-offset: 3px;
}

.btn-docs--primary {
    background: var(--accent);
    border-color: var(--accent);
    color: var(--on-accent);
}

.btn-docs--primary:hover {
    background: var(--accent-strong);
    border-color: var(--accent-strong);
}

.btn-docs--primary:disabled {
    opacity: 0.65;
    cursor: not-allowed;
    transform: none;
}

.btn-docs--sm {
    min-height: 36px;
    padding: 0 12px;
    font-size: 0.8125rem;
}

.docs-alert {
    margin-bottom: 16px;
    padding: 12px 16px;
    border: 1px solid var(--border);
    border-left: 3px solid var(--accent);
    border-radius: 10px;
    background: var(--surface-glass);
    color: var(--text);
    font-size: 0.875rem;
}

.docs-alert--success {
    border-left-color: var(--accent-strong);
}

.docs-alert--error {
    border-left-color: var(--error);
    color: var(--error);
}

.docs-card {
    overflow: hidden;
    border-radius: calc(var(--radius) + 4px);
}

.form-section {
    padding: 24px;
}

.section-head {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 20px;
}

.section-index {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 32px;
    height: 32px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--surface-glass);
    color: var(--accent-strong);
    font-size: 0.75rem;
    font-weight: 700;
}

.section-head h2 {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    color: var(--text);
}

.section-head > .btn-docs {
    margin-left: auto;
    flex: 0 0 auto;
}

.section-head p {
    margin: 2px 0 0;
    font-size: 0.8125rem;
    color: var(--text-muted);
}

.form-label {
    margin-bottom: 6px;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text);
}

.form-control,
.form-select {
    min-height: 44px;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: var(--surface-raised);
    color: var(--text);
    font-size: 0.9rem;
}

.form-control:focus,
.form-select:focus {
    border-color: var(--accent-strong);
    box-shadow: 0 0 0 3px var(--surface-glass);
    color: var(--text);
}

.form-control:focus-visible,
.form-select:focus-visible {
    outline: 2px solid var(--focus);
    outline-offset: 2px;
}

.docs-table {
    --bs-table-bg: transparent;
    --bs-table-color: var(--text);
    --bs-table-border-color: var(--border);
    --bs-table-hover-bg: var(--surface-glass);
    --bs-table-hover-color: var(--text);
    background: transparent;
    color: var(--text);
}

.docs-table th,
.docs-table td {
    background: transparent;
    padding: 12px 16px;
    border-bottom-color: var(--border);
}

.docs-table th {
    color: var(--text-muted);
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    white-space: nowrap;
}

.docs-table tbody tr:last-child td {
    border-bottom: 0;
}

.empty-state {
    padding: 32px 16px;
    text-align: center;
    color: var(--text-muted);
    font-size: 0.9rem;
}

@media (max-width: 991.98px) {
    .docs-table { min-width: 560px; }
}

@media (max-width: 575.98px) {
    .form-section { padding: 18px; }
    .docs-header { align-items: flex-start; }
}
</style>
