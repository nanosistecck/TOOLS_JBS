# SDD ledger — plan: docs/superpowers/plans/2026-11-29-produtores-propriedades.md

## Setup

- Execução nativa, aprovada pelo usuário. Diretório não é repositório git; o passo "Commit" vira linha neste ledger.
- Spec de referência: `docs/superpowers/specs/2026-11-29-produtores-propriedades-design.md` (autoridade em caso de conflito com o plano).
- Revisão independente do spec (subagent `general`) apontou 5 decisões do usuário; todas respondidas e consolidadas no spec: chave por produtor, edição atualiza cadastro, CPF na conformidade, município/estado como atributo da propriedade, histórico com valor da geração.
- Ambiente: PHP 8.3 sem `pdo_mysql`; SQLite local em `storage/app/manual-test.sqlite`; servidor na porta 8202 e Vite na 5173.
- Pre-flight de interfaces: Task 2 consome `Producer`/`Property` e colunas do Task 1; Task 3 consome `CatalogService`/modelos do Task 2; Task 4 consome `raw_data`/`producer_name` já existentes. Nomes conferem entre as tasks. OK.
- Ruling: nenhuma operação destrutiva — `down()` das migrations é só para rollback local; nenhum registro, arquivo ou submissão é apagado em produção. Custo se errado: nenhum dado removido.
- Ruling: FK física nas colunas novas de `document_submissions` não será criada (SQLite exige rebuild); índices normais bastam para o isolamento, que também é garantido pelo código. Custo se errado: integridade referencial dependente da aplicação, não do banco.
- Ruling: o backfill usará `producer_name`/`producer_cpf` como fonte principal e `raw_data` como fallback, em PHP com `chunkById`. Custo se errado: submissões sem nenhum dos dois ficam com IDs nulos, preservando o registro original.

## Tasks

### Task 1: complete — schema, modelos e backfill
- `php artisan test --filter=CatalogMigrationTest` → 1 passed (11 assertions); RED→GREEN.
- Arquivos criados: 3 migrations (`2026_11_29_000001/000002/000003`), `app/Models/Producer.php`, `app/Models/Property.php`, `app/Services/CatalogBackfill.php`, `app/Support/NameNormalizer.php`, `tests/Feature/CatalogMigrationTest.php`.
- Ruling: extraí o backfill para `CatalogBackfill::run()` (chamado pela migration) em vez de deixar a lógica dentro do arquivo de migration — permite teste direto com `RefreshDatabase` e reexecução segura. Custo se errado: nenhum; `run()` é idempotente por `firstOrCreate`.
- Verificado: `php artisan migrate --force` no SQLite local aplicou as 3 migrations; submissões antigas receberam `producer_id`/`property_id` e mantiveram `producer_name`/`raw_data`.

### Task 2: complete — CatalogService e integração na geração
- `php artisan test --filter=CatalogMasterDataTest` → 5 passed (19 assertions); RED→GREEN. Testes relacionados (37 no total) passaram, sem regressão nas tags do Word.
- Arquivos criados: `app/Services/CatalogService.php`, `tests/Feature/CatalogMasterDataTest.php`. Modificados: `DocumentGenerationService.php`, `DocumentSubmission.php`.
- Ruling: `CatalogService::resolve()` usa o payload bruto (`$input`), não o array validado, para receber `produtor_id`/`propriedade_id` — campos ainda não estão em `config/forms.php`, então `validate()` os descartaria. Custo se errado: nenhum; os IDs são checados contra o `user_id` antes de uso.
- Ruling: a resolução do mestre acontece depois da validação e dentro de `try/catch` — modelo inválido não cria registros órfãos e falha de banco não impede a geração do Word. Custo se errado: submissão pode ficar com IDs nulos em caso de falha de banco, comportamento já aceito para o restante da persistência.
- Ruling: quando o usuário seleciona um cadastro e altera nome/CPF/município/estado, o registro mestre é atualizado (decisão aprovada), mantendo-se um único produtor/propriedade por chave. Custo se errado: o nome antigo só permanece visível no histórico da geração.

### Task 3: complete — controllers, CPF e selects nos formulários
- `php artisan test --filter='CatalogFormPropsTest|EditDocFormTest|ConformidadePageTest'` → 7 passed (80 assertions); RED→GREEN.
- Arquivos criados: `app/Http/Controllers/Concerns/LoadsCatalog.php`, `tests/Feature/CatalogFormPropsTest.php`. Modificados: `DocxController.php`, `ConformidadeController.php`, `DocumentsController.php`, `config/forms.php`, `Pages/word/index.vue`, `Pages/word/conformidade.vue`.
- Ruling: `catalogFor(?int $userId)` retorna listas vazias quando o usuário não tem ID (caso de `User::factory()->make()` nos testes antigos), evitando 500. Custo se errado: nenhum em produção, onde o usuário sempre está persistido.
- Ruling: o CPF de conformidade entrou com `rules => ['nullable','string']` e `outputs => []`, igual ao padrão existente — não gera tag nova no Word e não quebra o histórico sem CPF. Custo se errado: CPF opcional nesse formulário (decisão aprovada foi "adicionar campo com validação", não obrigatoriedade).
- Ruling: os selects "Produtor/propriedade cadastrados" ficam numa seção `00` acima das seções existentes, preservando os títulos já testados. Custo se errado: nenhuma alteração de rotas ou payload de tags.

### Task 4: complete — histórico com propriedade da geração
- `php artisan test --filter=CatalogHistoryTest` → 1 passed (14 assertions); RED→GREEN.
- Arquivos criados: `tests/Feature/CatalogHistoryTest.php`. Modificados: `DocumentsController.php`, `Historico.vue`.
- Ruling: `property_label` é calculado no controller a partir de `raw_data.nomeTerra`/`nomeFazenda` da submissão, não do cadastro mestre (decisão aprovada: histórico mostra o valor da geração). Custo se errado: renomear o cadastro não altera o que já foi gerado — desejado.
- Verificado no navegador: coluna “Propriedade” presente (6 colunas), primeira linha `MARIA SOUZA | FAZENDA CONFORMIDADE | Garantia | ...`, sem overflow; ao gerar via selects, o banco continuou com 2 produtores e 3 propriedades e a nova submissão recebeu `producer_id=2`/`property_id=3` — cadastro reaproveitado, sem duplicidade.
- Verificação final: `php artisan test` → 89 passed, 3 failed (as mesmas preexistentes); `npm run build` ✓ in 24.45s.
- Revisão final independente: subagent `code-reviewer` encontrou 2 Important, ambos corrigidos em uma passada com TDD:
  - `Final: fixed` cadastro existente não era atualizado quando o usuário digitava o mesmo nome sem selecionar o ID — `CatalogMasterDataTest::test_new_entry_with_existing_name_updates_master_attributes` RED→GREEN; `CatalogService` agora atualiza CPF/município/estado também no `firstOrCreate`. Custo se errado: selects passariam a preencher dados obsoletos.
  - `Final: fixed` CPF da conformidade não chegava a `producer_cpf` (campo com `outputs => []`) — `CatalogMasterDataTest::test_conformidade_cpf_is_persisted_and_searchable_in_history` RED→GREEN; `persist()` agora usa fallback digits de `raw_data.cpf`, mantendo o filtro do histórico funcional. Custo se errado: registro não aparecia na busca por CPF.
  - Após as correções: 29 testes relacionados passaram (166 assertions), sem regressão em `DocumentFlowTest`/`DocumentGenerationServiceTest`.
- Ruling: os 2 problemas eram reais e não foram descartados; nenhum finding Critical/Important restante. Não houve sugestões menores registradas pelo revisor.
