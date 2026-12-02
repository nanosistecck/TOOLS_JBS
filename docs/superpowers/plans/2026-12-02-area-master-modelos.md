# Área do usuário master (modelos em nome de outros usuários) — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Dar ao usuário master uma área separada (`/admin/usuarios`) para escolher um usuário e gerenciar, em nome dele, todos os modelos `.docx` da tela de Modelos.

**Architecture:** Flag `users.is_master` com bootstrap no primeiro cadastro e comando de promoção; middleware `master` protege um grupo de rotas `/admin`; a lógica de escrita de modelos sai do controller pessoal para `DocumentTemplateManager`, reutilizado pelo controller administrativo; `Modelos.vue` recebe `alvo`/`base_rota` para operar nos dois contextos; o menu ganha um item condicionado à flag.

**Tech Stack:** Laravel 10, Inertia 0.6, Vue 3, Ziggy, MySQL 8.4 / SQLite, PHPUnit, Vite 4.

**Spec:** `docs/superpowers/specs/2026-12-01-area-master-modelos-design.md`

## Global Constraints

- Compatível com MySQL 8.4 (produção) e SQLite (testes); sem DDL específica de um driver.
- Não expor segredos; não registrar senha/token em log, teste ou documentação.
- Preservar o comportamento observável da tela pessoal `/documentos/modelos`.
- Escritas do master: `document_templates.user_id = alvo`, `uploaded_by = master`, arquivos em `users/{alvo_id}/...`.
- Rotas administrativas sempre com `auth` + `master`; alvo sempre pela rota, nunca por input do cliente.
- Acesso cruzado a modelo de outro usuário → 404.
- Nenhuma submissão/histórico de terceiros é exposta.
- `npm run build` versionado em `public/build` após mudanças de front.
- Testes em SQLite com `php artisan test`; validação MySQL com `php -d extension=pdo_mysql vendor/bin/phpunit`.

## Review Focus

1. **Upload multipart em `PUT`** chega com `$_FILES` vazio no PHP real, embora os testes HTTP passem — a edição deve enviar POST com `_method=put` (Task 4).
2. **Acesso direto de não-master** a `/admin/...` deve dar 403, mesmo conhecendo a URL (Task 2).
3. **Troca de ids na URL** administrativa não pode operar modelo de outro usuário (404) (Task 3).
4. **Bootstrap do master** em instalação nova (migrate antes do primeiro usuário) e em banco existente (conta antiga promovida) — cadastro + comando resolvem (Task 1).
5. **Caminho de armazenamento** não pode gravar em `users/{master}` quando o alvo é outro; validar `user_id`, `uploaded_by` e prefixo do path (Task 3).

---

### Task 1: Flag master, bootstrap no cadastro e comando de promoção

**Files:**
- Create: `database/migrations/2026_12_02_000001_add_is_master_to_users_table.php`
- Modify: `app/Models/User.php`
- Create: `app/Console/Commands/PromoteMaster.php`
- Test: `tests/Feature/MasterUserTest.php`

