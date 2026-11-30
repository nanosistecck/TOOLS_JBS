# Variante livre em modelos — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Substituir o select fixo de variante por input com sugestões e aceitar variantes novas em todo o fluxo de modelos e geração.

**Architecture:** Helper único resolve a pasta de storage da variante (config ou `modelos-{slug}`); controller expõe variantes já registradas; serviço de geração aceita variantes do próprio usuário; Vue usa `<datalist>` nativo.

**Tech Stack:** Laravel 10, Vue 3, Inertia, Bootstrap 5, CSS tokens locais.

**Spec:** `docs/superpowers/specs/2026-11-30-variante-livre-modelos-design.md`

## Global Constraints

- Nenhuma dependência nova; `<datalist>` nativo.
- Variante: `required|string|max:60`.
- Pasta: config quandoexistir, senão `modelos-` + `Str::slug($variant)`; vazio → `modelos`.
- Variante desconhecida continua rejeitada na geração.
- Sem commits (diretório não é git); ledger é o registro.

## Review Focus

- Variante com acentos/especiais → slug seguro na pasta (`test_store_custom_variant_uses_slugged_folder`).
- Variante nova usada na geração → não lança “Modelo inválido.” (`test_generation_accepts_custom_variant_from_own_model`).
- Variante de outro usuário → rejeitada (`test_generation_rejects_variant_without_own_model`).
- `mover` com variante nova → aceito e arquivo movido (`test_mover_accepts_custom_variant`).
- Suggestions vazias/duplicatas → `variant_options` sem duplicatas e ordenado (`test_variant_options_merge_config_and_user_variants`).

---

### Task 1: helper de pasta e opções de variante

**Files:**
- Modify: `app/Models/DocumentTemplate.php`
- Modify: `app/Http/Controllers/DocumentTemplatesController.php`
- Test: `tests/Feature/VariantOptionsTest.php`

**Interfaces:**
- Produces: `DocumentTemplate::storageFolderFor(string $formType, string $variant): string`; prop Inertia `variant_options` = `{ [form_type]: string[] }`.

- [ ] **Step 1: escrever testes RED**

`VariantOptionsTest.php` com `RefreshDatabase`:
- `test_storage_folder_for_config_variant`: `storageFolderFor('mdb_garantia','ass_g')` → `'modelos_g'`.
- `test_storage_folder_for_custom_variant`: `storageFolderFor('mdb_garantia','Minha Variante!')` → `'modelos-minha-variante'`.
- `test_storage_folder_for_empty_slug`: `storageFolderFor('mdb_garantia','!!!')` → `'modelos'`.
- `test_variant_options_merge_config_and_user_variants`: criar modelos do usuário com `variant='ass_g'` e `'nova'`; GET `documentos.modelos` → `assertInertia` com `variant_options.mdb_garantia` contendo `ass_g`, `digital`, `limpo`, `nova` sem duplicatas.

- [ ] **Step 2: rodar e confirmar falha**

Run: `php artisan test tests/Feature/VariantOptionsTest.php`
Expected: FAIL (método/prop ausentes).

- [ ] **Step 3: implementar**

`DocumentTemplate::storageFolderFor`: ler config, fallback `modelos-{Str::slug($variant)}`, vazio → `modelos`.
`DocumentTemplatesController`: método privado `variantOptions(int $userId): array` que para cada `config('forms')` mescla `array_keys($variants)` com `DocumentTemplate::forUser($userId)->where('form_type',$key)->distinct()->pluck('variant')`, `array_values(array_unique(...))` e `sort`; enviar em `index` e `edit`. Usar o helper em `store`, no bloco de arquivos adicionais de `update`, e em `mover` (remover `array_key_exists`, validar `required|string|max:60`).

- [ ] **Step 4: rodar e confirmar verde**

Run: `php artisan test tests/Feature/VariantOptionsTest.php`
Expected: PASS.

