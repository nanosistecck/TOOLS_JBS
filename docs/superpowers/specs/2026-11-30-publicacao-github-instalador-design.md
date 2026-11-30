# Design — publicação no GitHub e instalador para hospedagem compartilhada

## Intenção

Deixar o projeto pronto para envio: build de produção feito, artefatos locais fora do git, página PHP oculta para instalação em hospedagem compartilhada (com SSH + Composer), commit e push para `origin`.

## Decisão aprovada

Hospedagem tem SSH + Composer. O instalador pode assumir `composer` disponível, mas ainda oferece a etapa de instalação de dependências. `vendor/` continua fora do git.

## Não-objetivos

- Não colocar credenciais, `.env` ou tokens no repositório.
- Não expor `phpinfo`, listagem de arquivos ou comandos arbitrários.
- Não alterar a lógica da aplicação.

## Segurança (fail-closed)

- Página em `public/.install.php` (oculta por nome e sem link).
- **Sem token configurado → 404**, sem formulário. `INSTALL_TOKEN` deve ter no mínimo 16 caracteres.
- Comparação com `hash_equals`; token enviado por POST, nunca na URL.
- Apenas uma lista fixa de comandos (`composer install`, `artisan key:generate`, `migrate`, `storage:link`, clears). Nenhum parâmetro do usuário entra no comando.
- `proc_open` com array de argumentos, `bypass_shell` quando disponível; `PHP_BINARY` para artisan.
- Saída limitada e escapada com `htmlspecialchars`; nunca imprimir `.env`.
- Botão opcional para apagar o próprio arquivo após o sucesso; se não der, o doc orienta exclusão manual.
- Sem defaults inseguros: nenhum token de exemplo funcionável, nenhum `APP_KEY` fallback.

## Contrato

### Arquivos

- `public/.install.php` — instalador.
- `.env.example` — incluir `INSTALL_TOKEN=` vazio.
- `.gitignore` — ignorar `.playwright-mcp/`, `storage/*.sqlite`, `storage/app/*.sqlite`.
- `docs/INSTALL_SHARED_HOSTING.md` — passo a passo de deploy.

### Fluxo do instalador

1. GET: exige `INSTALL_TOKEN` definido; mostra formulário com campo de token e etapas marcáveis.
2. POST: valida token; executa somente as etapas marcadas da whitelist, em ordem fixa.
3. Mostra saída curta de cada etapa e status final.
4. Botão “Remover instalador” chama `unlink(__FILE__)`.

### Git

- `git add` seletivo (nada de `.env`, `.playwright-mcp`, SQLite local).
- `git commit` com mensagem descritiva.
- `git push origin` na branch atual; se falhar por autenticação, reportar sem pedir segredo no chat.

## Critérios de aceite

1. Sem `INSTALL_TOKEN`, `/.install.php` responde 404.
2. Com token errado, nenhum comando é executado.
3. Com token correto, apenas comandos da whitelist rodam.
4. `.env` não é lido/impresso pelo instalador, apenas criado a partir de `.env.example` se ausente.
5. Build de produção existe em `public/build` e é versionado.
6. Commit e push concluídos (ou falha de autenticação claramente reportada).
