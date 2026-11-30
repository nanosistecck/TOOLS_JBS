# Design aprovado — Home com vidro fosco, desktop/mobile e temas claro/escuro

Data: 2026-11-29
Aprovação: usuário escolheu a **Opção A** (um componente responsivo + tokens globais). O desenho descrito na conversa foi aprovado junto com a abordagem.

## Intenção

A home é a vitrine de um projeto que terá várias ferramentas. Ela precisa parecer um produto único e elegante em desktop e mobile, com temas claro e escuro, e deixar explícito — para manutenção futura — o que é provisório e pode ser removido quando ferramentas reais substituírem os atalhos atuais.

## Objetivos

- Uma mesma página com dois comportamentos de layout: desktop (grid com 3 colunas) e mobile (coluna única, alvos de toque maiores).
- Vidro fosco contido: transparência baixa, blur, borda fina e contraste legível nos dois temas, com fallback opaco.
- Alternador de tema claro/escuro com preferência persistida em `localStorage` e padrão seguindo a preferência do sistema.
- Marcar elementos provisórios com `data-removable` + comentário no código e listá-los no checkpoint.

## Não objetivos

- Criar novas ferramentas, rotas ou endpoints; alterar backend, autenticação ou banco.
- Trocar Vue/Bootstrap/Inertia por outro stack ou instalar dependências novas.
- Aplicar o visual novo a todas as páginas agora — os tokens ficam globais, a conversão das demais páginas é trabalho futuro.

## Anti-objetivos

- Gradientes saturados em excesso, blur pesado que derrube legibilidade, cards aninhados sem hierarquia e layout genérico de template.
- Bloquear zoom ou esconder o alternador de tema no mobile.

## Restrições

- Stack atual: Vue 3 + Inertia + Bootstrap 5 + CSS/SCSS, Vite 4. Manter compatibilidade.
- `LayoutIndexPages.vue` já provê `CapaAbertura`, `Loading`, `NavBarMobile` e `<main>`; não duplicar essa estrutura.
- Rotas atuais (`editarword.page`, `conformidade.index`) e o link `/addferramenta` devem permanecer funcionando.
- `prefers-reduced-motion` deve desligar transições; foco visível é obrigatório.

## Abordagens consideradas

1. **Um componente responsivo + tokens globais (aprovada)** — uma home, breakpoints CSS, tema global via `data-theme` no `<html>`. Menos duplicação e tokens reaproveitáveis nas próximas páginas; custo: toca no CSS global.
2. **Dois componentes separados** — mais controle por viewport, mas marcação duplicada e risco de divergência.
3. **Apenas reestilizar os cards** — rápido, porém sem sistema de tema nem versões desktop/mobile consistentes.

## Decisões de implementação

- Tokens semânticos em `resources/css/app.css` sob `html[data-theme]` (superfície, texto, acento, borda, sombra, raio, espaçamento). Nomes de token estáveis; nada de cores avulsas no componente.
- Alternador de tema: botão com ícone, `aria-label`, `aria-pressed`; estado inicial lido de `localStorage('tocare.theme')` ou `prefers-color-scheme`; mudança aplica `document.documentElement.dataset.theme` e atualiza `<meta name="theme-color">`.
- Cards: `background` translúcido com `backdrop-filter: blur()`, borda 1px, sombra suave; `@supports not (backdrop-filter: blur(...))` garante fundo opaco.
- `data-removable` nos atalhos provisórios e no card “+”; comentário explicando o motivo. Inventário no checkpoint `docs/superpowers/checkpoints/2026-11-29-home-redesign.md`.
- Nenhuma dependência nova; nenhuma mudança de rota/controller.

## Ajuste aprovado — login/cadastro com Google

- Ativar o fluxo Socialite já esboçado em `routes/google.php`, movendo-o para `GoogleAuthController` com tratamento de erro.
- Decisões (rulings): credenciais ficam documentadas no `.env.example`, sem valores no chat; vínculo por e-mail **sem sobrescrever senha**; `google_id` preenchido apenas quando ausente; e-mail repetido com `google_id` diferente é rejeitado; usuário novo recebe senha aleatória e e-mail verificado.
- Remover a rota `POST /logout` duplicada em `routes/google.php` (a rota nomeada em `routes/auth.php` já faz logout com invalidação de sessão).
- Botões de login/cadastro com Google já existem; apenas exibir mensagens de erro do callback.

