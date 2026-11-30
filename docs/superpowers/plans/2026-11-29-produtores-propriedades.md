# Cadastro mestre de produtores e propriedades — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Criar cadastro mestre único por usuário (produtor + propriedade), reaproveitado nos formulários, preservando o histórico de gerações sem prazo e o isolamento entre usuários.

**Architecture:** Três migrations aditivas criam `producers`, `properties` e colunas `producer_id`/`property_id` em `document_submissions`, com backfill em PHP. Um `CatalogService` resolve/cria/atualiza o mestre e devolve os IDs; `DocumentGenerationService` o chama após a validação e antes de persistir a submissão. Controllers passam listas do usuário para os formulários, que ganham selects de produtor/propriedade; o histórico mostra os valores da geração.

**Tech Stack:** Laravel 10 (PHP 8.3), Vue 3 + Inertia, SQLite `:memory:` nos testes, MySQL em produção, PHPUnit 10.

**Spec:** `docs/superpowers/specs/2026-11-29-produtores-propriedades-design.md`

## Global Constraints

- Nenhuma submissão, arquivo ou registro antigo pode ser apagado; nada de `delete`/`truncate` em produção.
- Isolamento: toda consulta ao mestre usa `forUser(auth()->id())`; IDs de outro usuário são ignorados.
- Chaves aprovadas: produtor único por `(user_id, name)`; propriedade única por `(user_id, producer_id, name)`, com `municipio` e `estado` no cadastro.
- Histórico mostra `producer_name`/`producer_cpf` e `raw_data` da geração, nunca o nome atual do mestre.
- Campos `nomeProdutor`, `nomeTerra` e `nomeFazenda` permanecem no payload e em `config/forms.php` (tags do Word); novos campos só com `outputs => []`.
- Repositório não é git: o passo "Commit" vira linha no ledger `docs/superpowers/checkpoints/2026-11-29-produtores-propriedades.md`.
- Sem dependências novas; sem mudança de rotas ou da política de download.

## Review Focus

1. **IDs de outro usuário no payload** — devem ser ignorados, nunca usados para gravar no mestre alheio. Teste: `CatalogMasterDataTest::test_foreign_ids_are_ignored`.
2. **Validação inválida (ex.: `modelo` inválido)** — não pode criar produtor/propriedade órfãos. Teste: `CatalogMasterDataTest::test_invalid_input_creates_no_master_records`.
3. **Falha de banco ao resolver o mestre** — não pode impedir a geração do Word. Teste: `CatalogMasterDataTest::test_database_failure_does_not_block_generation`.
4. **Duplicidade por caixa/espaços** — `JOÃO SILVA` e `joão silva` devem ser o mesmo produtor. Teste: `CatalogMasterDataTest::test_names_are_normalized`.
5. **Submissão antiga sem `raw_data` mas com `producer_name`** — deve receber os IDs no backfill e manter os dados originais. Teste: `CatalogMigrationTest::test_backfill_uses_submission_columns`.

---

### Task 1: Schema, modelos e backfill

**Files:**
- Create: `database/migrations/2026_11_29_000001_create_producers_table.php`, `..._000002_create_properties_table.php`, `..._000003_add_master_ids_to_document_submissions.php`
- Create: `app/Models/Producer.php`, `app/Models/Property.php`
- Test: `tests/Feature/CatalogMigrationTest.php`

**Interfaces:**
- Consumes: tabela existente `document_submissions` (`producer_name`, `producer_cpf`, `raw_data`).
- Produces: tabelas `producers` (`id,user_id,name,cpf,timestamps`) e `properties` (`id,user_id,producer_id,name,municipio,estado,timestamps`); colunas `producer_id`/`property_id` nullable em `document_submissions`; modelos `Producer`/`Property` com `scopeForUser`.

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/CatalogMigrationTest.php` com `RefreshDatabase`: criar uma submissão com `producer_name='JOÃO SILVA'`, `producer_cpf='12345678900'`, `raw_data` vazio; rodar as migrations (já aplicadas pelo RefreshDatabase); afirmar que existe 1 `Producer` com `name='JOÃO SILVA'`, 1 `Property` ligada a ele e que a submissão tem `producer_id`/`property_id` não nulos e `producer_name` inalterado.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=CatalogMigrationTest` → FAIL (tabelas/modelos inexistentes).

