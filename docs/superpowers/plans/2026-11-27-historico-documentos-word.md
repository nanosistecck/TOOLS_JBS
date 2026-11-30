# Histórico e Gestão de Documentos Word — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Evoluir o gerador de `.docx` existente adicionando histórico persistido no banco, busca por produtor, retomada de edição e gestão de modelos, **sem alterar os fluxos, rotas, caminhos de arquivo nem nomes de arquivo atuais**.

**Architecture:** Camada aditiva: `config/forms.php` + `DocumentDataProcessor` substituem os `setValue` espalhados por regras declarativas; `DocumentGenerationService` gera em staging dentro da pasta atual e troca os arquivos só após sucesso, gravando a submissão no banco de forma best-effort; controllers e rotas atuais continuam sendo os pontos de entrada. Views Vue novas consomem rotas adicionais.

**Tech Stack:** PHP 8.1+, Laravel 10.10, Inertia Laravel 0.6, Vue 3, Bootstrap 5, PHPWord 1.4 (autoload do Composer), MySQL local para teste / SQLite `:memory:` para PHPUnit.

**Spec:** `docs/superpowers/specs/2026-11-27-historico-documentos-word-design.md`

---

## Global Constraints

- **Não apagar nem renomear** nenhum arquivo existente, incluindo `DocxController_oficial.php`, `DocxController copy.php`, `word_teste/`, `public/storage.lnk`, `SaveFileController_oficial.php` e qualquer `.docx` legado.
- **Nenhum nome de rota muda:** `editarword.page`, `gerar.documentos`, `salvar.documentos`, `enviar.email`, `conformidade.index`, `conformidade.gerar`, `conformidade.salvar`.
- **Nenhum caminho de arquivo muda:** `users/{id}/mdb_garantia/doc_editados`, `users/{id}/conformidade_ntbr/doc_editados` e as pastas `modelos`, `modelos_g`, `modelos_d`.
- **Redirecionamentos atuais permanecem:** geração → `salvar.documentos`; conformidade → `conformidade.salvar`.
- **E-mail padrão é `auth()->user()->email`**; o endereço `marcelo.sousa@friboi.com.br` desaparece do código.
- Banco de teste: `127.0.0.1:3306`, usuário `root`, sem senha, banco assumido `laravel`. **Nunca rodar `migrate:fresh`** — apenas `php artisan migrate`.
- O PHP CLI deste checkout não tem `pdo_mysql`; todos os testes rodam em SQLite `:memory:` via `phpunit.xml`. Verificação em MySQL é passo manual em ambiente com o driver.
- PHPWord: usar `PhpOffice\PhpWord\TemplateProcessor` via Composer; **não** adicionar novos `require_once` para a cópia em `app/phpoffice/phpword/`.
- Formatos de data e fallbacks atuais são preservados: `d/m/Y`, `Y.m.d`, `H:i:s`, `_____/____/______`, `_______`, GTAS com `, `.
- As duas convenções de tags são emitidas: `cpfAss`/`cpfLimpo`, `diaAbate`/`dataAbate`, `D_Embarque`/`dataEmbarque`, `horaMs`/`hora`.
- Persistência é **best-effort**: falha de banco nunca impede a geração do `.docx`.
- Este diretório **não é repositório git**: onde o plano diz "checkpoint", registrar em `docs/superpowers/checkpoints/2026-11-27.md` com decisões, comandos e resultado — nunca usar `git commit`.

## Review Focus

| Risco (entrada/condição) | Comportamento esperado | Teste que fixa |
|---|---|---|
| Formulário inválido enviado com documentos antigos existentes | Nenhum `.docx` antigo é apagado | `DocumentGenerationServiceTest::invalidInputDoesNotDeleteExistingFiles` (Task 4) |
| Banco fora do ar / inserção falha | Word ainda é gerado e o fluxo termina como hoje | `DocumentGenerationServiceTest::databaseFailureDoesNotBlockGeneration` (Task 4) |
| Usuário A acessa submissão/arquivo do usuário B | Negado (404/403) | `DocumentPolicyTest::otherUserCannotAccessSubmission` (Task 2) e `DocumentDownloadTest` (Task 6) |
| Template usa a convenção alternativa de tags | Todas as tags são preenchidas | `DocumentDataProcessorTest::emitsBothTagConventions` (Task 3) |
| `nomeProdutor` com `/`, `..` ou acentos | Arquivo criado dentro de `doc_editados`, nome sanitizado | `DocumentGenerationServiceTest::sanitizesProducerName` (Task 4) |

