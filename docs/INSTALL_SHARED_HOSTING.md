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

## 4.1. Usuário master

A área **Administração → Usuários** (`/admin/usuarios`) permite que o master gerencie os modelos `.docx` de qualquer usuário. Ela só aparece no menu e só responde para quem tem a flag `users.is_master`.

- Em instalação nova a tabela `users` nasce vazia e o **primeiro usuário cadastrado** vira master automaticamente.
- Em banco já existente, a migration promove o usuário de menor `id`.
- Se todos perderem a flag master, novos cadastros continuam como usuários comuns. Recupere o acesso pelo comando abaixo ou diretamente no banco.
- Para escolher outro master (e rebaixar o anterior), rode no SSH:

```bash
php artisan master:promote dono@exemplo.com
```

O comando falha com código 1 quando o email não existe. O SQL equivalente, sem credenciais:

```sql
UPDATE users SET is_master = 0 WHERE is_master = 1;
UPDATE users SET is_master = 1 WHERE email = 'dono@exemplo.com';
```

## 5. Permissões

- `storage/` e `bootstrap/cache/` precisam ser graváveis pelo usuário do PHP.
- `public/build/` já vem versionado com o build de produção; não é preciso rodar Vite no servidor.

## Segurança

- O instalador nunca recebe comandos do usuário: apenas escolhe etapas de uma lista fixa.
- Nenhum segredo é exibido na página.
- Apague o instalador após o uso. Se não for usar, deixe `INSTALL_TOKEN=` vazio.

## Identificação do site e classificação corporativa

O domínio de produção informado é `https://tool.nanosistecck.com.br`. Configure no `.env`:

```dotenv
APP_NAME="Tools Forms"
APP_URL=https://tool.nanosistecck.com.br
VITE_APP_NAME="Tools Forms"
```

Após atualizar o código e `public/build/`, execute `php artisan optimize:clear`. Se usar cache de configuração, execute `php artisan config:cache` em seguida. As URLs canônicas e os dados estruturados usam `APP_URL`; não use o domínio principal nem o subdomínio `tools`.

A página `/sobre` apresenta publicamente a finalidade real da aplicação, sem JavaScript ou login. O sitemap `/sitemap.xml` lista apenas essa apresentação. Login e telas da aplicação possuem `noindex`; as rotas e os documentos continuam protegidos por autenticação. `robots.txt` orienta robôs e não substitui as verificações de autorização.

As meta tags `category` e `classification`, o Schema.org `BusinessApplication` e as categorias PWA `business`/`productivity` descrevem o produto. Eles **não atribuem uma categoria nos bancos dos filtros corporativos** e não garantem liberação nas políticas de uma empresa.

Depois da publicação, consulte e, se necessário, solicite análise do domínio exato nos fornecedores:

- Fortinet/FortiGuard: https://www.fortiguard.com/webfilter — consultar a URL e solicitar revisão da categoria. Procedimento oficial: https://community.fortinet.com/fortigate-3/technical-note-fortigate-fortiguard-webfilter-re-categorization-97756
- Palo Alto Networks: https://urlfiltering.paloaltonetworks.com/ — consultar e usar “Request URL Category Change”, conforme as opções disponíveis. Procedimento oficial: https://docs.paloaltonetworks.com/advanced-url-filtering/administration/monitoring/request-to-change-the-category-for-a-url
- Broadcom/Symantec: https://sitereview.symantec.com/ — consulta e revisão WebPulse. Procedimento oficial: https://knowledge.broadcom.com/external/article/167149/webpulse-site-review-request-process.html

Texto factual sugerido para a análise: “Tools Forms is a web application for administrative and office productivity. Authenticated users fill forms, generate Word documents, manage their own document templates and consult their document history. Public service description: https://tool.nanosistecck.com.br/sobre. Suggested category: Business and Economy / Business Applications, according to the vendor taxonomy.”

A categoria final é decidida pelo fornecedor. Identifique o produto e o motivo exato na tela de bloqueio da empresa; a equipe de TI pode avaliar uma exceção autorizada enquanto a análise estiver pendente. Nenhuma solicitação externa de categorização é enviada automaticamente pelo projeto.
