# Evolução do módulo de documentos Word — Design

Data: 2026-11-27
Projeto: `TOOLS_JBS` (Laravel 10 + Inertia/Vue 3 + PHPWord)
Abordagem escolhida pelo usuário: **1 — histórico por geração + modelos registrados no banco**

---

## 1. Intenção e porquê

Hoje a geração de documentos Word funciona, mas todo o estado vive no filesystem: formulários com campos fixos nas views Vue, templates `.docx` em pastas por usuário (`storage/app/public/users/{id}/mdb_garantia/modelos*`) e `setValue()` manuais nos controllers. Não há tabelas, histórico, busca nem auditoria. O usuário quer:

- continuar editando o Word **exatamente como hoje**, pelo formulário existente (mesmo PHPWord, mesmos placeholders);
- que **tudo o que é editado fique salvo no banco**, com histórico por usuário;
- que cada Word criado tenha suas informações persistidas;
- poder **pesquisar pelo nome do produtor**, retomar a edição e **gerar o Word novamente**;
- manter a regra atual de **não acumular arquivos gerados**: só existe um conjunto de `.docx` por vez, substituído pelos novos dados.

Motivo: transformar um fluxo frágil e baseado em código em um módulo gerenciável e auditável, sem descartar o que já funciona.

---

## 2. Metas, não-metas, anti-metas

**Metas**
1. Persistir cada submissão de formulário (dados brutos + valores transformados) no banco, com usuário, tipo de formulário, produtor, CPF e timestamp.
2. Persistir metadados de cada arquivo `.docx` gerado, ligados à submissão.
3. Tela de histórico com busca por nome do produtor (e CPF) e ações: continuar editando, baixar, ver detalhes.
4. Retomar uma submissão antiga preenchendo o formulário existente; ao reenviar, criar **nova** submissão mantendo o histórico intacto.
5. Tela de gestão de modelos `.docx`: enviar novo, substituir, excluir, ativar/desativar, ver tags detectadas.
6. Manter um único conjunto de arquivos gerados por usuário/tipo, sobrescrito com segurança (falha não apaga os anteriores).
7. Corrigir as fragilidades descobertas: limpeza antes da validação, rota `/storage/{path}` sem autenticação, `Inertia` sem import, campo Frigorífico sem `v-model`, e-mail/savefile da conformidade apontando para o diretório errado.

**Não-metas**
- Editar o conteúdo do `.docx` dentro do navegador (OnlyOffice/TinyMCE).
- Construir um construtor de formulários drag-and-drop nesta fase.
- Migrar de framework ou trocar PHPWord.
- Apagar arquivos, controllers ou páginas existentes.

**Anti-metas (o que tornaria a entrega um fracasso)**
- Perder documentos antigos por causa de validação falha ou geração com erro.
- Expor documentos/templates por URL pública sem autenticação.
- Fazer "continuar editando" sobrescrever o registro histórico original.

---

## 3. Restrições

- PHP `^8.1`, Laravel `^10.10`, Inertia Laravel `^0.6`, Vue 3, Bootstrap 5, `phpoffice/phpword ^1.4` (existe também uma cópia vendida em `app/phpoffice/phpword/` — **não mexer**; a partir de agora usar apenas o autoload do Composer).
- Banco de teste: MySQL em `127.0.0.1:3306`, usuário `root`, sem senha, banco assumido `laravel` (valores padrão do `.env.example`). Não existe `.env` neste checkout; criar a partir do `.env.example` e gerar `APP_KEY`.
- **Limitação do ambiente atual:** o PHP CLI disponível só tem `pdo_sqlite`, sem `pdo_mysql`; não foi possível inspecionar tabelas/dados existentes daqui. Nunca rodar `migrate:fresh` — apenas `php artisan migrate` (incremental).
- Testes automatizados devem rodar em SQLite `:memory:` (descomentar `DB_CONNECTION`/`DB_DATABASE` em `phpunit.xml`); migrations precisam ser compatíveis com SQLite.
- Rotas e nomes de rotas atuais devem continuar existindo (`editarword.page`, `gerar.documentos`, `salvar.documentos`, `enviar.email`, `conformidade.index`, `conformidade.gerar`, `conformidade.salvar`) para não quebrar os componentes Vue atuais.
- Toda interface nova segue o fluxo do `design-studio` (skill carregada na fase de implementação, com validação visual via browser/Playwright).

