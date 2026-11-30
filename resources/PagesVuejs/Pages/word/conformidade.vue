<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    UserId: Number,
    RotaPost: { type: String, default: 'conformidade.gerar' },
    form_type: { type: String, default: 'conformidade' },
    form: { type: Object, default: () => ({}) },
    edicao: { type: Object, default: null },
    produtores: { type: Array, default: () => [] },
    propriedades: { type: Array, default: () => [] },
    modelos: { type: Array, default: () => [] },
});

const getHoje = () => {
    const hoje = new Date();
    const dia = String(hoje.getDate()).padStart(2, '0');
    const mes = String(hoje.getMonth() + 1).padStart(2, '0');
    return `${hoje.getFullYear()}-${mes}-${dia}`;
};

const raw = props.edicao?.raw_data ?? {};
const form = useForm({
    produtor_id: props.edicao?.produtor_id ?? raw.produtor_id ?? null,
    propriedade_id: props.edicao?.propriedade_id ?? raw.propriedade_id ?? null,
    gta: raw.gta ?? '',
    cpf: raw.cpf ?? '',
    nomeProdutor: raw.nomeProdutor ?? '',
    nomeFazenda: raw.nomeFazenda ?? '',
    municipio: raw.municipio ?? '',
    dataAtual: raw.dataAtual ?? getHoje(),
    modelo: raw.modelo ?? 'padrao',
    modelo_id: raw.modelo_id ?? null,
    source_submission_id: props.edicao?.id ?? null,
});

const erro = ref(null);

const enviar = () => {
    erro.value = null;
    form.post(route(props.RotaPost), {
        preserveScroll: true,
        onError: () => {
            erro.value = 'Verifique os campos destacados e tente novamente.';
        },
    });
};

const sugestoesProdutoresVisiveis = ref(false);
const normalizarNome = (valor) => String(valor ?? '').trim().toLocaleUpperCase('pt-BR');

const produtorResolvido = computed(() => {
    if (form.produtor_id) {
        return props.produtores.find((p) => p.id === form.produtor_id) ?? null;
    }
    const digitado = normalizarNome(form.nomeProdutor);
    if (!digitado) return null;

    return props.produtores.find((p) => normalizarNome(p.name) === digitado) ?? null;
});

const sugestoesProdutores = computed(() => {
    const digitado = normalizarNome(form.nomeProdutor);
    return props.produtores.filter((p) => !digitado || normalizarNome(p.name).includes(digitado));
});

const propriedadesDisponiveis = computed(() => {
    const produtor = produtorResolvido.value;
    if (!produtor) return [];

    return props.propriedades.filter((p) => p.producer_id === produtor.id);
});

const selecionarProdutor = (produtor) => {
    form.produtor_id = produtor.id;
    form.nomeProdutor = produtor.name;
    form.cpf = produtor.cpf ?? '';
    sugestoesProdutoresVisiveis.value = false;

    if (!propriedadesDisponiveis.value.some((p) => p.id === form.propriedade_id)) {
        form.propriedade_id = null;
    }
};

const aoPerderFocoProdutor = () => {
    setTimeout(() => {
        sugestoesProdutoresVisiveis.value = false;
    }, 150);
};

const sugestoesPropriedadesVisiveis = ref(false);

const sugestoesPropriedades = computed(() => {
    const digitado = normalizarNome(form.nomeFazenda);
    const produtor = produtorResolvido.value;

    // Produtor novo ainda não tem fazenda cadastrada: nunca sugira terras de outros produtores.
    if (!produtor) return [];

    return props.propriedades.filter((propriedade) =>
        (!digitado || normalizarNome(propriedade.name).includes(digitado)) &&
        propriedade.producer_id === produtor.id
    );
});

const selecionarPropriedade = (propriedade) => {
    form.propriedade_id = propriedade.id;
    form.nomeFazenda = propriedade.name;
    form.municipio = propriedade.municipio ?? '';
    sugestoesPropriedadesVisiveis.value = false;
};

const aoPerderFocoPropriedade = () => {
    setTimeout(() => {
        sugestoesPropriedadesVisiveis.value = false;
    }, 150);
};