- [ ] **Step 3: Criar migrations e modelos**

`producers` e `properties` com `foreignId('user_id')->constrained()->cascadeOnDelete()` e `foreignId('producer_id')->constrained()->cascadeOnDelete()`; índices únicos `(user_id,name)` e `(user_id,producer_id,name)`. Em `document_submissions`, adicionar `unsignedBigInteger('producer_id')`/`property_id` nullable + índices (sem FK física para compatibilidade SQLite). `Producer`/`Property`: `$fillable`, `scopeForUser(Builder $query,int $userId)`, relação `properties()`/`producer()`.

- [ ] **Step 4: Implementar o backfill na terceira migration**

Em `up()`, com `DB::table('document_submissions')->orderBy('id')->chunkById(100, ...)`, normalizar nome, criar produtor/propriedade com `firstOrCreate`, atualizar apenas `producer_id`/`property_id` da submissão. Usar `producer_name`/`producer_cpf` como fonte principal e `raw_data` (`nomeProdutor`, `nomeTerra`/`nomeFazenda`, `municipio`, `estado`) como fallback. `down()` remove as colunas e depois as tabelas em ordem inversa.

- [ ] **Step 5: Rodar o teste e registrar checkpoint**

Run: `php artisan test --filter=CatalogMigrationTest` → PASS. `php artisan migrate:status` mostra as 3 migrations aplicadas no SQLite local.

---

### Task 2: CatalogService e integração na geração

**Files:**
- Create: `app/Services/CatalogService.php`
- Modify: `app/Services/DocumentGenerationService.php`, `app/Models/DocumentSubmission.php`
- Test: `tests/Feature/CatalogMasterDataTest.php`

**Interfaces:**
- Consumes: modelos `Producer`/`Property` do Task 1; `auth()->id()`; `config('forms.*.fields')`.
- Produces: `CatalogService::resolve(int $userId, array $input, string $formType): array` → `['producer_id' => ?int, 'property_id' => ?int]`; `DocumentSubmission` com `$fillable` contendo `producer_id`/`property_id` e relações `producer()`/`property()`.

- [ ] **Step 1: Escrever os testes que falham**

`tests/Feature/CatalogMasterDataTest.php` (RefreshDatabase + Storage::fake): (a) gerar duas vezes com `nomeProdutor='JOÃO SILVA'`/`'joão silva'` e mesma propriedade → 1 produtor, 1 propriedade, 2 submissões; (b) payload com `produtor_id` de outro usuário ignorado; (c) `modelo` inválido → 0 produtores/propriedades criados; (d) exceção de banco no `CatalogService` (mock) → submissão/generation continua; (e) mudar `nomeProdutor` com `produtor_id` selecionado atualiza o nome do produtor.

- [ ] **Step 2: Rodar os testes e confirmar a falha**

Run: `php artisan test --filter=CatalogMasterDataTest` → FAIL (`CatalogService` não existe).

- [ ] **Step 3: Implementar `CatalogService::resolve()`**

Normalizar `mb_strtoupper(preg_replace('/\s+/u',' ',trim($name)))`. Se `produtor_id`/`propriedade_id` pertencerem ao usuário, carregar e atualizar com os textos recebidos; senão, `firstOrCreate` por nome normalizado. CPF via chave `cpf` (conformidade passará a tê-la). `municipio`/`estado` via `raw_data`. Envolver a resolução em `try/catch` no serviço de geração, retornando IDs nulos em caso de falha de banco.

- [ ] **Step 4: Integrar em `DocumentGenerationService` e modelo**

Chamar `resolve()` depois de `validate()`/antes de `persist()`; passar os IDs para `persist()` e incluí-los no `DocumentSubmission::create`. Adicionar IDs ao `$fillable` e relações `producer()`/`property()`.

- [ ] **Step 5: Rodar os testes e registrar checkpoint**

