# Design — variante livre em modelos de documento

## Intenção

Substituir o `<select>` fixo de variante na tela `/documentos/modelos` por um campo de texto com sugestões das variantes já registradas, permitindo escolher uma existente ou digitar uma nova.

## Descoberta que mudou o escopo

- O `<select>` tem apenas 4 opções fixas no Vue (`limpo`, `ass_g`, `digital`, `padrao`); `config/forms.php` define `limpo`, `ass_g`, `digital` para `mdb_garantia` e `padrao` para `conformidade`.
- `DocumentTemplatesController::store` já aceita qualquer string em `variant`, mas `mover` exige `array_key_exists` no config.
- `DocumentGenerationService::generate` lança `ValidationException('Modelo inválido.')` quando a variante do modelo não está no config. Portanto, aceitar texto livre apenas no front criaria modelos inutilizáveis.
- O usuário aprovou a opção A: aceitar variantes novas em todo o fluxo.

## Abordagens

| Abordagem | Trade-off | Decisão |
|---|---|---|
| A — input com datalist + backend aceitando variantes customizadas | Toca Vue, controller, helper de pasta e serviço de geração; mantém geração funcional | **Aprovada** |
| B — só input no front | Variante nova quebra `mover` e geração | Rejeitada |
| C — tabela/CRUD de variantes | Robusto, mas desproporcional | Rejeitada |

## Não-objetivos

- Não alterar os atalhos da home (continuam derivados de `config('forms')`).
- Não criar tabela de variantes nem tela de cadastro separada.
- Não alterar o formulário de seleção de modelo (`modelo_id`) além do necessário para aceitar a variante nova em `modelo`.

## Contrato da interface

### Backend

- Helper único de resolução de pasta: `DocumentTemplate::storageFolderFor(string $formType, string $variant): string` → valor de `config("forms.{$formType}.variants.{$variant}")` quando existir; caso contrário `modelos-` + `Str::slug($variant)` (ou `modelos` se o slug ficar vazio).
- `DocumentTemplatesController::index` e `edit` enviam `variant_options`: objeto `{ [form_type]: string[] }` com as chaves de `config("forms.{$formType}.variants")` mais as variantes distintas dos modelos do usuário naquele `form_type`, ordenadas e sem duplicatas.
- `store`: validar `variant` como `required|string|max:60`; usar o helper para a pasta; manter `slug` com a variante digitada.
- `update`: usar o helper ao gravar arquivos adicionais.
- `mover`: remover a checagem `array_key_exists`; validar `variant` como `required|string|max:60`; usar o helper para a pasta de destino.
- `DocumentGenerationService::generate`: aceitar uma variante quando ela está no config **ou** quando existe modelo ativo do usuário com aquela variante no `form_type`; para variante customizada, usar o helper para a pasta. Continuar rejeitando variante desconhecida (referência a modelo alheio ou inexistente).
- `DocxController`/`ConformidadeController`: manter `modelo` como a variante escolhida; nenhuma mudança de contrato.

### Frontend

- Em `Modelos.vue`, substituir o `<select id="variant">` por `<input id="variant" list="variant-options" v-model="upload.variant" autocomplete="off">` + `<datalist id="variant-options">` com as opções do `variant_options[upload.form_type]`.
- Exibir dica curta: “Escolha uma variante existente ou digite uma nova.”
- Nenhuma dependência nova; usar os tokens existentes (`--surface-raised`, `--border`, `--text`, `--focus`).

## Critérios de aceite

1. O campo mostra sugestões ao digitar e aceita valor que não está na lista.
2. Uma variante nova é salva, aparece na lista de sugestões e no badge `form_type / variant`.
3. Modelo com variante nova continua gerando `.docx` normalmente.
4. `mover` aceita variante nova e coloca o arquivo na pasta derivada.
5. Variante desconhecida (sem modelo do usuário e fora do config) continua rejeitada na geração.
6. Valores com caracteres especiais não escapam da pasta (`Str::slug`).
