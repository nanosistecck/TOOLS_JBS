# Publicação GitHub + instalador — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Versionar o projeto, criar instalador PHP ocuto e seguro para hospedagem compartilhada, fazer commit/push e garantir build de produção.

**Architecture:** Instalador único em `public/.install.php`, fail-closed por `INSTALL_TOKEN`, com whitelist fixa de comandos executados via `proc_open` (array de argumentos). Documentação de deploy e ajustes de `.gitignore`/`.env.example`.

**Tech Stack:** PHP 8.1+, Laravel 10, Git, Composer.

**Spec:** `docs/superpowers/specs/2026-11-30-publicacao-github-instalador-design.md`

## Global Constraints

- Sem segredos no repositório e sem segredos no chat.
- Sem token configurado → 404 (fail-closed).
- Nenhum parâmetro do usuário entra em comando.
- `vendor/` fora do git; build em `public/build` versionado.
- Sem alterações de lógica da aplicação.

## Review Focus

- Token ausente/vazio → 404, sem formulário (teste estático do instalador).
- Comando arbitrário → whitelist fixa (teste estático: nenhum `$_POST` dentro de arrays de comando).
- `.env` impresso → instalador nunca lê conteúdo do `.env` (teste estático: apenas `copy()` de `.env.example`).
- Artefatos locais no git → `.playwright-mcp` e SQLite ignorados (verificação com `git status`).
- Push autenticado → commit e `git push origin` (ou falha claramente reportada).

---

### Task 1: higienizar o repositório e o build

**Files:**
- Modify: `.gitignore`
- Modify: `.env.example`
- Create: `docs/INSTALL_SHARED_HOSTING.md`
- Build: `npm run build`

- [ ] **Step 1: verificar o que está versionado**

`git ls-files public/build | head`, `git status --short`. Garantir que `public/build` está versionado (assets de produção) e que `.env`, SQLite e `.playwright-mcp` não estão.

- [ ] **Step 2: atualizar `.gitignore`**

Adicionar `/.playwright-mcp/`, `/storage/*.sqlite`, `/storage/app/*.sqlite`.

- [ ] **Step 3: documentar `INSTALL_TOKEN` no `.env.example`**

Linha `INSTALL_TOKEN=` vazia, com comentário curto.

- [ ] **Step 4: escrever o guia de instalação**

`docs/INSTALL_SHARED_HOSTING.md`: upload do ZIP, document root em `public`, criar `.env` a partir de `.env.example`, configurar DB e `INSTALL_TOKEN` (mín. 16 chars), acessar `/.install.php`, executar etapas, apagar o instalador.

- [ ] **Step 5: rodar o build**

`npm run build` e conferir `public/build/manifest.json`.

---

### Task 2: instalador PHP oculto

**Files:**
- Create: `public/.install.php`
- Test: `tests/Feature/InstallerSecurityTest.php` (testes estáticos de fonte)

- [ ] **Step 1: escrever testes RED**

`InstallerSecurityTest.php` lê `public/.install.php` e afirma:
- contém `http_response_code(404)` no caminho de token ausente;
- contém `hash_equals`;
- contém `proc_open` e `'bypass_shell'`;
- contém `htmlspecialchars`;
- **não** contém `shell_exec(`, `eval(` ou `passthru(`;
- possui a whitelist com `composer install`, `key:generate`, `migrate`, `storage:link`.

- [ ] **Step 2: rodar e confirmar falha**

Run: `php artisan test tests/Feature/InstallerSecurityTest.php`
Expected: FAIL (arquivo ausente).

- [ ] **Step 3: implementar o instalador**

`public/.install.php`:
- `INSTALL_TOKEN` vindo de `$_ENV`/`getenv()` (sem `.env` carregado, para funcionar antes do composer); se vazio ou curto demais → 404 + exit.
- GET: formulário com `token` (password) e checkboxes das etapas.
- POST: `hash_equals($token, $_POST['token'] ?? '')`; se falhar → 403 + exit.
- Etapas em ordem fixa, cada uma um array de argumentos:
  - `composer`: `[PHP_BINARY, '-r', ...]`? Não — usar `['composer','install','--no-interaction','--prefer-dist','--optimize-autoloader']` com `cwd` na raiz.
  - `env`: `copy(base/.env.example, base/.env)` somente se não existir (sem ler/imprimir o conteúdo).
  - `key`: `[PHP_BINARY,'artisan','key:generate','--force']`.
  - `migrate`: `[PHP_BINARY,'artisan','migrate','--force']`.
  - `storage`: `[PHP_BINARY,'artisan','storage:link']`.
  - `clear`: `[PHP_BINARY,'artisan','config:clear']` etc.
- `proc_open` com descriptor de pipes, opção `bypass_shell => true`, `cwd` na raiz; capturar stdout/stderr, limitar a 8000 bytes e escapar com `htmlspecialchars`.
- Nenhum valor de `$_POST` entra no comando — apenas seleciona quais etapas da whitelist rodar.
- Botão final “Remover instalador” (POST com token) → `unlink(__FILE__)`.

- [ ] **Step 4: rodar e confirmar verde**

Run: `php artisan test tests/Feature/InstallerSecurityTest.php`
Expected: PASS.

- [ ] **Step 5: verificação manual local**

Sem `INSTALL_TOKEN`, `GET /.install.php` deve dar 404. Com token local temporário definido apenas no comando do servidor (não no `.env`), conferir que o formulário aparece e que um POST com token errado não executa nada.

---

### Task 3: commit e push

**Files:** nenhum código novo.

- [ ] **Step 1: revisar diff**

`git status --short` e `git diff --stat`; garantir que nenhum segredo ou artefato está incluído.

- [ ] **Step 2: commit**

`git add` seletivo dos arquivos alterados/novos (incluindo `public/build` se houver mudança) e `git commit -m "..."` descritivo.

- [ ] **Step 3: push**

`git push origin HEAD`. Se falhar por autenticação, reportar o erro sem pedir credenciais no chat.

- [ ] **Step 4: registrar ledger**

Comandos, hash do commit, resultado do push e limitações.