**Interfaces:**
- Consumes: tabela `users`, `User` Eloquent.
- Produces: `users.is_master` (bool); `User::$casts['is_master']`; `User::documentTemplates(): HasMany`; comando `master:promote {email}` (exit 0/1).

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_registered_user_becomes_master_when_none_exists(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->assertTrue($first->fresh()->is_master);
        $this->assertFalse($second->fresh()->is_master);
    }

    public function test_new_user_is_promoted_only_when_no_master_exists(): void
    {
        $existing = User::factory()->create();
        $existing->forceFill(['is_master' => true])->save();

        $newcomer = User::factory()->create();

        $this->assertFalse($newcomer->fresh()->is_master);
        $this->assertTrue($existing->fresh()->is_master);
    }

    public function test_master_promote_command_keeps_a_single_master(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->artisan('master:promote', ['email' => $second->email])
            ->expectsOutput("Master definido: {$second->email}")
            ->assertExitCode(0);

        $this->assertTrue($second->fresh()->is_master);
        $this->assertFalse($first->fresh()->is_master);
    }

    public function test_master_promote_command_fails_for_unknown_email(): void
    {
        User::factory()->create();

        $this->artisan('master:promote', ['email' => 'ninguem@exemplo.com'])
            ->expectsOutput('Usuário não encontrado: ninguem@exemplo.com')
            ->assertExitCode(1);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=MasterUserTest`
Expected: FAIL — coluna `is_master` inexistente / comando não registrado.

- [ ] **Step 3: Implement**

Migration `up()`: adicionar `boolean('is_master')->default(false)->after('email')` e promover o usuário de menor id quando existir:

```php
Schema::table('users', function (Blueprint $table) {
    $table->boolean('is_master')->default(false)->after('email');
});

$first = DB::table('users')->orderBy('id')->first();
if ($first) {
    DB::table('users')->where('id', $first->id)->update(['is_master' => true]);
}
```

`down()`: `Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_master'));`

Em `User`: adicionar cast `'is_master' => 'boolean'`, relação `documentTemplates(): HasMany` e o hook:

```php
protected static function booted(): void
{
    static::created(function (User $user) {
        if (! static::query()->where('is_master', true)->exists()) {
            $user->forceFill(['is_master' => true])->saveQuietly();
        }
    });
}
```

`PromoteMaster`: assinatura `master:promote {email}`; busca `User::where('email', $email)->first()`; inexistente → `$this->error('Usuário não encontrado: '.$email)` e `return self::FAILURE;`; existente → transação que faz `User::where('id','!=',$user->id)->where('is_master', true)->update(['is_master' => false])` e `$user->forceFill(['is_master' => true])->save()`; imprime `Master definido: {$user->email}` e retorna `self::SUCCESS`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=MasterUserTest`
Expected: PASS (4 testes).

- [ ] **Step 5: Commit**

```bash
git add database/migrations app/Models/User.php app/Console/Commands/PromoteMaster.php tests/Feature/MasterUserTest.php
git commit -m "feat: define usuario master com bootstrap e comando de promocao"
```

---

### Task 2: Middleware master, rotas /admin e lista de usuários

**Files:**
- Create: `app/Http/Middleware/EnsureMaster.php`
- Modify: `app/Http/Kernel.php` (alias `master`)
- Create: `app/Http/Controllers/Admin/UsersController.php`
- Create: `routes/AppTools/web_admin.php`
- Modify: `routes/appTools.php` (require do novo arquivo)
- Modify: `app/Http/Middleware/HandleInertiaRequests.php` (prop `auth.user.is_master`)
- Create: `resources/PagesVuejs/Pages/admin/Usuarios.vue`
- Test: `tests/Feature/AdminAccessTest.php`

**Interfaces:**
- Consumes: `User::is_master`, `User::documentTemplates()` (Task 1).
- Produces: middleware alias `master`; rotas nomeadas `admin.usuarios.index` e `admin.modelos` (a segunda é consumida na Task 3); página Inertia `Pages/admin/Usuarios` com props `usuarios` (paginator) e `busca` (string); prop compartilhada `auth.user.is_master` (bool).

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function userWithMaster(bool $master): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_master' => $master])->save();

        return $user;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.usuarios.index'))->assertRedirect(route('login'));
    }

    public function test_non_master_gets_forbidden(): void
    {
        $this->actingAs($this->userWithMaster(false))
            ->get(route('admin.usuarios.index'))
            ->assertForbidden();
    }

    public function test_master_sees_user_list_with_name_and_email(): void
    {
        $master = $this->userWithMaster(true);
        $alvo = User::factory()->create(['name' => 'Ana Alvo', 'email' => 'ana@exemplo.com']);

        $this->actingAs($master)
            ->get(route('admin.usuarios.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pages/admin/Usuarios')
                ->where('auth.user.is_master', true)
                ->has('usuarios.data', 2)
                ->where('usuarios.data', fn ($users) => collect($users)->contains(
                    fn ($u) => $u['email'] === 'ana@exemplo.com' && $u['name'] === 'Ana Alvo'
                )));
    }

    public function test_search_filters_by_name_and_email(): void
    {
        $master = $this->userWithMaster(true);
        User::factory()->create(['name' => 'Bruno', 'email' => 'bruno@exemplo.com']);
        User::factory()->create(['name' => 'Carla', 'email' => 'carla@exemplo.com']);

        $this->actingAs($master)
            ->get(route('admin.usuarios.index', ['busca' => 'carla']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('usuarios.data', 1)
                ->where('usuarios.data.0.email', 'carla@exemplo.com'));
    }

    public function test_shared_prop_marks_non_master_as_false(): void
    {
        $this->actingAs($this->userWithMaster(false))
            ->get(route('documentos.modelos'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.is_master', false));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AdminAccessTest`
Expected: FAIL — rota `admin.usuarios.index` inexistente.

- [ ] **Step 3: Implement**

`EnsureMaster::handle()`: `if (! $request->user()?->is_master) { abort(403); } return $next($request);`

`Kernel::$routeMiddleware`: `'master' => \App\Http\Middleware\EnsureMaster::class`.

`routes/AppTools/web_admin.php`:

```php
Route::middleware(['auth', 'master'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/usuarios', [\App\Http\Controllers\Admin\UsersController::class, 'index'])
        ->name('usuarios.index');
});
```

Adicionar `require __DIR__ . '/AppTools/web_admin.php';` em `routes/appTools.php`.

`Admin\UsersController@index(Request $request)`: `$busca = trim((string) $request->input('busca'));` consulta `User::query()->select(['id','name','email','is_master'])->withCount('documentTemplates')`, filtro `when($busca !== '', ...)` com `LIKE "%{$busca}%"` em `name` **ou** `email`, `orderBy('name')`, `paginate(20)->withQueryString()`; render `Pages/admin/Usuarios` com `usuarios` e `busca`.

`HandleInertiaRequests`: incluir `'is_master' => (bool) Auth::user()->is_master` dentro de `auth.user` (mantendo as chaves atuais).

`Usuarios.vue`: `<script setup>` com props `usuarios` (Object) e `busca` (String), `useForm({ busca })`, `buscar()` via `.get(route('admin.usuarios.index'), { preserveState: true, replace: true })`. Template com `LayoutIndexPages`, `Head title="Administração — usuários"`, cabeçalho (eyebrow “Administração”, título “Usuários”, subtítulo), busca com label, tabela Nome/Email/Modelos/Perfil/Ações, selo “Master” quando `is_master`, badge com `document_templates_count`, botão “Gerenciar modelos” → `route('admin.modelos', usuario.id)`, estado vazio e paginação com `v-html` dos links (padrão do `Historico.vue`). Reutilizar tokens e classes `.docs-*` (subconjunto de `Modelos.vue`).

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=AdminAccessTest`
Expected: PASS (5 testes).

- [ ] **Step 5: Commit**

```bash
git add app/Http/Middleware/EnsureMaster.php app/Http/Kernel.php app/Http/Controllers/Admin/UsersController.php routes/AppTools/web_admin.php routes/appTools.php app/Http/Middleware/HandleInertiaRequests.php resources/PagesVuejs/Pages/admin/Usuarios.vue tests/Feature/AdminAccessTest.php
git commit -m "feat: adiciona area admin com lista de usuarios e middleware master"
```

---

### Task 3: Serviço de modelos, controller admin e escritas em nome do alvo

**Files:**
- Create: `app/Services/DocumentTemplateManager.php`
- Modify: `app/Http/Controllers/DocumentTemplatesController.php`
- Create: `app/Http/Controllers/Admin/TemplatesController.php`
- Modify: `routes/AppTools/web_admin.php` (rotas de modelos)
- Test: `tests/Feature/AdminTemplatesTest.php`

**Interfaces:**
- Consumes: `DocumentDataProcessor::detectTags()`, `DocumentTemplate`, `DocumentTemplateFile`, `User::is_master`.
- Produces: `DocumentTemplateManager` com:
  - `formTypes(): array` → `[{key, title}]` de `config('forms')`
  - `variantOptions(User $owner): array` → `{form_type: string[]}`
  - `storageDirectoryFor(User $owner, string $formType, string $variant): string`
  - `create(User $owner, User $actor, array $data, array $uploads): DocumentTemplate`
  - `update(User $owner, User $actor, DocumentTemplate $template, array $data, array $uploads): void`
  - `toggle(DocumentTemplate $template): void`
  - `delete(DocumentTemplate $template): void`
  - `removeFile(DocumentTemplateFile $file): void`
  - Rotas: `admin.modelos`, `admin.modelos.store`, `admin.modelos.editar`, `admin.modelos.update`, `admin.modelos.toggle`, `admin.modelos.destroy`, `admin.modelos.arquivos.destroy`.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

class AdminTemplatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
    }

    private function master(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_master' => true])->save();

        return $user;
    }

    private function owner(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_master' => false])->save();

        return $user;
    }

    private function docx(string $name): UploadedFile
    {
        $phpWord = new PhpWord();
        $phpWord->addSection()->addText('${nomeProdutor}');
        $path = tempnam(sys_get_temp_dir(), 'admintpl') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        $content = file_get_contents($path);
        unlink($path);

        return UploadedFile::fake()
            ->createWithContent($name, $content)
            ->mimeType('application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }

    private function templateFor(User $owner, string $name = 'MODELO'): DocumentTemplate
    {
        $path = "users/{$owner->id}/mdb_garantia/modelos/{$name}.docx";
        Storage::disk('public')->put($path, 'conteudo');

        return DocumentTemplate::create([
            'user_id' => $owner->id,
            'uploaded_by' => $owner->id,
            'name' => $name,
            'slug' => "{$owner->id}-{$name}",
            'form_type' => 'mdb_garantia',
            'variant' => 'limpo',
            'file_path' => $path,
            'original_name' => "{$name}.docx",
            'tags' => ['nomeProdutor'],
            'active' => true,
        ]);
    }

    public function test_master_sees_only_target_user_templates(): void
    {
        $master = $this->master();
        $alvo = $this->owner();
        $terceiro = $this->owner();
        $this->templateFor($alvo, 'DO ALVO');
        $this->templateFor($terceiro, 'DO TERCEIRO');

        $this->actingAs($master)
            ->get(route('admin.modelos', $alvo))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pages/documents/Modelos')
                ->where('alvo.email', $alvo->email)
                ->where('base_rota', 'admin.modelos')
                ->has('modelos', 1)
                ->where('modelos.0.name', 'DO ALVO'));
    }

    public function test_master_uploads_on_behalf_of_user(): void
    {
        $master = $this->master();
        $alvo = $this->owner();

        $this->actingAs($master)
            ->post(route('admin.modelos.store', $alvo), [
                'name' => 'PACOTE ADMIN',
                'form_type' => 'mdb_garantia',
                'variant' => 'limpo',
                'file' => $this->docx('principal.docx'),
                'files' => [$this->docx('segundo.docx')],
            ])
            ->assertRedirect(route('admin.modelos', $alvo));

        $template = DocumentTemplate::where('user_id', $alvo->id)->firstOrFail();
        $this->assertSame($master->id, $template->uploaded_by);
        $this->assertStringStartsWith("users/{$alvo->id}/", $template->file_path);
        $this->assertTrue(Storage::disk('public')->exists($template->file_path));
        $this->assertSame(2, DocumentTemplateFile::where('template_id', $template->id)->count());
    }

    public function test_master_updates_toggles_and_deletes_target_template(): void
    {
        $master = $this->master();
        $alvo = $this->owner();
        $template = $this->templateFor($alvo);

        $this->actingAs($master)
            ->put(route('admin.modelos.update', [$alvo, $template]), ['name' => 'RENOMEADO'])
            ->assertRedirect(route('admin.modelos', $alvo));
        $this->assertSame('RENOMEADO', $template->fresh()->name);

        $this->actingAs($master)
            ->post(route('admin.modelos.toggle', [$alvo, $template]))
            ->assertRedirect(route('admin.modelos', $alvo));
        $this->assertFalse($template->fresh()->active);

        $this->actingAs($master)
            ->delete(route('admin.modelos.destroy', [$alvo, $template]))
            ->assertRedirect(route('admin.modelos', $alvo));
        $this->assertSoftDeleted($template);
    }

    public function test_master_replaces_and_appends_files_via_method_spoofed_post(): void
    {
        $master = $this->master();
        $alvo = $this->owner();
        $template = $this->templateFor($alvo);
        $originalPath = $template->file_path;

        $this->actingAs($master)
            ->post(route('admin.modelos.update', [$alvo, $template]), [
                '_method' => 'put',
                'name' => 'NOVO NOME',
                'file' => $this->docx('substituto.docx'),
                'files' => [$this->docx('anexo.docx')],
            ])
            ->assertRedirect(route('admin.modelos', $alvo));

        $template->refresh();
        $this->assertSame($originalPath, $template->file_path);
        $this->assertSame('substituto.docx', $template->original_name);
        $this->assertSame(1, DocumentTemplateFile::where('template_id', $template->id)->count());
    }

    public function test_master_cannot_touch_template_of_another_user_via_admin_url(): void
    {
        $master = $this->master();
        $alvo = $this->owner();
        $terceiro = $this->owner();
        $template = $this->templateFor($terceiro);
        $file = DocumentTemplateFile::create([
            'user_id' => $terceiro->id,
            'template_id' => $template->id,
            'file_path' => 'users/'.$terceiro->id.'/arquivo.docx',
            'original_name' => 'arquivo.docx',
        ]);

        $this->actingAs($master);
        $this->get(route('admin.modelos.editar', [$alvo, $template]))->assertNotFound();
        $this->put(route('admin.modelos.update', [$alvo, $template]), ['name' => 'X'])->assertNotFound();
        $this->post(route('admin.modelos.toggle', [$alvo, $template]))->assertNotFound();
        $this->delete(route('admin.modelos.destroy', [$alvo, $template]))->assertNotFound();
        $this->delete(route('admin.modelos.arquivos.destroy', [$alvo, $template, $file]))->assertNotFound();
    }

    public function test_master_still_cannot_use_personal_route_for_target_template(): void
    {
        $master = $this->master();
        $alvo = $this->owner();
        $template = $this->templateFor($alvo);

        $this->actingAs($master)
            ->get(route('documentos.modelos.editar', $template))
            ->assertNotFound();
    }

    public function test_admin_screen_does_not_expose_submissions(): void
    {
        $master = $this->master();
        $alvo = $this->owner();

        $this->actingAs($master)
            ->get(route('admin.modelos', $alvo))
            ->assertInertia(fn (Assert $page) => $page->missing('submissoes'));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AdminTemplatesTest`
Expected: FAIL — rotas `admin.modelos*` inexistentes.

- [ ] **Step 3: Implement**

`DocumentTemplateManager`: mover para o serviço o corpo atual de `store`, `storeFiles`, `update`, `toggle`, `destroy`, `destroyFile`, `variantOptions`, `storageFolder` — preservando exatamente:
- `DocumentTemplate::create` com `slug = Str::slug(name)."-{$formType}-{$variant}-".Str::lower(Str::random(6))`;
- `tags = $this->processor->detectTags(Storage::disk('public')->path($path))`;
- arquivo principal gravado em `users/{owner}/{$storageFolder}/{$folderName}/` e **também** registrado como `DocumentTemplateFile` (o teste `test_store_accepts_multiple_files_for_one_template` exige 3 linhas para principal + 2 extras);
- `uploaded_by = $actor->id`;
- update substitui o arquivo no mesmo `file_path` e adiciona novos arquivos na pasta do owner.

`DocumentTemplatesController`: manter validações e redirects; delegar para o serviço com `$owner = $actor = $request->user()`. Manter `authorizeTemplate()` pessoal.

`Admin\TemplatesController`: métodos `index/edit/store/update/toggle/destroy/destroyFile(User $user, ...)`; `assertOwnership(User $user, DocumentTemplate $template)` → `abort(404)` se `$template->user_id !== $user->id`; `destroyFile` valida também `$file->template_id === $template->id && $file->user_id === $user->id`; `index/edit` enviam `modelos` do owner, `alvo` `{id,name,email}`, `base_rota = 'admin.modelos'`, `form_types`, `variant_options`; redirects para `route('admin.modelos', $user)`.

Rotas em `web_admin.php` (nomes exatos):

```php
Route::get('/usuarios/{user}/modelos', [TemplatesController::class, 'index'])->name('modelos');
Route::post('/usuarios/{user}/modelos', [TemplatesController::class, 'store'])->name('modelos.store');
Route::get('/usuarios/{user}/modelos/{template}/editar', [TemplatesController::class, 'edit'])->name('modelos.editar');
Route::put('/usuarios/{user}/modelos/{template}', [TemplatesController::class, 'update'])->name('modelos.update');
Route::delete('/usuarios/{user}/modelos/{template}', [TemplatesController::class, 'destroy'])->name('modelos.destroy');
Route::post('/usuarios/{user}/modelos/{template}/toggle', [TemplatesController::class, 'toggle'])->name('modelos.toggle');
Route::delete('/usuarios/{user}/modelos/{template}/arquivos/{file}', [TemplatesController::class, 'destroyFile'])->name('modelos.arquivos.destroy');
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=AdminTemplatesTest`
Expected: PASS (7 testes).

- [ ] **Step 5: Run regression of personal templates**

Run: `php artisan test --filter='DocumentTemplateTest|MultipleTemplateFilesTest|DocumentTemplateUploadErrorTest'`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Services/DocumentTemplateManager.php app/Http/Controllers/DocumentTemplatesController.php app/Http/Controllers/Admin/TemplatesController.php routes/AppTools/web_admin.php tests/Feature/AdminTemplatesTest.php
git commit -m "feat: permite master gerenciar modelos em nome de outros usuarios"
```

---

### Task 4: Contexto administrativo na tela de Modelos e correção do upload multipart

**Files:**
- Modify: `resources/PagesVuejs/Pages/documents/Modelos.vue`
- Test: `tests/Feature/ModelosAdminContextTest.php` (novo) e casos já cobertos em `AdminTemplatesTest`

**Interfaces:**
- Consumes: props `alvo`, `base_rota` (Task 3); rotas `admin.modelos*` e `documentos.modelos*`.
- Produces: `url(sufixo, params)` no componente; edição envia POST multipart com `_method: 'put'`.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class ModelosAdminContextTest extends TestCase
{
    private function source(): string
    {
        return file_get_contents(resource_path('PagesVuejs/Pages/documents/Modelos.vue'));
    }

    public function test_component_accepts_admin_context_props(): void
    {
        $source = $this->source();

        $this->assertStringContainsString("alvo:", $source);
        $this->assertStringContainsString("base_rota:", $source);
        $this->assertStringContainsString("url('store')", $source);
        $this->assertStringContainsString("Voltar aos usuários", $source);
    }

    public function test_edit_submits_post_with_method_spoofing(): void
    {
        $source = $this->source();

        $this->assertStringContainsString("_method: 'put'", $source);
        $this->assertStringNotContainsString('edicao.put(', $source);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=ModelosAdminContextTest`
Expected: FAIL — props e helper ausentes.

- [ ] **Step 3: Implement**

No `<script setup>`:
```js
const props = defineProps({
    // ...props atuais
    alvo: { type: Object, default: null },
    base_rota: { type: String, default: 'documentos.modelos' },
});

const url = (sufixo = '', params = []) => route(
    props.base_rota + (sufixo ? `.${sufixo}` : ''),
    props.alvo ? [props.alvo.id, ...params] : params
);
```

Substituir todos os `route('documentos.modelos...')` por `url(...)` (`''`, `'store'`, `'editar'`, `'update'`, `'toggle'`, `'destroy'`, `'arquivos.destroy'`), inclusive `router.visit(...)` pós-edição e o link “Cancelar”.

`salvarEdicao` passa a:
```js
edicao
    .transform((data) => ({ ...data, _method: 'put' }))
    .post(url('update', [props.editando.id]), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => router.visit(url()),
    });
```

Cabeçalho condicional:
- com `alvo`: eyebrow “Administração”, título `Modelos de {{ alvo.name }}`, subtítulo `{{ alvo.email }} — você está enviando e editando modelos em nome deste usuário.`, ação “Voltar aos usuários” → `route('admin.usuarios.index')`;
- sem `alvo`: manter exatamente o texto e a ação atuais.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter='ModelosAdminContextTest|AdminTemplatesTest'`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add resources/PagesVuejs/Pages/documents/Modelos.vue tests/Feature/ModelosAdminContextTest.php
git commit -m "feat: contexto admin na tela de modelos e upload via method spoofing"
```

---

### Task 5: Item de menu “Administração” apenas para master

**Files:**
- Modify: `resources/plugins/NavRouterLink.js`
- Modify: `resources/PagesVuejs/components/Navs/NavBarDesktop.vue`
- Modify: `resources/PagesVuejs/components/Navs/NavBarMobile.vue`
- Test: `tests/Feature/AdminNavigationTest.php`

**Interfaces:**
- Consumes: prop `auth.user.is_master` (Task 2).
- Produces: `navIndexFor(isMaster)` exportado; item `{ title, route: 'admin.usuarios.index', icon, masterOnly: true, match: 'admin.*' }`.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    public function test_nav_exposes_admin_item_behind_master_flag(): void
    {
        $source = file_get_contents(resource_path('plugins/NavRouterLink.js'));

        $this->assertStringContainsString('admin.usuarios.index', $source);
        $this->assertStringContainsString('masterOnly: true', $source);
        $this->assertStringContainsString('navIndexFor', $source);
    }

    public function test_both_navigation_bars_use_the_filtered_list(): void
    {
        $desktop = file_get_contents(resource_path('PagesVuejs/components/Navs/NavBarDesktop.vue'));
        $mobile = file_get_contents(resource_path('PagesVuejs/components/Navs/NavBarMobile.vue'));

        $this->assertStringContainsString('navIndexFor', $desktop);
        $this->assertStringContainsString('navIndexFor', $mobile);
        $this->assertStringContainsString('is_master', $desktop);
        $this->assertStringContainsString('is_master', $mobile);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AdminNavigationTest`
Expected: FAIL.

- [ ] **Step 3: Implement**

`NavRouterLink.js`:
```js
const administracao = {
    title: 'Administração',
    route: 'admin.usuarios.index',
    icon: 'admin_panel_settings',
    masterOnly: true,
    match: 'admin.*',
};

const navIndexFor = (isMaster = false) =>
    NavRouterIndex.filter((item) => !item.masterOnly || isMaster);
```

Incluir `administracao` em `NavRouterIndex` e exportar `navIndexFor`.

Em `NavBarDesktop.vue` e `NavBarMobile.vue`: `import { usePage } from '@inertiajs/vue3'`, `const page = usePage()`, `const links = computed(() => navIndexFor(Boolean(page.props.auth?.user?.is_master)))`; iterar `links` em vez de `NavRouterIndex`; `Active` usa `Nav.match ?? Nav.route` quando existir.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=AdminNavigationTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add resources/plugins/NavRouterLink.js resources/PagesVuejs/components/Navs/NavBarDesktop.vue resources/PagesVuejs/components/Navs/NavBarMobile.vue tests/Feature/AdminNavigationTest.php
git commit -m "feat: mostra Administracao no menu apenas para master"
```

---

### Task 6: Documentação, build, validação completa e checkpoint

**Files:**
- Modify: `docs/INSTALL_SHARED_HOSTING.md`
- Modify: `docs/superpowers/checkpoints/2026-11-29-home-redesign.md`
- Generated: `public/build/**` (via `npm run build`)

**Interfaces:**
- Consumes: tudo das tasks anteriores.
- Produces: build de produção atualizado, documentação operacional e registro do checkpoint.

- [ ] **Step 1: Documentar operação**

Em `docs/INSTALL_SHARED_HOSTING.md`, após o passo de migrate, acrescentar:
- `php artisan master:promote dono@exemplo.com` (define o único master; falha se o email não existir);
- SQL equivalente, sem credenciais.

- [ ] **Step 2: Build de produção**

Run: `npm run build`
Expected: conclusão sem erros; avisos preexistentes de assets/chunk são aceitáveis.

- [ ] **Step 3: Suíte completa SQLite**

Run: `php artisan test`
Expected: todos os testes passam, 0 falhas.

- [ ] **Step 4: Suíte completa MySQL**

Run (PowerShell, banco temporário `tools_jbs_tests` criado e removido):
```powershell
$env:DB_CONNECTION='mysql'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='3306'; $env:DB_DATABASE='tools_jbs_tests'; $env:DB_USERNAME='root'; $env:DB_PASSWORD=''
php -d extension=pdo_mysql vendor/bin/phpunit
```
Expected: 0 falhas.

- [ ] **Step 5: Smoke no navegador (desktop e mobile)**

Com os servidores locais ativos (`127.0.0.1:8202` com `pdo_mysql` e Vite em `5173`):
1. `php artisan master:promote teste@exemplo.com`;
2. login, abrir `/admin/usuarios`, buscar por nome e por email;
3. abrir “Gerenciar modelos” de um usuário, enviar um `.docx` real, conferir o registro no banco (`user_id`, `uploaded_by`, path);
4. editar substituindo arquivo e anexando outro, conferir no disco;
5. ativar/desativar e excluir;
6. viewport móvel: menu inferior mostra “Administração” apenas para o master;
7. usuário comum (sem flag) não vê o item e recebe 403 em `/admin/usuarios`;
8. capturar screenshots.

- [ ] **Step 6: Registrar checkpoint e commitar**

Adicionar ao checkpoint a decisão da flag, o comando, a correção do multipart, os testes executados e os caminhos das screenshots. Depois:

```bash
git add docs public/build
git commit -m "docs: registra area master e build de producao"
```

---

## Self-Review

- Cobertura do spec: flag/bootstrap (Task 1), gate/lista (Task 2), escrita em nome do alvo e isolamento (Task 3), tela e multipart (Task 4), menu (Task 5), operação/build/validação (Task 6).
- Interfaces consistentes: `DocumentTemplateManager` com as mesmas assinaturas no controller pessoal e admin; nomes de rota `admin.modelos*` repetidos igualmente em rotas, controllers, testes e Vue.
- Review Focus coberto por testes nas tasks 1, 2, 3 e 4.
