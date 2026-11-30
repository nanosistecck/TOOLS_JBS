<script setup>
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    submissao: { type: Object, required: true },
    arquivos: { type: Array, default: () => [] },
});

const rotuloTipo = (valor) => valor === 'conformidade' ? 'Declaração de conformidade' : 'Modelo B / Carta de Garantia';
</script>

<template>
<Head title="Detalhes da submissão" />
<div class="docs-page indexpage">
    <LayoutIndexPages>
        <div class="container-fluid py-4">
            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-4">
                <div>
                    <h1 class="docs-title mb-1">Submissão #{{ submissao.id }}</h1>
                    <p class="docs-subtitle mb-0">{{ rotuloTipo(submissao.form_type) }} — {{ submissao.producer_name }}</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <Link :href="route('documentos.historico')" class="btn btn-outline-secondary">Voltar ao histórico</Link>
                    <Link :href="route('documentos.editar', submissao.id)" class="btn btn-primary">Continuar editando</Link>
                </div>
            </div>

            <div v-if="submissao.source_submission_id" class="alert alert-info" role="status">
                Criada a partir da submissão #{{ submissao.source_submission_id }}.
            </div>

            <div class="row g-4">
                <div class="col-lg-6">
                    <section class="card docs-card h-100">
                        <div class="card-header fw-semibold">Dados enviados</div>
                        <div class="card-body">
                            <dl class="row mb-0">
                                <template v-for="(valor, chave) in submissao.raw_data" :key="chave">
                                    <dt class="col-sm-5">{{ chave }}</dt>
                                    <dd class="col-sm-7">{{ valor || '—' }}</dd>
                                </template>
                            </dl>
                        </div>
                    </section>
                </div>
                <div class="col-lg-6">
                    <section class="card docs-card h-100">
                        <div class="card-header fw-semibold">Valores aplicados no Word</div>
                        <div class="card-body">
                            <dl class="row mb-0">
                                <template v-for="(valor, tag) in submissao.values" :key="tag">
                                    <dt class="col-sm-5">{{ tag }}</dt>
                                    <dd class="col-sm-7 text-break">{{ valor || '—' }}</dd>
                                </template>
                            </dl>
                        </div>
                    </section>
                </div>
                <div class="col-12">
                    <section class="card docs-card">
                        <div class="card-header fw-semibold">Arquivos gerados</div>
                        <ul class="list-group list-group-flush">
                            <li v-for="arquivo in arquivos" :key="arquivo.id" class="list-group-item">
                                <span class="text-break">{{ arquivo.file_name }}</span>
                            </li>
                            <li v-if="!arquivos.length" class="list-group-item text-muted">Nenhum arquivo associado.</li>
                        </ul>
                    </section>
                    <div v-if="submissao.warnings?.length" class="alert alert-warning mt-3" role="status">
                        Tags sem valor: {{ submissao.warnings.join(', ') }}
                    </div>
                </div>
            </div>
        </div>
    </LayoutIndexPages>
</div>
</template>

<style scoped>
.docs-page { --doc-primary: #003366; --doc-border: #dfe5ec; --doc-muted: #5c6b7a; --doc-surface: #ffffff; }
.docs-title { font-size: 1.75rem; font-weight: 700; color: var(--doc-primary); }
.docs-subtitle, .text-muted { color: var(--doc-muted); }
.docs-card { border: 1px solid var(--doc-border); border-radius: 12px; background: var(--doc-surface); }
.card-header { border-bottom: 1px solid var(--doc-border); color: var(--doc-primary); }
dt { color: var(--doc-muted); font-weight: 600; }
.btn-primary { background: var(--doc-primary); border-color: var(--doc-primary); }
.btn-outline-primary { color: var(--doc-primary); border-color: var(--doc-primary); }
.btn-primary:focus-visible, .btn-outline-primary:focus-visible { outline: 2px solid var(--doc-primary); outline-offset: 2px; }
@media (max-width: 575px) { .docs-title { font-size: 1.4rem; } }
@media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
</style>
