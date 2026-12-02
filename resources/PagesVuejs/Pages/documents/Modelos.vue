<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';

const props = defineProps({
    modelos: { type: Array, default: () => [] },
    editando: { type: Object, default: null },
    form_types: { type: Array, default: () => [] },
    variant_options: { type: Object, default: () => ({}) },
    alvo: { type: Object, default: null },
    base_rota: { type: String, default: 'documentos.modelos' },
});

// Pessoal: documentos.modelos. Administrativo: admin.modelos com o usuário-alvo no primeiro parâmetro.
const url = (sufixo = '', params = []) => route(
    props.base_rota + (sufixo ? `.${sufixo}` : ''),
    props.alvo ? [props.alvo.id, ...params] : params
);

const upload = useForm({
    name: '',
    form_type: props.form_types[0]?.key ?? 'mdb_garantia',
    variant: 'limpo',
    file: null,
    files: [],
});

const edicao = useForm({
    name: props.editando?.name ?? '',
    active: Boolean(props.editando?.active ?? true),
    file: null,
    files: [],
});

const arrastando = ref(false);
const erroArquivo = ref('');
const filtroFerramenta = ref('');

const modelosFiltrados = computed(() =>
    filtroFerramenta.value
        ? props.modelos.filter((modelo) => modelo.form_type === filtroFerramenta.value)
        : props.modelos
);

const variantesSugeridas = computed(() => props.variant_options[upload.form_type] ?? []);

const enviarModelo = () => {
    upload.post(url('store'), { forceFormData: true, preserveScroll: true });
};

const salvarEdicao = () => {
    // O PHP não popula $_FILES em PUT; envia POST com _method=put para preservar os arquivos.
    edicao
        .transform((data) => ({ ...data, _method: 'put' }))
        .post(url('update', [props.editando.id]), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => router.visit(url()),
        });
};

const alternar = (modelo) => {
    router.post(url('toggle', [modelo.id]), {}, { preserveScroll: true });
};