---

## 4. Abordagens consideradas

| # | Abordagem | Prós | Contras | Status |
|---|---|---|---|---|
| 1 | **Histórico por geração + modelos registrados no banco** | Auditoria completa; preserva o formulário e o PHPWord atuais; resolve busca/edição e os bugs de segurança | Mais uma tela de administração de modelos | **Escolhida** |
| 2 | Registro único por produtor (upsert) + histórico separado | "Continuar editando" direto, nome de arquivo estável | Precisa de chave composta quando o mesmo produtor tem vários tipos de documento; menos flexível | Descartada |
| 3 | Templates como BLOB no banco | Controle total sem filesystem | PHPWord exige arquivo físico; pesado e difícil de depurar | Descartada para agora |

---

## 5. Decisões fixadas (decisões do autor do design, não do usuário)

Estas são minhas escolhas de implementação; o usuário pode corrigi-las na revisão deste documento:

1. **Histórico append-only:** cada reenvio cria uma nova submissão. "Continuar editando" preenche o formulário a partir de um registro antigo e, ao enviar, cria outro registro com `source_submission_id` apontando para a origem. A submissão antiga nunca é alterada.
2. **Modelos por usuário (ajuste de segurança para não danificar o que funciona):** cada `.docx` de modelo continua no caminho atual `storage/app/public/users/{id}/{form_type}/modelos*`; a tabela `document_templates` apenas **registra** esses arquivos com `user_id`. A tela de gestão mostra só os modelos do usuário logado. A permissão `documents.templates.manage` (integrada ao `Role`/`Permission` existente) controla quem pode gerenciar; sem ela o usuário ainda gera documentos normalmente.
3. **Arquivos gerados permanecem no caminho atual:** `storage/app/public/users/{id}/mdb_garantia/doc_editados` e `.../conformidade_ntbr/doc_editados`, com os mesmos nomes e o mesmo link `asset("storage/users/...")`. Nenhuma pasta ou link existente é mudado. A única alteração de segurança é proteger a rota `/storage/{path}` com `auth` + validação de `realpath` (ver §8/§10).
4. **Staging antes de substituir:** os novos `.docx` são gerados em uma pasta temporária; só depois de todos gerados com sucesso os arquivos antigos são removidos e os novos movidos. Uma falha nunca destrói os documentos anteriores.
5. **Definições dos formulários em `config/forms.php`:** arquivo versionado com campos, regras, transformações e tags. Os controllers deixam de ter `setValue()` espalhados; um único `DocumentDataProcessor` aplica as regras. As views Vue atuais permanecem (com correções de bugs), não viram rendered dinâmico nesta fase.
6. **Nomes de rotas existentes preservados**; novas rotas são adicionadas para histórico, modelos e download.
7. **Arquivos duplicados (`*_oficial`, `DocxController copy.php`, `word_teste/`) ficam no repositório**, mas marcados como deprecados e sem rotas ativas. Nenhum é apagado.

---

## 6. Modelo de dados (migrations)

### 6.1 `document_submissions`
| Coluna | Tipo | Observação |
|---|---|---|
| `id` | bigIncrements | |
| `user_id` | unsignedBigInteger FK `users`, `cascadeOnDelete` | dono do histórico |
| `form_type` | string | `mdb_garantia` \| `conformidade` |
| `producer_name` | string | nome do produtor em caixa alta, indexado para busca |
| `producer_cpf` | string nullable | só dígitos, indexado |
| `source_submission_id` | unsignedBigInteger nullable FK self, `nullOnDelete` | preenche quando veio de "continuar editando" |
| `raw_data` | json | payload exatamente como veio do formulário |
| `values` | json | mapa `tag => valor` aplicado no Word |
| `warnings` | json | tags ausentes nos templates etc. |
| `variant` | string nullable | `limpo`/`ass_g`/`digital` (compatibilidade com o seletor atual) |
| `status` | string | `pending`/`ready`/`failed`, default `pending` |
| `timestamps` | | |

