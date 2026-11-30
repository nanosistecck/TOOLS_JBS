# Exclusão de registros no histórico — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Permitir excluir um ou todos os registros do histórico do usuário, com confirmação em modal centralizado de vidro fosco.

**Architecture:** Endpoints REST no `DocumentsController` com autorização via `DocumentPolicy`, removendo registros e arquivos físicos quando existem. Frontend Vue 3/Inertia com componente `ConfirmDialog` reutilizável (Teleport, foco preso, backdrop desfocado) integrado à `Historico.vue`.

**Tech Stack:** Laravel 10, Vue 3, Inertia.js, Bootstrap 5, CSS tokens locais.

**Spec:** `docs/superpowers/specs/2026-11-29-historico-exclusao-registros-design.md`

## Global Constraints

- Nenhum registro de outro usuário pode ser excluído; `DocumentPolicy::delete` compara `user_id`.
- Rotas dentro do grupo `auth`, antes de `GET /documentos/{submission}`.
- Ao excluir, remover `DocumentGeneratedFile` e o arquivo físico em `Storage::disk('public')` quando existir; ausência no disco não impede a exclusão.
- Modal: `role="dialog"`, `aria-modal="true"`, foco preso, `Esc` fecha, backdrop com blur e fallback opaco, `prefers-reduced-motion`.
- Sem dependências novas; usar tokens existentes (`--surface-glass`, `--surface-raised`, `--border`, `--text`, `--error`, `--focus`, `--radius`).
- Sem commits: diretório não é repositório git; o ledger é o registro.

## Review Focus

- Registro sem arquivo no disco → exclusão deve concluir sem erro (`DocumentSubmissionDestroyTest::test_destroy_ignores_missing_physical_file`).
- Usuário tentando excluir submissão de outro usuário → 403 (`test_cannot_delete_another_users_submission`).
- "Excluir todos" com filtro/paginação ativos → remove todos os registros do usuário, não apenas a página (`test_destroy_all_removes_every_users_submission`).
- Usuário sem autenticação → redirecionado para login (`test_guest_cannot_delete`).
- Modal acessível em teclado e viewport compacto sem overflow → verificação no browser com Playwright (screenshot 390px e 1366px, Tab/Esc).

---

### Task 1: endpoints e autorização de exclusão

**Files:**
- Modify: `app/Policies/DocumentPolicy.php`
- Modify: `app/Http/Controllers/DocumentsController.php`
- Modify: `routes/AppTools/web_ferramentas.php`
- Test: `tests/Feature/DocumentSubmissionDestroyTest.php`

**Interfaces:**
- Consumes: `DocumentSubmission::forUser()`, `$submission->files()`, `Storage::disk('public')`.
- Produces: `DELETE /documentos/{submission}` (`documentos.destroy`), `DELETE /documentos` (`documentos.destroyAll`), `DocumentPolicy::delete`.

- [ ] **Step 1: escrever testes RED**

`tests/Feature/DocumentSubmissionDestroyTest.php` com `RefreshDatabase`:
- `test_owner_can_delete_one_submission_and_its_file`: cria usuário + submissão + `DocumentGeneratedFile` com arquivo físico em `Storage::fake('public')`; `delete(route('documentos.destroy', $s))` → 302 para `documentos.historico`; banco sem a submissão, sem o arquivo; arquivo físico removido.
- `test_destroy_ignores_missing_physical_file`: submissão com registro de arquivo apontando para caminho inexistente → exclusão conclui.
- `test_cannot_delete_another_users_submission`: outro usuário → 403 e registro permanece.
- `test_guest_cannot_delete`: guest → 302 para `/login`.
- `test_destroy_all_removes_every_users_submission`: 3 submissões do usuário (uma de outro), query string `?busca=...` → `delete(route('documentos.destroyAll'))` → só as 3 do usuário removidas, a do outro permanece; redirect para histórico com flash.

- [ ] **Step 2: rodar e confirmar falha**

Run: `php artisan test tests/Feature/DocumentSubmissionDestroyTest.php`
Expected: FAIL (rotas/policy ausentes).

- [ ] **Step 3: implementar policy, controller e rotas**

`DocumentPolicy::delete(User $user, DocumentSubmission $submission): bool` → `$user->id === $submission->user_id`.
`DocumentsController::destroy(DocumentSubmission $submission)`: `$this->authorize('delete', $submission)`, destruir via método privado compartilhado, redirect com `with('status', ...)`.
`DocumentsController::destroyAll()`: buscar `DocumentSubmission::forUser((int) auth()->id())->with('files')->get()`, contar, destruir cada uma, redirect com `with('status', "N registros excluídos.")`.
Método privado `deleteSubmission(DocumentSubmission $submission)`: para cada `$submission->files`, `Storage::disk('public')->delete($file->file_path)` quando `file_path` não vazio; `$file->delete()`; depois `$submission->delete()`.
Rotas: `Route::delete('/documentos/{submission}', ...)->name('documentos.destroy')` e `Route::delete('/documentos', ...)->name('documentos.destroyAll')` antes de `GET /documentos/{submission}`.

