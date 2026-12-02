# Design — área do usuário master (modelos em nome de outros usuários)

## Intenção e porquê

O dono do sistema precisa preparar e manter os modelos `.docx` dos usuários sem pedir que cada um faça o upload. Hoje a tela `/documentos/modelos` só opera os modelos do próprio usuário autenticado. O objetivo é uma **área de administração separada do perfil pessoal**, onde um usuário **master** escolhe outro usuário (por nome ou email) e executa, em nome dele, tudo o que a tela de Modelos oferece: enviar um ou vários `.docx`, editar nome/status, substituir arquivo, adicionar/remover arquivos, ativar/desativar e excluir.

O master **não** precisa ver os documentos gerados nem o histórico de cada usuário. O escopo é exclusivamente modelos.

## O que existe hoje (descobertas)

- Modelos são por usuário: `document_templates.user_id`, arquivos em `users/{user_id}/...` no disco `public`, e `document_template_files.user_id`/`template_id`.
- `document_templates.uploaded_by` (nullable, FK para `users`) já existe — permite registrar quem realmente enviou quando o master age em nome de outro, **sem migração de schema para isso**.
- `DocumentTemplatesController` (`app/Http/Controllers/DocumentTemplatesController.php`) concentra index/store/edit/update/toggle/destroy/destroyFile; `authorizeTemplate()` exige `manageTemplates` **e** `$template->user_id === auth()->id()` (404 caso contrário).
- `DocumentPolicy::manageTemplates()` hoje retorna `$user->exists` — ou seja, qualquer autenticado gerencia os **próprios** modelos. A permissão `documents.templates.manage` existe no seeder, mas não é mais usada por esse policy. O controle real é a posse do modelo.
- `users` não tem nenhuma noção de master. Roles/permissões (`roles`, `permissions`, pivots) existem, mas são do app antigo de bandas e não governam esta tela.
- A rota `/storage/{path}` já bloqueia acesso a `users/{outro_id}/...`; a tela de Modelos não serve arquivos, então não precisa mudar.
- `HandleInertiaRequests::share()` expõe `auth.user` (id, name, avatar, email). É o ponto para expor `is_master`.
- Menus: `resources/plugins/NavRouterLink.js` define `NavRouterIndex`, consumido por `NavBarDesktop.vue`, `NavBarMobile.vue` e `NavBarPageAcess.vue`; `NavBarSubPage.vue` usa `NavRouterSubPage`.
- `routes/AppTools/web_ferramentas.php` é carregado por `routes/appTools.php` (via `routes/web.php`), com grupo `auth`.
- Testes rodam em SQLite (`phpunit.xml`); MySQL é validado com `php -d extension=pdo_mysql vendor/bin/phpunit`.

## Objetivos

1. Definir master de forma explícita e auditável no banco (`users.is_master`), com o primeiro usuário cadastrado promovido pela migração.
2. Área `/admin/usuarios` listando usuários (nome, email, quantidade de modelos, selo de master) com busca por nome/email.
3. `/admin/usuarios/{user}/modelos` operando a tela de Modelos do usuário escolhido, com o mesmo formulário e a mesma tabela.
4. Toda escrita feita pelo master grava `user_id = usuário escolhido` e `uploaded_by = master`.
5. Acesso ao `/admin` fail-closed: sem `is_master`, 403.
6. Item de menu “Administração” visível apenas para master (desktop e mobile).

## Não-objetivos

- Ver, listar ou baixar submissões/histórico de outros usuários.
- “Entrar como” o usuário (impersonation), trocar senha ou sessão.
- CRUD de usuários, convites, exclusão de contas ou promoção a master pela interface.
- Alterar o fluxo de geração de documentos, e-mails ou download.
- Mudar o comportamento da tela pessoal `/documentos/modelos`.
- Introduzir dependências novas de frontend/backend.

## Anti-objetivos

- Fallback em tempo de execução do tipo “se não houver master, o primeiro usuário é master” — inseguro e imprevisível.
- Master enxergar dados de terceiros por padrão (histórico, arquivos gerados, catálogo).
- Aceitar `user_id` vindo do formulário do cliente; o usuário-alvo vem sempre da rota.
- Deixar rotas administrativas acessíveis apenas por esconder o link no menu.

