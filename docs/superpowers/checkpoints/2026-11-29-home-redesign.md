# SDD ledger — plan: docs/superpowers/plans/2026-11-29-home-glassmorphism.md

## Setup

- Execução: **nativa nesta sessão**, escolhida pelo usuário. Sem worktree e sem commits: o diretório não é repositório git (confirmado no checkpoint `2026-11-27.md`). Ledger = este arquivo; o passo "Commit" de cada task vira uma linha aqui com comando e resultado. Ruling: adaptar o fluxo do executing-plans sem git — o que se perde é o histórico de commits; o que se mantém é RED→GREEN por task e o registro escrito.
- Spec de referência: `docs/superpowers/specs/2026-11-29-home-glassmorphism-design.md` (autoridade em caso de conflito com o plano).
- Ambiente de validação: PHP 8.3 sem `pdo_mysql`; servidor local na porta 8202 com SQLite via variáveis de ambiente (`DB_CONNECTION=sqlite`, `DB_DATABASE=storage/app/manual-test.sqlite` em caminho absoluto). Vite dev na porta 5173. Usuário de teste: `teste@exemplo.com` / `password123` (senha vinda do fixture `seed_manual.php`, não registrada em segredo de produção).
- Pre-flight de interfaces: Task 2 consome os tokens `--surface-glass`, `--text`, `--text-muted`, `--accent`, `--border`, `--shadow`, `--radius`, `--space`, o composable `useTheme()` e o componente global `ThemeToggle` produzidos pela Task 1. Nomes conferem entre as duas tasks. OK.
- Ruling: conflito entre as paletas sugeridas pelas skills `glassmorphism` (#1856FF) e `impeccable` (#CC8800) e a identidade existente do projeto (azul `#003366`, registrada no checkpoint 2026-11-27). Prevalece a identidade do projeto, conforme a precedência das regras globais de design. Custo se errado: a home ficaria descolada do restante do app.
- Ruling: skills de design aplicadas como orquestração — `design-studio`, `brainstorming`, `writing-plans`, `executing-plans`, `test-driven-development`, `glassmorphism`, `impeccable`, `ui-ux-pro-max`, `browser`. Nenhuma dependência nova será instalada; Bootstrap 5 e CSS/SCSS existentes são suficientes.

## Tasks

### Task 1: complete — tests: `php artisan test --filter=HomeThemeBootstrapTest` → 1 passed (4 assertions); validação real no navegador OK
- Arquivos criados: `resources/PagesVuejs/composables/useTheme.js`, `resources/PagesVuejs/components/Buttons/ThemeToggle.vue`, `tests/Feature/HomeThemeBootstrapTest.php`. Modificados: `resources/css/app.css`, `resources/views/app.blade.php`, `resources/js/componentsJs/Buttons.js`, `resources/PagesVuejs/components/Navs/ColorNav.vue`.
- RED→GREEN: teste falhou em `data-theme` antes do bootstrap do Blade e passou depois. Custo se errado: nenhum comportamento de produção alterado além do tema.
- Ruling: `ColorNav.vue` sobrescrevia `meta[name="theme-color"]` com `#3498db` fixo no `onMounted`, apagando a cor do tema. Passou a usar o `useTheme()` quando não recebe `color` explícito. Custo se errado: páginas que passam `color` explícito mantêm o comportamento atual; páginas sem prop agora acompanham o tema (desejado).
- Ruling: imports do composable precisam da extensão `.js` (`@PagesVuejs/composables/useTheme.js`). Sem ela, o Vite 4 resolve para `/@id/...useTheme` e devolve 404, quebrando o entry point. Custo se errado: nenhum — é apenas forma de import.
- Ruling: o watcher do Vite não percebeu edições feitas depois do restart (nenhum log de HMR); a validação foi feita após reiniciar `npm run dev`. Custo se errado: é necessário reiniciar o Vite após editar arquivos neste ambiente; registrado para as próximas tasks.
- Verificado no navegador: `data-theme=dark` no `<html>` (preferência do sistema), tokens `--surface=#0b1220` e `--accent=#7fb4ff` aplicados, `theme-color=#0b1220`, app montado e console sem erros; `localStorage('tocare.theme')='light'` persistiu após reload (`#ffffff`); valor inválido caiu para a preferência do sistema (dark).
- Limitação: alternador ainda não está renderizado na home (vem na Task 2); a validação desta task cobriu bootstrap, tokens e persistência.

### Task 2: complete — tests: `php artisan test --filter='HomeThemeBootstrapTest|HomeLayoutTest'` → 3 passed (16 assertions); validação real no navegador OK
- Arquivos modificados: `resources/PagesVuejs/Pages/index/index.vue` (header, grid, cards de vidro fosco, `data-removable` e ajustes de navegação), `resources/css/app.css` (token `--nav-active`). Criado: `tests/Feature/HomeLayoutTest.php`.
- RED→GREEN: `HomeLayoutTest::test_home_marks_temporary_items_as_removable` falhou antes das marcações e passou depois; `test_home_keeps_its_route_and_inertia_props` já passava (não-regressão de rota/props).
- Ruling: a home usa um único componente responsivo (grid `auto-fit` com `minmax(min(100%, 300px), 1fr)`), não dois componentes por viewport — opção aprovada pelo usuário. Custo se errado: menos controle por platform, porém sem duplicação de marcação.
- Ruling (1º ciclo visual): `ColorNav`/`navbar.css` tinham cores fixas e, no tema escuro, a barra superior ficava clara e a inferior com contraste baixo. Sobrescrevi somente dentro de `.indexpage` via `:deep()`, com token `--nav-active` (laranja `#ca3d12` no claro, `#ff8a5c` no escuro) para preservar a identidade do ativo. Custo se errado: fora da home as barras continuam como antes (escopo deliberado).
- Ruling (2º ciclo visual): `LayoutIndexPages .layoutPage { margin-top: 60px }` colapsava com a `body` e deixava 60px de fundo branco acima da home no tema escuro. Adicionei `display: flow-root` em `.indexpage` para conter a margem; verificado `indexTop=0`, `bodyTop=0` e elemento sob a barra com `rgb(11,18,32)`. Custo se errado: nenhuma mudança de layout em outras páginas.
- Verificado em Playwright MCP (viewport 1366×768 e 390×844, claro e escuro): sem overflow horizontal (`scrollWidth === innerWidth`), grid com 3 colunas no desktop e 1 coluna no mobile, cards com 132px/96px de altura mínima, `backdrop-filter: blur(14px)`, 3 itens `data-removable`, alternador 44×44px com `aria-pressed` correto, `Tab` alcança o botão com outline 2px e `Enter` troca o tema; console sem erros.
- Screenshots (inspecionadas visualmente nos 4 cenários): `docs/superpowers/checkpoints/screenshots/04-home-desktop-claro.jpeg`, `05-home-desktop-escuro.jpeg`, `06-home-mobile-claro.jpeg`, `07-home-mobile-escuro.jpeg`.
- Observação: o link `/addferramenta` ainda leva a 404 (comportamento preexistente, rota fora do escopo); registrado no inventário de removíveis.

### Task 3: complete — inventário registrado; suíte e build verificados

## Removíveis no futuro (inventário)

| Item | Arquivo | Por que é provisório | Condição para remover |
|---|---|---|---|
| Atalho “Modelo B e Carta de Garantia” (`data-removable="atalho-temporario"`) | `resources/PagesVuejs/Pages/index/index.vue` | Atalho direto para um formulário específico; a ideia é uma vitrine com várias ferramentas. | Quando houver catálogo/agrupamento de ferramentas e o atalho puder ser gerado a partir de dados. |
| Atalho “DECLARAÇÃO DE CONFORMIDADE” (`data-removable="atalho-temporario"`) | `resources/PagesVuejs/Pages/index/index.vue` | Mesmo motivo do item acima. | Mesma condição; manter a rota `conformidade.index` acessível por outro entry point. |
| Card “Nova ferramenta” (`data-removable="card-adicionar"`) | `resources/PagesVuejs/Pages/index/index.vue` | Placeholder sem destino: `/addferramenta` hoje responde 404. | Quando existir fluxo real de cadastro de ferramenta (rota + tela). Até lá, é apenas sinalização visual. |
| `CapaAbertura type="time"` e `Loading` | `resources/PagesVuejs/components/Layouts/LayoutIndexPages.vue` | Splash decorativo controlado por `sessionStorage`; não comunica estado real da aplicação. | Quando o carregamento real tiver feedback próprio e o splash deixar de fazer parte da identidade. Fora do escopo desta entrega — apenas anotado. |

- Ruling: os dois atalhos e o card “+” foram mantidos com rotas/textos atuais para não alterar funcionalidade; “anotado” aqui significa marcação no DOM + comentário no código + este inventário. Custo se errado: nada é removido automaticamente; a remoção futura é uma decisão explícita.
- Ruling: a paleta azul `#003366` do projeto prevaleceu sobre as paletas sugeridas pelas skills `glassmorphism` (`#1856FF`) e `impeccable` (`#CC8800`), conforme precedência registrada no Setup. Custo se errado: a home ficaria descolada do restante do app.
- Verificação final: `php artisan test` → 67 passed, 3 failed — todas preexistentes e nomeadas no checkpoint `2026-11-27.md` (`RegistrationTest::new_users_can_register`, `ExampleTest::the_application_returns_a_successful_response`, `ProfileTest::user can delete their account`); nenhuma falha nova. `npm run build` → ✓ built in 25.88s (avisos preexistentes de assets e chunk >500kB).
- Inspeção visual final das quatro screenshots: contraste legível nos dois temas, nav superior/inferior acompanham o tema, cards alinhados, sem overflow ou clipping; nenhum refinamento adicional necessário após os dois ciclos registrados na Task 2.
- Limitações: MySQL real não verificado (sem `pdo_mysql`); validação em SQLite local. Suporte real a `backdrop-filter` foi confirmado no Chromium do Playwright; o fallback opaco existe em CSS mas não foi simulado em navegador sem a feature. O link `/addferramenta` permanece 404 (preexistente, fora do escopo).

## Revisão final

- Final review: subagent `code-reviewer` (contexto novo, somente leitura). Nenhuma mudança de arquivos pelo revisor. Encontrou **1 Important** e descartou 5 candidatos com motivo.
- Final: fixed "nome acessível muda junto com `aria-pressed`" — `ThemeToggle.vue` tinha `aria-label` dinâmico (`Ativar tema claro`/`Ativar tema escuro`) enquanto `aria-pressed` descrevia o estado, produzindo anúncio contraditório (“Ativar tema claro, pressionado” no tema escuro). Corrigido para nome estável `aria-label="Tema escuro"` + `title="Tema escuro"`, estado apenas em `aria-pressed`. Teste `ThemeToggleA11yTest::test_toggle_has_stable_name_because_aria_pressed_conveys_state` RED→GREEN; suíte final `php artisan test` → 68 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓.
- Verificado no navegador após reiniciar o Vite: `aria-label`/`title` = `Tema escuro` nos dois estados, `aria-pressed` de `false` para `true` ao clicar, clique por nome acessível exato funciona.
- Final: Ruling: os 5 candidatos descartados pelo revisor (persistência, `:deep`, CSS global, reduced-motion e script do Blade) ficam como estão — cada um tem evidência de código no relatório do revisor e nenhum produz defeito observável. Custo se errado: um deles pode virar finding em uso futuro, mas nenhum é causado por esta entrega.

### Task 4: complete (ajuste seguinte) — menu desktop × mobile na home
- Motivo respondido ao usuário: `LayoutIndexPages.vue` renderizava `<NavBarMobile />` em toda largura e a `.icon-bar` é `position: fixed` sem media query; não existia componente de menu desktop.
- Escopo aprovado: **home primeiro**; `LayoutSubPages`, `LayoutIndexPlayer` e `LayoutPageAcess` ficam para depois.
- Arquivos criados: `resources/PagesVuejs/components/Navs/NavBarDesktop.vue`, `tests/Feature/HomeNavigationTest.php`. Modificados: `resources/PagesVuejs/components/Layouts/LayoutIndexPages.vue`, `resources/js/componentsJs/Navs.js`, `resources/PagesVuejs/components/Navs/NavBarMobile.vue`.
- RED→GREEN: `HomeNavigationTest` falhou antes do componente e das classes responsivas; passou depois. Segundo RED→GREEN dentro da task: a validação no navegador mostrou que `d-lg-none` não chegava ao DOM porque `NavBarMobile` tinha múltiplos nós raiz; adicionado wrapper `<div class="NavBarMobileRoot">` (raiz única) e teste específico para isso. Custo se errado: nenhum — o wrapper é apenas estrutural e os outros layouts que usam `NavBarMobile` não passam classe extra.
- Ruling: usei as classes Bootstrap `d-none d-lg-block` / `d-lg-none` em vez de JS de viewport — o stack já tem Bootstrap 5 e o CSS é mais barato que listeners de resize. Custo se errado: breakpoint fica em 992px (lg), não configurável por usuário.
- Ruling: o alternador de tema continua no cabeçalho da home nos dois tamanhos; não foi movido para a barra desktop para não duplicar controle. Custo se errado: em desktop ele fica abaixo da barra, não dentro dela.
- Verificado em Playwright MCP: 1366px → `.NavBarDesktop` visível, `.NavBarMobileRoot`/`.icon-bar` ocultos; 390px → `.NavBarDesktop` oculto, menu inferior visível; link ativo “Início” correto, sem overflow nos dois tamanhos, console sem erros. Screenshots inspecionadas: `docs/superpowers/checkpoints/screenshots/08-home-desktop-menu.jpeg` e `09-home-mobile-menu.jpeg`.
- Verificação final após o ajuste: `php artisan test` → 69 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 17.00s.
- Limitação: nada mudou nas barras inferiores de subpáginas/player/acesso — escopo deliberado aprovado.

### Task 5: complete — formulário `/editardoc` elegante e temático
- Motivo encontrado: `Pages/word/index.vue` tinha `--doc-surface: #ffffff` e cores fixas, ignorando os tokens globais — o card ficava branco mesmo no tema escuro, sem hierarquia entre os 14 campos.
- Escopo aprovado: **somente `/editardoc`** (`conformidade.vue`, `savefile.vue` e demais páginas intactas); Opção A (reestilizar e agrupar) escolhida pelo usuário.
- Arquivos criados: `tests/Feature/EditDocFormTest.php`. Modificados: `resources/PagesVuejs/Pages/word/index.vue`, `resources/css/app.css` (tokens `--error` e `--on-accent` para estados inválidos e botão primário nos dois temas).
- RED→GREEN: `EditDocFormTest::test_edit_doc_form_uses_theme_tokens_and_grouped_sections` falhou antes da mudança e passou depois; `test_edit_doc_page_keeps_its_route_and_props` já passava (não-regressão de rota/props).
- Ruling: agrupei os campos em 3 seções (`Produtor e terra`, `Abate e embarque`, `Emissão`) mantendo **todos** os `id`, `v-model`, validação e payload — hierarquia visual sem risco de regressão no backend. Custo se errado: nenhum campo removido; ordem de preenchimento mantida.
- Ruling: reutilizei `.glass-panel` e os tokens globais em vez de criar um componente de campo novo (Opção B não aprovada). Custo se errado: outros formulários continuam com estilo próprio por enquanto.
- Ruling: os tokens `--error`/`--on-accent` foram adicionados globalmente para que mensagens de erro e o botão primário tenham contraste nos dois temas. Custo se errado: novos tokens não colidem com os existentes; páginas que não os usam não mudam.
- Verificado em Playwright MCP: 1366px e 390px, claro e escuro — 3 seções, 14 campos, card com `backdrop-filter: blur(14px)`, fundo do input `rgb(17,27,46)` no escuro e `rgb(255,255,255)` no claro, altura mínima 44px, sem overflow e sem erros de console. Screenshots inspecionadas: `11-editardoc-claro.jpeg`, `12-editardoc-escuro.jpeg`, `13-editardoc-mobile.jpeg`.
- Fluxo ponta a ponta preservado: preenchi dados de teste, `dataAbate=2026-12-10` gerou `dataEmbarque=2026-12-09`, submit redirecionou para `/file-save`. Isso criou uma submissão de teste no SQLite local (registro + arquivo gerado) — não foi removido para não tocar em dados do usuário.
- Verificação final: `php artisan test` → 71 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 24.17s.

### Task 6: complete — histórico de documentos no mesmo padrão visual
- Motivo: `Pages/documents/Historico.vue` repetia `--doc-surface: #ffffff`; filtros, tabela e paginação ficavam brancos no tema escuro, sem a hierarquia do formulário.
- Escopo aprovado: **somente esta página**; Opção A (reestilizar no componente) escolhida pelo usuário.
- Arquivos criados: `tests/Feature/HistoricoPageTest.php`. Modificado: `resources/PagesVuejs/Pages/documents/Historico.vue`.
- RED→GREEN: `HistoricoPageTest` falhou antes do novo padrão e passou depois. Ajuste de ambiente no teste: `RefreshDatabase` + `User::factory()->create()` — sem migrations o controller devolvia 500 (`document_submissions` inexistente). Custo se errado: nenhuma mudança em produção.
- Ruling: reutilizei tokens, `.glass-panel`, `.btn-docs`, `.form-section` e `.docs-footer` do formulário, sem extrair componentes compartilhados (Opção B não aprovada). Custo se errado: CSS duplicado entre páginas; consistência garantida por convenção e pelo teste de fonte.
- Ruling (1º ciclo visual): Bootstrap `.table` força `--bs-table-bg` branco, deixando o corpo da tabela claro no tema escuro. Zerei as variáveis `--bs-table-*` e o background de `th`/`td` com `var(--text)`/`var(--border)`; teste de regressão adicionado ao `HistoricoPageTest`. Custo se errado: nenhuma mudança em temas claros; tabela escura com contraste legível.
- Verificado em Playwright MCP: 1366px e 390px, claro e escuro — seções “Filtros” e “Registros”, 3 linhas, ambos os cards com `blur(14px)`, tabela transparente no escuro (`rgba(0,0,0,0)`) com texto `rgb(232,238,248)`, badges legíveis, sem overflow e sem erros de console. Screenshots inspecionadas: `15-historico-claro.jpeg`, `16-historico-escuro.jpeg`, `17-historico-mobile.jpeg`.
- Fluxo de filtro preservado: `busca=MARIA` → URL `?busca=MARIA&tipo=` e 1 linha (MARIA SOUZA); “Limpar” → `?busca=&tipo=` e 3 linhas. Links de editar/baixar/detalhes e paginação mantidos.
- Verificação final: `php artisan test` → 73 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 19.29s.

### Task 7: complete — conformidade no mesmo padrão visual
- Motivo: `Pages/word/conformidade.vue` repetia `--doc-surface: #ffffff`; o formulário ficava branco no tema escuro e não seguia a hierarquia das telas já convertidas.
- Escopo aprovado: **somente `/declaracao-conformidade`**; Opção A (reestilizar no componente) escolhida pelo usuário.
- Arquivos criados: `tests/Feature/ConformidadePageTest.php`. Modificado: `resources/PagesVuejs/Pages/word/conformidade.vue`.
- RED→GREEN: `ConformidadePageTest` falhou antes do novo padrão e passou depois; rota/props preservados.
- Ruling: reutilizei exatamente o padrão de `/editardoc` (tokens, `.glass-panel`, `.btn-docs`, `.form-section`, `.docs-alert`, `.docs-footer`) sem extrair componentes compartilhados (Opção B não aprovada). Custo se errado: CSS duplicado entre páginas; consistência verificada por teste e screenshots.
- Ruling: `enviar()` ganhou `onError` + alerta `docs-alert--error`, como no formulário Modelo B — antes a página não mostrava mensagem de erro. Custo se errado: apenas feedback extra; `form.post(route(props.RotaPost))`, `preserveScroll` e payload permanecem os mesmos.
- Verificado em Playwright MCP: 1366px e 390px, claro e escuro — seções “Identificação” e “Emissão”, 6 campos (5 visíveis + hidden), card com `blur(14px)`, fundo do input `rgb(17,27,46)` no escuro e `rgb(255,255,255)` no claro, sem overflow e sem erros de console. Screenshots inspecionadas: `19-conformidade-claro.jpeg`, `20-conformidade-escuro.jpeg`, `21-conformidade-mobile.jpeg`.
- Fluxo ponta a ponta preservado: submit com GTA/produtor/fazenda/município redirecionou para `/conformidade-file-save`. Isso criou uma submissão de teste no SQLite local (registro + arquivo gerado), mantida para não mexer em dados do usuário.
- Verificação final: `php artisan test` → 75 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 26.13s.

### Task 8: complete — topo principal acima do conteúdo (todas as páginas)
- Motivo investigado: no desktop o topo (`NavBarDesktop .desktop-nav`) já tem `z-index: 100` e não é coberto; no mobile, `.TobnavBar .navbar` é `fixed` com `z-index: auto`, então os cards com `backdrop-filter` pintam por cima ao rolar. Confirmado com `elementFromPoint` e screenshots antes/depois.
- Escopo aprovado: **somente o topo principal**, em todas as páginas; nada mais pode mudar. Opção A (z-index nos componentes do topo) escolhida pelo usuário.
- Arquivos modificados: `NavbarTop.vue`, `NavBarSubPage.vue`, `NavBarPageAcess.vue`, `NavBarDesktop.vue` — todos com `z-index: 1000` na barra superior fixa. Criado: `tests/Feature/TopBarStackingTest.php`.
- RED→GREEN: teste de fonte falhou antes e passou depois. Custo se errado: apenas ordem de pintura; nenhuma cor, texto, altura ou conteúdo do topo foi alterado.
- Ruling: não alterei `.icon-bar` (já tem `z-index: 99`) nem os cards/formulários — escopo restrito ao topo, conforme pedido.
- Verificado em Playwright MCP: após rolagem de 300px em `/`, `/editardoc`, `/documentos/historico` e `/declaracao-conformidade` (390px), `elementFromPoint(200, 28)` pertence ao topo em todos os casos, `z-index` computado `1000`, sem overflow; em 1366px o topo continua acima do conteúdo e sem mudança visual. Screenshots: `22-topo-mobile-antes.jpeg` e `23-topo-mobile-depois.jpeg`.
- Observação: as cores do topo fora da home permanecem como antes (cinza `#dedede`/`#ededed`); esta task mudou somente a sobreposição, não a identidade visual das barras. Se desejar tematizar o topo nas demais páginas, é um pedido separado.
- Verificação final: `php artisan test` → 76 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 27.48s.

### Task 10: complete — telas de download no mesmo padrão visual
- `php artisan test --filter='DownloadPagesAppearanceTest|LoginAppearanceTest|AuthenticationTest|DocumentFlowTest'` → 14 passed (65 assertions); RED→GREEN.
- Arquivos modificados: `Pages/word/savefile.vue`, `conformidadeSavefile.vue`. Criado: `tests/Feature/DownloadPagesAppearanceTest.php`.
- Ruling: reestilizei nos componentes (Opção A aprovada) com tokens + `.glass-panel`, cabeçalho `docs-header`, seções `01 Arquivos gerados` / `02 Enviar por e-mail` e tabela com `--bs-table-*` transparentes. Custo se errado: nenhuma mudança de rotas, props ou lógica de download/e-mail.
- Verificado em Playwright: 1366px e 390px, claro e escuro — cards com `blur(14px)`, tabela transparente no escuro, 1 botão Baixar, sem overflow e sem erros de console; download real de `MODELO B - MARIA SOUZA.docx`. Screenshots: `27-filesave-claro.jpeg`, `28-filesave-escuro.jpeg`, `29-filesave-mobile.jpeg` (antes: `30-filesave-antes.jpeg`).

### Task 11: complete — login com vidro fosco e tema claro/escuro
- `php artisan test --filter='LoginAppearanceTest'` → 1 passed (8 assertions); RED→GREEN.
- Arquivo modificado: `resources/PagesVuejs/Auth/Login.vue`. Criado: `tests/Feature/LoginAppearanceTest.php`.
- Ruling: login segue o tema salvo/sistema (decisão aprovada), sem botão de alternância na tela; fundo com tokens e dois brilhos sutis, cartão `.glass-panel`, labels ocultos para acessibilidade e `aria-label` no botão de mostrar senha. Custo se errado: em tema claro o login fica claro — desejado.
- Ruling (1º ciclo visual): o botão “Entrar” ficou vazado porque faltou a regra `.btn-docs--primary` no CSS do login; adicionada com teste de regressão. Custo se errado: nenhum; `AuthenticationTest` continuou passando.
- Verificado em Playwright: claro/escuro em 1366px e mobile sem overflow, `aria-label` do toggle alterna `Mostrar/Ocultar senha`, login real com `teste@exemplo.com`/`password123` redirecionou para a home. Screenshots: `24-login-claro.jpeg`, `25-login-escuro.jpeg`, `26-login-mobile.jpeg` (antes: `31-login-antes.jpeg`).
- Verificação final conjunta: `php artisan test` → 93 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 22.83s.

### Task 12: complete — modelos elegantes com arrastar e soltar
- Escopo aprovado: mesmo padrão visual + zona de upload com drag-and-drop; **sem** download múltiplo nesta rodada (decisão do usuário).
- `php artisan test --filter='ModelosAppearanceTest|DocumentTemplateTest'` → 9 passed (37 assertions); RED→GREEN.
- Arquivo modificado: `resources/PagesVuejs/Pages/documents/Modelos.vue`. Criado: `tests/Feature/ModelosAppearanceTest.php`.
- Ruling: o vínculo com a ferramenta continua pelos selects `form_type`/`variant` já existentes; nenhum endpoint novo foi criado. Custo se errado: mover um modelo cadastrado entre ferramentas ainda exige editar — fora do escopo aprovado.
- Ruling (1º ciclo visual): a coluna “Nome” quebrava o texto ao meio; adicionado `min-width: 140px` nas duas primeiras colunas com teste de regressão. Custo se errado: tabela um pouco mais larga em telas pequenas, mas com `overflow-x`.
- Verificado em Playwright: 1366px e 390px, claro e escuro, blur nos cards, sem overflow e sem erros de console; soltar um `.docx` na zona destaca a área, preenche `MODELO B.docx` e o nome `MODELO B`; filtro por “Declaração de conformidade” mostra estado vazio; lista com tags/status/ações. Screenshots: `32-modelos-claro.jpeg`, `33-modelos-escuro.jpeg`, `34-modelos-mobile.jpeg`.
- Verificação final: `php artisan test` → 95 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 28.45s.

### Task 15: complete — carregamento tecnológico (Loading + CapaAbertura)
- Escopo aprovado: SVG/CSS animado, alinhando Loading e CapaAbertura; sem GIF e sem dependência nova.
- `php artisan test --filter=LoaderAppearanceTest` → 1 passed (11 assertions); RED→GREEN.
- Arquivos criados: `resources/PagesVuejs/components/Applications/LoadingMark.vue`, `tests/Feature/LoaderAppearanceTest.php`. Modificados: `Loading.vue`, `CapaAbertura.vue`.
- Ruling: componente compartilhado `LoadingMark` (anel duplo + ícone `build` + barras de dados) em vez de asset binário — custo se errado: animação depende de CSS/SVG, com fallback estático no reduced-motion.
- Ruling: `CapaAbertura` manteve `type="time"`, `segundos` e `sessionStorage('jaViuCapa')` — custo: splash continua aparecendo apenas uma vez por sessão, como antes.
- Verificado em Playwright: splash claro/escuro com marca central e título “Tools Forms”; overlay de navegação com texto “Preparando ferramentas…”, `role="status"`, blur e marca; com `reducedMotion: reduce` as animações ficam `none`. Screenshots: `35-splash-claro.jpeg`, `36-splash-escuro.jpeg`, `37-loading-overlay.jpeg`.
- Verificação final: `php artisan test` → 96 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 27.88s.

### Task 13: complete — baixar todos (sem ZIP)
- `php artisan test --filter='DownloadAllTest|DocumentFlowTest|DownloadPagesAppearanceTest'` → 11 passed (64 assertions); RED→GREEN.
- Arquivos modificados: `Pages/word/savefile.vue`, `conformidadeSavefile.vue`. Criado: `tests/Feature/DownloadAllTest.php`.
- Ruling: botão “Baixar todos” clica links individuais com 600ms entre eles — Chrome bloqueia downloads automáticos muito próximos; com 120ms só o primeiro era baixado. Custo se errado: espera total de ~600ms por arquivo.
- Verificado em Playwright: com 2 arquivos na submissão #7, o botão disparou 2 eventos `download` (`MODELO B - MARIA SOUZA.docx` e `MODELO C - MARIA SOUZA.docx`), sem ZIP. Dados de teste locais criados para validação (2º arquivo + registro) permanecem no SQLite local.

### Task 14: complete — mover modelos entre ferramentas
- `php artisan test --filter='ModelMoveTest|ModelosAppearanceTest|DocumentTemplateTest'` → 12 passed (54 assertions); RED→GREEN.
- Arquivos criados: `tests/Feature/ModelMoveTest.php`. Modificados: `routes/AppTools/web_ferramentas.php`, `DocumentTemplatesController.php`, `documents/Modelos.vue`.
- Ruling: novo endpoint `POST /documentos/modelos/{template}/mover` com validação de `form_type`/`variant` e `Storage::move` sem sobrescrever arquivo existente (sufixo aleatório curto se houver conflito). Custo se errado: nenhum arquivo é apagado; o antigo deixa de existir apenas no novo caminho.
- Ruling: `tool_targets` é enviado pelos controllers (index/edit) para os cartões de destino, evitando combinações hardcoded no Vue. Custo se errado: nova prop nas duas páginas de modelos.
- Verificado em Playwright: linha `mdb_garantia / limpo` arrastada para o destino “Declaração de conformidade / padrao” passou a exibir `conformidade / padrao` após o redirect.
- Verificação final conjunta: `php artisan test` → 100 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 37.07s.

### Task 16: complete — esconder /search e /more dos menus
- Escopo aprovado: **apenas esconder os itens de navegação**; rotas, controllers e páginas permanecem intactos.
- `php artisan test --filter=HiddenMenuItemsTest` → 1 passed (5 assertions); RED→GREEN.
- Arquivos: `resources/plugins/NavRouterLink.js` (removidos `search.index` e `more.index` de `NavRouterIndex`, `NavRouterSubPage` e `NavRouterPlayer`), `tests/Feature/HiddenMenuItemsTest.php`.
- Ruling: `player.search` foi mantido — é a busca do player, não a tela `/search` citada. Custo se errado: nenhum; é outra rota.
- Verificado em Playwright: 1366px e 390px, menu com apenas “Início” e “Documentos”, sem textos “Buscar” ou “Mais”, sem overflow; em `/profile` o menu mostra Perfil/Configurações/Favoritos/Documentos, sem “Mais”; as URLs `/search` e `/more` continuam respondendo (nada foi apagado).
- Verificação final: `php artisan test` → 101 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 41.01s.

### Task 17: complete — autocomplete de produtor libera propriedade
- Escopo aprovado: lista customizada nos dois formulários (Modelo B e conformidade); backend inalterado.
- `php artisan test --filter='ProducerAutocompleteTest|CatalogMasterDataTest'` → 9 passed (50 assertions); RED→GREEN.
- Arquivos modificados: `Pages/word/index.vue`, `Pages/word/conformidade.vue`. Criado: `tests/Feature/ProducerAutocompleteTest.php`.
- Ruling: a lista aparece no foco, filtra enquanto digita, some ao selecionar ou ao perder o foco (com 150ms para permitir o clique); `produtorResolvido` considera o ID selecionado **ou** o nome digitado, habilitando a propriedade. Custo se errado: propriedade só é selecionável quando há produtor cadastrado correspondente; com nome totalmente novo o campo de texto da propriedade continua livre.
- Ruling (1º ciclo visual): trocar o nome depois de selecionar um produtor mantinha o ID antigo; adicionado watcher que limpa `produtor_id`/`propriedade_id` quando o texto diverge. Custo se errado: nenhum; evita vincular a propriedade ao produtor errado.
- Verificado em Playwright: foco exibe `JOÃO SILVA`/`MARIA SOUZA`; digitar `JO` filtra; selecionar preenche nome/CPF, esconde a lista e habilita as propriedades; digitar nome novo esconde a lista e desabilita a seleção; digitar `MARIA SOUZA` habilita apenas `FAZENDA CONFORMIDADE`. Mesmo comportamento na conformidade.
- Verificação final: `php artisan test` → 103 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 33.32s.

### Task 18: complete — remover seção 00 e mover selects para o produtor
- Escopo aprovado: remover a seção “Produtor e propriedade” e manter os selects dentro de “Produtor e terra” / “Identificação”, nos dois formulários.
- `php artisan test --filter='ProducerSectionTest|ProducerAutocompleteTest|EditDocFormTest|ConformidadePageTest|CatalogFormPropsTest'` → 10 passed (104 assertions); RED→GREEN.
- Arquivos modificados: `Pages/word/index.vue`, `Pages/word/conformidade.vue`. Criado: `tests/Feature/ProducerSectionTest.php`.
- Ruling: os selects foram **movidos**, não apagados — manter a seleção de propriedade existente era necessário para o fluxo aprovado anteriormente. Custo se errado: nada; apenas menos uma seção na tela.
- Verificado em Playwright: `/editardoc` mostra 3 seções (`Produtor e terra`, `Abate e embarque`, `Emissão`) com os selects na primeira e sem o texto antigo; autocomplete continua exibindo `JOÃO SILVA`/`MARIA SOUZA`; `/declaracao-conformidade` mostra 2 seções (`Identificação`, `Emissão`) com os selects na primeira.
- Verificação final: `php artisan test` → 104 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 29.74s.

### Task 19: complete — remover selects, manter sugestões e digitação livre
- Escopo aprovado: **sem selects de produtor/propriedade**, mantendo a lista de sugestões; usuário digita produtor/propriedade livremente.
- `php artisan test --filter='ProducerSectionTest|ProducerAutocompleteTest|EditDocFormTest|ConformidadePageTest|CatalogFormPropsTest'` → 10 passed (104 assertions); RED→GREEN.
- Arquivos modificados: `Pages/word/index.vue`, `Pages/word/conformidade.vue`; testes atualizados: `ProducerSectionTest.php`, `ProducerAutocompleteTest.php`.
- Ruling: o estado interno `produtor_id`/`propriedade_id` foi mantido (sem UI) para que a seleção de uma sugestão e a edição de uma submissão continuem atualizando o cadastro mestre; nenhum select é exibido. Custo se errado: nenhum campo visível extra.
- Verificado em Playwright: `/editardoc` só tem o select de “Modelo” (esperado) e sugestões `JOÃO SILVA`/`MARIA SOUZA` ao focar; `/declaracao-conformidade` não tem selects de cadastro; seções permanecem 3 e 2 respectivamente.
- Verificação final: `php artisan test` → 104 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 25.36s.

### Task 20: complete — sugestões de propriedade (nome da terra/fazenda)
- Escopo aprovado: lista de sugestões de propriedades cadastradas nos dois formulários, filtrada pelo texto digitado e pelo produtor resolvido; seleção preenche município/estado; nome novo é digitado e cadastrado no submit.
- `php artisan test --filter=PropertyAutocompleteTest` → 1 passed (6 assertions); RED→GREEN; testes relacionados de formulário/catálogo seguiram passando.
- Arquivos modificados: `Pages/word/index.vue`, `Pages/word/conformidade.vue`. Criado: `tests/Feature/PropertyAutocompleteTest.php`.
- Ruling: quando há produtor resolvido, a lista considera só as propriedades dele — evita selecionar fazenda de outro produtor. Custo se errado: se o produtor estiver errado, a lista filtra vazia; o usuário pode digitar livremente.
- Verificado em Playwright: `/editardoc` mostrou `FAZENDA BOA VISTA`/`FAZENDA EXEMPLO` ao focar, seleção preencheu `belém`/`PARÁ`, lista some ao selecionar/perder foco e nome novo mantém município editável; conformidade preencheu `FAZENDA EXEMPLO` e `Belém`.
- Verificação final: `php artisan test` → 105 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 43.18s.

### Task 21: complete — sugestões de propriedade restritas ao produtor resolvido
- Problema corrigido: sem produtor resolvido, a lista mostrava todas as propriedades do usuário; agora retorna vazia.
- `php artisan test --filter='PropertyAutocompleteTest|ProducerAutocompleteTest|CatalogMasterDataTest'` → 10 passed (64 assertions); RED→GREEN.
- Arquivos modificados: `Pages/word/index.vue`, `Pages/word/conformidade.vue`; teste `PropertyAutocompleteTest.php` reforçado com regex.
- Ruling: a lista só aparece quando o produtor está cadastrado (selecionado ou digitado exatamente), evitando sugerir terras de outro produtor. Custo se errado: com produtor novo não há sugestões — comportamento pedido; digitação livre continua funcionando.
- Verificado em Playwright: produtor novo → 0 sugestões; `JOÃO SILVA` → `FAZENDA BOA VISTA`/`FAZENDA EXEMPLO`; produtor vazio → 0 sugestões.
- Verificação final: `php artisan test` → 105 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 48.49s.

### Task 22: complete — escolha de modelo pelo cadastro do usuário
- Decisão aprovada: select por **ID do modelo cadastrado**, nos dois formulários.
- `php artisan test --filter=ModelChoiceTest` → 3 passed (38 assertions); RED→GREEN; `DocumentGenerationServiceTest`/`DocumentFlowTest` sem regressão.
- Arquivos criados: `tests/Feature/ModelChoiceTest.php`. Modificados: `LoadsCatalog.php`, `DocxController.php`, `ConformidadeController.php`, `DocumentsController.php`, `DocumentGenerationService.php`, `index.vue`, `conformidade.vue`.
- Ruling: `modelo_id` inválido ou de outro usuário é ignorado e cai no fallback por variante (usa todos os modelos próprios daquela variante). Custo se errado: nenhum modelo alheio é usado; teste corrigido para esperar 2 arquivos próprios nesse caso.
- Ruling: `form.modelo` continua enviado (default `limpo`/`padrao`) para satisfazer a validação existente; o watcher o ajusta à variante do modelo selecionado. Custo se errado: nenhuma alteração em `config/forms.php` nem nas tags do Word.
- Verificado em Playwright: conformidade listou `MODELO B (padrao)` com value `1`; `/editardoc` listou `MODELO LOCAL (limpo)` com value `2` após cadastro local de teste; seleção funciona. Dados locais de teste criados para validação (modelo extra) permanecem no SQLite.
- Verificação final: `php artisan test` → 108 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 26.50s.

### Task 23: complete — vários Word por modelo
- Escopo aprovado: nova tabela `document_template_files`; modelo com N `.docx`; formulário gera todos os arquivos do modelo selecionado.
- Arquivos criados: migration `2026_11_29_000004_create_document_template_files_table.php`, `app/Models/DocumentTemplateFile.php`, `app/Services/TemplateFilesBackfill.php`, `tests/Feature/MultipleTemplateFilesTest.php`. Modificados: `DocumentTemplate.php`, `DocumentTemplatesController.php`, `DocumentGenerationService.php`, `web_ferramentas.php`, `Modelos.vue`.
- `php artisan migrate --force` aplicou a migration no SQLite local com backfill dos modelos existentes.
- `php artisan test --filter=MultipleTemplateFilesTest` → 5 passed (13 assertions); RED→GREEN. Correção de regression: `$generated[]` passou a incluir a chave `name`, usada por `persist()` — sem ela a gravação falhava silenciosamente (`Undefined array key "name"`) e `DocumentFlowTest` quebrava.
- Ruling: `document_templates.file_path` foi mantido para compatibilidade; a lista em `document_template_files` é a fonte de verdade quando existe. Custo se errado: nenhum modelo antigo é perdido (backfill idempotente).
- Ruling: remoção de arquivo apaga só o vínculo (soft delete lógico do registro), mantendo o arquivo físico como backup. Custo se errado: arquivos órfãos no storage, sem impacto funcional.
- Ruling: nome do arquivo de saída usa `original_name` do arquivo do modelo (não o nome do modelo), evitando colisão quando um modelo tem vários Word. Custo se errado: nomes de saída mudam em relação ao nome do modelo, mas permanecem previsíveis.
- Verificado com Playwright MCP (browser integrado não estava anexado): upload de 1 arquivo principal + 2 extras criou modelo “PACOTE MULTI” com contador 3; `/editardoc` com esse modelo gerou 3 Word distintos (`MODELO LOCAL - JOÃO SILVA.docx`, `MODELO B - MARIA SOUZA - JOÃO SILVA.docx`, `MODELO B - JOÃO SILVA.docx`) com links individuais e “Baixar todos”. Screenshot: `38-multi-docs-gerados.jpeg`.
- Dados locais de teste: um modelo duplicado criado por duplo clique foi soft-deletado (id 3, mantido id 4); modelos/arquivos de teste permanecem no SQLite local.
- Verificação final: `php artisan test` → 113 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 16.46s.

### Task 9: complete — download somente pela tela “Continuar editando”
- Achados antes da mudança: (1) o storage já mantém apenas o `.docx` mais recente por `user_id`/ferramenta — `DocumentGenerationService` apaga os antigos antes de mover os novos; (2) o isolamento já existia em diretórios `users/{id}`, scopes `forUser`, policy e rota `/storage`; (3) os registros antigos permanecem no banco apontando para arquivos removidos, então o botão Baixar do histórico gerava link quebrado.
- Decisão aprovada pelo usuário: **manter os registros antigos no histórico**; nada foi apagado do banco. Não houve operação destrutiva nesta entrega.
- Arquivos modificados: `Pages/documents/Historico.vue` e `Detalhes.vue` (removidos os links de download), `DocumentsController.php` (checagem extra de `user_id` no download). Criados: `HistoryDownloadRemovalTest.php`, `DocumentIsolationHardeningTest.php`, `LatestFileOnlyTest.php`.
- RED→GREEN: `HistoryDownloadRemovalTest` e `DocumentIsolationHardeningTest` falharam antes e passaram depois. `LatestFileOnlyTest` passou imediatamente — é teste de não-regressão da regra que já existia, registrado como tal (não foi usado para provar uma mudança).
- Ruling: removi o link de download de `Detalhes.vue` também, porque o usuário definiu “somente pela tela continuar editando”; o controller `show()` continua enviando `arquivos`/`download_url` (prop hoje não usada) para não alterar a interface do controller. Custo se errado: payload extra inofensivo.
- Ruling: reforcei `download()` com `$file->user_id !== auth()->id()` além da policy existente. Custo se errado: um registro hipotético com `user_id` inconsistente em relação ao da submissão deixaria de ser baixável (desejado para isolamento).
- Verificado no navegador: histórico mostra apenas “Continuar editando” e “Detalhes”; detalhes mostra só os nomes dos arquivos; “Continuar editando” em submissão com arquivo → formulário preenchido → gerar → `/file-save` com 1 link “Baixar” → download real de `MODELO B - JOÃO SILVA.docx`.
- Limitação local: a submissão de conformidade gerada a partir de edição não produziu arquivo porque não há template `.docx` de conformidade importado neste checkout (comportamento preexistente, fora do escopo); por isso a validação do download foi feita com uma submissão `mdb_garantia`.
- Verificação final: `php artisan test` → 79 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 19.17s.

### Task 24: complete — login/cadastro com Google (Socialite)
- Objetivo: ativar o fluxo OAuth esboçado em `routes/google.php` sem quebrar contas/senhas existentes.
- Decisões assumidas como padrão seguro (as perguntas ao usuário foram interrompidas por restart do servidor e não houve resposta): credenciais documentadas apenas no `.env.example`, sem valores no chat; vínculo por e-mail **sem sobrescrever a senha local**; e-mail repetido com `google_id` diferente é rejeitado.
- Arquivos criados: `app/Http/Controllers/Auth/GoogleAuthController.php`, `tests/Feature/Auth/GoogleAuthTest.php`. Modificados: `routes/google.php` (rotas para o controller + nomes `google.redirect`/`google.callback` + remoção da rota `POST /logout` duplicada), `.env.example` (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`), `docs/superpowers/specs/2026-11-29-home-glassmorphism-design.md` (decisões registradas).
- Fluxo do callback: busca por `google_id`; senão busca por e-mail e vincula o `google_id` sem tocar na senha; senão cria usuário com senha aleatória e `email_verified_at` preenchido via `forceFill` (o campo não está em `$fillable`, padrão idêntico ao usado para `avatar` em `RegisteredUserController`). Sessão regenerada e `redirect()->intended(HOME)`. Erros (estado inválido, falha do Socialite, e-mail/ID ausentes, conflito de vínculo) renderizam `Auth/Login` com `status='error'` e `message` — mesmo padrão de props já usado nos formulários.
- Ruling: middleware `guest` nas duas rotas do Google; um usuário já autenticado que clique em "Entrar com Google" é direcionado para `/` em vez de repetir o fluxo. Custo se errado: nenhum — o botão só aparece nas telas de login/cadastro.
- Ruling: manter `Auth::login($user, true)` para lembrar a sessão do_login do Google; compatível com o fluxo local que já aceita "Manter-me conectado".
- RED→GREEN: `php artisan test tests/Feature/Auth/GoogleAuthTest.php` → 7 passed (37 assertions). Correções durante o ciclo: (1) `email_verified_at` era ignorado pelo `create()` por não estar em `$fillable` → `forceFill()->save()`; (2) `assertSee` com acentos falhava porque o Inertia escapa Unicode no `data-page` → asserções com trechos ASCII (`vinculado a outra conta do Google`, `Tente novamente.`).
- Verificação final: `php artisan test` → 120 passed, 3 failed — exatamente as mesmas falhas preexistentes (`RegistrationTest::new_users_can_register`, `ExampleTest::the_application_returns_a_successful_response`, `ProfileTest::user can delete their account` / tabela `songs` ausente no SQLite). Nenhuma falha nova. `npm run build` → ✓ built in 1m 28s (avisos preexistentes de assets, chunk >500kB e import dinâmico/estático de `LoadingMark`).
- Limitações: credenciais reais do Google **não** foram configuradas nem testadas — o fluxo foi validado com Socialite mockado; para funcionar em produção é preciso preencher as três variáveis no `.env` e cadastrar o redirect URI autorizado no Console do Google. Browser integrado não anexado nesta sessão; validação por testes e shell, sem screenshot novo.

### Operação: iniciar projeto e fazer login (pedido do usuário)
- `php artisan serve` falhou com `WARN Failed to listen on 127.0.0.1:8202 (reason: ?)` mesmo com a porta livre (teste de bind direto OK). Ruling: usar o servidor built-in do PHP diretamente: `php -S 127.0.0.1:8202 -t public public/index.php`, com `DB_CONNECTION=sqlite` e `DB_DATABASE` absoluto apontando para `storage/app/manual-test.sqlite`. Vite: `npm run dev` (porta 5173, escuta em `::1`).
- Ruling operacional: comandos `background: true` precisam de timeout longo (3600000 ms); com o default de 120 s os servidores eram encerrados (SIGTERM) durante a validação.
- Login real no browser integrado: logout via `POST /logout` com CSRF, depois `teste@exemplo.com` / `password123` em `/login` → `POST /login` 302 → home autenticada (“Usuário Teste”, link “Sair”). Reload manteve a sessão; console sem erros. Screenshot: export do browser `screenshot.jpeg` (home, 1366px, tema claro).
- Limitação: login com Google continua sem credenciais reais; a validação visual foi somente do login local.
- Atualização (após ~1h): ambos os servidores ligados ao shell foram mortos no timeout. Ruling: iniciar como processos **desanexados** com `Start-Process -WindowStyle Hidden -PassThru`, redirecionando stdout/stderr para `C:\Users\Administrator\AppData\Local\Temp\opencode\` (`php-out.log`/`php-err.log` e `vite-out.log`/`vite-err.log`). PHP: `php -S 127.0.0.1:8202 -t public public/index.php` com as env vars SQLite definidas antes do `Start-Process`; Vite: `node node_modules/vite/bin/vite.js`. Ambos voltaram a escutar (PIDs 5392 e 3956). Após a queda, a aba do browser ficou presa em `loading` e outra em `page_crashed`; `browser.stop` + `navigate` recuperou a aba, e a sessão de login persistiu (`Sair`/`Usuário Teste` presentes).

### Task 25: complete — excluir um ou todos os registros no histórico
- Fluxo de skills: `brainstorming` → `design-studio` → `glassmorphism` + `ui-ux-pro-max` → `writing-plans` → `test-driven-development`. Spec: `docs/superpowers/specs/2026-11-29-historico-exclusao-registros-design.md`. Plano: `docs/superpowers/plans/2026-11-29-historico-exclusao-registros.md`. Execução nativa (método já escolhido neste projeto).
- Decisão do usuário: aprovar a opção A, **com alteração** — não manter backup dos `.docx`; apagar o arquivo físico quando existir. Registros antigos sem arquivo devem ser excluídos normalmente.
- Arquivos criados: `tests/Feature/DocumentSubmissionDestroyTest.php`, `tests/Feature/ConfirmDialogAppearanceTest.php`, `tests/Feature/HistoricoDeleteUiTest.php`, `resources/PagesVuejs/components/Modals/ConfirmDialog.vue`. Modificados: `app/Policies/DocumentPolicy.php` (`delete`), `app/Http/Controllers/DocumentsController.php` (`destroy`, `destroyAll`, helper privado `deleteSubmission`, props `status` e `totalRegistros`), `routes/AppTools/web_ferramentas.php`, `resources/PagesVuejs/Pages/documents/Historico.vue`, `resources/js/componentsJs/Modals.js`.
- Rotas novas: `DELETE /documentos/{submission}` (`documentos.destroy`) e `DELETE /documentos` (`documentos.destroyAll`), antes do `GET /documentos/{submission}`, dentro do grupo `auth`.
- Ruling: `destroyAll` usa `DocumentSubmission::forUser(auth()->id())` e ignora filtros/paginação; o controller envia `totalRegistros` (contagem sem filtro) para o modal mostrar a quantidade correta mesmo com busca ativa. Custo se errado: uma query extra por render.
- Ruling: o modal é global (`Modals.js`) e usa `Teleport`, `role=dialog`, `aria-modal`, foco inicial em Cancelar, Tab preso entre os dois botões, Esc e clique no backdrop fecham, scroll do body travado; backdrop `blur(10px)` com fallback opaco via `@supports`, `prefers-reduced-motion` desativa animações. Custo se errado: nenhum — componente novo, sem impacto nas telas existentes.
- RED→GREEN por task: backend 5 passed (22 assertions); componente 2 passed (13 assertions); UI 4 passed (33 assertions). Correções durante o ciclo: (1) teste esperava 3 registros restantes quando o correto era 1 (o do outro usuário); (2) caminho errado para `Modals.js` no teste (`resource_path('../js/...')` → `base_path('resources/js/...')`); (3) fixture sem `raw_data`/`values` violava NOT NULL.
- Ruling (1º ciclo visual): o texto da mensagem usava `--text-muted` sobre o vidro, com contraste estimado ~4.1:1 no tema claro. Trocado para `--text`; o Vite não percebeu a edição e precisou ser reiniciado (comportamento já registrado). Contraste verificado como `rgb(16,34,59)` no claro e `rgb(232,238,248)` no escuro.
- Validação Playwright (browser real, sessão autenticada): modal centralizado nos dois temas, `backdropFilter: blur(10px)` computado, `role=dialog` presente, foco em Cancelar, Tab Cancelar→Excluir→Cancelar, Esc fecha, Cancelar fecha e restaura `body.style.overflow`, `prefers-reduced-motion` → `animationName: none`, 390×844 sem overflow horizontal (`scrollWidth === 390`) e diálogo centralizado (top 271, altura 303), console sem erros. Exclusão real de um registro (id 8) confirmada no DOM e alerta “Registro excluído.” exibido. Botão “Excluir todos” mostrou a contagem correta (7) — não confirmado no browser para não apagar os dados locais; coberto por teste automatizado.
- Screenshots inspecionadas: `docs/superpowers/checkpoints/screenshots/39-modal-exclusao-desktop.jpeg`, `40-modal-excluir-todos.jpeg`, `41-modal-exclusao-mobile.jpeg`, `42-modal-exclusao-dark.jpeg`.
- Verificação final: `php artisan test` → 131 passed, 3 failed (as mesmas preexistentes: `RegistrationTest::new_users_can_register`, `ExampleTest::the_application_returns_a_successful_response`, `ProfileTest::user can delete their account` / tabela `songs`). `npm run build` → ✓ built in 33.58s (avisos preexistentes).
- Limitação: exclusão em massa não foi confirmado no browser com dados reais para preservar o histórico local de teste; validada por teste de feature com SQLite em memória. Dado de teste local: registro id 8 (JOÃO SILVA) foi removido do SQLite manual durante a validação visual.

### Task 26: complete — variante livre em modelos
- Fluxo: `brainstorming` → `design-studio` → `ui-ux-pro-max` → `writing-plans` → `test-driven-development`. Spec: `docs/superpowers/specs/2026-11-30-variante-livre-modelos-design.md`. Plano: `docs/superpowers/plans/2026-11-30-variante-livre-modelos.md`. Execução nativa.
- Decisão do usuário: abordagem A — input com sugestões de variantes já registradas e aceitação de variantes novas em todo o fluxo (aprovação registrada via question).
- Achado que ampliou o escopo: além do `select` fixo no Vue e da checagem `array_key_exists` em `mover`, `config/forms.php` restringe o campo `modelo` com `in:limpo,ass_g,digital` e `DocumentGenerationService` rejeitava qualquer variante fora do config. Sem essas mudanças, a variante livre criaria modelos impossíveis de gerar.
- Arquivos criados: `tests/Feature/VariantOptionsTest.php`, `tests/Feature/CustomVariantGenerationTest.php`, `tests/Feature/VariantInputUiTest.php`. Modificados: `app/Models/DocumentTemplate.php` (`storageFolderFor`), `app/Http/Controllers/DocumentTemplatesController.php` (`variantOptions`, `toolTargets`, store/update/mover), `app/Services/DocumentGenerationService.php`, `config/forms.php`, `resources/PagesVuejs/Pages/documents/Modelos.vue`, `tests/Feature/ModelMoveTest.php`, `tests/Feature/CatalogMasterDataTest.php`.
- Ruling: `storageFolderFor` usa o valor do config quando existe e, para variante nova, `modelos-{slug}`; slug vazio cai em `modelos`. Custo se errado: pastas novas são criadas no storage do usuário, sem afetar as existentes.
- Ruling: `variant_options` e `tool_targets` mesclam variantes do config com as distintas dos modelos do usuário, sem duplicatas; variantes novas viram alvo de arrastar. Os atalhos da home continuam config-driven (fora do escopo).
- Ruling: geração aceita uma variante se ela está no config **ou** se existe modelo ativo do usuário com aquela variante; variante desconhecida continua com “Modelo inválido.”. Custo se errado: uma query extra por geração.
- Testes adaptados ao novo contrato (não são regressões): `ModelMoveTest::test_invalid_variant_is_rejected` → `test_blank_variant_is_rejected` + novo `test_custom_variant_is_accepted`; `CatalogMasterDataTest` passou a invalidar `nomeProdutor` em vez de `modelo`.
- RED→GREEN por task: 4 + 2 + 1 + 1 testes novos, todos verdes. Suíte final: `php artisan test` → 140 passed, 3 failed (exatamente as preexistentes `RegistrationTest`, `ExampleTest`, `ProfileTest`/tabela `songs`). `npm run build` → ✓ built in 21.70s (avisos preexistentes).
- Validação Playwright (sessão autenticada): campo `#variant` é `<input type="text" list="variant-options">`, com dica “Escolha uma variante existente ou digite uma nova.”; sugestões iniciais `ass_g, digital, limpo`. Envio real com variante `validacao-teste` e `.docx` de teste criou o modelo `MODELO VARIANTE TESTE`; após recarregar, a variante apareceu nas sugestões (`ass_g, digital, limpo, validacao-teste`) e no badge `mdb_garantia / validacao-teste`; o modelo também aparece no select de geração (`MODELO VARIANTE TESTE (validacao-teste)`). Console sem erros.
- Screenshot: `docs/superpowers/checkpoints/screenshots/44-variante-livre-modelos.jpeg`.
- Limitação: a geração com a variante nova foi validada por teste automatizado (Storage::fake) e pela presença do modelo no select do formulário; não foi feita uma geração completa no browser. Dado local de teste criado: modelo `MODELO VARIANTE TESTE` (variante `validacao-teste`) e o arquivo temporário `.playwright-mcp/variante-teste.docx` permanecem no SQLite/storage local.

### Task 27: complete — remover “Organizar por ferramenta”
- Fluxo: `brainstorming` → `design-studio` → `writing-plans` → `test-driven-development`. Spec: `docs/superpowers/specs/2026-11-30-remover-organizar-por-ferramenta-design.md`. Plano: `docs/superpowers/plans/2026-11-30-remover-organizar-por-ferramenta.md`. Execução nativa.
- Decisão do usuário: opção B — remover seção/arraste/rota/método/testes **e** fazer o datalist sugerir somente variantes criadas pelo usuário (nada de `config/forms.php`). Motivo: tudo passa a ser criado pelo usuário, não manualmente no código.
- Arquivos criados: `tests/Feature/OrganizarPorFerramentaRemovalTest.php`. Modificados: `resources/PagesVuejs/Pages/documents/Modelos.vue` (remoção da prop, do `modeloArrastando`, de `moverModelo`, do `draggable`, da seção 03 e do CSS `.tool-target*`/`.modelo--arrastando`), `app/Http/Controllers/DocumentTemplatesController.php` (remoção de `toolTargets`, `mover` e das props `tool_targets`; `variantOptions` sem mesclar config), `routes/AppTools/web_ferramentas.php`, `tests/Feature/VariantOptionsTest.php`, `tests/Feature/ModelosAppearanceTest.php`. Excluído: `tests/Feature/ModelMoveTest.php` (feature extinta).
- Ruling: `variant_options` continua com a mesma forma `{ [form_type]: string[] }`, agora populada apenas por `DocumentTemplate::forUser(...)->distinct()->pluck('variant')`; sem modelos, a lista é vazia — comportamento esperado e aprovado. A geração mantém os fallbacks de config para quando não há modelo selecionado.
- RED→GREEN: 2 testes novos + ajustes, todos verdes. Suíte final: `php artisan test` → 138 passed, 3 failed (exatamente as preexistentes `RegistrationTest`, `ExampleTest`, `ProfileTest`/tabela `songs`). `npm run build` → ✓ built in 22.54s (avisos preexistentes).
- Validação Playwright (sessão autenticada): apenas seções `01` e `02`; `0` linhas `draggable`; `0` `.tool-target`; texto “Organizar por ferramenta” ausente; console sem erros. Com um modelo criado via upload (variante `minha-variante`), o datalist mostrou **somente** `minha-variante` — `limpo`, `ass_g` e `digital` do config não apareceram. Mobile 390px sem overflow de página (`scrollWidth === 390`).
- Screenshots: `docs/superpowers/checkpoints/screenshots/45-modelos-sem-organizar-desktop.jpeg`, `46-modelos-sem-organizar-mobile.jpeg`.
- Limitação: a coluna Ações da tabela de modelos exige rolagem horizontal dentro de `.table-responsive` (`scrollWidth 673` vs `clientWidth 577` em 1366px) — comportamento preexistente, não introduzido nesta entrega. Dado local de teste criado: modelo `MODELO TESTE SEM CONFIG` (variante `minha-variante`).

### Bug corrigido — upload real falhava com `validation.uploaded`
- Fluxo: `systematic-debugging` (4 fases) → `test-driven-development` → `verification-before-completion`.
- Sintoma relatado: upload do arquivo real `C:\Users\Administrator\Downloads\mdb_garantia\mdb_garantia\modelos\MODELO B.docx` falhava com `validation.uploaded`.
- Fase 1 (evidências): arquivo tem 2.857.699 bytes (~2,72 MB); `php -r ini_get` mostrou `upload_max_filesize=2M`, `post_max_size=8M`; `config/documents.php` permite 10240 KB; locale é `pt-br` mas não existe `lang/pt-br/validation.php`, por isso a mensagem aparecia como chave crua.
- Reprodução: upload do mesmo arquivo no servidor em execução gerou alerta `validation.uploaded` e nenhum modelo criado; upload de arquivo pequeno sempre funcionou.
- Causa raiz: `upload_max_filesize=2M` do PHP CLI é menor que o arquivo (~2,72 MB). O PHP rejeita antes do Laravel (`UPLOAD_ERR_INI_SIZE`), e a regra `file` falha com `uploaded`. Não era problema do código da aplicação.
- Fase 3 (teste da hipótese): reiniciar o servidor com `-d upload_max_filesize=20M -d post_max_size=25M` e repetir o upload do **mesmo** arquivo → POST 302, modelo `MODELO REAL TESTE` criado, variante `real` salva e sugerida no datalist. Hipótese confirmada.
- Correção durável do ambiente: iniciar o PHP sempre com `php -d upload_max_filesize=20M -d post_max_size=25M -S 127.0.0.1:8202 -t public public/index.php` e as env vars SQLite. Comando completo de `Start-Process` registrado nesta sessão; se o servidor for reiniciado sem esses `-d`, o erro volta.
- Correção de UX (teste RED→GREEN): `tests/Feature/DocumentTemplateUploadErrorTest.php` usa `UploadedFile(..., UPLOAD_ERR_INI_SIZE, true)` e espera mensagem legível; `DocumentTemplatesController::store` passou a definir `file.uploaded` / `files.*.uploaded` => “Não foi possível enviar o arquivo. Verifique o tamanho e tente novamente.” (e variante para arquivos extras). Antes o teste falhava com `validation.uploaded`.
- Verificação: `php artisan test` → 139 passed, 3 failed (exatamente as preexistentes). `npm run build` → ✓ (avisos preexistentes). Upload real do arquivo de 2,72 MB confirmado no browser autenticado.
- Dados locais criados: modelos `MODELO REAL TESTE` (variante `real`) e cópia `.playwright-mcp/MODELO-B-real.docx`.

### Task 28: complete — um registro por produtor e fazenda
- Fluxo: `brainstorming` → `writing-plans` → `test-driven-development` → `verification-before-completion`. Spec: `docs/superpowers/specs/2026-11-30-registro-unico-por-produtor-fazenda-design.md`. Plano: `docs/superpowers/plans/2026-11-30-registro-unico-por-produtor-fazenda.md`. Execução nativa.
- Problema relatado: duas gerações (uma manual e outra via “Continuar editando”) criaram dois registros para o mesmo produtor/fazenda.
- Decisão aprovada: opção A + limpeza — a cada geração, remover registros anteriores da mesma chave `(user_id, form_type, produtor, fazenda)` e manter o novo; limpar também os duplicados já existentes. Ferramentas diferentes **não** se sobrescrevem.
- Causa: `DocumentGenerationService::persist()` sempre chamava `DocumentSubmission::create()`; “Continuar editando” apenas acrescentava `source_submission_id`.
- Arquivos criados: `tests/Feature/DocumentSubmissionIdentityTest.php`, `tests/Feature/DocumentSubmissionDedupeOnGenerationTest.php`. Modificados: `app/Models/DocumentSubmission.php` (`identityFor`, `identity`, `dedupeForUser`), `app/Services/DocumentGenerationService.php` (dedupe dentro da transação, depois de criar o novo registro), `tests/Feature/CatalogMasterDataTest.php` (expectativa de 2 → 1 registro e nome do teste atualizado).
- Ruling: apagar depois de criar preserva a FK `source_submission_id`; o `nullOnDelete` limpa sozinho a referência do novo registro. Registros antigos e seus `DocumentGeneratedFile` são removidos por cascade; os fallbacks de config da geração permanecem intactos.
- RED→GREEN: 4 testes de identidade + 4 de geração, todos verdes. Suíte final: `php artisan test` → 147 passed, 3 failed (exatamente as preexistentes). `npm run build` → ✓ (avisos preexistentes).
- Limpeza do banco local: backup em `C:\Users\Administrator\AppData\Local\Temp\opencode\manual-test-backup-20261130-073830.sqlite`; `dedupeForUser(1)` removeu 1 registro (antes=2, depois=1). Restou apenas `id=10`, `MARCELO DE SOUSA HENRIQUE / FAZENDA EXODUS`.
- Verificado no browser autenticado: `/documentos/historico` mostra `total=1` para o produtor. Limitação: a limpeza legada foi executada somente no SQLite local; em outro banco, rodar `DocumentSubmission::dedupeForUser($userId)`.

### Task 29: complete — publicação no GitHub + instalador de hospedagem
- Fluxo: `brainstorming` → `insecure-defaults` → `writing-plans` → `test-driven-development` → `verification-before-completion`. Spec: `docs/superpowers/specs/2026-11-30-publicacao-github-instalador-design.md`. Plano: `docs/superpowers/plans/2026-11-30-publicacao-github-instalador.md`.
- Decisão aprovada: hospedagem com SSH + Composer; `vendor/` continua fora do git e o instalador web apenas acelera as etapas finais.
- Arquivos criados: `public/.install.php`, `docs/INSTALL_SHARED_HOSTING.md`, `tests/Feature/InstallerSecurityTest.php`. Modificados: `.gitignore`, `.env.example` (`INSTALL_TOKEN=`), ledger. Removidos do versionamento: 125 artefatos de `.playwright-mcp/` (mantidos no disco local, agora ignorados pelo git).
- Instalador: fail-closed — sem `INSTALL_TOKEN` (mínimo 16 caracteres) responde 404 e não mostra formulário; token lido somente da chave `INSTALL_TOKEN` do `.env` ou de env var, sem carregar os demais segredos; comparação com `hash_equals`; token por POST. Whitelist fixa de etapas (criar `.env` via `copy()`, `composer install`, `key:generate`, `migrate`, `storage:link`, clears) executadas com `proc_open` em array de argumentos e `bypass_shell => true`. Saída limitada a 8000 bytes e escapada com `htmlspecialchars`. Botão para apagar o próprio arquivo.
- Teste RED→GREEN: `InstallerSecurityTest` (12 asserções) falhou com arquivo ausente e passou após a implementação. `php -l` sem erros; sem token o CLI não produz saída; com token local temporário o formulário é renderizado (o erro de `REQUEST_METHOD` indefinido em CLI foi corrigido com `?? ''`).
- Build: `npm run build` ✓, 121 arquivos de `public/build` versionados (assets de produção prontos para a hospedagem).
- Suíte final: `php artisan test` → 148 passed, 3 failed (exatamente as preexistentes `RegistrationTest`, `ExampleTest`, `ProfileTest`/tabela `songs`).
- Git: `git add -A`, commit `a0c0466` (`feat: preparar publicação, instalador seguro e dedupe de registros`), `git push origin HEAD` → `0280a53..a0c0466 HEAD -> main` concluído. `git status --short` vazio após o push.
- Limitação: a hospedagem ainda precisa de `.env` com DB e `INSTALL_TOKEN` configurados; o instalador não imprime nem lê o conteúdo do `.env`, apenas cria o arquivo a partir de `.env.example` se ele não existir. Nenhuma credencial foi incluída no chat ou no repositório.

### Ajuste — banco MySQL da hospedagem
- Usuário confirmou que o banco da hospedagem será MySQL.
- Bloqueio encontrado: `2024_02_26_000009_create_favorites_table.php` criava `song_id` com FK implícita para `songs`, mas **não existe migration para `songs`**. No MySQL o `migrate` falharia com “Cannot add foreign key constraint”; no SQLite a FK só causava erro ao apagar usuário (era uma das 3 falhas antigas).
- Correção: `song_id` virou `unsignedBigInteger` sem FK (campo legado mantido; índice único `user_id`+`song_id` preservado). `AppServiceProvider::boot()` passou a chamar `Schema::defaultStringLength(191)` para índices `utf8mb4` em MySQL antigo.
- Teste RED→GREEN: `tests/Feature/MysqlReadinessTest.php` (3 testes, 4 asserções) falhou antes e passou depois.
- Efeito colateral positivo: `ProfileTest::user can delete their account` passou. Suíte final: `php artisan test` → **152 passed, 2 failed** — restam apenas `RegistrationTest::new users can register` e `ExampleTest::the application returns a successful response` (ambas divergências de expectativa de rota/status pré-existentes).
- Documentação: `docs/INSTALL_SHARED_HOSTING.md` agora descreve `DB_CONNECTION=mysql`, `DB_HOST/PORT/DATABASE/USERNAME/PASSWORD` e a compatibilidade das migrations.
- Limitação: não há `pdo_mysql` no CLI local, então o `migrate` em MySQL não foi executado aqui; a validação foi por teste estático + suíte completa em SQLite.

### Validação real em MySQL (Laragon)
- Usuário confirmou MySQL local ativo (Laragon, `127.0.0.1:3306`, `root` sem senha). O CLI não carrega `pdo_mysql` por padrão, mas o DLL existe; carreguei com `-d extension=pdo_mysql` **sem alterar php.ini**.
- Conectei (MySQL 8.4.3), criei o banco `laravel` (nome já configurado no `.env`, que estava `DB_CONNECTION=mysql`) e rodei `php -d extension=pdo_mysql artisan migrate --force`: **18 migrations OK**, inclusive a do `template_id` e a corrigida de `favorites`.
- Suíte completa em MySQL (banco temporário `tools_jbs_tests`, removido ao final): primeira execução teve 2 erros e 3 falhas colaterais porque dois testes usavam `Schema::dropIfExists` para simular falha de banco — no MySQL, DDL faz commit implícito e quebra o `RefreshDatabase`, além de FKs impedirem o drop.
- Correção nos testes (sem mudança de produção): `DocumentGenerationServiceTest` passou a simular falha de gravação com evento `DocumentSubmission::creating` que lança uma vez, e falha de consulta com global scope que lança uma vez (ambos desativados depois). Removido o import agora unused de `Schema`.
- Resultado final: **MySQL 152 passed, 2 failed** (apenas `RegistrationTest` e `ExampleTest`, pré-existentes) e **SQLite 152 passed, 2 failed** — sem regressão.
- Aplicação local reiniciada com `php -d extension=pdo_mysql -S 127.0.0.1:8202 ...`, agora usando o banco MySQL `laravel`; Vite reiniciado. `GET /login` respondeu 200.
- Banco temporário `tools_jbs_tests` removido; nenhuma credencial foi escrita em arquivo versionado.

### Validação final — todos os testes verdes e smoke test
- Usuário pediu para passar todos os testes e confirmar que nada foi prejudicado pela troca de banco.
- Correção de dois testes desatualizados (não eram bugs de produção): `RegistrationTest` agora espera redirect para `route('register.sucess')` (comportamento real do `RegisteredUserController`); `ExampleTest` passou a usar `RefreshDatabase` + usuário autenticado e verifica `/` → 302 para `/login` quando guest e 200 quando autenticado.
- Suíte final: **SQLite 154 passed (749 assertions), 0 failed** e **MySQL 154 passed (749 assertions), 0 failed** (banco temporário recriado e removido ao final).
- Conexão MySQL verificada: PDO conectou na 8.4.3; `migrate:status` mostrou as 18 migrations como `Ran`; `artisan about --only=environment` funcionou. `db:show` pede `doctrine/dbal` (pacote opcional, não instalado) — não é falha de conexão.
- Smoke test no browser autenticado contra o MySQL: `/`, `/documentos/historico`, `/editardoc`, `/declaracao-conformidade`, `/profile`, `/settings` carregaram com seus componentes Inertia, sem mensagens de erro no console. `/documentos/modelos` respondeu 403 para usuário sem permissão (comportamento esperado); após conceder `documents.templates.manage`, carregou `Pages/documents/Modelos` com as seções 01 e 02.
- `npm run build` ✓ (avisos preexistentes). Ferramentas de teste e build seguem funcionando após a migração para MySQL.
