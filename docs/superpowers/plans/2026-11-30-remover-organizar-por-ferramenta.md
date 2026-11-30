# Remover “Organizar por ferramenta” — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Remover a seção de arrastar modelos para destinos pré-definidos e fazer as sugestões de variante virem somente dos modelos criados pelo usuário.

**Architecture:** Mudança de UI e limpeza do backend: remover prop/helper/rota/método, ajustar `variantOptions` para não mesclar config, atualizar testes e excluir o teste da feature extinta.

**Tech Stack:** Laravel 10, Vue 3, Inertia, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-30-remover-organizar-por-ferramenta-design.md`

## Global Constraints

- Não remover `form_types` do config; apenas variantes deixam de ser sugeridas do config.
- Geração mantém os fallbacks de `config('forms.*.variants')`.
- Sem dependências novas e sem commits; ledger é o registro.

## Review Focus

- Rota de mover ainda registrada → teste `test_move_route_is_removed`.
- Seção visível ainda no Vue → teste de fonte `test_modelos_screen_has_no_tool_targets_section`.
- Sugestões ainda vindas do config → `test_variant_options_only_include_user_variants`.
- Prop `tool_targets` ainda enviada → `test_index_does_not_send_tool_targets`.
- Geração com variante própria continua funcionando → suíte `CustomVariantGenerationTest`.

---

### Task 1: testes RED da remoção

**Files:**
- Modify: `tests/Feature/VariantOptionsTest.php`
- Modify: `tests/Feature/ModelosAppearanceTest.php`
- Create: `tests/Feature/OrganizarPorFerramentaRemovalTest.php`

- [ ] **Step 1: escrever testes**

`OrganizarPorFerramentaRemovalTest.php`:
- `test_move_route_is_removed`: `Route::has('documentos.modelos.mover')` é `false`.
- `test_modelos_screen_has_no_tool_targets_section`: fonte de `Modelos.vue` não contém `Organizar por ferramenta`, `tool_targets`, `moverModelo`, `modeloArrastando`, `draggable`.

Em `VariantOptionsTest.php`:
- renomear `test_variant_options_merge_config_and_user_variants` para `test_variant_options_only_include_user_variants`; esperar `['ass_g', 'nova']` para um usuário com modelos `ass_g` e `nova` (sem `digital`/`limpo` do config).
- remover `test_tool_targets_include_custom_variant`.
- novo `test_index_does_not_send_tool_targets`: `assertInertia(fn ($page) => $page->missing('tool_targets'))`.

Em `ModelosAppearanceTest.php`: trocar `has('tool_targets')` por `missing('tool_targets')` e remover asserções de `route('documentos.modelos.mover')` e `tool_targets` no Vue.

- [ ] **Step 2: rodar e confirmar falha**

Run: `php artisan test tests/Feature/OrganizarPorFerramentaRemovalTest.php tests/Feature/VariantOptionsTest.php tests/Feature/ModelosAppearanceTest.php`
Expected: FAIL.

- [ ] **Step 3: implementar backend e frontend**

`DocumentTemplatesController`: remover `'tool_targets'` de index/edit, remover `toolTargets()`, remover `mover()`, e em `variantOptions` remover o `array_keys(config(...variants))` (manter só `pluck` do usuário).
`routes/AppTools/web_ferramentas.php`: remover a rota `documentos.modelos.mover`.
`Modelos.vue`: remover prop `tool_targets`, `modeloArrastando`, `moverModelo()`, atributos de drag nas linhas, seção 03 e CSS `.tool-target*`/`.modelo--arrastando`.
Excluir `tests/Feature/ModelMoveTest.php`.

- [ ] **Step 4: rodar e confirmar verde**

Run: `php artisan test tests/Feature/OrganizarPorFerramentaRemovalTest.php tests/Feature/VariantOptionsTest.php tests/Feature/ModelosAppearanceTest.php`
Expected: PASS.

- [ ] **Step 5: validação visual e suíte final**

Browser autenticado em `/documentos/modelos`: conferir que só existem as seções 01 e 02, que as linhas não são arrastáveis, que o datalist sugere apenas variantes dos modelos do usuário e console sem erros; screenshot desktop/mobile. Rodar `php artisan test` e `npm run build`; registrar ledger.
