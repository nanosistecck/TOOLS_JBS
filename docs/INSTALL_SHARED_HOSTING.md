# Instalação em hospedagem compartilhada

O projeto usa SSH + Composer no servidor. O instalador web é apenas um atalho protegido para rodar as etapas finais sem digitar todos os comandos.

## 1. Upload

1. Baixe o ZIP do repositório no GitHub.
2. Envie o conteúdo para a pasta da aplicação (fora de `public_html` se possível).
3. Aponte o **document root** para a pasta `public/` do projeto. Se a hospedagem só permite `public_html`, copie o conteúdo de `public/` para `public_html` e ajuste os caminhos no `index.php`.

## 2. Configuração

1. Copie `.env.example` para `.env`.
2. Configure `APP_URL`, `DB_*` e, se usar Google, `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` / `GOOGLE_REDIRECT_URI`.
   - Use `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT=3306`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` do painel da hospedagem.
   - O projeto usa `utf8mb4` com tamanho padrão de string 191 para compatibilidade com MySQL antigo.
   - As migrations não dependem mais da tabela `songs` (inexistente), então `migrate --force` funciona no MySQL.
3. Gere um token aleatório de **no mínimo 16 caracteres** e coloque em `INSTALL_TOKEN` no `.env`. Exemplo (rode no SSH):

   ```bash
   php -r 'echo bin2hex(random_bytes(16)), PHP_EOL;'
   ```

4. **Não** deixe `APP_DEBUG=true` em produção.

## 3. Instalador oculto

Acesse:

```
https://seu-dominio.com/.install.php
```

- Sem `INSTALL_TOKEN` no `.env`, a página responde **404** e não mostra formulário.
- Com token errado, nenhum comando é executado.
- Selecione as etapas desejadas e informe o token:

| Etapa | O que faz |
|---|---|
| Criar `.env` | Copia `.env.example` para `.env` somente se não existir (não lê nem imprime o arquivo). |
| Composer | `composer install --no-interaction --prefer-dist --optimize-autoloader` |
| Chave | `php artisan key:generate --force` |
| Banco | `php artisan migrate --force` |
| Storage | `php artisan storage:link` |
| Limpeza | `config:clear`, `cache:clear`, `route:clear`, `view:clear` |

Ao final, use o botão **Remover instalador** para apagar `public/.install.php`. Se não der permissão, delete o arquivo manualmente pelo gerenciador de arquivos ou SSH.

## 4. Equivalente por SSH (recomendado)

```bash
composer install --no-interaction --prefer-dist --optimize-autoloader
cp .env.example .env
# edite o .env (DB, APP_URL, APP_DEBUG=false)
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan config:clear && php artisan cache:clear && php artisan route:clear && php artisan view:clear
```

## 5. Permissões

- `storage/` e `bootstrap/cache/` precisam ser graváveis pelo usuário do PHP.
- `public/build/` já vem versionado com o build de produção; não é preciso rodar Vite no servidor.

## Segurança

- O instalador nunca recebe comandos do usuário: apenas escolhe etapas de uma lista fixa.
- Nenhum segredo é exibido na página.
- Apague o instalador após o uso. Se não for usar, deixe `INSTALL_TOKEN=` vazio.
