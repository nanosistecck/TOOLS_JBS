<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    busca: { type: String, default: '' },
    tipo: { type: String, default: '' },
    submissoes: { type: Object, default: () => ({ data: [] }) },
    status: { type: String, default: '' },
    totalRegistros: { type: Number, default: 0 },
    canManage: { type: Boolean, default: false },
});

const filtros = useForm({ busca: props.busca, tipo: props.tipo });

const buscar = () => {
    filtros.get(route('documentos.historico'), { preserveState: true, replace: true });
};

const limpar = () => {
    filtros.busca = '';
    filtros.tipo = '';
    buscar();
};

const formatarData = (valor) => {
    if (!valor) return '—';
    const data = new Date(valor.replace(' ', 'T'));
    return Number.isNaN(data.getTime())
        ? valor
        : data.toLocaleDateString('pt-BR') + ' ' + data.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
};

const rotuloTipo = (valor) => valor === 'conformidade' ? 'Conformidade' : 'Garantia';

const rotuloPaginacao = (label) => {
    if (label.includes('previous')) return '&laquo; Anterior';
    if (label.includes('next')) return 'Próxima &raquo;';
    return label;
};

const alvoExclusao = ref(null);
const formExclusao = useForm({});

const tituloExclusao = computed(() =>
    alvoExclusao.value?.todos ? 'Excluir todos os registros?' : 'Excluir registro?'
);

const mensagemExclusao = computed(() => {
    const alvo = alvoExclusao.value;
    if (!alvo) return '';
    if (alvo.todos) {
        return `Isso excluirá todos os ${alvo.total} registros do seu histórico e seus arquivos. Esta ação não pode ser desfeita.`;
    }
    return `O registro de "${alvo.nome}" e seus arquivos serão excluídos. Esta ação não pode ser desfeita.`;
});

const pedirExclusao = (submissao) => {
    alvoExclusao.value = { id: submissao.id, nome: submissao.producer_name };
};

const pedirExclusaoTodos = () => {
    alvoExclusao.value = { todos: true, total: props.totalRegistros };
};

const fecharModal = () => {
    if (!formExclusao.processing) {
        alvoExclusao.value = null;
    }
};

const confirmarExclusao = () => {
    const alvo = alvoExclusao.value;
    if (!alvo || formExclusao.processing) return;

    const url = alvo.todos
        ? route('documentos.destroyAll')
        : route('documentos.destroy', alvo.id);

    formExclusao.delete(url, {
        preserveScroll: true,
        onFinish: () => {
            alvoExclusao.value = null;
        },
    });
};
</script>