const excluir = async (modelo) => {
    const Swal = window.Swal;
    const confirmado = Swal
        ? (await Swal.fire({
            title: 'Excluir modelo?',
            text: `"${modelo.name}" será desativado; o arquivo físico permanece como backup.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Excluir',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#003366',
        })).isConfirmed
        : window.confirm(`Excluir o modelo "${modelo.name}"?`);

    if (confirmado) {
        router.delete(url('destroy', [modelo.id]), { preserveScroll: true });
    }
};

const aoSelecionarArquivo = (event, formulario) => {
    const arquivo = event.target.files?.[0] ?? null;
    formulario.file = arquivo;
    erroArquivo.value = '';
    if (arquivo && formulario === upload && !formulario.name) {
        formulario.name = arquivo.name.replace(/\.(docx|dotx)$/i, '');
    }
};

const aoSelecionarArquivos = (event, formulario) => {
    formulario.files = Array.from(event.target.files || []);
    erroArquivo.value = '';
};

const removerArquivo = (arquivo) => {
    router.delete(url('arquivos.destroy', [props.editando.id, arquivo.id]), {
        preserveScroll: true,
    });
};

const aoSoltar = (event) => {
    arrastando.value = false;
    const arquivos = Array.from(event.dataTransfer?.files ?? []);
    if (!arquivos.length) return;

    if (arquivos.some((arquivo) => !/\.(docx|dotx)$/i.test(arquivo.name))) {
        erroArquivo.value = 'Use apenas arquivos .docx ou .dotx.';
        return;
    }

    upload.file = arquivos[0];
    upload.files = arquivos.slice(1);
    erroArquivo.value = '';
    if (!upload.name) {
        upload.name = arquivos[0].name.replace(/\.(docx|dotx)$/i, '');
    }
};
</script>

<template>
<Head title="Modelos de documentos" />
<div class="docs-page indexpage">
    <LayoutIndexPages>
        <div class="container-fluid py-4">
            <header class="docs-header">
                <div>
                    <p class="docs-eyebrow">{{ alvo ? 'Administração' : 'Documentos' }}</p>
                    <h1 class="docs-title mb-1">{{ alvo ? `Modelos de ${alvo.name}` : 'Modelos' }}</h1>
                    <p class="docs-subtitle mb-0">
                        {{ alvo
                            ? `${alvo.email} — você está enviando e editando modelos em nome deste usuário.`
                            : 'Envie novos modelos .docx, vincule à ferramenta e controle quais estão ativos.' }}
                    </p>
                </div>
                <div class="docs-actions">
                    <Link v-if="alvo" :href="route('admin.usuarios.index')" class="btn-docs">Voltar aos usuários</Link>
                    <Link v-else :href="route('documentos.historico')" class="btn-docs">Voltar ao histórico</Link>
                </div>
            </header>

            <div class="row g-4">
                <div class="col-lg-5">
                    <form v-if="!editando" class="docs-card glass-panel" @submit.prevent="enviarModelo">
                        <div class="form-section">
                            <div class="section-head">
                                <span class="section-index">01</span>
                                <div>
                                    <h2>Enviar modelo</h2>
                                    <p>Arraste um ou vários .docx para o mesmo modelo.</p>
                                </div>
                            </div>

                            <div
                                class="drop-zone"
                                :class="{ 'drop-zone--active': arrastando }"
                                @dragover.prevent="arrastando = true"
                                @dragleave.prevent="arrastando = false"
                                @drop.prevent="aoSoltar"
                            >
                                <span class="material-symbols-outlined" aria-hidden="true">upload_file</span>
                                <p class="drop-zone-title">
                                    {{ upload.file ? `${upload.file.name}${upload.files.length ? ` + ${upload.files.length} outro(s)` : ''}` : 'Solte os documentos aqui' }}
                                </p>
                                <p class="drop-zone-hint">ou selecione um ou vários arquivos .docx / .dotx</p>
                                <label for="arquivoModelo" class="btn-docs drop-zone-button">Selecionar arquivo</label>
                                <input
                                    id="arquivoModelo"
                                    class="visually-hidden"
                                    type="file"
                                    accept=".docx,.dotx"
                                    :class="{ 'is-invalid': upload.errors.file }"
                                    @change="aoSelecionarArquivo($event, upload)"
                                >
                            </div>
                            <div class="mt-3">
                                <label for="arquivosExtras" class="form-label">Outros arquivos do modelo (opcional)</label>
                                <input id="arquivosExtras" type="file" accept=".docx,.dotx" multiple class="form-control"
                                       @change="aoSelecionarArquivos($event, upload)">
                                <small class="form-text">Todos serão preenchidos juntos ao gerar os documentos.</small>
                            </div>
                            <div v-if="erroArquivo || upload.errors.file" class="docs-alert docs-alert--error mt-3" role="alert">
                                {{ erroArquivo || upload.errors.file }}
                            </div>

                            <div class="mt-3">
                                <label for="nomeModelo" class="form-label">Nome</label>
                                <input id="nomeModelo" v-model="upload.name" type="text" class="form-control" required :class="{ 'is-invalid': upload.errors.name }">
                                <div class="invalid-feedback">{{ upload.errors.name }}</div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-6">
                                    <label for="formTipo" class="form-label">Ferramenta</label>
                                    <select id="formTipo" v-model="upload.form_type" class="form-select">
                                        <option v-for="tipo in form_types" :key="tipo.key" :value="tipo.key">{{ tipo.title }}</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label for="variant" class="form-label">Variante</label>
                                    <input
                                        id="variant"
                                        v-model="upload.variant"
                                        type="text"
                                        list="variant-options"
                                        class="form-control"
                                        autocomplete="off"
                                        maxlength="60"
                                        required
                                    >
                                    <datalist id="variant-options">
                                        <option v-for="variante in variantesSugeridas" :key="variante" :value="variante"></option>
                                    </datalist>
                                    <small class="form-text">Escolha uma variante existente ou digite uma nova.</small>
                                </div>
                            </div>
                            <small class="form-text">Use marcadores ${nomeProdutor}, ${cpf}, etc.</small>
                            <div class="docs-actions mt-3">
                                <button type="submit" class="btn-docs btn-docs--primary" :disabled="upload.processing">Enviar modelo</button>
                            </div>
                        </div>
                    </form>

                    <form v-else class="docs-card glass-panel" @submit.prevent="salvarEdicao">
                        <div class="form-section">
                            <div class="section-head">
                                <span class="section-index">01</span>
                                <div>
                                    <h2>Editar {{ editando.name }}</h2>
                                    <p>Altere o nome, o status ou substitua o arquivo.</p>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="nomeEdicao" class="form-label">Nome</label>
                                <input id="nomeEdicao" v-model="edicao.name" type="text" class="form-control" required>
                            </div>
                            <div class="form-check mb-3">
                                <input id="ativoEdicao" v-model="edicao.active" type="checkbox" class="form-check-input">
                                <label for="ativoEdicao" class="form-check-label">Modelo ativo</label>
                            </div>
                            <div v-if="editando.files?.length" class="model-files">
                                <p class="form-label">Arquivos do modelo</p>
                                <div v-for="arquivo in editando.files" :key="arquivo.id" class="model-file-row">
                                    <span class="text-break">{{ arquivo.original_name }}</span>
                                    <button type="button" class="btn-docs btn-docs--sm btn-docs--danger" @click="removerArquivo(arquivo)">Remover</button>
                                </div>
                            </div>
                            <label for="arquivoEdicao" class="form-label">Substituir arquivo principal (opcional)</label>
                            <input id="arquivoEdicao" type="file" accept=".docx,.dotx" class="form-control"
                                   @change="aoSelecionarArquivo($event, edicao)">
                            <label for="arquivosEdicao" class="form-label mt-3">Adicionar arquivos ao modelo</label>
                            <input id="arquivosEdicao" type="file" accept=".docx,.dotx" multiple class="form-control"
                                   @change="aoSelecionarArquivos($event, edicao)">
                            <div class="docs-actions mt-3">
                                <Link :href="url()" class="btn-docs">Cancelar</Link>
                                <button type="submit" class="btn-docs btn-docs--primary" :disabled="edicao.processing">Salvar</button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="col-lg-7">
                    <section class="docs-card glass-panel">
                        <div class="form-section">
                            <div class="section-head">
                                <span class="section-index">02</span>
                                <div>
                                    <h2>Modelos cadastrados ({{ modelos.length }})</h2>
                                    <p>Filtre por ferramenta para gerenciar rapidamente.</p>
                                </div>
                            </div>
                            <div class="filtros">
                                <button type="button" class="filtro-chip" :class="{ 'filtro-chip--active': filtroFerramenta === '' }" @click="filtroFerramenta = ''">Todos</button>
                                <button v-for="tipo in form_types" :key="tipo.key" type="button" class="filtro-chip"
                                        :class="{ 'filtro-chip--active': filtroFerramenta === tipo.key }"
                                        @click="filtroFerramenta = tipo.key">
                                    {{ tipo.title }}
                                </button>
                            </div>
                            <div class="table-responsive mt-3">
                                <table class="table docs-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Nome</th>
                                            <th>Arquivos</th>
                                            <th>Ferramenta</th>
                                            <th>Tags</th>
                                            <th>Status</th>
                                            <th class="text-end">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="modelo in modelosFiltrados" :key="modelo.id">
                                            <td class="fw-semibold text-break">{{ modelo.name }}</td>
                                            <td><span class="badge-docs">{{ modelo.files?.length ?? 1 }}</span></td>
                                            <td><span class="badge-docs badge-docs--garantia">{{ modelo.form_type }} / {{ modelo.variant }}</span></td>
                                            <td><small class="text-muted">{{ (modelo.tags || []).join(', ') || '—' }}</small></td>
                                            <td>
                                                <span class="badge-docs" :class="modelo.active ? 'badge-docs--garantia' : ''">
                                                    {{ modelo.active ? 'Ativo' : 'Inativo' }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="docs-actions justify-content-end">
                                                    <Link :href="url('editar', [modelo.id])" class="btn-docs btn-docs--sm">Editar</Link>
                                                    <button type="button" class="btn-docs btn-docs--sm" @click="alternar(modelo)">
                                                        {{ modelo.active ? 'Desativar' : 'Ativar' }}
                                                    </button>
                                                    <button type="button" class="btn-docs btn-docs--sm btn-docs--danger" @click="excluir(modelo)">Excluir</button>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr v-if="!modelosFiltrados.length">
                                            <td colspan="6">
                                                <div class="empty-state">Nenhum modelo encontrado para este filtro.</div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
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

.docs-subtitle,
.text-muted {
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

.btn-docs:focus-visible,
.filtro-chip:focus-visible {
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
    cursor: wait;
    transform: none;
}

.btn-docs--sm {
    min-height: 36px;
    padding: 0 12px;
    font-size: 0.8125rem;
}

.btn-docs--danger {
    color: var(--error);
    border-color: var(--error);
}

.docs-alert {
    padding: 12px 16px;
    border: 1px solid var(--border);
    border-left: 3px solid var(--error);
    border-radius: 10px;
    background: var(--surface-glass);
    color: var(--error);
    font-size: 0.875rem;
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

.drop-zone {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 28px 16px;
    border: 1px dashed var(--border);
    border-radius: 14px;
    background: var(--surface-glass);
    text-align: center;
    transition: border-color 160ms ease, background 160ms ease;
}

.drop-zone--active {
    border-color: var(--accent-strong);
    background: var(--surface-raised);
}

.drop-zone .material-symbols-outlined {
    color: var(--accent-strong);
    font-size: 32px;
}

.drop-zone-title {
    margin: 0;
    color: var(--text);
    font-size: 0.9375rem;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.drop-zone-hint {
    margin: 0 0 6px;
    color: var(--text-muted);
    font-size: 0.8125rem;
}

.drop-zone-button {
    min-height: 36px;
    font-size: 0.8125rem;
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

.form-check-label {
    color: var(--text-muted);
    font-size: 0.875rem;
}

.form-check-input:checked {
    background-color: var(--accent);
    border-color: var(--accent);
}

.form-text {
    display: block;
    margin-top: 6px;
    color: var(--text-muted);
    font-size: 0.8125rem;
}

.filtros {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.filtro-chip {
    min-height: 32px;
    padding: 0 12px;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: transparent;
    color: var(--text-muted);
    font-size: 0.8125rem;
    font-weight: 600;
    cursor: pointer;
}

.filtro-chip--active {
    border-color: var(--accent);
    background: var(--surface-glass);
    color: var(--accent-strong);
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

.docs-table th:first-child,
.docs-table td:first-child {
    min-width: 140px;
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

.badge-docs--garantia {
    color: var(--accent-strong);
}

.model-files {
    margin-bottom: 16px;
}

.model-file-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 0;
    border-bottom: 1px solid var(--border);
    color: var(--text);
    font-size: 0.875rem;
}

.empty-state {
    padding: 32px 16px;
    text-align: center;
    color: var(--text-muted);
    font-size: 0.9rem;
}

@media (max-width: 991.98px) {
    .docs-table { min-width: 640px; }
}

@media (max-width: 575.98px) {
    .form-section { padding: 18px; }
    .docs-header { align-items: flex-start; }
}
</style>