## Restrições

- Compatível com MySQL 8.4 (produção) e SQLite (testes).
- Sem segredos em código, `.env` versionado ou logs.
- Preservar `public/build` versionado e o instalador existente; rodar `npm run build` após mudanças de front.

## Abordagens

| Abordagem | Trade-off | Decisão |
|---|---|---|
| A — rotas dedicadas `/admin/usuarios` + `/admin/usuarios/{user}/modelos`, reutilizando `Modelos.vue` | URLs claras e “bookmarkáveis”; precisa extrair a lógica de escrita para um serviço e parametrizar a tela | **Aprovada** |
| B — página única `/admin?usuario=ID` com lista e modelos juntos | Menos rotas, mas mistura duas tarefas, URL ambígua e formulários carregando o alvo em query | Rejeitada |
| C — reutilizar `/documentos/modelos?usuario=ID` só para master | Menos código novo, mas contamina a tela pessoal e cria estado “agindo como” fácil de confundir | Rejeitada |

## Decisões

### 1. Definição do master

- Nova coluna `users.is_master` (`boolean`, default `false`, indexada não é necessária).
- A migração promove **o usuário de menor `id`** (`orderBy('id')->first()`) quando nenhum master existe. Em banco vazio (testes, instalação nova) nada é promovido.
- Como o instalador roda `migrate` antes de existir usuário, o cadastro resolve o bootstrap: o evento `User::created` promove o usuário recém-criado **somente se não houver outros usuários**. Se contas existentes perderem a flag master, novos cadastros não recebem privilégios; o dono recupera o acesso pelo comando ou banco. Isso cumpre “o primeiro usuário cadastrado é master” em instalação nova, sem depender de SQL manual.
- Fail-closed: se nenhum usuário tiver a flag, ninguém acessa `/admin`.
- Comando de operação `php artisan master:promote {email}`: promove o usuário do email e **rebaixa os demais** (garante um único dono), imprime apenas o email confirmado (sem senha/token) e falha com código ≠ 0 se o email não existir. É o caminho recomendado para o banco já existente.
- Troca manual equivalente, documentada:
  ```sql
  UPDATE users SET is_master = 0;
  UPDATE users SET is_master = 1 WHERE email = 'dono@exemplo.com';
  ```
- A flag permite mais de um master tecnicamente, mas o comando normaliza para um; a UI apenas mostra o selo. Não há promoção pela interface.
- `User` ganha cast `is_master => bool` e relação `documentTemplates()` (hasMany).

### 2. Rotas

Novo arquivo `routes/AppTools/web_admin.php`, incluído em `routes/appTools.php`, grupo `['auth', 'master']`, prefixo `/admin`, nomes `admin.*`:

```
GET    /admin/usuarios                                        admin.usuarios.index
GET    /admin/usuarios/{user}/modelos                         admin.modelos
POST   /admin/usuarios/{user}/modelos                         admin.modelos.store
GET    /admin/usuarios/{user}/modelos/{template}/editar       admin.modelos.editar
PUT    /admin/usuarios/{user}/modelos/{template}              admin.modelos.update
DELETE /admin/usuarios/{user}/modelos/{template}              admin.modelos.destroy
POST   /admin/usuarios/{user}/modelos/{template}/toggle       admin.modelos.toggle
DELETE /admin/usuarios/{user}/modelos/{template}/arquivos/{file} admin.modelos.arquivos.destroy
```

- Middleware `App\Http\Middleware\EnsureMaster` (alias `master` em `Kernel::$routeMiddleware`): `abort(403)` quando `! $request->user()?->is_master`.
- O usuário-alvo vem do route model binding `{user}`; `{template}` e `{file}` são validados contra ele: divergência → **404** (não revela existência).

### 3. Backend — serviço compartilhado

Extrair de `DocumentTemplatesController` a lógica de escrita para `App\Services\DocumentTemplateManager`, para a tela pessoal e a administrativa usarem o mesmo caminho:

- `create(User $owner, User $actor, array $data, array $uploads): DocumentTemplate`
  - pasta `users/{$owner->id}/{storage_folder}/{storageFolderFor(form_type, variant)}`;
  - nome de arquivo e `slug` exatamente como hoje;
  - `user_id = $owner->id`, `uploaded_by = $actor->id`;
  - `files` com `user_id = $owner->id`.