Índices: `(user_id, producer_name)`, `(user_id, producer_cpf)`, `(user_id, form_type, created_at)`.

### 6.2 `document_generated_files`
| Coluna | Tipo | Observação |
|---|---|---|
| `id` | bigIncrements | |
| `submission_id` | FK `document_submissions`, `cascadeOnDelete` | |
| `user_id` | FK `users` | desnormalizado para escopo de download |
| `template_id` | FK `document_templates` nullable, `nullOnDelete` | sobrevive à exclusão do modelo |
| `template_name` | string | nome congelado no momento da geração |
| `file_name` | string | nome final do `.docx` |
| `file_path` | string | caminho relativo ao disco público, **idêntico ao usado hoje** (`users/{id}/{form_type}/doc_editados/...`). Aponta para o conjunto atual, não para uma versão congelada — ver §15.1 |
| `timestamps` | | |

### 6.3 `document_templates`
| Coluna | Tipo | Observação |
|---|---|---|
| `id` | bigIncrements | |
| `user_id` | FK `users`, `cascadeOnDelete` | dono do modelo (escopo por usuário) |
| `name` | string | nome legível, ex.: `MODELO B` |
| `slug` | string unique por usuário | identificador estável: `user_id` + nome + tipo + variant |
| `form_type` | string | `mdb_garantia` \| `conformidade` |
| `variant` | string | `limpo`/`ass_g`/`digital`/`padrao` |
| `file_path` | string | caminho **atual** no disco público: `users/{id}/{form_type}/modelos*{/arquivo}.docx` |
| `original_name` | string | nome do arquivo enviado |
| `tags` | json | tags detectadas no `.docx` |
| `active` | boolean | default `true` |
| `uploaded_by` | FK `users` nullable, `nullOnDelete` | |
| `timestamps` | | + `SoftDeletes` |

### 6.4 Permissão
- Nova linha em `permissions` via seeder incremental: `documents.templates.manage` (descrição: "Gerenciar modelos de documentos Word"). `Role`/`Permission` já existem; a checagem usa `User::hasPermission()` (`app/Models/User.php:54-59`).

### 6.5 Models e Policy
- `App\Models\DocumentSubmission` — relações `user()`, `files()`, `source()`, `hasMany` etc.; casts `raw_data`, `values`, `warnings` => `array`.
- `App\Models\DocumentGeneratedFile` — relações `submission()`, `user()`, `template()`.
- `App\Models\DocumentTemplate` — `SoftDeletes`, casts `tags` => `array`.
- `App\Policies\DocumentPolicy` — `view`, `download`, `update` restritos a `user_id === auth()->id()`; `manageTemplates` exigindo `documents.templates.manage`. Registrar em `AuthServiceProvider`.

---

## 7. Backend

### 7.1 `config/forms.php` (nova)
Fonte única de verdade para validação, transformação e tags. Exemplo de formato:

```php
'mdb_garantia' => [
    'title' => 'Modelo B / Carta de Garantia',
    'page' => 'Pages/word/index',
    'variants' => ['limpo' => 'limpo', 'ass_g' => 'ass_g', 'digital' => 'digital'],
    'fields' => [
        'nomeProdutor' => [
            'label' => 'Nome do produtor', 'type' => 'text',
            'rules' => ['required', 'string'],
            'outputs' => ['nomeProdutor' => ['upper' => true]],
        ],
        'cpf' => [
            'label' => 'CPF', 'type' => 'text',
            'rules' => ['required', 'string'],
            'outputs' => [
                'cpf' => ['cpf_format' => true],
                'cpfAss' => ['cpf_numbers' => true],
            ],
        ],
        'dataAbate' => [
            'label' => 'Data do abate', 'type' => 'date',
            'rules' => ['nullable', 'date'],
            'outputs' => ['diaAbate' => ['date' => 'd/m/Y', 'empty' => '_____/____/______']],
        ],
        // ... sif, nomeTerra, municipio, estado, totalAbater,
        //     dataEmbarque, numeroGTAs, dataAssinatura, modelo
    ],
    'computed' => [
        'dateAss' => ['from' => 'dataAssinatura', 'date' => 'Y.m.d'],
        'horaMs' => ['now_time' => true],
    ],
    'filename' => ['parts' => ['nomeProdutor']],
],

'conformidade' => [
    'title' => 'Declaração de conformidade',
    'page' => 'Pages/word/conformidade',
    'fields' => [
        'gta' => ['rules' => ['required','string'], 'outputs' => ['gta' => ['upper' => true]]],
        // ... nomeProdutor, nomeFazenda, municipio
        'dataAtual' => [
            'rules' => ['required','date'],
            'outputs' => ['dataAtual' => ['date' => 'd \\d\\e F \\d\\e Y', 'locale' => 'pt_BR']],
        ],
    ],
    'filename' => ['parts' => ['nomeProdutor', 'dataAtual:Y.m.d']],
],
```