## Ajuste aprovado — vários Word por modelo

- Decisão aprovada: nova tabela `document_template_files` (vários `.docx` por `document_template`), com backfill do `file_path` atual; o formulário continua escolhendo o modelo por ID e **todos** os arquivos dele são preenchidos/gerados de uma vez.
- A coluna antiga `document_templates.file_path` permanece para compatibilidade, mas a lista de arquivos do modelo passa a ser a fonte de verdade quando existir.
- Cada arquivo gera um `.docx` de saída com nome baseado no nome do arquivo do modelo (evita colisão quando um modelo tem vários arquivos).
- Gerenciamento: cadastro com upload múltiplo, adição de arquivos na edição e remoção individual de arquivo do modelo (com autorização por usuário).
- Preservar: isolamento por usuário, tags detectadas, `download_links`, histórico e o padrão visual.

## Ajuste aprovado — escolha de modelo pelo cadastro do usuário

- Decisão aprovada: o select “Modelo” lista os `.docx` que o próprio usuário cadastrou (`DocumentTemplate` ativo do seu `user_id` e do `form_type` atual) e envia o **ID** do modelo; o serviço usa exatamente aquele arquivo, validando propriedade.
- Aplicado em Modelo B e conformidade (que hoje não tinha select e usava sempre `padrao`).
- Um `modelo_id` inválido ou de outro usuário é ignorado, mantendo o fallback anterior por variante/config — nunca acessa modelo alheio.
- Nenhuma mudança no storage de modelos nem nas regras de upload; apenas props dos controllers e resolução no serviço.

## Ajuste aprovado — sugestões de propriedade (nome da terra/fazenda)

- O campo de propriedade nos dois formulários terá lista de sugestões vinda das propriedades cadastradas do usuário, filtrada pelo texto digitado e pelo produtor resolvido quando houver.
- Selecionar uma sugestão preenche nome da terra/fazenda, município e estado, e marca `propriedade_id` internamente; a lista some ao selecionar ou ao perder o foco.
- Se não houver sugestão, o usuário digita nome/município normalmente e o backend cadastra nova propriedade (comportamento já existente).
- Nenhuma mudança em backend, rotas ou controller.

## Ajuste aprovado — autocomplete de produtor libera propriedade

- Nos formulários Modelo B e conformidade, o campo “Nome do produtor” terá uma lista customizada de sugestões que aparece ao receber foco, filtra enquanto o usuário digita e desaparece quando ele seleciona um nome ou perde o foco.
- Selecionar um produtor preenche nome/CPF, marca `produtor_id` e habilita a propriedade cadastrada; digitar um nome novo também habilita a propriedade, e o mestre é criado no submit se ainda não existir.
- A lista de propriedades considera o produtor selecionado **ou** o nome digitado; se existir, o usuário só seleciona; se não existir, digita livremente.
- Backend inalterado (`CatalogService` já resolve/cria por nome normalizado).

## Ajuste aprovado — esconder /search e /more dos menus

- Pedido: remover “por enquanto” as telas `/search` e `/more` dos menus mobile e desktop.
- Decisão aprovada: **apenas esconder os itens de navegação**; rotas, controllers e páginas permanecem intactos para reativação futura. URLs continuam acessíveis diretamente.
- Escopo: entradas `search.index` e `more.index` em `NavRouterLink.js` (usado por NavBarMobile/NavBarDesktop, NavBarSubPage e NavBarPlayer). `player.search` é outra funcionalidade e permanece.
- Não objetivo: apagar arquivos, bloquear acesso por URL ou alterar rotas.

## Ajuste aprovado — carregamento tecnológico alinhado (Loading + CapaAbertura)

- Hoje não existe GIF: `Loading.vue` mostra um spinner CSS `#3498db` sobre overlay escuro; `CapaAbertura.vue` usa gradiente arco-íris por 2s.
- Decisões aprovadas: substituir por marca SVG/CSS animada (anel de progresso + ícone de ferramenta + barras de dados), com tokens claros/escuros e `prefers-reduced-motion`; alinhar o splash de abertura à mesma identidade.
- Componente compartilhado `LoadingMark.vue` usado pelos dois, sem dependências novas e sem asset pesado.
- Preservar: `router.on('start'|'finish')`, `type="time"`, `segundos` e o controle por `sessionStorage` do splash.

