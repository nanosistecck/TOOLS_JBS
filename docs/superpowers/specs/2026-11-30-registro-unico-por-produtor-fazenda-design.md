# Design — um registro por produtor e fazenda

## Intenção

Evitar duplicidade no histórico: gerar um documento para o mesmo produtor e a mesma fazenda deve manter **apenas o registro mais recente**, substituindo o anterior. O mesmo produtor pode ter quantas fazendas diferentes quiser.

## Descoberta

- `DocumentGenerationService::persist()` sempre chama `DocumentSubmission::create()`, inclusive no fluxo “Continuar editando” (que só acrescenta `source_submission_id`).
- `source_submission_id` tem FK com `nullOnDelete`: apagar o registro antigo limpa automaticamente a referência no novo.
- `document_generated_files.submission_id` tem FK com `cascadeOnDelete`: apagar a submissão remove os vínculos dos arquivos.
- Nome da fazenda: `values.nomeTerra` (garantia) ou `values.nomeFazenda` (conformidade), com fallback em `raw_data`.

## Decisão aprovada

Opção A + limpeza: a cada geração, remover registros anteriores com a mesma chave `(user_id, form_type, produtor, fazenda)` e manter o recém-criado. Além disso, limpar os duplicados já existentes no banco local agora. A chave **inclui a ferramenta**, então garantia e conformidade não se sobrescrevem.

## Abordagens

| Abordagem | Trade-off | Decisão |
|---|---|---|
| A — apagar anteriores e criar novo | Simples; `id` muda a cada geração; FK limpa o vínculo antigo | **Aprovada** |
| B — `updateOrCreate` no mesmo `id` | Mantém links, mas exige trocar arquivos e mexe nas datas | Rejeitada |
| C — unique constraint + upsert | Exige migration e tratar legado antes | Rejeitada |

## Não-objetivos

- Não mudar a geração dos `.docx` nem a limpeza física atual de `doc_editados`.
- Não alterar o comportamento de download/histórico além da quantidade de registros.
- Não mesclar registros de ferramentas diferentes.

## Contrato

### Modelo `DocumentSubmission`

- `DocumentSubmission::identityFor(string $formType, string $producerName, ?string $farmName): string` — chave normalizada (caixa alta, espaços colapsados) no formato `form_type|produtor|fazenda`.
- `identity(): string` — aplica a mesma normalização aos campos do registro, usando `values` com fallback em `raw_data` para a fazenda.
- `dedupeForUser(int $userId): int` — agrupa os registros do usuário por `identity()`, mantém o de maior `id` (mais recente) e apaga os demais; retorna quantidade apagada.

### Serviço de geração

- Dentro da transação de `persist()`, **após** criar a submissão e seus arquivos, buscar as submissões do mesmo usuário e mesma `form_type` cuja `identity()` seja igual à do novo registro e apagá-las (exceto a nova). Apagar depois da criação preserva a FK `source_submission_id` e deixa o `nullOnDelete` limpar a referência.

### Limpeza atual

- Fazer backup do SQLite local antes de executar.
- Rodar `DocumentSubmission::dedupeForUser()` para o usuário local e registrar quantos registros foram removidos.

## Critérios de aceite

1. Duas gerações manuais para o mesmo produtor/fazenda deixam **um** registro, com os dados da última.
2. “Continuar editando” também deixa um registro e não viola a FK.
3. Mesmo produtor, fazendas diferentes → registros distintos.
4. Produtores diferentes, mesma fazenda → registros distintos.
5. Garantia e conformidade do mesmo produtor/fazenda → registros distintos.
6. Duplicados já existentes são removidos na limpeza, mantendo o mais recente de cada grupo.