---

## File Structure

**Criar**
- `config/documents.php` — destinatários extras e limite de upload.
- `config/forms.php` — definições dos dois formulários.
- `app/Services/DocumentDataProcessor.php`, `app/Services/DocumentGenerationService.php`.
- `app/Models/DocumentSubmission.php`, `DocumentGeneratedFile.php`, `DocumentTemplate.php`.
- `app/Policies/DocumentPolicy.php`.
- `app/Http/Controllers/DocumentsController.php`, `DocumentTemplatesController.php`.
- `app/Console/Commands/ImportLegacyDocumentTemplates.php`.
- `database/migrations/2026_11_27_000001_create_document_submissions_table.php`, `...000002_create_document_generated_files_table.php`, `...000003_create_document_templates_table.php`.
- `database/seeders/DocumentsPermissionSeeder.php`.
- `resources/PagesVuejs/Pages/documents/Historico.vue`, `Detalhes.vue`, `Modelos.vue`.
- `tests/Feature/DocumentSchemaTest.php`, `DocumentPolicyTest.php`, `DocumentDataProcessorTest.php`, `DocumentGenerationServiceTest.php`, `DocumentFlowTest.php`, `DocumentDownloadTest.php`, `DocumentTemplateTest.php`.

**Modificar**
- `phpunit.xml` (habilitar SQLite de teste).
- `app/Providers/AuthServiceProvider.php` (registrar policy).
- `app/Http/Controllers/DocxController.php`, `ConformidadeController.php`, `SaveFileController.php`, `ConformidadeFilesController.php`.
- `routes/AppTools/web_ferramentas.php`, `routes/web.php`.
- `resources/PagesVuejs/Pages/word/index.vue`, `conformidade.vue`, `savefile.vue`, `conformidadeSavefile.vue`.
- `resources/js/componentsJs/NavRouterLink.js`, `resources/PagesVuejs/components/Navs/NavBarPageAcess.vue`.
- `docs/superpowers/checkpoints/2026-11-27.md` (checkpoints).

---

## Task 1: Setup local, schema e seeder

**Files:**
- Create: `config/documents.php`, 3 migrations, `database/seeders/DocumentsPermissionSeeder.php`, `tests/Feature/DocumentSchemaTest.php`
- Modify: `phpunit.xml`, `.env` (criar a partir de `.env.example`)

**Interfaces:**
- Produces: tabelas `document_submissions`, `document_generated_files`, `document_templates`; config `documents.email_recipients` (array vazio) e `documents.upload_max_kb` (10240); permissão `documents.templates.manage` idempotente.

- [ ] **Step 1: Preparar ambiente de teste**