watch(() => form.produtor_id, (id) => {
    if (!id) return;
    selecionarProdutor(props.produtores.find((p) => p.id === id));
});

watch(() => form.nomeProdutor, (nome) => {
    if (!form.produtor_id) return;
    const selecionado = props.produtores.find((p) => p.id === form.produtor_id);
    if (selecionado && normalizarNome(selecionado.name) !== normalizarNome(nome)) {
        form.produtor_id = null;
        form.propriedade_id = null;
    }
});

watch(() => form.nomeFazenda, (nome) => {
    if (!form.propriedade_id) return;
    const selecionada = props.propriedades.find((p) => p.id === form.propriedade_id);
    if (selecionada && normalizarNome(selecionada.name) !== normalizarNome(nome)) {
        form.propriedade_id = null;
    }
});

watch(() => form.modelo_id, (id) => {
    const modelo = props.modelos.find((item) => item.id === id);
    if (modelo) {
        form.modelo = modelo.variant;
    }
});

watch(() => form.propriedade_id, (id) => {
    if (!id) return;
    const propriedade = props.propriedades.find((p) => p.id === id);
    if (!propriedade) return;
    form.nomeFazenda = propriedade.name;
    form.municipio = propriedade.municipio ?? '';
});
</script>

<template>
<Head title="Declaração de conformidade" />
<div class="docs-page indexpage">
    <LayoutIndexPages>
        <div class="container-fluid py-4">
            <header class="docs-header">
                <div>
                    <p class="docs-eyebrow">Documentos</p>
                    <h1 class="docs-title mb-1">Conformidade</h1>
                    <p class="docs-subtitle mb-0">Declaração de não conformidade com brucelose.</p>
                </div>
                <div class="docs-actions">
                    <Link :href="route('documentos.historico')" class="btn-docs">Histórico</Link>
                    <Link v-if="edicao" :href="route('conformidade.index')" class="btn-docs btn-docs--muted">Novo documento</Link>
                </div>
            </header>

            <div v-if="edicao" class="docs-alert docs-alert--info" role="status">
                Editando a partir da submissão #{{ edicao.id }}. Ao enviar, um novo registro será criado.
            </div>
            <div v-if="erro" class="docs-alert docs-alert--error" role="alert">{{ erro }}</div>

            <form class="docs-card glass-panel" @submit.prevent="enviar">
                <input type="hidden" name="source_submission_id" v-model="form.source_submission_id">

                <section class="form-section">
                    <div class="section-head">
                        <span class="section-index">01</span>
                        <div>
                            <h2>Identificação</h2>
                            <p>GTA e dados da propriedade; novos cadastros são criados automaticamente.</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="gta" class="form-label">GTA / Série</label>
                            <textarea id="gta" v-model="form.gta" required class="form-control" rows="2" placeholder="Ex.: 123456-N" :class="{ 'is-invalid': form.errors.gta }"></textarea>
                            <div class="invalid-feedback">{{ form.errors.gta }}</div>
                        </div>
                        <div class="col-md-6">
                            <label for="nomeProdutor" class="form-label">Nome do produtor</label>
                            <div class="autocomplete">
                                <input id="nomeProdutor" v-model="form.nomeProdutor" required type="text" class="form-control"
                                       placeholder="Digite ou selecione o produtor" autocomplete="off"
                                       @focus="sugestoesProdutoresVisiveis = true"
                                       @blur="aoPerderFocoProdutor"
                                       :class="{ 'is-invalid': form.errors.nomeProdutor }">
                                <div v-if="sugestoesProdutoresVisiveis && sugestoesProdutores.length" class="suggestions" role="listbox">
                                    <button v-for="produtor in sugestoesProdutores" :key="produtor.id" type="button"
                                            class="suggestion" role="option" @mousedown.prevent="selecionarProdutor(produtor)">
                                        {{ produtor.name }}
                                    </button>
                                </div>
                            </div>
                            <div class="invalid-feedback">{{ form.errors.nomeProdutor }}</div>
                        </div>
                        <div class="col-md-6">
                            <label for="cpf" class="form-label">CPF</label>
                            <input id="cpf" v-model="form.cpf" type="text" class="form-control" placeholder="CPF" :class="{ 'is-invalid': form.errors.cpf }">
                            <div class="invalid-feedback">{{ form.errors.cpf }}</div>
                        </div>
                        <div class="col-md-6">
                            <label for="nomeFazenda" class="form-label">Nome da fazenda</label>
                            <div class="autocomplete">
                                <input id="nomeFazenda" v-model="form.nomeFazenda" required type="text" class="form-control"
                                       placeholder="Digite ou selecione a propriedade" autocomplete="off"
                                       @focus="sugestoesPropriedadesVisiveis = true"
                                       @blur="aoPerderFocoPropriedade"
                                       :class="{ 'is-invalid': form.errors.nomeFazenda }">
                                <div v-if="sugestoesPropriedadesVisiveis && sugestoesPropriedades.length" class="suggestions" role="listbox">
                                    <button v-for="propriedade in sugestoesPropriedades" :key="propriedade.id" type="button"
                                            class="suggestion" role="option" @mousedown.prevent="selecionarPropriedade(propriedade)">
                                        {{ propriedade.name }}
                                    </button>
                                </div>
                            </div>
                            <div class="invalid-feedback">{{ form.errors.nomeFazenda }}</div>
                        </div>
                        <div class="col-md-6">
                            <label for="municipio" class="form-label">Município da propriedade</label>
                            <input id="municipio" v-model="form.municipio" required type="text" class="form-control" placeholder="Município" :class="{ 'is-invalid': form.errors.municipio }">
                            <div class="invalid-feedback">{{ form.errors.municipio }}</div>
                        </div>
                    </div>
                </section>

                <section class="form-section">
                    <div class="section-head">
                        <span class="section-index">02</span>
                        <div>
                            <h2>Emissão</h2>
                            <p>Data de referência da declaração.</p>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="dataAtual" class="form-label">Data atual</label>
                            <input id="dataAtual" v-model="form.dataAtual" required type="date" class="form-control" :class="{ 'is-invalid': form.errors.dataAtual }">
                            <div class="invalid-feedback">{{ form.errors.dataAtual }}</div>
                        </div>
                        <div class="col-md-6">
                            <label for="modelo" class="form-label">Modelo</label>
                            <select class="form-select" v-model="form.modelo_id" id="modelo">
                                <option :value="null">Selecione um modelo</option>
                                <option v-for="modelo in modelos" :key="modelo.id" :value="modelo.id">
                                    {{ modelo.name }} ({{ modelo.variant }})
                                </option>
                            </select>
                        </div>
                    </div>
                </section>

                <footer class="docs-footer">
                    <span class="docs-footer-note">A declaração será gerada em Word (.docx).</span>
                    <button type="submit" class="btn-docs btn-docs--primary" :disabled="form.processing">
                        {{ form.processing ? 'Gerando…' : 'Gerar declaração' }}
                    </button>
                </footer>
            </form>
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
    padding: 0 24px;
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
    border-bottom: 1px solid var(--border);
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

textarea.form-control {
    min-height: 76px;
    resize: vertical;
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

.form-control.is-invalid,
.form-select.is-invalid {
    border-color: var(--error);
}

.invalid-feedback {
    color: var(--error);
    font-size: 0.8125rem;
}

.docs-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 20px 24px;
    background: var(--surface-glass);
}

.docs-footer-note {
    color: var(--text-muted);
    font-size: 0.8125rem;
}

.autocomplete {
    position: relative;
}

.suggestions {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    z-index: 20;
    max-height: 220px;
    overflow: auto;
    padding: 6px;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: var(--surface-raised);
    box-shadow: var(--shadow);
}

.suggestion {
    display: block;
    width: 100%;
    padding: 10px 12px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--text);
    font-size: 0.875rem;
    text-align: left;
    cursor: pointer;
}

.suggestion:hover,
.suggestion:focus-visible {
    background: var(--surface-glass);
    outline: none;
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
