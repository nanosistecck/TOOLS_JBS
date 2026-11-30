# Design aprovado na decisão principal — cadastro mestre de produtores e propriedades

Data: 2026-11-29
Decisão do usuário: **Opção 1 — histórico preservado + cadastro mestre**. Este documento detalha essa opção; os pontos não decididos explicitamente são chamados de "decisão do builder" abaixo.

## Intenção e por quê

O usuário quer parar de repetir produtor/propriedade em cada geração de documento. Cada usuário logado terá seus produtores cadastrados; cada produtor pode ter várias propriedades; a combinação **usuário + produtor + propriedade** é única e pode ser reeditada/regerada quantas vezes o usuário precisar. O histórico de gerações continua guardado sem prazo de validade, para busca e "Continuar editando".

## Objetivos

- Produtores e propriedades únicos por usuário, reaproveitados nos formulários.
- Usuário pode escolher um produtor/propriedade cadastrados ou informar novos; ao criar, o cadastro mestre é gravado uma vez.
- Cada geração continua criando uma submissão (histórico íntegro), agora ligada ao produtor e à propriedade.
- Nenhuma exclusão de submissões, arquivos ou registros antigos.
- Isolamento total entre usuários (Nenhum produtor/propriedade/submissão de A visível para B).

## Não objetivos

- Apagar histórico ou arquivos; alterar a regra de "último arquivo por ferramenta" (já implementada no storage).
- Mudar rotas públicas, nomes de tags do Word, validação dos campos existentes ou o layout visual já padronizado.
- Criar telas de CRUD separadas para produtores/propriedades — a gestão acontece dentro do formulário.

## Anti-objetivos

- Duplicar `JOÃO SILVA` e `joão silva` como produtores distintos.
- Misturar cadastro de um usuário com outro.
- Perder os dados antigos de `raw_data`/`values` ao fazer o backfill.

## Restrições

- Stack atual: Laravel 10, Vue 3 + Inertia, SQLite no checkout local, MySQL em produção.
- Tabela `document_submissions` já existe e é usada por histórico, download e testes; mudanças devem ser aditivas.
- Os campos `nomeProdutor` e `nomeTerra`/`nomeFazenda` continuam existindo no payload (são usados para as tags do Word).

## Decisões finais aprovadas pelo usuário

1. **Chave da propriedade**: única por **usuário + produtor + nome**. A mesma fazenda com produtores diferentes são duas propriedades.
2. **Edição após selecionar cadastro existente**: alterar nome/CPF/propriedade **atualiza o cadastro mestre** (não cria outro). O histórico continua mostrando o valor usado na geração.
3. **CPF na conformidade**: será **adicionado campo CPF** com validação; produtores criados por ali também terão CPF.
4. **Município/estado**: são **atributos da propriedade cadastrada**; selecionar a propriedade preenche esses campos, e edição manual atualiza o cadastro.
5. **Nome no histórico**: mostrar sempre o **valor da geração** (colunas `producer_name`/`producer_cpf` e `raw_data`), nunca o nome atual do cadastro.
6. **Homônimos**: produtor com mesmo nome para o mesmo usuário é um único registro; CPF/nome corrigidos atualizam esse registro.

## Modelo de dados (decisão do builder)

- Nova tabela `producers`: `id`, `user_id`, `name`, `cpf` (nullable), `timestamps`; índice único `(user_id, name)` — unicidade por nome normalizado (trim + caixa alta).
- Nova tabela `properties`: `id`, `user_id`, `producer_id`, `name`, `municipio` (nullable), `estado` (nullable), `timestamps`; índice único `(user_id, producer_id, name)`.
- `document_submissions` ganha `producer_id` e `property_id` nullable com FK para as novas tabelas; índice `(user_id, producer_id, property_id)`.
- Backfill não destrutivo: migration em PHP (`chunkById`) preenche `producers`/`properties` a partir das colunas já normalizadas `producer_name`/`producer_cpf`, com fallback para `raw_data` (`nomeProdutor`, `nomeTerra`/`nomeFazenda`, `municipio`, `estado`), e seta os novos IDs nas submissões; linhas sem dado ficam com IDs nulos. Nada é removido.

## Comportamento do formulário (decisão do builder)

- No topo dos dois formulários, uma seção "Produtor e propriedade" com dois `<select>`:
  - Produtor: opção "Novo produtor" + produtores cadastrados; ao escolher, preenche nome/CPF.
  - Propriedade: opção "Nova propriedade" + propriedades do produtor escolhido; ao escolher, preenche o campo de propriedade (`nomeTerra` ou `nomeFazenda`), município e estado.
- Se "Novo" for escolhido, os campos de texto ficam livres e o cadastro mestre é criado no submit.
- Ao editar uma submissão (`edicao`), selects vêm com os IDs daquela submissão; o usuário pode trocar ou manter.
- Props novas enviadas pelos controllers: `produtores` e `propriedades` (listas do usuário autenticado).

## Comportamento do serviço (decisão do builder)

- `DocumentGenerationService::generate()` resolve/cria produtor e propriedade **antes** de persistir a submissão, usando `firstOrCreate` com normalização de nome e sempre com `user_id = auth()->id()`.
- `producer_id`/`property_id` são gravados na submissão; `raw_data` e `values` continuam com os valores originais usados no Word.
- Se o input trouxer IDs de cadastro existente, o serviço valida que pertencem ao usuário antes de usar; IDs inválidos são ignorados e o nome livre é usado para resolved.

## Histórico (decisão do builder)

- Continua listando **todas** as submissões (uma por geração), sem prazo e sem exclusão.
- Passa a mostrar produtor e propriedade como colunas, usando **os valores gravados na geração** (`producer_name` e `raw_data.nomeTerra`/`raw_data.nomeFazenda`), não o nome atual do cadastro.
- O filtro por nome/CPF continua usando `producer_name`/`producer_cpf` da submissão, para não reescrever o que foi gerado.
- "Continuar editando" continua apontando para a submissão escolhida.

## Testes obrigatórios

- Unicidade: mesma pessoa não cria dois produtores nem duas propriedades iguais; nomes com caixa/espaços diferentes são normalizados.
- Isolamento: usuário A não vê, não edita e não baixa produtor/propriedade/submissão de B.
- Backfill: submissões antigas recebem os IDs corretos e mantêm `raw_data`.
- Regeneração: gerar duas vezes para o mesmo produtor/propriedade reaproveita o cadastro mestre e cria duas submissões (histórico preservado).
- Formulário: controllers enviam `produtores`/`propriedades` e os selects renderizam.

## Fora desta entrega

- Mesclar submissões antigas, apagar registros, alterar a tela de download ou o mecanismo de arquivos.
- Interface de administração de cadastro mestre fora do formulário.
