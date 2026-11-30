# Design — exclusão de registros no histórico

## Intenção

Permitir que o usuário exclua um registro do histórico ou todos os seus registros, com confirmação explícita em um modal centralizado sobre fundo de vidro fosco, seguindo os tokens visuais já existentes no projeto.

## Escopo

- Tela: `/documentos/historico` (`resources/PagesVuejs/Pages/documents/Historico.vue`).
- Registros: `DocumentSubmission` do próprio usuário autenticado.
- Arquivos: `DocumentGeneratedFile` vinculados ao registro.

## Decisões aprovadas

- Abordagem A: modal de confirmação + endpoints `DELETE /documentos/{submission}` e `DELETE /documentos` (todos do usuário).
- **Alteração do usuário:** não manter backup dos `.docx`. Se o arquivo físico existir no disco, apagá-lo junto com o registro. Registros antigos frequentemente não têm arquivo — o delete deve tolerar ausência sem erro.

## Abordagens consideradas

| Abordagem | Trade-off | Decisão |
|---|---|---|
| A — modal + endpoints, remover banco e arquivos | Ordernado, acessível, reutilizável; exclusão de arquivo é irreversível, mas o usuário pediu assim | **Aprovada (com alteração)** |
| A sem apagar arquivos | Mais seguro, mas acumula órfãos; usuário rejeitou o backup | Rejeitada |
| `confirm()` nativo | Sem vidro fosco, sem foco preso, fora da identidade | Rejeitada |

## Não-objetivos

- Não excluir modelos (`DocumentTemplate`) nem catálogos (produtores/propriedades).
- Não alterar filtros, paginação ou ações de editar/detalhes/download.
- Não permitir que um usuário exclua registros de outro usuário.

## Contrato da interface

### Backend

- `DocumentPolicy::delete(User $user, DocumentSubmission $submission): bool` — apenas `user_id` igual.
- `DELETE /documentos/{submission}` → `DocumentsController::destroy` → autoriza, remove arquivos físicos (quando existem), remove os registros `DocumentGeneratedFile` e a submissão; redireciona para `documentos.historico` com mensagem de sucesso.
- `DELETE /documentos` → `DocumentsController::destroyAll` → usa `DocumentSubmission::forUser(auth()->id())`, aplica o mesmo procedimento a cada registro; redireciona com mensagem contendo a quantidade.
- Rotas dentro do grupo `auth`, declaradas antes de `GET /documentos/{submission}`.
- Remoção de arquivo: `Storage::disk('public')->delete($file->file_path)` somente para caminhos pertencentes ao registro; ausência no disco não impede a exclusão do registro.

### Frontend

- Novo componente global `ConfirmDialog.vue` em `resources/PagesVuejs/components/Modals`, registrado em `Modals.js`.
- Props: `open` (boolean), `title`, `message`, `confirmLabel`, `cancelLabel`, `busy`.
- Comportamento: `Teleport` para `body`, posicionamento fixo e centralizado, `role="dialog"`, `aria-modal="true"`, `aria-labelledby`/`aria-describedby`, foco inicial no botão Cancelar, `Tab` preso dentro do modal, `Esc` fecha, clique no backdrop fecha, `body` com scroll travado enquanto aberto.
- Aparência: backdrop com `backdrop-filter: blur(10px)` e cor translúcida; painel com `var(--surface-glass)`, `var(--surface-raised)`, `var(--border)`, `var(--text)`, `var(--radius)`; botão de confirmar em `var(--error)`; fallback opaco quando `backdrop-filter` não existe; `@media (prefers-reduced-motion: reduce)` desativa transições.
- `Historico.vue`: botão “Excluir” por linha (ícone + texto) e “Excluir todos” no cabeçalho; estados `excluindoId` e `excluindoTodos` com `useForm(...).delete()`; mensagem de sucesso via prop `status`/`flash` exibida em alerta acessível; modal mostra o nome do produtor (um) ou a quantidade total (todos).

## Critérios de aceite

1. Clicar em “Excluir” abre o modal centralizado; nada é apagado até confirmar.
2. Cancelar, `Esc` ou clique no backdrop não apagam nada.
3. Confirmar remove o registro, seus arquivos e seus registros de arquivo; a lista volta a carregar sem ele.
4. “Excluir todos” remove apenas os registros do usuário logado.
5. Registro sem arquivo no disco é excluído normalmente.
6. Usuário não autenticado é redirecionado; registro de outro usuário retorna 403.
7. Modal utilizável por teclado em viewport compacto (390px) e largo (1366px), sem overflow horizontal, com foco visível.
