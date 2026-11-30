# Home Glassmorphism Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Refazer a home como uma vitrine de ferramentas responsiva (desktop/mobile), com temas claro/escuro persistentes, vidro fosco elegante e inventário do que pode ser removido depois.

**Architecture:** Tokens semânticos globais em CSS sob `html[data-theme]`; um script curto no Blade aplica o tema antes da hidratação; um composable Vue mantém o estado reativo e persiste em `localStorage`; um componente de botão accessível alterna o tema; a home existente é reestruturada em grid responsivo com cards de vidro fosco e marcadores `data-removable`.

**Tech Stack:** Vue 3, Inertia, Bootstrap 5, Vite 4, PHPUnit 10, in-app browser (Playwright MCP).

**Spec:** `docs/superpowers/specs/2026-11-29-home-glassmorphism-design.md`

## Global Constraints

- Sem dependências novas; sem migrações, rotas, controllers ou banco alterados.
- Manter rotas `editarword.page`, `conformidade.index` e o link `/addferramenta` funcionando.
- Não mexer em `LayoutIndexPages.vue` a menos que a validação mostre overflow real.
- Fallback opaco obrigatório onde `backdrop-filter` não existe; `prefers-reduced-motion` desliga transições.
- Repositório **não é git**: substituir o passo de commit por uma linha de checkpoint com comando e resultado.
- PHPUnit roda em SQLite `:memory:`; validação visual roda no servidor local com SQLite em `storage/app/manual-test.sqlite`, via variáveis de ambiente (`DB_CONNECTION=sqlite`, `DB_DATABASE=<abs>`.

## Review Focus

1. **Tema persistente após reload** — trocar para escuro, recarregar e continuar escuro. Coberto no Task 1, passo de validação no navegador.
2. **`localStorage` indisponível ou com valor inválido** — não pode quebrar a página; usar preferência do sistema como fallback. Teste: `tests/Feature/HomeThemeBootstrapTest.php` (script do Blade contém fallback `prefers-color-scheme` e `try/catch`), validação no navegador com valor inválido.
3. **Viewport mobile ~390px** — sem overflow horizontal e alvos de toque ≥44px. Coberto no Task 2, validação com `document.documentElement.scrollWidth <= innerWidth`.
4. **Sem suporte a `backdrop-filter`** — cards continuam legíveis com fundo opaco. Teste: checar no CSS a regra `@supports not (backdrop-filter: blur(...))`; validação visual com a regra desligada via `evaluate`.
5. **Foco por teclado no alternador** — `Tab` alcança o botão, `Enter`/`Espaço` troca o tema, `aria-pressed` reflete o estado. Coberto no Task 2, validação no navegador.

---

### Task 1: Fundação do tema (tokens + bootstrap + alternador)

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/app.blade.php`
- Create: `resources/PagesVuejs/composables/useTheme.js`
- Create: `resources/PagesVuejs/components/Buttons/ThemeToggle.vue`
- Modify: `resources/js/componentsJs/Buttons.js`
- Test: `tests/Feature/HomeThemeBootstrapTest.php`

**Interfaces:**
- Consumes: nada (primeira task).
- Produces: `useTheme()` com `theme` (ref), `toggleTheme()`, `setTheme(value)`; `data-theme` no `<html>`; token CSS `--surface`, `--surface-glass`, `--text`, `--text-muted`, `--accent`, `--border`, `--shadow`, `--radius`, `--space`, `--glass-blur`; componente global `ThemeToggle`.

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/HomeThemeBootstrapTest.php`: com `$this->withoutVite()` e `$this->actingAs(User::factory()->create())`, fazer `get('/')` e afirmar `assertOk()`, `assertSee('data-theme', false)`, `assertSee('tocare.theme', false)` e `assertSee('prefers-color-scheme', false)`.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=HomeThemeBootstrapTest`
Expected: FAIL — `data-theme` ainda não existe no HTML.

- [ ] **Step 3: Implementar os tokens e o fallback opaco em `resources/css/app.css`**

Adicionar `:root` (tema claro) e `html[data-theme="dark"]` com os tokens da Interfaces; classe `.glass-panel` usando `backdrop-filter: blur(var(--glass-blur))` e fundo semitransparente; regra `@supports not (backdrop-filter: blur(1px))` com cor opaca equivalente; `@media (prefers-reduced-motion: reduce)` zerando `transition`/`animation`. Cores: acento azul `#003366` no claro e versão clara equivalente no escuro; texto com contraste ≥ 4.5:1 nos dois temas.

- [ ] **Step 4: Implementar o bootstrap do tema em `resources/views/app.blade.php`**

Inserir script inline no `<head>`, antes de `@vite`, que: lê `localStorage.getItem('tocare.theme')` dentro de `try/catch`; usa o valor somente se for `light` ou `dark`; senão usa `window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'`; aplica `document.documentElement.dataset.theme` e atualiza `meta[name="theme-color"]`.

- [ ] **Step 5: Implementar `resources/PagesVuejs/composables/useTheme.js`**

Expor `theme` (ref inicializada com `document.documentElement.dataset.theme`), `setTheme(value)` (aceita só `light|dark`, aplica no `<html>`, atualiza o meta, persiste com `try/catch`) e `toggleTheme()` (inverte o valor). Compartilhar um único `ref` no módulo para sincronizar vários consumidores.

- [ ] **Step 6: Implementar e registrar `ThemeToggle.vue`**

Botão com `aria-label` descritivo, `aria-pressed` ligado a `theme === 'dark'`, ícone lua/sol via `<span class="material-symbols-outlined">`, chamada `toggleTheme()` no clique. Registrar em `resources/js/componentsJs/Buttons.js` como `ThemeToggle`.

- [ ] **Step 7: Rodar o teste e validar no navegador**

Run: `php artisan test --filter=HomeThemeBootstrapTest` → PASS. No navegador (home logada), alternar tema e confirmar `document.documentElement.dataset.theme`, persistência após reload, `aria-pressed` e foco visível via `Tab`.

- [ ] **Step 8: Registrar checkpoint**

Linha em `docs/superpowers/checkpoints/2026-11-29-home-redesign.md`: comando, resultado e arquivos alterados.

---

### Task 2: Home responsiva com cards de vidro fosco e marcação dos removíveis

**Files:**
- Modify: `resources/PagesVuejs/Pages/index/index.vue`
- Test: validação no navegador (desktop ~1366px e mobile ~390px), dois temas

**Interfaces:**
- Consumes: tokens `--surface-glass`, `--text`, `--text-muted`, `--accent`, `--border`, `--shadow`, `--radius`, `--space` e componente global `ThemeToggle` do Task 1.
- Produces: `data-removable="atalho-temporario"` nos dois cards de ferramenta e `data-removable="card-adicionar"` no card “+”.

- [ ] **Step 1: Escrever o teste de estrutura que falha**

`tests/Feature/HomeLayoutTest.php`: com `withoutVite()` e usuário autenticado, `get('/')` → `assertOk()` e `assertInertia(fn ($page) => $page->component('Pages/index/index')->has('canLogin')->has('canRegister'))`. Em seguida, verificar no navegador que a home ainda carrega (baseline antes da mudança).

- [ ] **Step 2: Rodar o teste e confirmar que a baseline passa**

Run: `php artisan test --filter=HomeLayoutTest` → PASS (é teste de não-regressão; a falha esperada aqui é a ausência dos marcadores na validação visual).

- [ ] **Step 3: Reestruturar o template da home**

Substituir os três blocos `.card-mobile` por: cabeçalho com título “Ferramentas”, subtítulo “Automações para o seu escritório” e `<ThemeToggle />`; um container `.tools-grid` com os dois `<Link>` e o `<a href="/addferramenta">`, todos com `data-removable` conforme Interfaces. Manter textos e rotas atuais. Sem ícones novos, sem bibliotecas novas.

- [ ] **Step 4: Reescrever o CSS scoped da home**

Usar apenas os tokens globais: `.tools-grid` com `display:grid`, `grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr))` e `gap: var(--space)`; cards com `background: var(--surface-glass)`, `backdrop-filter: blur(var(--glass-blur))`, `border: 1px solid var(--border)`, `box-shadow: var(--shadow)`, `border-radius: var(--radius)`, `min-height: 44px` nos alvos clicáveis; `:hover`/`:focus-visible` com leve elevação e contorno de foco; remover o gradiente saturado de 16px e o `scale(1.05)` exagerado.

- [ ] **Step 5: Validar desktop e mobile nos dois temas**

No navegador: 1366×768 e 390×844, claro e escuro. Verificar `scrollWidth <= innerWidth`, cards legíveis, foco por `Tab`, hover, e nenhuma requisição 4xx/5xx. Capturar screenshots em `docs/superpowers/checkpoints/screenshots/` (`04-home-desktop-claro.png`, `05-home-desktop-escuro.png`, `06-home-mobile-claro.png`, `07-home-mobile-escuro.png`).

- [ ] **Step 6: Rodar testes e registrar checkpoint**

Run: `php artisan test --filter=HomeLayoutTest` → PASS. Linha de checkpoint com comandos, screenshots e decisões (inclusive o conflito de paleta, se houver).

---

### Task 12: Modelos elegantes com arrastar e soltar

**Files:**
- Modify: `resources/PagesVuejs/Pages/documents/Modelos.vue`
- Test: `tests/Feature/ModelosAppearanceTest.php`

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/ModelosAppearanceTest.php`: (a) com usuário com permissão `documents.templates.manage`, `get('/documentos/modelos')` → `assertOk()` e `assertInertia` com componente `Pages/documents/Modelos` e props `modelos`/`form_types`; (b) ler o fonte e afirmar `glass-panel`, `var(--surface-glass)`, `docs-header`, `drop-zone`, `@drop.prevent`, `filtroFerramenta` e ausência de `--doc-surface: #ffffff`.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=ModelosAppearanceTest` → FAIL.

- [ ] **Step 3: Reestilizar e tornar o envio dinâmico**

Cabeçalho `docs-header` com eyebrow “Documentos”, título “Modelos” e botão “Voltar ao histórico” em `btn-docs`; seção `01 Enviar modelo` com zona `.drop-zone` (`@dragover.prevent`, `@drop.prevent`, estado `arrastando`), input de arquivo acessível, autopreenchimento do nome a partir do arquivo; selects de ferramenta/variante mantidos; seção `02 Modelos cadastrados` com chips de filtro por ferramenta e tabela tematizada (`--bs-table-*` transparentes). Modo edição mantém os mesmos campos e ações.

- [ ] **Step 4: Rodar o teste e validar no navegador**

Run: `php artisan test --filter='ModelosAppearanceTest|DocumentTemplateTest'` → PASS. Playwright: 1366px e 390px, claro e escuro; soltar um `.docx` na zona preenche o campo de arquivo e o nome; filtro por ferramenta reduz a lista; ativar/desativar funciona; sem overflow e sem erros de console.

---

### Task 10: Telas de download no mesmo padrão visual

**Files:**
- Modify: `resources/PagesVuejs/Pages/word/savefile.vue`, `conformidadeSavefile.vue`
- Test: `tests/Feature/DownloadPagesAppearanceTest.php`

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/DownloadPagesAppearanceTest.php`: ler os dois arquivos e afirmar que contêm `glass-panel`, `var(--surface-glass)`, `docs-header`, `docs-alert` e que não contêm `--doc-surface: #ffffff`.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=DownloadPagesAppearanceTest` → FAIL.

- [ ] **Step 3: Reestilizar os dois componentes**

Cabeçalho no padrão (eyebrow, título, subtítulo, botão “Voltar ao formulário” com `btn-docs`); alerts `docs-alert--info`/`--success`/`--error`; card `glass-panel` com tabela tematizada (`--bs-table-*` transparentes, linhas com `var(--border)`); card de e-mail com `.form-section` e botão `btn-docs--primary`. Manter `download_links`, `arquivos`, `SendMail` e `sendingMail()` intactos.

- [ ] **Step 4: Rodar o teste e validar no navegador**

Run: `php artisan test --filter=DownloadPagesAppearanceTest` → PASS. Playwright: 1366px e 390px, claro e escuro; download real com nome correto; sem overflow e sem erros de console.

---

### Task 11: Login com vidro fosco e tema claro/escuro

**Files:**
- Modify: `resources/PagesVuejs/Auth/Login.vue`
- Test: `tests/Feature/LoginAppearanceTest.php`

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/LoginAppearanceTest.php`: ler `Login.vue` e afirmar que contém `glass-panel`, `var(--surface-glass)`, `var(--text)`, `visually-hidden` e que não contém `fundo_login.jpg` nem `--doc-primary`.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=LoginAppearanceTest` → FAIL.

- [ ] **Step 3: Reestilizar o login mantendo a lógica**

Cartão `.glass-panel` central; fundo com tokens (`var(--surface)` + brilho sutil do acento); campos com `var(--surface-raised)`/`var(--text)`; botões `btn-docs`/primário; alertas `docs-alert`; labels ocultos para acessibilidade; `aria-label` no botão de mostrar senha. Preservar `submitLogin`, `loginWithGoogle`, `showPassword`, `status`, `message`, `remember` e os links.

- [ ] **Step 4: Rodar o teste e validar no navegador**

Run: `php artisan test --filter=LoginAppearanceTest` → PASS. Playwright: login em claro e escuro, 1366px e 390px, sem overflow, campos focáveis e login real com credenciais de teste redirecionando para a home.

---

### Task 9: Download somente pela tela “Continuar editando”

**Files:**
- Modify: `resources/PagesVuejs/Pages/documents/Historico.vue`
- Modify: `resources/PagesVuejs/Pages/documents/Detalhes.vue`
- Modify: `app/Http/Controllers/DocumentsController.php`
- Test: `tests/Feature/HistoryDownloadRemovalTest.php`, `tests/Feature/DocumentIsolationHardeningTest.php`, `tests/Feature/LatestFileOnlyTest.php`

**Interfaces:**
- Consumes: rota `documentos.download`, policy `DocumentPolicy::download`, `DocumentSubmission::forUser`.
- Produces: nenhuma rota/props nova; `savefile.vue`/`conformidadeSavefile.vue` continuam com `download_links`.

- [ ] **Step 1: Escrever os testes que falham**

(a) `HistoryDownloadRemovalTest`: ler `Historico.vue` e `Detalhes.vue` e afirmar que não contêm `Baixar` nem `route('salvar.documentos'` / `download_url`; ler `savefile.vue` e afirmar que contém `download_links`. (b) `DocumentIsolationHardeningTest`: criar submissão do usuário A com um `DocumentGeneratedFile` cujo `user_id` é B; autenticado como A, `get(route('documentos.download', $file))` → 403. (c) `LatestFileOnlyTest`: com `Storage::fake('public')` e template criado, gerar duas vezes com produtores diferentes; afirmar que só o arquivo da última geração existe em `users/{id}/mdb_garantia/doc_editados`, que o arquivo antigo não existe mais e que as duas submissões permanecem no banco.

- [ ] **Step 2: Rodar os testes e confirmar a falha**

Run: `php artisan test --filter='HistoryDownloadRemovalTest|DocumentIsolationHardeningTest|LatestFileOnlyTest'` → FAIL (botões presentes; download ainda 200; arquivos antigos podem existir).

- [ ] **Step 3: Remover os botões de download**

Em `Historico.vue`, remover o `<Link>` “Baixar” da coluna Ações (manter “Continuar editando” e “Detalhes”). Em `Detalhes.vue`, remover o `<a>` “Baixar” da lista de arquivos (manter os nomes). Não alterar os arquivos `savefile.vue` / `conformidadeSavefile.vue`.

- [ ] **Step 4: Reforçar o isolamento no download**

Em `DocumentsController@download`, após a policy, verificar `$file->user_id !== auth()->id()` e `abort(403)`. Manter a checagem de existência do arquivo e o `Content-Disposition` atuais.

- [ ] **Step 5: Rodar os testes e validar no navegador**

Run: filtro dos três testes → PASS. No navegador: histórico sem botão Baixar, detalhes sem link Baixar, “Continuar editando” → formulário → gerar → tela com link de download funcionando; arquivo baixado com nome correto.

---

### Task 8: Topo principal acima do conteúdo (todas as páginas)

**Files:**
- Modify: `resources/PagesVuejs/components/Navs/NavbarTop.vue`
- Modify: `resources/PagesVuejs/components/Navs/NavBarSubPage.vue`
- Modify: `resources/PagesVuejs/components/Navs/NavBarPageAcess.vue`
- Modify: `resources/PagesVuejs/components/Navs/NavBarDesktop.vue`
- Test: `tests/Feature/TopBarStackingTest.php`

**Interfaces:** nenhuma nova; apenas ordem de pintura das barras fixas.

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/TopBarStackingTest.php`: ler os quatro arquivos de navegação e afirmar que cada um contém `z-index: 1000;`.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=TopBarStackingTest` → FAIL.

- [ ] **Step 3: Aplicar o z-index somente nas barras superiores**

Em `NavbarTop.vue` (`.TobnavBar .navbar`), `NavBarSubPage.vue` (`.LayoutSupPage .navbar`), `NavBarPageAcess.vue` (`.LayoutPageAcess .navbar`) e `NavBarDesktop.vue` (`.desktop-nav`): `z-index: 1000;`. Não alterar `.icon-bar` (já usa 99), nem qualquer outra regra.

- [ ] **Step 4: Rodar o teste e validar no navegador**

Run: `php artisan test --filter=TopBarStackingTest` → PASS. Playwright: em 390px, rolar 300px em `/`, `/editardoc`, `/documentos/historico` e `/declaracao-conformidade`; `document.elementFromPoint(200, 28)` deve pertencer ao topo, não ao card. Em 1366px, mesma checagem em `/editardoc`. Sem mudanças visuais além da ordem de pintura.

---

### Task 7: Conformidade no mesmo padrão visual

**Files:**
- Modify: `resources/PagesVuejs/Pages/word/conformidade.vue`
- Test: `tests/Feature/ConformidadePageTest.php`

**Interfaces:**
- Consumes: tokens globais do Task 1, `.glass-panel`, padrão `.btn-docs`/`.docs-header`/`.docs-alert`/`.form-section`/`.docs-footer` dos Tasks 5–6.
- Produces: nenhuma interface nova; props e payload do POST intactos.

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/ConformidadePageTest.php`: (a) `withoutVite()` + autenticado, `get('/declaracao-conformidade')` → `assertOk()` e `assertInertia` com componente `Pages/word/conformidade` e props `RotaPost`, `form_type`, `form`; (b) ler o fonte e afirmar `glass-panel`, `var(--surface-glass)`, `Identificação`, `Emissão`, `docs-alert`, `docs-footer` e ausência de `--doc-surface: #ffffff`.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=ConformidadePageTest` → FAIL.

- [ ] **Step 3: Reestruturar template mantendo a lógica**

Mesmo cabeçalho/card/rodapé do formulário; duas seções numeradas com os 5 campos visíveis (GTA, produtor, fazenda, município, data atual); alerta de edição e de erro com `docs-alert`; `enviar()` continua chamando `form.post(route(props.RotaPost))`, agora com `onError` para exibir o alerta.

- [ ] **Step 4: Reescrever CSS scoped com tokens**

Remover tokens locais fixos; usar os mesmos tokens e regras de input/foco/erro de `/editardoc`.

- [ ] **Step 5: Rodar o teste e validar no navegador**

Run: `php artisan test --filter=ConformidadePageTest` → PASS. Playwright 1366px e 390px, claro e escuro: cards com blur, 2 seções, 6 campos, sem overflow, console limpo; submit com dados de teste redireciona para `/conformidade-file-save`. Screenshots `19-conformidade-claro.jpeg`, `20-conformidade-escuro.jpeg`, `21-conformidade-mobile.jpeg`.

---

### Task 6: Histórico de documentos no mesmo padrão visual

**Files:**
- Modify: `resources/PagesVuejs/Pages/documents/Historico.vue`
- Test: `tests/Feature/HistoricoPageTest.php`

**Interfaces:**
- Consumes: tokens globais do Task 1, `.glass-panel`, padrão `.btn-docs`/`.docs-header`/`.docs-alert` do Task 5.
- Produces: nenhuma interface nova; props, filtros, paginação e rotas intactos.

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/HistoricoPageTest.php`: (a) `withoutVite()` + usuário autenticado, `get('/documentos/historico')` → `assertOk()` e `assertInertia` com componente `Pages/documents/Historico` e props `busca`, `tipo`, `submissoes`, `canManage`; (b) ler o fonte e afirmar `glass-panel`, `var(--surface-glass)`, `Filtros`, `docs-footer` e ausência de `--doc-surface: #ffffff`.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=HistoricoPageTest` → FAIL.

- [ ] **Step 3: Reestruturar template mantendo a lógica**

Mesmo cabeçalho do formulário (eyebrow, título, subtítulo, ações com `btn-docs`); card de filtros com `<h2>Filtros</h2>` e os mesmos `v-model`/métodos; card da tabela com `table-responsive`, badges, estado vazio e paginação com `btn-docs`. Não alterar `filtros`, `buscar`, `limpar`, `formatarData`, `rotuloTipo`, `rotuloPaginacao` nem rotas.

- [ ] **Step 4: Reescrever CSS scoped com tokens**

Remover tokens locais fixos; usar `var(--surface-glass)`, `var(--surface-raised)`, `var(--text)`, `var(--text-muted)`, `var(--border)`, `var(--accent)`, `var(--accent-strong)`, `var(--on-accent)`, `var(--focus)`. Inputs ≥44px, foco visível, badges legíveis nos dois temas, `overflow-x-auto` na tabela, `prefers-reduced-motion`.

- [ ] **Step 5: Rodar o teste e validar no navegador**

Run: `php artisan test --filter=HistoricoPageTest` → PASS. Playwright 1366px e 390px, claro e escuro: cards com blur, filtro por nome retorna 1 linha, limpar restaura 3, sem overflow, console limpo. Screenshots `15-historico-claro.jpeg`, `16-historico-escuro.jpeg`, `17-historico-mobile.jpeg`.

---

### Task 5: Formulário `/editardoc` elegante e temático

**Files:**
- Modify: `resources/PagesVuejs/Pages/word/index.vue`
- Test: `tests/Feature/EditDocFormTest.php`

**Interfaces:**
- Consumes: tokens globais do Task 1 (`--surface-glass`, `--text`, `--text-muted`, `--accent`, `--border`, `--shadow`, `--radius`, `--space`, `--focus`) e `.glass-panel`.
- Produces: nenhuma interface nova; props, rotas e payload do POST permanecem idênticos.

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/EditDocFormTest.php`: (a) com `withoutVite()` e usuário autenticado, `get('/editardoc')` → `assertOk()` e `assertInertia(fn ($page) => $page->component('Pages/word/index')->has('RotaPost')->has('form')->has('defaults'))`; (b) ler o código-fonte e afirmar que contém `glass-panel`, `var(--surface-glass)`, `Produtor e terra`, `Abate e embarque`, `Emissão` e **não** contém `--doc-surface: #ffffff`.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=EditDocFormTest` → FAIL (tokens locais ainda hardcoded).

- [ ] **Step 3: Reestruturar o template em seções**

Manter `<form>`, `<input type="hidden">`, todos os `id`, `v-model`, `:class` de erro e mensagens. Envolver os campos em `<section class="form-section">` com `<h2>`/`<p>` discretos nos três grupos. Cabeçalho com título/subtítulo e botões Histórico/Novo documento; alertas de edição/erro com classes temáticas.

- [ ] **Step 4: Reescrever o CSS scoped com tokens**

Remover `--doc-surface: #ffffff`; usar `var(--surface-glass)`, `var(--border)`, `var(--text)`, `var(--text-muted)`, `var(--accent-strong)`, `var(--shadow)`, `var(--radius)`. Inputs/selects/textareas com `min-height:44px`, `background: var(--surface-raised)`, `color: var(--text)`, `border-color: var(--border)`, `:focus-visible` com `var(--focus)`, `.is-invalid` com cor de erro legível nos dois temas. Manter grid responsivo e `prefers-reduced-motion`.

- [ ] **Step 5: Rodar o teste e validar no navegador**

Run: `php artisan test --filter=EditDocFormTest` → PASS. Playwright: 1366px e 390px, claro e escuro; verificar tema aplicado, 14 campos, 3 seções, foco, sem overflow, sem erros de console; submeter o formulário com dados de teste e confirmar redirect para `/file-save` (fluxo existente). Screenshots `11-editardoc-claro.jpeg`, `12-editardoc-escuro.jpeg`, `13-editardoc-mobile.jpeg`.

---

### Task 4: Menu desktop × mobile na home

**Files:**
- Create: `resources/PagesVuejs/components/Navs/NavBarDesktop.vue`
- Modify: `resources/PagesVuejs/components/Layouts/LayoutIndexPages.vue`
- Modify: `resources/js/componentsJs/Navs.js`
- Test: `tests/Feature/HomeNavigationTest.php`

**Interfaces:**
- Consumes: `NavRouterIndex` de `resources/plugins/NavRouterLink.js`, `user`/`avatarUrl` de `resources/plugins/DadosUser.js`, `UserModal`, tokens do Task 1.
- Produces: componente global `NavBarDesktop`; classes Bootstrap `d-none d-lg-block` (desktop) e `d-lg-none` (mobile) no layout da home.

- [ ] **Step 1: Escrever o teste que falha**

`tests/Feature/HomeNavigationTest.php`: ler `LayoutIndexPages.vue` e afirmar que contém `<NavBarDesktop class="d-none d-lg-block" />` e `<NavBarMobile class="d-lg-none" />`; ler `NavBarDesktop.vue` e afirmar que contém `NavRouterIndex` e `route(Nav.route)`.

- [ ] **Step 2: Rodar o teste e confirmar a falha**

Run: `php artisan test --filter=HomeNavigationTest` → FAIL (arquivo/componente ausente).

- [ ] **Step 3: Criar `NavBarDesktop.vue`**

Barra superior fixa (`position: fixed`, altura 56px, `background: var(--surface-raised)`, `border-bottom: 1px solid var(--border)`, `z-index: 100`) com `LogoApp`, `<Link>` para cada item de `NavRouterIndex` (ícone `material-symbols-outlined` + título), classe `active` via `route().current(Nav.route)` e botão de avatar 44×44 que abre o `UserModal` existente. `aria-label` no botão do avatar, `:focus-visible` com `--focus`.

- [ ] **Step 4: Registrar e usar o componente**

Registrar `NavBarDesktop` em `resources/js/componentsJs/Navs.js`; trocar `<NavBarMobile />` por `<NavBarMobile class="d-lg-none" />` + `<NavBarDesktop class="d-none d-lg-block" />` em `LayoutIndexPages.vue`.

- [ ] **Step 5: Rodar o teste e validar no navegador**

Run: `php artisan test --filter=HomeNavigationTest` → PASS. No navegador: 1366px → `.NavBarDesktop` visível e `.icon-bar` oculta; 390px → `.icon-bar` visível e `.NavBarDesktop` oculta; sem overflow e sem erros de console. Screenshots `08-home-desktop-menu.jpeg` e `09-home-mobile-menu.jpeg`.

---

### Task 3: Fechamento — inventário de removíveis e verificação final

**Files:**
- Modify: `docs/superpowers/checkpoints/2026-11-29-home-redesign.md`
- Test: suíte PHPUnit + inspeção visual das screenshots

**Interfaces:**
- Consumes: `data-removable` do Task 2 e evidências dos Tasks 1–2.
- Produces: checklist “Removíveis no futuro” com item, arquivo, motivo e condição de remoção.

- [ ] **Step 1: Escrever o inventário de removíveis**

No checkpoint, listar: (a) atalhos “Modelo B e Carta de Garantia” e “DECLARAÇÃO DE CONFORMIDADE”, (b) card “+”, (c) `CapaAbertura type="time"` e `Loading` do layout, se a validação mostrar que são apenas decorativos. Para cada um: arquivo, por que é provisório e o que deve existir antes de remover.

- [ ] **Step 2: Rodar a suíte e o build**

Run: `php artisan test` e `npm run build`. Expected: nenhuma falha **nova** (as 5 falhas preexistentes nomeadas no checkpoint `2026-11-27.md` podem continuar). Build ✓.

- [ ] **Step 3: Inspeção visual final e limitações**

Inspecionar as quatro screenshots; comparar com os tokens e com o pedido (elegância, vidro fosco contido, dois temas). Refinar no máximo três ciclos. Registrar o que não foi possível verificar (ex.: navegador sem suporte real a `backdrop-filter`) e encerrar o checkpoint com “pronto para ajustes”.

---

### Task 13: Baixar todos os documentos (sem ZIP)

**Files:** `resources/PagesVuejs/Pages/word/savefile.vue`, `conformidadeSavefile.vue`
**Test:** `tests/Feature/DownloadAllTest.php`

- [ ] **Step 1:** Teste de fonte: os dois arquivos contêm `baixarTodos`, `download_links[arquivo]` e loop sobre `arquivos`; não contêm `ZipArchive`/`jszip`. Rodar → FAIL.
- [ ] **Step 2:** Implementar `baixarTodos()`: para cada nome, resolver `download_links[arquivo] || \`${url}/${arquivo}\``, criar `<a download>`, clicar e aguardar ~120ms entre cliques. Botão “Baixar todos” desabilitado quando não há arquivos; manter links individuais.
- [ ] **Step 3:** Rodar teste + `DocumentFlowTest` → PASS; Playwright valida um evento `download` por arquivo, sem ZIP.

### Task 14: Mover modelos entre ferramentas por arrastar e soltar

**Files:** `routes/AppTools/web_ferramentas.php`, `DocumentTemplatesController.php`, `Modelos.vue`
**Test:** `tests/Feature/ModelMoveTest.php`

- [ ] **Step 1:** Teste: rota `documentos.modelos.mover` atualiza `form_type`/`variant` e move o `.docx` para `users/{id}/{storageFolder}/{folder}/`; variante inválida → erro; modelo de outro usuário → 404. Rodar → FAIL.
- [ ] **Step 2:** Implementar `POST /documentos/modelos/{template}/mover` com `authorizeTemplate`, validação contra `config('forms')` e `Storage::move` sem sobrescrever arquivo existente.
- [ ] **Step 3:** Vue: `modeloArrastando`, linhas `draggable`, seção “03 Organizar por ferramenta” com cartões por ferramenta/variante e `@drop.prevent` chamando a nova rota.
- [ ] **Step 4:** Rodar testes + Playwright (arrastar para cartão de outra ferramenta).

### Task 15: Carregamento tecnológico (Loading + CapaAbertura)

**Files:** create `resources/PagesVuejs/components/Applications/LoadingMark.vue`; modify `Loading.vue`, `CapaAbertura.vue`
**Test:** `tests/Feature/LoaderAppearanceTest.php`

- [ ] **Step 1:** Teste de fonte: `LoadingMark.vue` contém `stroke-dasharray`, `build` e `aria-hidden`; `Loading.vue` e `CapaAbertura.vue` contêm `LoadingMark` e `prefers-reduced-motion`, e não contêm `#3498db` nem o gradiente arco-íris. Rodar → FAIL.
- [ ] **Step 2:** Criar `LoadingMark.vue`: SVG com anel externo animado, ícone de ferramenta central e três barras de dados escalonadas; tamanho configurável; `aria-hidden` quando decorativo.
- [ ] **Step 3:** Atualizar `Loading.vue`: overlay em vidro fosco com tokens, marca central e texto “Preparando ferramentas…”; manter `router.on('start'|'finish')`.
- [ ] **Step 4:** Atualizar `CapaAbertura.vue`: mesma marca sobre fundo tematizado com grade sutil; manter `type="time"`, `segundos` e `sessionStorage`.
- [ ] **Step 5:** Rodar testes e validar no navegador (overlay e splash em claro/escuro; reduced-motion sem loop infinito).

---

### Task 23: vários Word por modelo

**Files:** create migration `..._000004_create_document_template_files_table.php`, `app/Models/DocumentTemplateFile.php`, `tests/Feature/MultipleTemplateFilesTest.php`; modify `DocumentTemplate.php`, `DocumentTemplatesController.php`, `DocumentGenerationService.php`, `web_ferramentas.php`, `Modelos.vue`.

- [ ] **Step 1:** Testes (RED): migration com backfill cria 1 arquivo por modelo existente; `store` com `files[]` cria N arquivos no modelo; geração com modelo selecionado produz 1 `.docx` por arquivo com nomes distintos; remoção de arquivo exige dono do modelo.
- [ ] **Step 2:** Migration + modelo `DocumentTemplateFile`: `template_id`/`user_id`/`file_path`/`original_name`/`tags`, FK cascade; backfill em PHP lendo `document_templates.file_path`; relação `files()` no `DocumentTemplate`.
- [ ] **Step 3:** Controller: `store` aceita `file` e `files[]`, grava todos em `document_template_files` (mantendo `file_path` do primeiro); `update` aceita `files[]` para adicionar; nova rota `DELETE /documentos/modelos/{template}/arquivos/{file}` com checagem de propriedade.
- [ ] **Step 4:** Serviço: `templates()` retorna uma entrada por arquivo (nome baseado em `original_name`), com fallback para `file_path` legado; `persist()` usa esse nome para cada arquivo gerado; nenhuma colisão de nomes.
- [ ] **Step 5:** UI `Modelos.vue`: input `multiple`, lista de arquivos por modelo com contador e botão remover, formulário de edição permite adicionar arquivos; manter padrão visual e drag-and-drop.
- [ ] **Step 6:** Rodar suíte + build e validar no navegador: modelo com 2 arquivos gera 2 Word no mesmo submit; download individual e “Baixar todos” continuam funcionando.