## Ajuste aprovado — download múltiplo e mover modelos entre ferramentas

- Escopo aprovado: **ambos, nesta ordem**.
- Download: nas telas `/file-save` e `/conformidade-file-save`, botão “Baixar todos” dispara um download individual por arquivo Word disponível, **sem ZIP**; cada link usa o `download_links` autenticado já existente. Nenhum endpoint novo.
- Mover modelos: na tela `/documentos/modelos`, arrastar um modelo cadastrado para um cartão de ferramenta/variante reatribui `form_type`/`variant` e move o arquivo físico para a pasta correspondente; novo endpoint `documentos.modelos.mover` com validação e autorização por usuário.
- Preservar: rotas atuais, geração de Word, detecção de tags, histórico e o padrão visual já aplicado.

## Ajuste aprovado — tela de modelos elegante e com arrastar e soltar

- `Pages/documents/Modelos.vue` ainda usa tokens locais fixos e controles Bootstrap; falta o padrão visual e uma forma ágil de enviar/vincular modelos.
- Decisões aprovadas: **mesmo padrão visual** (tokens + `.glass-panel` + seções), **zona de upload com arrastar e soltar** `.docx`/`.dotx` que preenche nome/ferramenta/variante, e gerenciamento facilitado com filtro por ferramenta; **sem** download múltiplo nesta rodada.
- O vínculo com ferramenta continuam sendo os selects `form_type`/`variant` (já existentes); nenhum endpoint novo.
- Preservar: rotas `documentos.modelos.*`, validação de upload, detecção de tags, ativar/desativar/editar/excluir e permissão `documents.templates.manage`.

## Ajuste aprovado — telas de download e login no mesmo padrão

- `/file-save` e `/conformidade-file-save` ainda usam tokens locais (`--doc-surface: #ffffff`), cards brancos no tema escuro e nenhuma hierarquia de seções.
- `Auth/Login.vue` é sempre azul-escuro sobre imagem, sem vidro fosco e sem tema claro.
- Escopo aprovado: reestilar `savefile.vue`, `conformidadeSavefile.vue` e `Auth/Login.vue` com tokens globais + `.glass-panel`; login segue o tema salvo/sistema, sem botão de alternância na tela de login.
- Preservar: rotas, props, links de download, envio de e-mail, Google, validação de senha, “manter conectado” e mensagens de status.
- Não objetivo: mudanças em backend, controllers ou fluxo de autenticação.

## Ajuste aprovado — download só pela tela “Continuar editando”

- Pedido: remover **Baixar** do histórico; download somente pelo fluxo “Continuar editando” (formulário → tela de download). Não armazenar vários arquivos: só o último por ferramenta fica disponível. Cada usuário deve ter seus próprios arquivos, sem mistura.
- Achados: o storage já mantém só o `.docx` mais recente por `user_id`/ferramenta (`DocumentGenerationService` apaga os antigos antes de mover os novos); já há isolamento por diretório `users/{id}`, scopes `forUser`, policy e rota `/storage` protegida. O que sobra são registros antigos no banco apontando para arquivos removidos — por isso o botão Baixar do histórico quebrava.
- Decisão aprovada: **manter os registros antigos no histórico** (sem apagar nada do banco); apenas remover os botões de download das telas de histórico e detalhes, manter o download na tela pós-edição, reforçar o isolamento no controller e cobrir as regras com testes.
- Não objetivo: apagar submissões, alterar rotas, mudar o visual das telas, mexer no layout.

## Ajuste aprovado — topo principal acima do conteúdo