Transformações suportadas pelo processador (equivalentes ao código atual): `upper`, `cpf_format`, `cpf_numbers`, `date` (+ `empty`, `locale`), `gtas` (normaliza `,\s*`), `now_time`, `default`. O fallback de data `_____/____/______` e de GTAs é preservado. **O processador emite as duas convenções de tags encontradas no código** (`cpfAss`/`cpf` e `cpfLimpo`, `diaAbate` e `dataAbate`, `D_Embarque` e `dataEmbarque`, `horaMs` e `hora`) — ver §15.5.

Campos de e-mail (**correção do usuário**): o destinatário padrão é **o e-mail do usuário logado** (`auth()->user()->email`, já compartilhado pelo `HandleInertiaRequests` como `auth.user.email`). O `<select>` com o endereço fixo `marcelo.sousa@friboi.com.br` é removido; se `config('documents.email_recipients')` tiver destinatários extras, eles aparecem como opções adicionais, mas o valor inicial é sempre o e-mail do usuário. No backend, se `emailUser` vier vazio, usa-se `auth()->user()->email`. Vale para os dois formulários (`enviar.email` e `conformidade.email`).

Campo "Frigorífico": passa a ter `v-model` e a ser salvo no `raw_data` da submissão, mas **não** é mapeado para nenhuma tag do Word e continua opcional no backend — o formulário atual já traz `required` no HTML e o valor nunca era enviado. Isso preserva o comportamento e torna o histórico completo.

### 7.2 `App\Services\DocumentDataProcessor`
- `validate(Request $request, string $formType): array` — regras derivadas de `config/forms.php`.
- `transform(string $formType, array $input): array` — devolve `['raw' => ..., 'values' => tag => valor]`, incluindo tags computadas.
- `detectTags(string $filePath): array` — abre o `.docx` com `ZipArchive` e extrai `${tag}` de `word/document.xml`, headers e footers.

### 7.3 `App\Services\DocumentGenerationService`
Orquestra a geração:

1. validar (`DocumentDataProcessor::validate`);
2. transformar (`DocumentDataProcessor::transform`);
3. carregar templates ativos de `document_templates` para o `form_type` e `variant` pedido;
4. gerar todos os `.docx` em um diretório temporário `staging/{submissionUid}` **dentro do próprio diretório do usuário** (`storage/app/public/users/{id}/{form_type}/staging`), com `PhpOffice\PhpWord\TemplateProcessor`, aplicando `setValue` para cada tag do template (tags ausentes viram `warnings`, não erro);
5. **persistência best-effort** (§16.7): tentar criar `DocumentSubmission` (`status = pending`) e os `DocumentGeneratedFile` em um `DB::transaction`; se falhar, registrar no log e seguir — a geração do Word não pode depender do banco;
6. **swap**: mover os arquivos do staging para `storage/app/public/users/{id}/{form_type}/doc_editados` — **o mesmo caminho de sempre**, com os mesmos nomes — substituindo os `.docx` anteriores desse escopo (remoção só aqui, depois do sucesso do staging);
7. se houver submissão criada, marcar como `ready` (ou `failed` se o swap falhar, sem apagar os arquivos antigos) e limpar o staging;
8. devolver a submissão (ou `null`) para o controller redirecionar exatamente como hoje.

Nomes de arquivo seguem o padrão atual (`{nomeBase} - {NOME_PRODUTOR}.docx`, e `... - {Y.m.d}.docx` na conformidade), mas com `Str::slug`/sanitização do nome do produtor para evitar escrita fora da pasta.