- `update(User $owner, User $actor, DocumentTemplate $template, array $data, array $uploads): void` — mantém `user_id`, preserva o arquivo físico ao substituir, adiciona arquivos na pasta do **owner**.
- `toggle`, `delete` (soft delete), `removeFile` (apaga só o vínculo, arquivo físico fica).
- `variantOptions(User $owner): array` e `formTypes(): array` para montar as props.
- `storageDirectoryFor(...)` reutiliza `DocumentTemplate::storageFolderFor`.
- O controller pessoal passa `$owner = $actor = auth()->user()` e mantém os mesmos redirects/respostas; comportamento observável idêntico.

`Admin\TemplateController` usa o serviço com `$owner = {user}` e `$actor = auth()->user()`. `Admin\UsersController@index` consulta `User::query()->select('id','name','email','is_master')->withCount('documentTemplates')`, filtra `busca` com `LIKE` em `name`/`email`, ordena por `name` e pagina 20 com `withQueryString()`. Nenhuma submissão é consultada.

### 4. Correção necessária — upload multipart na edição

O formulário de edição usa `useForm.put(..., { forceFormData: true })`. O PHP só popula `$_FILES` em requisições **POST** multipart; em `PUT` os arquivos chegam vazios, então “substituir arquivo principal” e “adicionar arquivos” não funcionam em produção (os testes HTTP do Laravel não passam pelo SAPI e não detectam isso). Como o critério 6 exige essas ações no contexto admin, a correção entra nesta entrega e vale para as duas telas:

- Em `Modelos.vue`, `salvarEdicao` passa a enviar **POST multipart com `_method: 'put'`** para a mesma URL nomeada (`documentos.modelos.update` / `admin.modelos.update`), preservando as rotas `PUT` no backend e o method spoofing nativo do Laravel.
- Nenhuma mudança de contrato no backend: `update` continua recebendo `PUT` após o spoofing.
- Teste de regressão: requisição multipart com `_method=put` substitui o arquivo e adiciona arquivos; teste estático garante que o componente usa POST com `_method`, não `put` direto.

### 5. Contratos das props

`Pages/admin/Usuarios`:
- `usuarios`: paginação (`data`, `links`, `total`), cada item `{ id, name, email, is_master, document_templates_count }`.
- `busca`: string.

`Pages/documents/Modelos` (mesma página, dois contextos):
- `modelos`, `form_types`, `variant_options` — como hoje, calculados para o **owner**.
- `editando` — como hoje.
- `alvo`: `null` no contexto pessoal; `{ id, name, email }` no administrativo.
- `base_rota`: `'documentos.modelos'` (pessoal) ou `'admin.modelos'` (administrativo).
- Helper no componente: `url(sufixo, params = [])` → `route(base_rota + (sufixo ? '.' + sufixo : ''), alvo ? [alvo.id, ...params] : params)`.
- Todos os `route('documentos.modelos...')` da página passam a usar `url(...)`, inclusive o redirect pós-store/edição e o botão “Cancelar”.

`auth.user` compartilhado ganha `is_master: boolean` (via `HandleInertiaRequests`). Nenhuma lista de usuários entra em props compartilhadas.

### 6. Frontend

`Pages/admin/Usuarios.vue` (novo):
- `LayoutIndexPages`, `Head title="Administração — usuários"`.
- Cabeçalho: eyebrow “Administração”, título “Usuários”, subtítulo “Escolha um usuário para gerenciar os modelos de documentos dele.”
- Busca por nome/email (form GET para `admin.usuarios.index`), botão limpar.
- Tabela: Nome | Email | Modelos (badge com contagem) | Perfil (selo “Master” quando aplicável) | Ação “Gerenciar modelos” → `route('admin.modelos', usuario.id)`.
- Estado vazio, paginação e estilos com os mesmos tokens e classes `.docs-*` da tela de Modelos.
- Acessível: labels, foco visível, contraste, alvos ≥ 44px.