- Problema: no mobile, `.TobnavBar .navbar` é `position: fixed` mas com `z-index: auto`; ao rolar, os cards convertidos (com `backdrop-filter`) pintam por cima da barra superior. No desktop o `.desktop-nav` já tem `z-index: 100` e não apresenta o defeito.
- Escopo aprovado: **somente o topo principal**, em todas as páginas; nada mais pode mudar.
- Solução (Opção A): `z-index: 1000` nas barras superiores fixas de `NavbarTop.vue`, `NavBarSubPage.vue`, `NavBarPageAcess.vue` e alinhamento de `NavBarDesktop.vue`.
- Não objetivo: cards, formulários, cores, textos, espaçamentos, rotas e props.

## Ajuste aprovado — conformidade `/declaracao-conformidade` no mesmo padrão

- Problema: `Pages/word/conformidade.vue` repete `--doc-surface: #ffffff`; o formulário fica branco no tema escuro e não segue a hierarquia de cards/seções das telas já convertidas.
- Escopo aprovado: **somente esta página**; Opção A (reestilizar no componente) escolhida pelo usuário.
- Solução: tokens globais + `.glass-panel`; cabeçalho “Documentos → Conformidade” com ações `btn-docs`; duas seções numeradas (“Identificação”, “Emissão”); alerta de edição e erro com `docs-alert`; rodapé com botão padronizado.
- Preservar: props `UserId`/`RotaPost`/`form_type`/`form`/`edicao`, os 6 campos (5 visíveis + hidden), validação e o POST em `conformidade.gerar`.

## Ajuste aprovado — histórico `/documentos/historico` no mesmo padrão

- Problema: `Pages/documents/Historico.vue` repete `--doc-surface: #ffffff`; filtros, tabela e paginação ficam brancos no tema escuro e não têm a hierarquia do formulário.
- Escopo aprovado: **somente esta página**; Opção A (reestilizar no componente) escolhida pelo usuário.
- Solução: tokens globais + `.glass-panel` nos cards de filtro e lista; cabeçalho com eyebrow “Documentos”, título “Histórico” e botões `btn-docs`; seção “Filtros”; tabela tematizada com `overflow-x`, estado vazio e paginação padronizada.
- Preservar integralmente: `useForm` de filtros, `buscar()`, `limpar()`, props `busca`/`tipo`/`submissoes`/`canManage`, paginação do servidor e todos os links de ação (editar, baixar, detalhes).

## Ajuste aprovado — formulário `/editardoc` mais elegante

- Problema: `Pages/word/index.vue` define `--doc-surface: #ffffff` e ignora os tokens globais, então o card fica branco mesmo no tema escuro; os 14 campos ficam numa grade plana, sem hierarquia.
- Escopo aprovado: **somente `/editardoc`**. `conformidade.vue`, `savefile.vue` e demais páginas não mudam.
- Solução (Opção A): reestilizar o componente atual com tokens globais + `.glass-panel`, agrupar os campos em três seções (“Produtor e terra”, “Abate e embarque”, “Emissão”), manter todos os IDs, `v-model`, validação, props e rotas intactos.
- Inputs ≥44px, foco visível, estados inválidos nos dois temas; grid 2 colunas no desktop e 1 no mobile.
- Não objetivo: backend, `config/forms.php`, geração de Word, novo componente de campo.

## Ajuste aprovado — menu desktop × mobile na home

- Problema: `LayoutIndexPages.vue` renderiza `NavBarMobile` em toda largura; a `.icon-bar` é `position: fixed` no bottom e não tem breakpoint. Não existe menu desktop.
- Escopo aprovado pelo usuário: **home primeiro**; subpáginas, player e acesso ficam para depois.
- Solução: novo componente `NavBarDesktop.vue` (barra superior horizontal com os links de `NavRouterIndex`, logo e avatar), renderizado junto com `NavBarMobile` no layout da home, com `d-none d-lg-block` no desktop e `d-lg-none` no mobile.
- O alternador de tema permanece no cabeçalho da home nos dois tamanhos; rotas, props e backend não mudam.
- Não objetivo: trocar as barras de `LayoutSubPages`, `LayoutIndexPlayer` e `LayoutPageAcess` nesta entrega.

## O que fica para o builder

- Escrever o plano (writing-plans) e executar com validação real no navegador desktop (~1366px) e mobile (~390px), nos dois temas, com screenshot e verificação de console/overflow/foco.
- Registrar no checkpoint: arquivos alterados, comandos, paths das screenshots, decisões, limitações e a lista de removíveis.