### 7.4 Controllers refatorados (mantendo os nomes de rota)
- `DocxController@index` — inalterado na assinatura; passa `form_type`, `form` (definição de `config/forms.php`) e `historico` (url) para a view.
- `DocxController@gerarDocumentos` — delega a `DocumentGenerationService`, redireciona para `salvar.documentos` com `submission_id`.
- `ConformidadeController@index` / `@gerar` — idem para `conformidade`.
- `SaveFileController@fileSave` — lê os arquivos do banco (`DocumentSubmission` mais recente `ready` do usuário/tipo, ou `?submissao=id`), não mais `scandir`; mantém `Pages/word/savefile`.
- `SaveFileController@enviarPorEmail` — anexa os arquivos da submissão selecionada, não todos os da pasta; quando nenhum e-mail é informado, usa `auth()->user()->email` (nunca mais o endereço fixo).
- `ConformidadeFilesController` — passa a renderizar `Pages/word/conformidadeSavefile` e a usar rotas próprias (`conformidade.download`, `conformidade.email`) em vez de `enviar.email`.
- `DocumentsController` (novo) — `index` (histórico com busca paginada), `edit` (preenche formulário), `show` (detalhes), `download` (stream autenticado).
- `DocumentTemplatesController` (novo) — `index`, `create/store`, `edit/update` (com substituição de arquivo), `destroy` (soft delete + mantém o arquivo físico como backup), `toggle` (ativo/inativo).

Todos os controllers deixam de fazer `require_once` manual do PHPWord e usam o autoload do Composer.

### 7.5 Comando de importação
`php artisan documents:import-legacy`: percorre `storage/app/public/users/*/mdb_garantia/modelos{,_g,_d}` e `*/conformidade_ntbr/modelos`, **registra cada `.docx` no banco sem mover nem copiar o arquivo** (`file_path` aponta para o caminho existente), detecta as tags, cria/atualiza `document_templates` (slug derivado de `user_id` + nome + tipo + variant) e imprime um relatório. **Nunca apaga nem altera os originais.** Idempotente (pula arquivos já registrados pelo mesmo `user_id` + hash do conteúdo).

---

## 8. Rotas

`routes/AppTools/web_ferramentas.php` (todas sob `auth`):

```
GET    /editardoc                       editarword.page          (mantém)
POST   /gerar-documentos                gerar.documentos         (mantém)
GET    /file-save                       salvar.documentos        (mantém)
POST   /sendemail                       enviar.email             (mantém)
GET    /declaracao-conformidade         conformidade.index       (mantém)
POST   /declaracao-conformidade         conformidade.gerar       (mantém)
GET    /conformidade-file-save          conformidade.salvar      (mantém)

GET    /documentos/historico            documentos.historico     (novo)
GET    /documentos/{submission}/editar  documentos.editar        (novo)
GET    /documentos/{submission}         documentos.detalhes      (novo)
GET    /documentos/{file}/download      documentos.download      (novo)
GET    /documentos/modelos              documentos.modelos       (novo, permissão)
POST   /documentos/modelos              documentos.modelos.store (novo, permissão)
GET    /documentos/modelos/{template}/editar  documentos.modelos.editar (novo)
PUT    /documentos/modelos/{template}   documentos.modelos.update (novo)
DELETE /documentos/modelos/{template}  documentos.modelos.destroy (novo)
POST   /documentos/modelos/{template}/toggle documentos.modelos.toggle (novo)
POST   /conformidade-email              conformidade.email       (novo)
```

`routes/web.php`: a rota `GET /storage/{path}` passa a ficar dentro de `middleware('auth')`, com validação de `realpath` garantindo que o arquivo está dentro de `storage/app/public`, e `where('path', '.*')` mantido apenas para compatibilidade com links antigos. Os links atuais `asset("storage/users/...")` continuam funcionando para usuários logados — **nenhuma URL de download muda**. Observação: se existir um symlink real `public/storage` no servidor, o web server pode servir os arquivos diretamente; isso será verificado na implantação, sem alterar o symlink nesta entrega.

---

## 9. Frontend (Vue)

