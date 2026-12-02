<script setup>
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    usuarios: { type: Object, default: () => ({ data: [], links: [] }) },
    busca: { type: String, default: '' },
});

const filtros = useForm({ busca: props.busca });

const buscar = () => {
    filtros.get(route('admin.usuarios.index'), { preserveState: true, replace: true });
};

const limpar = () => {
    filtros.busca = '';
    buscar();
};

const rotuloPaginacao = (label) => {
    if (label.includes('previous')) return '&laquo; Anterior';
    if (label.includes('next')) return 'Próxima &raquo;';
    return label;
};
</script>

<template>
<Head title="Administração — usuários" />
<div class="docs-page indexpage">
    <LayoutIndexPages>
        <div class="container-fluid py-4">
            <header class="docs-header">
                <div>
                    <p class="docs-eyebrow">Administração</p>
                    <h1 class="docs-title mb-1">Usuários</h1>
                    <p class="docs-subtitle mb-0">Escolha um usuário para gerenciar os modelos de documentos dele.</p>
                </div>
                <div class="docs-actions">
                    <Link :href="route('documentos.modelos')" class="btn-docs">Meus modelos</Link>
                </div>
            </header>

            <form class="docs-card glass-panel docs-filter" @submit.prevent="buscar">
                <div class="form-section">
                    <div class="section-head">
                        <span class="section-index">01</span>
                        <div>
                            <h2>Buscar usuário</h2>
                            <p>Filtre por nome ou email.</p>
                        </div>
                    </div>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-8">
                            <label for="busca" class="form-label">Nome ou email</label>
                            <input
                                id="busca"
                                v-model="filtros.busca"
                                type="search"
                                class="form-control"
                                placeholder="Ex.: Ana Silva ou ana@exemplo.com"
                            >
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn-docs btn-docs--primary flex-fill">Buscar</button>
                            <button type="button" class="btn-docs" @click="limpar">Limpar</button>
                        </div>
                    </div>
                </div>
            </form>

            <section class="docs-card glass-panel docs-list">
                <div class="form-section">
                    <div class="section-head">
                        <span class="section-index">02</span>
                        <div>
                            <h2>Usuários cadastrados</h2>
                            <p>O selo “Master” indica o dono do sistema.</p>
                        </div>
                        <span class="count-badge">{{ usuarios.total ?? usuarios.data?.length ?? 0 }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table docs-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Nome</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Modelos</th>
                                    <th scope="col">Perfil</th>
                                    <th scope="col" class="text-end">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="usuario in usuarios.data" :key="usuario.id">
                                    <td class="fw-semibold">{{ usuario.name }}</td>
                                    <td class="text-break">{{ usuario.email }}</td>
                                    <td><span class="badge-docs">{{ usuario.document_templates_count ?? 0 }}</span></td>
                                    <td>
                                        <span class="badge-docs" :class="usuario.is_master ? 'badge-docs--master' : ''">
                                            {{ usuario.is_master ? 'Master' : 'Usuário' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="docs-actions justify-content-end">
                                            <Link :href="route('admin.modelos', usuario.id)" class="btn-docs btn-docs--sm btn-docs--primary">
                                                Gerenciar modelos
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="!usuarios.data?.length">
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <span class="material-symbols-outlined" aria-hidden="true">group_off</span>
                                            <p>Nenhum usuário encontrado para esta busca.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div v-if="usuarios.links?.length > 3" class="docs-footer">
                    <div class="pagination-docs">
                        <Link
                            v-for="(link, index) in usuarios.links"
                            :key="index"
                            :href="link.url || '#'"
                            class="btn-docs btn-docs--sm"
                            :class="link.active ? 'btn-docs--primary' : ''"
                            v-html="rotuloPaginacao(link.label)"
                        />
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

.docs-filter {
    margin-bottom: 24px;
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

.btn-docs--sm {
    min-height: 36px;
    padding: 0 12px;
    font-size: 0.8125rem;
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

.section-head p {
    margin: 2px 0 0;
    font-size: 0.8125rem;
    color: var(--text-muted);
}

.count-badge {
    margin-left: auto;
    padding: 2px 10px;
    border: 1px solid var(--border);
    border-radius: 999px;
    color: var(--text-muted);
    font-size: 0.75rem;
    font-weight: 700;
}

.form-label {
    margin-bottom: 6px;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text);
}

.form-control {
    min-height: 44px;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: var(--surface-raised);
    color: var(--text);
    font-size: 0.9rem;
}

.form-control:focus {
    border-color: var(--accent-strong);
    box-shadow: 0 0 0 3px var(--surface-glass);
    color: var(--text);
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
    padding: 12px 14px;
    border-bottom-color: var(--border);
    vertical-align: middle;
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

.badge-docs {
    display: inline-flex;
    align-items: center;
    min-height: 24px;
    padding: 0 10px;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--surface-glass);
    color: var(--text-muted);
    font-size: 0.75rem;
    font-weight: 700;
}

.badge-docs--master {
    color: var(--accent-strong);
    border-color: var(--accent-strong);
}

.empty-state {
    padding: 32px 16px;
    text-align: center;
    color: var(--text-muted);
    font-size: 0.9rem;
}

.empty-state .material-symbols-outlined {
    font-size: 32px;
}

.docs-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
    padding: 16px 24px;
    border-top: 1px solid var(--border);
}

.pagination-docs {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

@media (max-width: 991.98px) {
    .docs-table { min-width: 640px; }
}

@media (max-width: 575.98px) {
    .form-section { padding: 18px; }
    .docs-header { align-items: flex-start; }
}
</style>