Run: `php artisan test --filter='CatalogMasterDataTest|DocumentGenerationServiceTest|DocumentFlowTest'` → PASS, sem regressão nas tags do Word.

---

### Task 3: Controllers, config e formulários com selects

**Files:**
- Modify: `app/Http/Controllers/DocxController.php`, `ConformidadeController.php`, `DocumentsController.php`, `config/forms.php`
- Modify: `resources/PagesVuejs/Pages/word/index.vue`, `conformidade.vue`
- Test: `tests/Feature/CatalogFormPropsTest.php`

**Interfaces:**
- Consumes: `CatalogService`/modelos do Task 1–2, props `edicao` existentes.
- Produces: props `produtores` (lista `{id,name,cpf}`) e `propriedades` (lista `{id,producer_id,name,municipio,estado}`), e `edicao.produtor_id`/`edicao.propriedade_id`; payload com `produtor_id`/`propriedade_id`.

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/CatalogFormPropsTest.php`: `get('/editardoc')`, `get('/declaracao-conformidade')` e `get('/documentos/{id}/editar')` (com submissão própria) → `assertInertia` com `produtores`/`propriedades`; afirmar que listas de outro usuário não aparecem; afirmar que `config('forms.conformidade.fields.cpf')` existe com `outputs => []`.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=CatalogFormPropsTest` → FAIL.

- [ ] **Step 3: Enviar props nos controllers e adicionar CPF**

Nos três pontos, carregar `Producer::forUser($id)->orderBy('name')->get()` e `Property::forUser($id)->with('producer')->orderBy('name')->get()`; em `edit()`, incluir os IDs em `edicao`. Em `config/forms.php`, adicionar campo `cpf` em `conformidade` com `rules => ['nullable','string']`, `outputs => []`.

- [ ] **Step 4: Acrescentar a seção de selects nos formulários**

Nos dois Vue, props `produtores`/`propriedades`; nova seção "Produtor e propriedade" acima das existentes, com `<select>` de produtor ("Novo produtor" + cadastrados) e propriedade ("Nova propriedade" + do produtor escolhido); ao selecionar, preencher nome/CPF/propriedade/município/estado; incluir `produtor_id`/`propriedade_id` no `useForm`. Manter títulos e IDs dos campos atuais.

- [ ] **Step 5: Rodar o teste e validar no navegador**

Run: `php artisan test --filter='CatalogFormPropsTest|EditDocFormTest|ConformidadePageTest'` → PASS. Playwright: selects renderizam, escolher produtor preenche campos, gerar reaproveita o cadastro (sem duplicar no banco).

---

### Task 4: Histórico com propriedade e verificação final

**Files:**
- Modify: `app/Http/Controllers/DocumentsController.php`, `resources/PagesVuejs/Pages/documents/Historico.vue`
- Test: `tests/Feature/CatalogHistoryTest.php`

**Interfaces:**
- Consumes: `DocumentSubmission` com `raw_data` e `producer_name`.
- Produces: cada item de `submissoes.data` com `property_label` calculado no controller a partir de `raw_data.nomeTerra`/`nomeFazenda`.

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/CatalogHistoryTest.php`: criar submissão com `raw_data.nomeTerra='FAZENDA A'` e nome de cadastro diferente; `get('/documentos/historico')` → `assertInertia` com `property_label='FAZENDA A'`; afirmar que o fonte de `Historico.vue` contém a coluna "Propriedade" e `colspan="6"`.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=CatalogHistoryTest` → FAIL.

- [ ] **Step 3: Calcular e exibir a propriedade da geração**

No controller, mapear cada submissão para incluir `property_label` vindo de `raw_data` (não do cadastro). No Vue, adicionar `<th>Propriedade</th>`, `<td>{{ submissao.property_label }}</td>` e trocar `colspan="5"` por `6`.

- [ ] **Step 4: Rodar a suíte e registrar**

Run: `php artisan test` e `npm run build`; suíte sem falhas novas (as 3 preexistentes podem continuar). Playwright: histórico mostra produtor e propriedade da geração; cadastrar produtor novo no formulário e confirmar que não duplica; outro usuário não vê o cadastro. Ledger com comandos, resultados, screenshots e limitações.