- `Pages/word/index.vue` e `Pages/word/conformidade.vue`: continuam sendo os formulários. Correções obrigatórias: importar `Inertia` (ou usar `router.visit`), dar `v-model` ao Frigorífico, corrigir `calcularDataEmbarque` (subtrair 1 dia, como diz o comentário), aceitar prop `edicao` com os dados de uma submissão e preencher `useForm`, SIF/estado vindos de `config/forms.php` em vez de IDs fixos, e link para `documentos.historico`.
- `Pages/documents/Historico.vue` (novo): campo de busca por nome/CPF, filtro por tipo, tabela paginada com produtor, tipo, data, quantidade de arquivos e ações [Continuar editando] [Baixar] [Detalhes]. [Baixar] abre a tela `salvar.documentos` daquela submissão (que lista os arquivos individualmente); [Detalhes] mostra um link por arquivo. Estado vazio amigável. Ver §15.1 sobre o significado de "baixar" no histórico.
- `Pages/documents/Modelos.vue` (novo): lista de templates com tipo/variant/tags/ativo, formulário de upload (nome, tipo, variant, arquivo), edição de metadados, substituição de arquivo, exclusão com confirmação (`sweetalert2` já existe no projeto) e toggle.
- `Pages/documents/Detalhes.vue` (novo): dados brutos e transformados da submissão, arquivos gerados, origem (`source_submission_id`), warnings.
- `Pages/word/savefile.vue` e `Pages/word/conformidadeSavefile.vue`: declarar `ref` de sucesso/erro, importar `Head`, listar arquivos vindos do banco com os **mesmos links atuais**, "Voltar" correto por tipo, e campo de e-mail pré-preenchido com `auth.user.email` (sem endereço fixo). O botão de enviar continua funcionando como hoje.
- Navegação: adicionar entradas "Documentos" → "Gerar", "Histórico" e "Modelos" no menu existente (`NavRouterLink.js` / `NavBarPageAcess.vue`), visíveis conforme a permissão.
- Padrão visual: seguir `design-studio` + skills de UI na implementação; aproveitar Bootstrap 5 e os componentes globais já registrados; sem migrar para outro framework.

---

## 10. Segurança

- Download de arquivos gerados/templates **somente** por controller autenticado com checagem de propriedade via `DocumentPolicy`.
- `/storage/{path}` protegido por `auth` + `realpath` dentro do root; links antigos deixam de funcionar para usuários não autenticados (aceitável, são links temporários de documentos que já eram sobrescritos).
- Sanitização do nome do produtor antes de compor nomes de arquivo (`Str::slug` + extensão fixa `.docx`).
- Permissão `documents.templates.manage` para gestão de modelos; demais usuários veem apenas seu histórico.
- Nada de `0777`: usar `0755` via `Storage::makeDirectory`. Os caminhos existentes são preservados — nenhuma pasta pública é movida nesta entrega.
- Validação de upload: apenas `.docx`/`.dotx`, limite de tamanho (configurável, default 10 MB), `getMimeType` conferido.

---

## 11. Migração dos dados existentes

1. Copiar `.env.example` → `.env`, preencher `DB_DATABASE=laravel` (confirmar nome real no servidor de teste) e rodar `php artisan key:generate`.
2. Rodar `php artisan migrate` (incremental — **nunca** `migrate:fresh`).
3. Rodar `php artisan db:seed --class=DocumentsPermissionSeeder` para criar a permissão.
4. Rodar `php artisan documents:import-legacy` para trazer os templates atuais para a biblioteca global, sem apagar os originais.
5. Verificar na tela de modelos se as tags detectadas batem com as usadas hoje (`nomeProdutor`, `cpf`, `cpfAss`, `sif`, `nomeTerra`, `municipio`, `estado`, `totalAbater`, `diaAbate`, `D_Embarque`, `numeroGTAs`, `dataAssinatura`, `dateAss`, `horaMs` e, na conformidade, `gta`, `nomeProdutor`, `nomeFazenda`, `municipio`, `dataAtual`). O gerador já emite também a convenção alternativa (`cpfLimpo`, `dataAbate`, `dataEmbarque`, `hora`), então qualquer uma das duas é preenchida — §15.5. Se aparecerem tags ainda diferentes, registrar aliases em `config/forms.php`.
6. Cada usuário importa seus próprios modelos para seus próprios registros (`user_id` faz parte do slug), então não há disputa entre usuários — §15.2. Conflitos dentro do mesmo usuário são resolvidos por **primeiro encontrado** e listados no relatório. Os originais nunca são apagados nem movidos.
7. Renomear arquivos deprecados com sufixo `.deprecated` **somente após** a validação final — nesta entrega eles apenas ficam sem rotas ativas.