Copiar `.env.example` para `.env`, manter `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_USERNAME=root`, `DB_PASSWORD=` e definir `DB_DATABASE=laravel`. Rodar `php artisan key:generate`. Em `phpunit.xml`, descomentar as linhas 24-25 (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`). **Não** rodar `migrate:fresh`.

- [ ] **Step 2: Escrever teste de schema falhando**

`tests/Feature/DocumentSchemaTest.php`: usando `RefreshDatabase`, afirmar que `Schema::hasColumns('document_submissions', [...])`, `document_generated_files` e `document_templates` contêm as colunas do spec §6, e que `Permission::where('name','documents.templates.manage')->exists()` após o seeder.

- [ ] **Step 3: Rodar teste e confirmar falha**

Run: `php artisan test --filter=DocumentSchemaTest`
Expected: FAIL — tabelas ausentes.

- [ ] **Step 4: Criar `config/documents.php`, migrations e seeder**

Migrations com colunas exatas do spec §6, `SoftDeletes` em `document_templates`, FKs compatíveis com SQLite, índices `(user_id, producer_name)`, `(user_id, producer_cpf)` e `unique(user_id, slug)` em templates. Seeder usa `Permission::firstOrCreate()` — nunca apaga permissões existentes.

- [ ] **Step 5: Rodar teste e confirmar passagem**

Run: `php artisan test --filter=DocumentSchemaTest`
Expected: PASS.

- [ ] **Step 6: Checkpoint**

Registrar em `docs/superpowers/checkpoints/2026-11-27.md`: comandos executados, status do MySQL local (conectado ou bloqueado por `pdo_mysql`), e decisão de não usar `migrate:fresh`.

---

## Task 2: Models, factory e Policy

**Files:**
- Create: `app/Models/DocumentSubmission.php`, `DocumentGeneratedFile.php`, `DocumentTemplate.php`, `app/Policies/DocumentPolicy.php`, `tests/Feature/DocumentPolicyTest.php`
- Modify: `app/Providers/AuthServiceProvider.php`

**Interfaces:**
- Consumes: tabelas da Task 1.
- Produces:
  - `DocumentSubmission::user()`, `files()`, `source()`; casts `raw_data`, `values`, `warnings` => array; escopo `forUser(int $userId)`.
  - `DocumentGeneratedFile::submission()`, `user()`, `template()`.
  - `DocumentTemplate::forUser(int $userId)`, `active()`; `SoftDeletes`; cast `tags` => array.
  - `DocumentPolicy::view(User, DocumentSubmission): bool`, `download`, `update`, `manageTemplates(User): bool` (usa `User::hasPermission('documents.templates.manage')`).

- [ ] **Step 1: Escrever teste de policy falhando**

`tests/Feature/DocumentPolicyTest.php`: `otherUserCannotAccessSubmission` (usuário B recebe 403 em `view/download/update`), `ownerCanAccessOwnSubmission`, `manageRequiresPermission` (sem a permissão, false; com ela, true). Criar registros via factories inline (sem arquivo de factory separado, para manter o escopo enxuto).

- [ ] **Step 2: Rodar teste e confirmar falha**

Run: `php artisan test --filter=DocumentPolicyTest`
Expected: FAIL — classes não existem.

- [ ] **Step 3: Implementar models, policy e registro**

Implementar com os nomes exatos da seção Interfaces. Registrar `DocumentSubmission::class => DocumentPolicy::class` em `AuthServiceProvider::$policies`.

- [ ] **Step 4: Rodar teste e confirmar passagem**

Run: `php artisan test --filter=DocumentPolicyTest`
Expected: PASS.

- [ ] **Step 5: Checkpoint** — registrar arquivos criados e resultado.

---

## Task 3: `config/forms.php` e `DocumentDataProcessor` com teste de paridade

**Files:**
- Create: `config/forms.php`, `app/Services/DocumentDataProcessor.php`, `tests/Feature/DocumentDataProcessorTest.php`

**Interfaces:**
- Produces:
  - `DocumentDataProcessor::validate(Request $request, string $formType): array`
  - `DocumentDataProcessor::transform(string $formType, array $input): array` → `['raw' => array, 'values' => array<string,string>]`
  - `DocumentDataProcessor::detectTags(string $absolutePath): array`
  - `config('forms.mdb_garantia')` e `config('forms.conformidade')` com `fields`, `computed`, `variants`, `filename`.
  - `config('forms.mdb_garantia.fields.modelo')` deve aceitar `limpo`, `ass_g`, `digital`.

**Nota de implementação:** portar literalmente as transformações de `DocxController.php:113-138` e `ConformidadeController.php:106-122`, incluindo fallbacks e normalização de GTAs. O transformador emite `cpfAss`+`cpfLimpo`, `diaAbate`+`dataAbate`, `D_Embarque`+`dataEmbarque`, `horaMs`+`hora`. `detectTags` usa `ZipArchive` e regex `\$\{([^}]+)\}` em `word/document.xml`, headers e footers.

- [ ] **Step 1: Escrever testes falhando**

`tests/Feature/DocumentDataProcessorTest.php`:
  - `parityWithLegacyControllerValues`: entrada fixa (`nomeProdutor` "joão silva", `cpf` "123.456.789-00", `dataAbate` "2026-11-27", `dataAssinatura` "2026-11-27", `numeroGTAs` "123456-N,45658-N", `totalAbater` null) → valores esperados idênticos ao código antigo: `nomeProdutor` "JOÃO SILVA", `cpf` "123.456.789-00", `cpfAss` "12345678900", `diaAbate` "27/11/2026", `D_Embarque` "27/11/2026", `numeroGTAs` "123456-N, 45658-N", `totalAbater` "_______", `dateAss` "2026.11.27", `horaMs` no formato `H:i:s`.
  - `emitsBothTagConventions`: afirmar que `cpfLimpo`, `dataAbate`, `dataEmbarque` e `hora` também estão em `values`, com os mesmos valores das contrapartes.
  - `rawDataPreservesOriginalInput`: `raw` mantém os valores exatos enviados.
  - `conformidadeUsesPortugueseMonth`: `dataAtual` = "27 de novembro de 2026" (locale `pt_BR`).

- [ ] **Step 2: Rodar testes e confirmar falha**

Run: `php artisan test --filter=DocumentDataProcessorTest`
Expected: FAIL — classe/config ausentes.

- [ ] **Step 3: Implementar config e processador**

Seguir a estrutura de `config/forms.php` do spec §7.1. Usar `Carbon` com `Carbon::setLocale()` explícito na conformidade e restaurar o locale anterior depois.

- [ ] **Step 4: Rodar testes e confirmar passagem**

Run: `php artisan test --filter=DocumentDataProcessorTest`
Expected: PASS.

- [ ] **Step 5: Checkpoint** — registrar os valores de paridade validados.

---

## Task 4: `DocumentGenerationService` com staging e persistência best-effort

**Files:**
- Create: `app/Services/DocumentGenerationService.php`, `tests/Feature/DocumentGenerationServiceTest.php`

**Interfaces:**
- Consumes: `DocumentDataProcessor::validate/transform` (Task 3), models (Task 2), `document_templates` (Task 1).
- Produces: `DocumentGenerationService::generate(string $formType, array $input, ?string $variant = null): ?DocumentSubmission`.
  - Lança `RuntimeException` se a geração falhar, **sem apagar os arquivos antigos**.
  - Retorna `null` se a persistência no banco falhar (geração concluída com sucesso).
  - Nome do arquivo final idêntico ao padrão atual.

**Nota de implementação:** staging em `storage/app/public/users/{id}/{form_type}/staging/{uid}/`; swap para `doc_editados` somente após todos os templates gerados; persistência embrulhada em `try/catch` com `Log::error()` antes do swap. Sanitizar nome com `Str::slug($nome, '_')` mantendo o padrão visual legível.

- [ ] **Step 1: Escrever testes falhando**

`tests/Feature/DocumentGenerationServiceTest.php` (use `Storage::fake('public')` e um template mínimo gerado com PHPWord contendo `${nomeProdutor}` e `${cpf}`):
  - `generatesIntoCurrentDirectoryAndPersistsSubmission`: arquivo existe em `users/1/mdb_garantia/doc_editados/...docx`, contém o produtor em maiúsculas, submissão com `status=ready`, `values` preenchido, `document_generated_files` com 1 linha.
  - `invalidInputDoesNotDeleteExistingFiles` (Review Focus): criar arquivo antigo, chamar `generate` com `nomeProdutor` vazio, esperar `ValidationException` e arquivo antigo intacto.
  - `databaseFailureDoesNotBlockGeneration` (Review Focus): forçar falha de inserção (mock do model ou drop temporário da tabela em SQLite), esperar retorno `null` **e** arquivo gerado.
  - `generationFailureKeepsOldFiles`: template corrompido, esperar `RuntimeException` e arquivo antigo intacto.
  - `sanitizesProducerName` (Review Focus): `nomeProdutor = "../../../pwn"`, esperar arquivo dentro de `doc_editados` e nenhum arquivo criado acima desse diretório.
  - `conformidadeKeepsLegacyFilenamePattern`: nome termina com ` - {Y.m.d}.docx`.

- [ ] **Step 2: Rodar testes e confirmar falha**

Run: `php artisan test --filter=DocumentGenerationServiceTest`
Expected: FAIL — serviço não existe.

- [ ] **Step 3: Implementar serviço**

Seguir exatamente a ordem do spec §7.3 com a ressalva de persistência best-effort da Task 1. Usar `TemplateProcessor::setValue` para cada tag; tags vazias viram `warnings`.

- [ ] **Step 4: Rodar testes e confirmar passagem**

Run: `php artisan test --filter=DocumentGenerationServiceTest`
Expected: PASS.

- [ ] **Step 5: Checkpoint** — registrar que os arquivos antigos sobrevivem a falha de validação e de geração.

---

## Task 5: Refatorar os controllers ativos (fluxos existentes preservados)

**Files:**
- Modify: `app/Http/Controllers/DocxController.php`, `ConformidadeController.php`, `SaveFileController.php`, `ConformidadeFilesController.php`
- Test: `tests/Feature/DocumentFlowTest.php`

**Interfaces:**
- Consumes: `DocumentGenerationService::generate()` (Task 4), models (Task 2).
- Produces: mesmos nomes de rota e mesmos redirecionamentos; `SaveFileController@fileSave` passa `arquivos`, `UserId`, `url`, `submissao` para `Pages/word/savefile`; `enviarPorEmail` usa `auth()->user()->email` como fallback.

- [ ] **Step 1: Escrever testes falhando**

`tests/Feature/DocumentFlowTest.php`:
  - `postToGerarDocumentosCreatesSubmissionAndRedirects`: usuário autenticado, POST `gerar.documentos` com payload válido → redirect para `salvar.documentos`, 1 submissão e arquivos no banco.
  - `conformidadeFlowKeepsRedirectAndPattern`: POST `conformidade.gerar` → redirect `conformidade.salvar`, nome de arquivo com data.
  - `saveFileListsFilesFromDatabase`: GET `salvar.documentos` com `?submissao=id` → props contêm apenas os arquivos daquela submissão.
  - `emailFallsBackToAuthenticatedUser`: POST `enviar.email` sem `emailUser`/`emailSendSelect` → e-mail enviado para `auth()->user()->email` (`Mail::fake()` + `Mail::assertSent`).
  - `legacyRouteNamesStillResolve`: `route('editarword.page')`, `route('salvar.documentos')`, `route('conformidade.salvar')` retornam as URLs atuais.

- [ ] **Step 2: Rodar testes e confirmar falha**

Run: `php artisan test --filter=DocumentFlowTest`
Expected: FAIL — controllers ainda não usam o serviço/banco.

- [ ] **Step 3: Refatorar controllers mantendo assinaturas e redirecionamentos**

`DocxController@gerarDocumentos` e `ConformidadeController@gerar` delegam ao serviço e repassam `submission_id` na query do redirect. `fileSave` lê do banco com fallback para `scandir` se não houver submissão (preserva o comportamento antigo). `enviarPorEmail` usa e-mail do usuário autenticado. **Não** remover `require_once` das cópias deprecadas.

- [ ] **Step 4: Rodar testes e confirmar passagem**

Run: `php artisan test --filter=DocumentFlowTest`
Expected: PASS.

- [ ] **Step 5: Checkpoint** — registrar que os nomes de rota e redirecionamentos continuam idênticos.

---

## Task 6: Histórico, detalhes, download e rotas novas

**Files:**
- Create: `app/Http/Controllers/DocumentsController.php`, `tests/Feature/DocumentDownloadTest.php`
- Modify: `routes/AppTools/web_ferramentas.php`, `routes/web.php`

**Interfaces:**
- Consumes: models/policy (Tasks 1-2).
- Produces: rotas `documentos.historico`, `documentos.editar`, `documentos.detalhes`, `documentos.download`, `conformidade.email`; `/storage/{path}` protegido por `auth` + realpath.
- Props para Vue: `Historico` recebe `busca`, `tipo`, `submissoes` (LengthAwarePaginator); `Detalhes` recebe `submissao` e `arquivos`; formulários recebem `edicao` (`raw_data` da submissão ou `null`).

- [ ] **Step 1: Escrever testes falhando**

`tests/Feature/DocumentDownloadTest.php`:
  - `ownerCanDownload`: GET `documentos.download` com arquivo próprio → 200 e conteúdo do `.docx`.
  - `otherUserCannotDownload` (Review Focus): usuário B → 403/404.
  - `guestIsRedirectedToLogin`: visitante → redirect `login`.
  - `historySearchByProducerNameAndCpf`: criar 3 submissões de usuários/tipos diferentes, buscar por nome e por CPF → apenas as do usuário logado.
  - `editRoutePrefillsFromSubmission`: GET `documentos.editar` → prop `edicao.raw_data` com os valores salvos.
  - `legacyStorageRouteRequiresAuth`: GET `/storage/users/1/...` sem login → redirect `login`.

- [ ] **Step 2: Rodar testes e confirmar falha**

Run: `php artisan test --filter=DocumentDownloadTest`
Expected: FAIL — rotas/controller ausentes.

- [ ] **Step 3: Implementar rotas e controller**

Registrar rotas exatamente como no spec §8, todas sob `auth`, com `can:` para ações de edição. `Download` usa `response()->file()` com o caminho existente e `DocumentPolicy`. Em `routes/web.php`, mover `/storage/{path}` para dentro de `auth` e validar `realpath` dentro de `storage/app/public`.

- [ ] **Step 4: Rodar testes e confirmar passagem**

Run: `php artisan test --filter=DocumentDownloadTest`
Expected: PASS.

- [ ] **Step 5: Checkpoint** — registrar que downloads antigos continuam funcionando para usuários logados.

---

## Task 7: Gestão de modelos e comando de importação

**Files:**
- Create: `app/Http/Controllers/DocumentTemplatesController.php`, `app/Console/Commands/ImportLegacyDocumentTemplates.php`, `tests/Feature/DocumentTemplateTest.php`
- Modify: `routes/AppTools/web_ferramentas.php` (rotas `documentos.modelos*`)

**Interfaces:**
- Consumes: `DocumentTemplate`, `DocumentDataProcessor::detectTags()`, `DocumentPolicy::manageTemplates`.
- Produces: `ImportLegacyDocumentTemplates` com `signature = documents:import-legacy` e método `handle(): int`; rotas `documentos.modelos`, `.store`, `.editar`, `.update`, `.destroy`, `.toggle`, todas exigindo `documents.templates.manage`.

- [ ] **Step 1: Escrever testes falhando**

`tests/Feature/DocumentTemplateTest.php`:
  - `importRegistersWithoutMovingFiles` (com `Storage::fake('public')`): criar `users/1/mdb_garantia/modelos/MODELO B.docx`, rodar `$this->artisan('documents:import-legacy')`, afirmar 1 `DocumentTemplate` com `user_id=1`, `file_path` apontando para o arquivo original e tags detectadas; arquivo original intacto.
  - `importIsIdempotent`: rodar duas vezes, ainda 1 registro.
  - `sameNameDifferentUsersBecomeSeparateRecords`: criar arquivo igual para usuários 1 e 2 → 2 registros.
  - `onlyPermissionHolderCanManage`: usuário sem permissão recebe 403 em index/store/destroy; com permissão, 200.
  - `uploadRejectsNonDocx`: POST com `.exe` → erros de validação, nenhum registro criado.

- [ ] **Step 2: Rodar testes e confirmar falha**

Run: `php artisan test --filter=DocumentTemplateTest`
Expected: FAIL — controller/comando ausentes.

- [ ] **Step 3: Implementar controller e comando**

Upload valida extensão `.docx`/`.dotx`, tamanho `config('documents.upload_max_kb')` e MIME. Substituição de arquivo mantém o mesmo nome e caminho. `destroy` faz soft delete sem apagar o arquivo físico. `toggle` inverte `active`. Import usa `user_id + Slug + hash` como chave de idempotência e imprime relatório de conflitos.

- [ ] **Step 4: Rodar testes e confirmar passagem**

Run: `php artisan test --filter=DocumentTemplateTest`
Expected: PASS.

- [ ] **Step 5: Checkpoint** — registrar que nenhum arquivo legado foi movido ou apagado.

---

## Task 8: Interface web — páginas novas e correções nas existentes (design-studio)

**Files:**
- Create: `resources/PagesVuejs/Pages/documents/Historico.vue`, `Detalhes.vue`, `Modelos.vue`
- Modify: `resources/PagesVuejs/Pages/word/index.vue`, `conformidade.vue`, `savefile.vue`, `conformidadeSavefile.vue`, `resources/js/componentsJs/NavRouterLink.js`, `resources/PagesVuejs/components/Navs/NavBarPageAcess.vue`

**Interfaces:**
- Consumes: props das rotas da Task 6 e dados de `config('forms')` passados pelos controllers.
- Produces: navegação "Documentos → Gerar / Histórico / Modelos"; formulários com `edicao` preenchida; botão [Baixar] do histórico abre `salvar.documentos?submissao=id`; e-mail pré-preenchido com `auth.user.email`.

**Antes de implementar:** carregar a skill `design-studio` como orquestrador e as skills UI relevantes do projeto, seguindo o fluxo obrigatório de design tokens, validação visual com Playwright e no máximo 3 ciclos de refinamento. Registrar screenshots no checkpoint.

- [ ] **Step 1: Corrigir bugs dos formulários atuais**

`word/index.vue`: importar `Inertia` (ou usar `router.visit`), dar `v-model` ao Frigorífico, corrigir `calcularDataEmbarque` para subtrair 1 dia, aceitar prop `edicao` e preencher `useForm`, trocar SIF/estado hardcoded por valores vindos do controller, adicionar link para `documentos.historico`. `conformidade.vue`: aceitar `edicao`. `savefile.vue`/`conformidadeSavefile.vue`: declarar `sucesso`/`erro` com `ref`, importar `Head`, e-mail inicial = `usePage().props.auth.user.email`, remover opção fixa, manter links atuais.

- [ ] **Step 2: Criar `Historico.vue`**

Busca por nome/CPF com submit via Inertia, filtro por tipo, tabela paginada (produtor, tipo, data, nº de arquivos), ações [Continuar editando] → `documentos.editar`, [Baixar] → `salvar.documentos?submissao=id`, [Detalhes] → `documentos.detalhes`. Estado vazio com mensagem clara.

- [ ] **Step 3: Criar `Detalhes.vue` e `Modelos.vue`**

`Detalhes`: dados brutos e transformados, warnings, links por arquivo, origem. `Modelos`: lista com tipo/variant/tags/ativo, upload, edição de metadados, substituição, exclusão com confirmação SweetAlert2, toggle. Esconder ações de modelo para usuários sem a permissão.

- [ ] **Step 4: Adicionar navegação**

Inserir as três entradas no menu existente, visíveis para todos os usuários autenticados (Gerar/Histórico) e condicionais para Modelos.

- [ ] **Step 5: Validar UI de verdade**

Rodar `npm run dev` (ou build + servidor), usar Playwright para navegar, preencher formulário, gerar, buscar histórico, continuar editando, baixar, enviar e-mail, gerenciar modelo. Verificar viewport compacto/largo, foco/teclado, contraste, overflow. Salvar screenshots em `docs/superpowers/checkpoints/screenshots/` e registrar resultados.

- [ ] **Step 6: Checkpoint** — registrar decisões de design, tokens usados, comandos, caminhos das screenshots e limitações.

---

## Task 9: Verificação final e documentação

**Files:**
- Modify: `docs/superpowers/checkpoints/2026-11-27.md`

**Interfaces:**
- Consumes: todas as tasks anteriores.

- [ ] **Step 1: Rodar suíte completa**

Run: `php artisan test`
Expected: PASS (todos os testes das Tasks 1-8).

- [ ] **Step 2: Verificar build do frontend**

Run: `npm run build`
Expected: BUILD SUCCESS, sem erros de compilação Vue.

- [ ] **Step 3: Verificar fluxo ponta a ponta com o banco de teste**

Em ambiente com `pdo_mysql`: rodar `php artisan migrate`, `php artisan db:seed --class=DocumentsPermissionSeeder`, `php artisan documents:import-legacy`, acessar os dois formulários, gerar, buscar, retomar, baixar, enviar e-mail e gerenciar um modelo. Registrar cada resultado. Se `pdo_mysql` não estiver disponível, registrar explicitamente a limitação e não declarar sucesso dessa etapa.

- [ ] **Step 4: Revisar itens de Review Focus novamente**

Confirmar que os cinco testes listados no topo passam e que nenhum arquivo antigo foi apagado/renomeado (comparar listagem de `app/Http/Controllers`, `resources/PagesVuejs/Pages/word_teste` e `storage/app/public/users`).

- [ ] **Step 5: Checkpoint final**

Registrar: arquivos criados/modificados, comandos de teste, caminhos de screenshots, resultados, limitações (pdo_mysql, templates reais não disponíveis neste checkout) e confirmação de que os fluxos antigos continuam funcionando.

---

## Self-Review (preenchido pelo autor do plano)

- **Cobertura do spec:** §§1-16 mapeados para as Tasks 1-9. Nenhuma seção sem task.
- **Tipos e nomes consistentes:** `DocumentDataProcessor::validate/transform/detectTags`, `DocumentGenerationService::generate`, `DocumentPolicy::view/download/update/manageTemplates`, rotas e props usam os mesmos nomes em todas as tasks.
- **Review Focus:** todos os cinco riscos têm teste nomeado na task que implementa o código correspondente.
- **Proporção:** o plano usa assinaturas, nomes de teste e valores exatos do spec; corpos de código aparecem só onde o algoritmo não é determinado pelo texto.
