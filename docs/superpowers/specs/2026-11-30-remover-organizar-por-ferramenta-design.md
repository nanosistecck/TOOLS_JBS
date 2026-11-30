# Design — remover “Organizar por ferramenta”

## Intenção

Remover a seção 03 da tela de modelos e toda a dependência de destinos definidos manualmente em `config/forms.php`. A partir de agora, variantes e destinos são criados pelo próprio usuário.

## Decisão aprovada

Opção B: remover a seção visível, o arraste das linhas, a prop `tool_targets`, o helper `toolTargets()`, a rota/método `mover` e seus testes; **e** fazer o `datalist` sugerir apenas variantes criadas pelo usuário (nada do config).

## Não-objetivos

- Não remover `form_types` do config (as ferramentas em si continuam definidas lá).
- Não alterar a geração: os fallbacks de `config('forms.*.variants')` continuam valendo quando não há modelo selecionado.
- Não alterar `storageFolderFor`, que ainda usa o config para pastas já existentes.

## Abordagens

| Abordagem | Trade-off | Decisão |
|---|---|---|
| A — remover seção/arraste/endpoint, manter sugestões do config | Menos mudança, mas ainda depende de variantes manuais no datalist | Rejeitada |
| B — A + sugestões apenas do usuário | Coerente com “tudo criado pelo usuário”; sem sugestões até o primeiro modelo | **Aprovada** |
| C — esconder só o bloco | Deixa código morto e arraste sem destino visível | Rejeitada |

## Contrato

### Frontend (`Modelos.vue`)

- Remover prop `tool_targets`, `modeloArrastando`, `moverModelo()`, atributos `draggable`/`@dragstart`/`@dragend` das linhas, a seção “Organizar por ferramenta” e o CSS `.tool-target*`/`.modelo--arrastando`.
- Manter formulário (01), lista (02) e o input de variante com `variant_options`.

### Backend

- `DocumentTemplatesController::index`/`edit` deixam de enviar `tool_targets`.
- Remover `toolTargets()` e `mover()`.
- Remover a rota `POST /documentos/modelos/{template}/mover`.
- `variantOptions(int $userId)`: para cada `form_type`, `DocumentTemplate::forUser($userId)->where('form_type',$key)->distinct()->pluck('variant')`, sem mesclar config; ordenado, sem duplicatas.

### Testes

- `VariantOptionsTest`: esperar apenas variantes do usuário; remover teste de `tool_targets`.
- `ModelosAppearanceTest`: deixar de exigir `tool_targets` e a rota de mover no Vue.
- Remover `tests/Feature/ModelMoveTest.php` (feature extinta).
- Novo teste: rota `documentos.modelos.mover` não existe e o Vue não contém “Organizar por ferramenta”.

## Critérios de aceite

1. A tela mostra apenas as seções 01 e 02.
2. Nenhuma linha da tabela é arrastável e não há alvos de soltura.
3. O datalist sugere apenas variantes já usadas nos modelos do usuário.
4. `POST /documentos/modelos/{id}/mover` retorna 404 (rota removida).
5. Cadastro e geração com variante nova continuam funcionando.