---

## 12. Testes e verificação

- `tests/Feature/DocumentSubmissionTest.php`: validação falha **não** apaga arquivos antigos; submissão grava `raw_data`/`values`; tags aplicadas; `source_submission_id` preenchido ao continuar editando; busca por nome/CPF; paginação; escopo por usuário.
- `tests/Feature/DocumentDownloadTest.php`: download negado a outro usuário e a visitante; arquivo servido com o nome correto.
- `tests/Feature/DocumentTemplateTest.php`: upload/substituição/exclusão/toggle; somente usuário com permissão; detecção de tags; import legacy idempotente.
- `tests/Feature/DocumentGenerationServiceTest.php`: staging impede perda em caso de erro; arquivo único por usuário/tipo; nomes sanitizados.
- Verificação manual obrigatória (design-studio): executar a aplicação, gerar documento pelos dois formulários, buscar histórico, continuar editando, baixar, subir/substituir/excluir modelo, testar viewport compacto e largo, foco/teclado, contraste, overflow. Registrar screenshots e resultados em checkpoint do projeto. A execução dependerá de um PHP com `pdo_mysql` no ambiente de teste.

---

## 13. Ordem de implementação (base para o plano)

1. Setup local (`.env`, `APP_KEY`, migrations, seeder de permissão, PHPUnit em SQLite).
2. `config/forms.php` + `DocumentDataProcessor` + `DocumentGenerationService` + models/policy.
3. Refatoração dos controllers ativos para usar o serviço e persistir (mantendo nomes de rota).
4. Rotas novas de histórico/detalhes/download/modelos + correção da rota `/storage`.
5. Comando `documents:import-legacy`.
6. Páginas Vue novas e correções nas existentes + navegação (com design-studio).
7. Testes feature e verificação manual com screenshots.
8. Documentação/checkpoint final com decisões, comandos, caminhos e limitações.

---

## 14. Pontos deixados para o builder

- Confirmar o nome real do banco no MySQL de teste (assumido `laravel`), já que não há `.env` e não foi possível conectar daqui.
- Definir o limite de tamanho de upload e se modelos inativos devem continuar aparecendo na busca (default do design: até 10 MB; modelos inativos aparecem apenas na tela de gestão).
- Escolher a apresentação visual exata das telas novas dentro dos padrões do `design-studio` (o layout funcional está descrito na seção 9).
- Ajustar o seeder de permissão ao esquema real de `roles`/`permissions` existente no banco de teste, sem sobrescrever dados.

---

## 15. Resoluções do builder-check

Um revisor independente levantou cinco perguntas. Resoluções:

### 15.1 Download no histórico não guarda bytes antigos
O próprio usuário determinou: *"não vamos deixar salvo varios arquivos word, deve ser criado somente na hora e depois substituido por novos dados"*. Portanto **não há fidelidade de bytes**: `document_generated_files.file_path` aponta para o conjunto **atual**, e o histórico guarda os dados/valores da submissão, não uma cópia do `.docx` da época. Na tela de histórico, [Baixar] abre a tela de download daquela submissão (lista os arquivos atuais um a um); na tela de detalhes há um link por arquivo. `file_name`/`template_name` são metadados descritivos. Testes devem afirmar esse comportamento, não o contrário.

### 15.2 Import legacy com nomes repetidos
Regra revisada: `slug = {user_id}-Str::slug(nome)-{form_type}-{variant}`. Cada usuário mantém seus próprios modelos, exatamente como hoje — não há disputa entre usuários. Quando o mesmo slug aparece para o **mesmo** usuário, **vence o primeiro encontrado** e os demais são listados no relatório do comando. Idempotência por `user_id` + slug + hash do conteúdo. Nenhum arquivo original é removido ou movido.