- [ ] **Step 4: rodar e confirmar verde**

Run: `php artisan test tests/Feature/DocumentSubmissionDestroyTest.php`
Expected: PASS.

- [ ] **Step 5: registrar no ledger**

Linha com comandos, resultado e decisões (arquivos físicos apagados a pedido do usuário).

---

### Task 2: componente ConfirmDialog

**Files:**
- Create: `resources/PagesVuejs/components/Modals/ConfirmDialog.vue`
- Modify: `resources/js/componentsJs/Modals.js`
- Test: `tests/Feature/ConfirmDialogAppearanceTest.php`

**Interfaces:**
- Consumes: tokens CSS globais de `resources/css/app.css`.
- Produces: componente global `ConfirmDialog` com props `open: Boolean`, `title: String`, `message: String`, `confirmLabel: String`, `cancelLabel: String`, `busy: Boolean`; eventos `confirm` e `close`.

- [ ] **Step 1: escrever teste RED**

`ConfirmDialogAppearanceTest.php` lê o `.vue` e afirma presença de `Teleport`, `role="dialog"`, `aria-modal`, `backdrop-filter`, `var(--surface-glass)`, `var(--error)`, `prefers-reduced-motion`, `Escape`, e ausência de `outline: none`.

- [ ] **Step 2: rodar e confirmar falha**

Run: `php artisan test tests/Feature/ConfirmDialogAppearanceTest.php`
Expected: FAIL.

- [ ] **Step 3: implementar componente e registro**

`ConfirmDialog.vue`: `Teleport to="body"`, overlay fixo com `inset:0`, `display:grid; place-items:center`, z-index acima do nav; backdrop `background: rgba(...)` + `backdrop-filter: blur(10px)` com `@supports not (backdrop-filter: blur(10px))` → cor opaca; painel `glass-panel`-like com tokens. `watch(open)` foca o botão Cancelar no `nextTick`, trava `document.body.style.overflow`, registra/remove `keydown` (Escape → `close`, Tab → ciclo entre os dois botões). Botões: cancelar (neutro) e confirmar (`--error`), `disabled` quando `busy`, com `:aria-label` textual. Registrar em `Modals.js` e exportar no objeto `Modals`.

- [ ] **Step 4: rodar e confirmar verde**

Run: `php artisan test tests/Feature/ConfirmDialogAppearanceTest.php`
Expected: PASS.

- [ ] **Step 5: registrar no ledger**

---

### Task 3: integração na tela de histórico

**Files:**
- Modify: `resources/PagesVuejs/Pages/documents/Historico.vue`
- Modify: `app/Http/Controllers/DocumentsController.php` (prop `status`)
- Test: `tests/Feature/HistoricoDeleteUiTest.php`

**Interfaces:**
- Consumes: `ConfirmDialog`, rotas `documentos.destroy` / `documentos.destroyAll`.
- Produces: botões "Excluir" por linha e "Excluir todos" no cabeçalho; alerta de sucesso.

- [ ] **Step 1: escrever teste RED**

`HistoricoDeleteUiTest.php`: (1) controller envia `status` quando há flash; (2) fonte do `.vue` contém `ConfirmDialog`, `documentos.destroy`, `documentos.destroyAll`, `Excluir todos`, `aria-live`; (3) rota GET histórico continua 200.

- [ ] **Step 2: rodar e confirmar falha**

Run: `php artisan test tests/Feature/HistoricoDeleteUiTest.php`
Expected: FAIL.

- [ ] **Step 3: integrar UI**

Adicionar prop `status`; estado `alvoExclusao` (`null` | `{ id, nome }` | `{ todos: true, total }`), `excluindo`; funções `pedirExclusao(submissao)`, `pedirExclusaoTodos()`, `confirmarExclusao()` com `useForm().delete(route(...), { preserveScroll: true, onFinish })`; botões na tabela e no cabeçalho; `<ConfirmDialog :open="!!alvoExclusao" ... @close @confirm>`; alerta `role="status" aria-live="polite"` com `status`.

- [ ] **Step 4: rodar e confirmar verde**

Run: `php artisan test tests/Feature/HistoricoDeleteUiTest.php`
Expected: PASS.

- [ ] **Step 5: validação real no browser (Playwright)**

Com servidores PHP 8202 e Vite 5173 ativos e sessão autenticada: abrir `/documentos/historico`, screenshot desktop e mobile; clicar "Excluir" → modal centralizado, inspecionar `role=dialog`, blur no backdrop, foco no Cancelar, `Tab` preso, `Esc` fecha; confirmar em registro de teste e verificar sumiu; testar "Excluir todos" em dados sintéticos isolados; console sem erros. Até 3 ciclos de refinamento.

- [ ] **Step 6: suíte final e build**

Run: `php artisan test` e `npm run build`; expected: nenhuma falha nova e build OK. Registrar no ledger com caminhos das screenshots e limitações.