- [ ] **Step 5: registrar no ledger**

---

### Task 2: geração aceita variante do próprio usuário

**Files:**
- Modify: `app/Services/DocumentGenerationService.php`
- Test: `tests/Feature/CustomVariantGenerationTest.php`

**Interfaces:**
- Consumes: `DocumentTemplate::storageFolderFor()`.

- [ ] **Step 1: escrever testes RED**

`CustomVariantGenerationTest.php`:
- `test_generation_accepts_custom_variant_from_own_model`: criar modelo ativo do usuário com `variant='nova'` e arquivo `.docx` válido em `Storage::fake('public')`; chamar `generate('mdb_garantia', $input, 'nova')` com os campos obrigatórios do formulário; esperar `DocumentSubmission` criada e nenhuma exceção. Usar o mesmo padrão de fixture de `DocumentGenerationServiceTest`.
- `test_generation_rejects_variant_without_own_model`: `generate('mdb_garantia', $input, 'inexistente')` → `ValidationException` com mensagem `Modelo inválido.`.

- [ ] **Step 2: rodar e confirmar falha**

Run: `php artisan test tests/Feature/CustomVariantGenerationTest.php`
Expected: FAIL.

- [ ] **Step 3: implementar**

Substituir a checagem `array_key_exists($variant, $variants)` por: aceitar se `array_key_exists`, ou se existir `DocumentTemplate::forUser($userId)->active()->where('form_type',$formType)->where('variant',$variant)->exists()`. Substituir `$folder = $variants[$variant] ?? 'modelos'` por `DocumentTemplate::storageFolderFor($formType, $variant)`.

- [ ] **Step 4: rodar e confirmar verde**

Run: `php artisan test tests/Feature/CustomVariantGenerationTest.php`
Expected: PASS.

- [ ] **Step 5: registrar no ledger**

---

### Task 3: input com sugestões na tela de modelos

**Files:**
- Modify: `resources/PagesVuejs/Pages/documents/Modelos.vue`
- Test: `tests/Feature/VariantInputUiTest.php`

**Interfaces:**
- Consumes: prop `variant_options`.

- [ ] **Step 1: escrever teste RED**

`VariantInputUiTest.php`: fonte do `.vue` contém `variant_options`, `<datalist`, `v-model="upload.variant"`, `autocomplete="off"`, `Escolha uma variante existente`, e **não** contém `<select id="variant"`.

- [ ] **Step 2: rodar e confirmar falha**

Run: `php artisan test tests/Feature/VariantInputUiTest.php`
Expected: FAIL.

- [ ] **Step 3: implementar**

Adicionar prop `variant_options` (`Object`, default `{}`) e computed `variantesSugeridas = computed(() => props.variant_options[upload.form_type] ?? [])`. Substituir o select por `<input id="variant" list="variant-options" v-model="upload.variant" type="text" class="form-control" autocomplete="off" maxlength="60" required>` + `<datalist id="variant-options"><option v-for="variante in variantesSugeridas" :key="variante" :value="variante"></option></datalist>` + `<small class="form-text">Escolha uma variante existente ou digite uma nova.</small>`. Manter o padrão visual com tokens existentes.

- [ ] **Step 4: rodar e confirmar verde**

Run: `php artisan test tests/Feature/VariantInputUiTest.php`
Expected: PASS.

- [ ] **Step 5: validação real no browser**

Com servidores ativos e sessão autenticada: abrir `/documentos/modelos`; conferir que o campo é input e sugere variantes ao digitar; digitar variante nova, enviar um `.docx` de teste; confirmar que aparece na tabela e na lista de sugestões após recarregar; gerar documento com essa variante; conferir console e screenshots (desktop/mobile, claro/escuro). Até 3 ciclos de refinamento.

- [ ] **Step 6: suíte final e build**

Run: `php artisan test` e `npm run build`; expected: nenhuma falha nova e build OK. Registrar ledger.