### 15.3 Destinatários de e-mail (corrigido pelo usuário)
O padrão é **o e-mail do usuário logado**. O endereço fixo `marcelo.sousa@friboi.com.br` sai das views e do backend. `config('documents.email_recipients')` pode conter apenas destinatários **adicionais** opcionais (default: vazio); o campo de e-mail vem preenchido com `auth()->user()->email` e, se vazio no POST, o backend usa esse mesmo valor. Vale para `mdb_garantia` e `conformidade`.

### 15.4 Campo "Frigorífico"
Continua **fora das tags do Word** (o modelo atual não usa esse placeholder). Passa a ter `v-model` e a entrar no `raw_data` da submissão para que o histórico seja completo. No backend é `nullable` (o POST atual não o envia); no HTML permanece `required`, como hoje. "Continuar editando" preenche com o valor salvo ou com o padrão do formulário.

### 15.5 Tags dos templates não disponíveis neste checkout
Não há `.docx` neste repositório e não foi possível ler o atalho `public/storage.lnk`. Em vez de depender de qual convenção o template da produção usa, o `DocumentDataProcessor` emite **as duas** encontradas no código:

| Convenção A (`DocxController.php`, ativo) | Convenção B (`DocxController_oficial.php`) |
|---|---|
| `cpfAss` (dígitos) | `cpfLimpo` (dígitos) |
| `diaAbate` (`d/m/Y`) | `dataAbate` (`d/m/Y`) |
| `D_Embarque` (`d/m/Y`) | `dataEmbarque` (`d/m/Y`) |
| `horaMs` (`H:i:s`) | `hora` (`H:i:s`) |
| `dateAss` (`Y.m.d`) | `dateAss` (`Y.m.d`) |

`TemplateProcessor::setValue()` em uma tag ausente não gera erro (apenas não substitui nada), então emitir as duas é seguro. Tags extras detectadas nos templates importados aparecem nos `warnings` da submissão e na tela de modelos, para ajuste em `config/forms.php`. Se o usuário fornecer os `.docx` reais, a etapa 5 da migração valida a detecção antes da primeira geração em produção.

---

## 16. Preservação do funcionamento atual (prioridade máxima)

O usuário deixou claro: *"o código já funciona muito bem, precisamos somente fazer a evolução dele sem danificar seu funcionamento"*. Regras obrigatórias para a implementação:

1. **Nada é apagado ou renomeado:** controllers `_oficial`, `DocxController copy.php`, páginas `word_teste/`, `public/storage.lnk` e arquivos legados permanecem intactos. Apenas deixam de ser usados (já estão sem rotas ativas).
2. **Fluxos e redirecionamentos continuam idênticos:** gerar → `salvar.documentos`; conformidade → `conformidade.salvar`; links de download atuais; envio de e-mail. Nenhum nome de rota muda.
3. **Caminhos de arquivo continuam idênticos:** `users/{id}/mdb_garantia/doc_editados`, `users/{id}/conformidade_ntbr/doc_editados` e as pastas `modelos`. Nenhuma migração física de arquivos.
4. **Nomes dos arquivos gerados continuam idênticos**, inclusive o padrão `... - {Y.m.d}.docx` da conformidade. A sanitização só remove caracteres de risco, sem alterar nomes normais.
5. **As transformações de dados são portadas literalmente** para `DocumentDataProcessor` (CPF, caixa alta, datas, GTAs, `dateAss`, `horaMs`). Um **teste de paridade** compara, para um conjunto fixo de entradas, os valores antigos calculados pelo `DocxController` com os novos valores do processador — se divergirem, a implementação está errada.
6. **As duas convenções de tags são emitidas** (§15.5), para não quebrar nenhum template existente.
7. **A persistência é aditiva:** se o banco falhar, o gerador continua funcionando e registra o erro em log, sem impedir a geração do Word. O histórico é evolução, não pré-requisito do fluxo antigo — a geração não pode ficar indisponível por causa de uma migration ou inserção.
8. **Mudanças em lotes pequenos e verificáveis:** cada etapa roda `php artisan test` e a aplicação antes de avançar; se algo parar de funcionar, a etapa é revertida antes da próxima.