`Modelos.vue`:
- Novas props `alvo` e `base_rota` (defaults preservam o comportamento atual).
- No contexto administrativo: eyebrow “Administração”, título `Modelos de {alvo.name}`, subtítulo com `{alvo.email}` e aviso “Você está enviando e editando modelos em nome deste usuário.”; ação primária “Voltar aos usuários” em vez de “Voltar ao histórico”.
- Nenhuma mudança visual no contexto pessoal.

### 7. Navegação

- `NavRouterLink.js`: novo item `{ title: 'Administração', route: 'admin.usuarios.index', icon: 'admin_panel_settings', masterOnly: true }` em `NavRouterIndex`.
- Helper `navIndexFor(isMaster)` exportado, filtrando itens `masterOnly`; `NavBarDesktop.vue`, `NavBarMobile.vue` e `NavBarPageAcess.vue` passam a usá-lo com `usePage().props.auth.user.is_master`.
- Estado ativo: itens podem declarar `match` (ex.: `'admin.*'`) e `Active()` usa `Nav.match ?? Nav.route`, para o item ficar ativo em todas as telas `/admin/*`.
- Visitante (sem usuário) nunca vê o item.

## Critérios de aceite

1. Migração cria `users.is_master` e promove o usuário de menor id quando há usuários; banco vazio permanece sem master e o **primeiro usuário cadastrado depois** vira master automaticamente.
2. `php artisan master:promote email@exemplo.com` promove o usuário e rebaixa os demais; email inexistente falha.
3. Usuário sem `is_master` recebe 403 em `/admin/usuarios` e em qualquer rota `/admin/...`.
4. Master vê a lista com nome, email, contagem de modelos e selo; busca por nome e por email filtra corretamente.
5. Master abre `/admin/usuarios/{user}/modelos` e vê **apenas** os modelos daquele usuário.
6. Upload pelo master cria modelo com `user_id = alvo` e `uploaded_by = master`; arquivo em `users/{alvo}/...`.
7. Editar, substituir arquivo, adicionar/remover arquivos, ativar/desativar e excluir funcionam no contexto admin e refletem na tela pessoal do alvo.
8. Master não consegue operar modelo de outro usuário trocando ids na URL (404), nem acessar modelo do alvo por rota pessoal.
9. `/documentos/modelos` pessoal continua idêntico para todos os usuários; master também mantém os próprios modelos.
10. Item “Administração” aparece só para master no desktop e no mobile; visitante e usuário comum não o veem.
11. Nenhuma submissão/histórico de outro usuário é exposta.
12. Suíte PHPUnit passa em SQLite e MySQL; `npm run build` conclui sem erros novos.

## Testes

- `tests/Feature/AdminAccessTest.php`: flag/migração, primeiro usuário cadastrado vira master, comando `master:promote` (promove e rebaixa), 403 sem master, 200 com master, item de menu compartilhado (`auth.user.is_master`) e ausência de props de usuários para não-master.
- `tests/Feature/AdminTemplatesTest.php`: lista e busca; upload em nome do alvo (banco + caminho no disco); toggle/update/destroy; substituição/anexo multipart via `_method=put`; 404 para template de outro usuário; isolamento do histórico.
- Regressão: `DocumentTemplateTest`, `DocumentPolicyTest` e testes de menu existentes continuam verdes.
- Smoke manual com navegador: desktop e viewport móvel, login master, busca, upload de `.docx` real, conferência na conta do alvo.
- Build: `npm run build` e conferência de `public/build/manifest.json`.

## Operação

- Deploy: `php artisan migrate` (promove o primeiro usuário se ainda não houver master) e, em banco já existente, `php artisan master:promote dono@exemplo.com`.
- Troca de master: `php artisan master:promote email` ou o SQL equivalente:
  ```sql
  UPDATE users SET is_master = 0;
  UPDATE users SET is_master = 1 WHERE email = '...';
  ```
- Registrar os comandos em `docs/INSTALL_SHARED_HOSTING.md` (sem credenciais).

## O que fica para o builder

- Organização dos estilos compartilhados entre `Usuarios.vue` e `Modelos.vue` (duplicar o subconjunto necessário é aceitável).
- Textos exatos de estados vazios e mensagens de sucesso.
- Quantidade de itens por página (20 é a sugestão) e ordenação secundária.
