# Registro único por produtor e fazenda — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Manter apenas o registro mais recente por `(usuário, ferramenta, produtor, fazenda)` e limpar os duplicados atuais.

**Architecture:** Chave normalizada no modelo `DocumentSubmission`; o serviço de geração apaga os anteriores depois de criar o novo (para preservar a FK `source_submission_id`); método de limpeza em lote para o banco local.

**Tech Stack:** Laravel 10, Eloquent, PHPUnit, SQLite local.

**Spec:** `docs/superpowers/specs/2026-11-30-registro-unico-por-produtor-fazenda-design.md`

## Global Constraints

- Chave inclui `form_type`; garantia e conformidade não se sobrescrevem.
- Normalização: caixa alta e espaços colapsados; acentos preservados.
- Fazenda vem de `values.nomeTerra` / `values.nomeFazenda` com fallback em `raw_data`.
- Apagar depois de criar para não violar FK `source_submission_id` (`nullOnDelete`).
- Sem commits; ledger é o registro.

## Review Focus

- “Continuar editando” com `source_submission_id` → teste de geração com source e verificação de um registro.
- Mesmo produtor/fazenda em ferramentas diferentes → teste de não-sobrescrição entre form types.
- Variação de caixa/espaço no nome → teste de normalização.
- Duplicados legados → teste de `dedupeForUser` mantendo o maior `id`.
- Arquivos vinculados ao registro antigo → teste garantindo que os `DocumentGeneratedFile` antigos são removidos (cascade) e os novos permanecem.

---

### Task 1: chave de identidade e limpeza no modelo

**Files:**
- Modify: `app/Models/DocumentSubmission.php`
- Test: `tests/Feature/DocumentSubmissionIdentityTest.php`

**Interfaces:**
- Produces: `DocumentSubmission::identityFor(string $formType, string $producerName, ?string $farmName): string`, `$submission->identity(): string`, `DocumentSubmission::dedupeForUser(int $userId): int`.

- [ ] **Step 1: escrever testes RED**

`DocumentSubmissionIdentityTest.php` com `RefreshDatabase`:
- `test_identity_normalizes_case_and_spaces`: `identityFor('mdb_garantia','  joão   silva ',' fazenda  boa ')` === `identityFor('mdb_garantia','JOÃO SILVA','FAZENDA BOA')`.
- `test_identity_differs_by_form_type`: garantia !== conformidade para mesmo produtor/fazenda.
- `test_identity_uses_values_with_raw_fallback`: registro com `values.nomeTerra` ausente e `raw_data.nomeTerra` preenchido produz a mesma chave de outro com `values.nomeTerra`.
- `test_dedupe_keeps_latest_and_removes_older`: criar 3 registros (mesmo usuário/ferramenta/produtor/fazenda) + 1 de outra fazenda; `dedupeForUser($user->id)` retorna 2 e deixa 2 registros, com o de maior `id` da fazenda repetida.

- [ ] **Step 2: rodar e confirmar falha**

Run: `php artisan test tests/Feature/DocumentSubmissionIdentityTest.php`
Expected: FAIL (métodos ausentes).

- [ ] **Step 3: implementar os três métodos no modelo**

`identityFor` normaliza com `mb_strtoupper(preg_replace('/\s+/u', ' ', trim($value)), 'UTF-8')` e junta `form_type|produtor|fazenda` com `|`. `identity()` usa `values` com fallback em `raw_data`. `dedupeForUser` agrupa por `identity()`, ordena por `id`, mantém o maior e apaga os anteriores com `$old->delete()`.

- [ ] **Step 4: rodar e confirmar verde**

Run: `php artisan test tests/Feature/DocumentSubmissionIdentityTest.php`
Expected: PASS.

- [ ] **Step 5: registrar no ledger**

---

### Task 2: dedupe na geração

**Files:**
- Modify: `app/Services/DocumentGenerationService.php`
- Test: `tests/Feature/DocumentSubmissionDedupeOnGenerationTest.php`

**Interfaces:**
- Consumes: `DocumentSubmission::identityFor()`, `$submission->identity()`.

- [ ] **Step 1: escrever testes RED**

`DocumentSubmissionDedupeOnGenerationTest.php` (copiar helpers de fixture de `DocumentGenerationServiceTest`):
- `test_second_generation_replaces_previous_record`: gerar duas vezes com mesmo produtor/fazenda (input `validInput` com `nomeTerra` fixo) → `DocumentSubmission::count() === 1`, valores da segunda geração presentes.
- `test_same_producer_different_farm_keeps_both`: segunda geração com `nomeTerra` diferente → 2 registros.
- `test_different_form_type_is_not_replaced` (se aplicável à fixture de conformidade) ou, no mínimo, `identityFor` garante a distinção (já coberto na Task 1).
- `test_continue_editing_keeps_single_record`: segunda geração com `source_submission_id` do primeiro registro → 1 registro, sem exceção de FK, e `source_submission_id` final é `null` (limpo pelo `nullOnDelete`).
- `test_old_generated_files_are_removed`: primeiro registro tem `DocumentGeneratedFile`; após segunda geração, só restam os arquivos do novo registro.

- [ ] **Step 2: rodar e confirmar falha**

Run: `php artisan test tests/Feature/DocumentSubmissionDedupeOnGenerationTest.php`
Expected: FAIL.

- [ ] **Step 3: implementar no serviço**

Dentro do `DB::transaction` de `persist()`, depois de criar a submissão e os `DocumentGeneratedFile`, calcular a chave do novo registro via `identityFor($formType, $data['values']['nomeProdutor'] ?? '', farm extraída de values/raw)`; buscar `DocumentSubmission::forUser($userId)->where('form_type', $formType)->get()`, filtrar por `identity()` igual e `id !== $submission->id`, e chamar `$old->delete()` em cada um. Manter o `return $submission` ao final.

- [ ] **Step 4: rodar e confirmar verde**

Run: `php artisan test tests/Feature/DocumentSubmissionDedupeOnGenerationTest.php`
Expected: PASS.

- [ ] **Step 5: registrar no ledger**

---

### Task 3: limpeza dos duplicados atuais

**Files:**
- Nenhum arquivo de código; script temporário em `C:\Users\Administrator\AppData\Local\Temp\opencode\`.
- Teste: coberto por `DocumentSubmissionIdentityTest::test_dedupe_keeps_latest_and_removes_older`.

- [ ] **Step 1: backup do SQLite local**

Copiar `storage/app/manual-test.sqlite` para um arquivo com timestamp em temp antes de qualquer exclusão.

- [ ] **Step 2: executar limpeza**

Script PHP que boota o app com as env vars SQLite, chama `DocumentSubmission::dedupeForUser(1)` e imprime quantos registros foram removidos; conferir contagem antes/depois e listar os registros restantes.

- [ ] **Step 3: verificação final**

Rodar `php artisan test` e `npm run build`; registrar no ledger o backup, a quantidade removida e os registros restantes.