<template>
<Head title="Histórico de documentos" />
<div class="docs-page indexpage">
    <LayoutIndexPages>
        <div class="container-fluid py-4">
            <header class="docs-header">
                <div>
                    <p class="docs-eyebrow">Documentos</p>
                    <h1 class="docs-title mb-1">Histórico</h1>
                    <p class="docs-subtitle mb-0">Busque por produtor ou CPF e continue editando quando precisar.</p>
                </div>
                <div class="docs-actions">
                    <Link :href="route('editarword.page')" class="btn-docs btn-docs--primary">Novo documento</Link>
                    <Link :href="route('conformidade.index')" class="btn-docs">Conformidade</Link>
                    <Link v-if="canManage" :href="route('documentos.modelos')" class="btn-docs">Modelos</Link>
                    <button
                        type="button"
                        class="btn-docs btn-docs--danger-outline"
                        :disabled="!totalRegistros || formExclusao.processing"
                        @click="pedirExclusaoTodos"
                    >
                        <span class="material-symbols-outlined btn-icon" aria-hidden="true">delete_sweep</span>
                        Excluir todos
                    </button>
                </div>
            </header>

            <div v-if="status" class="docs-alert" role="status" aria-live="polite">
                <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                <span>{{ status }}</span>
            </div>

            <form class="docs-card glass-panel docs-filter" @submit.prevent="buscar">
                <div class="form-section">
                    <div class="section-head">
                        <span class="section-index">01</span>
                        <div>
                            <h2>Filtros</h2>
                            <p>Refine a lista por produtor, CPF ou tipo de documento.</p>
                        </div>
                    </div>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-7">
                            <label for="busca" class="form-label">Nome do produtor ou CPF</label>
                            <input id="busca" v-model="filtros.busca" type="search" class="form-control" placeholder="Ex.: JOÃO SILVA ou 12345678900">
                        </div>
                        <div class="col-md-3">
                            <label for="tipo" class="form-label">Tipo</label>
                            <select id="tipo" v-model="filtros.tipo" class="form-select">
                                <option value="">Todos</option>
                                <option value="mdb_garantia">Garantia</option>
                                <option value="conformidade">Conformidade</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn-docs btn-docs--primary flex-fill">Buscar</button>
                            <button type="button" class="btn-docs" @click="limpar" aria-label="Limpar filtros">Limpar</button>
                        </div>
                    </div>
                </div>
            </form>

            <div class="docs-card glass-panel docs-list">
                <div class="form-section">
                    <div class="section-head">
                        <span class="section-index">02</span>
                        <div>
                            <h2>Registros</h2>
                            <p>Documentos gerados recentemente.</p>
                        </div>
                        <span class="count-badge">{{ submissoes.total ?? submissoes.data?.length ?? 0 }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table docs-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Produtor</th>
                                    <th scope="col">Propriedade</th>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Data</th>
                                    <th scope="col">Arquivos</th>
                                    <th scope="col" class="text-end">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="submissao in submissoes.data" :key="submissao.id">
                                    <td class="fw-semibold">{{ submissao.producer_name }}</td>
                                    <td>{{ submissao.property_label ?? '—' }}</td>
                                    <td>
                                        <span class="badge-docs" :class="submissao.form_type === 'conformidade' ? 'badge-docs--conformidade' : 'badge-docs--garantia'">
                                            {{ rotuloTipo(submissao.form_type) }}
                                        </span>
                                    </td>
                                    <td>{{ formatarData(submissao.created_at) }}</td>
                                    <td>{{ submissao.files?.length ?? 0 }}</td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                                            <Link :href="route('documentos.editar', submissao.id)" class="btn-docs btn-docs--sm">Continuar editando</Link>
                                            <Link :href="route('documentos.detalhes', submissao.id)" class="btn-docs btn-docs--sm btn-docs--link">Detalhes</Link>
                                            <button
                                                type="button"
                                                class="btn-docs btn-docs--sm btn-docs--danger-outline"
                                                :disabled="formExclusao.processing"
                                                :aria-label="`Excluir registro de ${submissao.producer_name}`"
                                                @click="pedirExclusao(submissao)"
                                            >
                                                <span class="material-symbols-outlined btn-icon" aria-hidden="true">delete</span>
                                                Excluir
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="!submissoes.data?.length">
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <span class="material-symbols-outlined" aria-hidden="true">description</span>
                                            <p>Nenhum documento encontrado. Gere um documento ou ajuste a busca.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div v-if="submissoes.links?.length > 1" class="docs-footer">
                    <span class="docs-footer-note">Use a paginação para navegar pelos registros.</span>
                    <div class="pagination-docs">
                        <Link v-for="(link, index) in submissoes.links" :key="index" :href="link.url || '#'"
                              class="btn-docs btn-docs--sm"
                              :class="link.active ? 'btn-docs--primary' : ''"
                              v-html="rotuloPaginacao(link.label)" />
                    </div>
                </div>
            </div>
        </div>
    </LayoutIndexPages>

    <ConfirmDialog
        :open="!!alvoExclusao"
        :title="tituloExclusao"
        :message="mensagemExclusao"
        confirm-label="Excluir"
        cancel-label="Cancelar"
        :busy="formExclusao.processing"
        @close="fecharModal"
        @confirm="confirmarExclusao"
    />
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

.docs-actions,
.pagination-docs {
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

.btn-docs--sm {
    min-height: 36px;
    padding: 0 12px;
    font-size: 0.8125rem;
}

.btn-docs--link {
    border-color: transparent;
    color: var(--accent-strong);
}

.btn-docs--danger-outline {
    border-color: var(--error);
    color: var(--error);
}

.btn-docs--danger-outline:hover:not(:disabled) {
    background: var(--error);
    border-color: var(--error);
    color: var(--on-accent);
}

.btn-docs:disabled {
    opacity: 0.55;
    cursor: not-allowed;
    transform: none;
}

.btn-icon {
    font-size: 18px;
    line-height: 1;
}

.docs-alert {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    padding: 12px 16px;
    border: 1px solid var(--border);
    border-left: 3px solid var(--accent-strong);
    border-radius: 10px;
    background: var(--surface-glass);
    color: var(--text);
    font-size: 0.875rem;
}

.docs-alert .material-symbols-outlined {
    color: var(--accent-strong);
    font-size: 20px;
}

.docs-filter,
.docs-list {
    overflow: hidden;
    border-radius: calc(var(--radius) + 4px);
}

.docs-filter {
    margin-bottom: 24px;
}

.form-section {
    padding: 24px;
    border-bottom: 1px solid var(--border);
}

.docs-list .form-section {
    border-bottom: 0;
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
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 10px;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--surface-glass);
    color: var(--text-muted);
    font-size: 0.8125rem;
    font-weight: 700;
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

.form-control::placeholder {
    color: var(--text-muted);
    opacity: 0.75;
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
    border-color: var(--border);
}

.docs-table th,
.docs-table td {
    background: transparent;
}

.docs-table th {
    padding: 12px 16px;
    border-bottom-color: var(--border);
    color: var(--text-muted);
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    white-space: nowrap;
}

.docs-table td {
    padding: 14px 16px;
    border-bottom-color: var(--border);
    font-size: 0.9rem;
}

.docs-table tbody tr:last-child td {
    border-bottom: 0;
}

.docs-table tbody tr:hover {
    background: var(--surface-glass);
}

.badge-docs {
    display: inline-flex;
    align-items: center;
    min-height: 24px;
    padding: 0 10px;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--surface-glass);
    font-size: 0.75rem;
    font-weight: 700;
}

.badge-docs--garantia {
    color: var(--accent-strong);
}

.badge-docs--conformidade {
    color: var(--nav-active);
}

.empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 40px 16px;
    color: var(--text-muted);
}

.empty-state p {
    margin: 0;
    font-size: 0.9rem;
}

.empty-state .material-symbols-outlined {
    font-size: 32px;
}

.docs-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 20px 24px;
    border-top: 1px solid var(--border);
    background: var(--surface-glass);
}

.docs-footer-note {
    color: var(--text-muted);
    font-size: 0.8125rem;
}

@media (max-width: 991.98px) {
    .docs-table {
        min-width: 720px;
    }
}

@media (max-width: 575.98px) {
    .form-section,
    .docs-footer {
        padding: 18px;
    }

    .docs-header {
        align-items: flex-start;
    }
}
</style>
