# Plano de Sugestões de Melhorias — SysGenAd (Alinhamento com as Skills do Adianti Framework 8.7+)

Este documento consolida um roadmap técnico de melhorias para o **SysGenAd**, cruzando o que o sistema gera atualmente (`system/app/control/sysgen/`) com as diretrizes das skills em `.agents/skills/`.

O objetivo central é fazer com que o **SysGenAd** gere um scaffold moderno, completo e aderente ao **Adianti Framework 8.7+ / Template**, reduzindo drasticamente retrabalho manual e consumo de tokens com IA.

---

## 1. Visão Geral: Matriz Skill vs. Estado Atual do SysGenAd

| Skill (`.agents/skills/`) | Classe / Módulo Atual no SysGenAd | Status Atual | Prioridade |
| :--- | :--- | :--- | :---: |
| `adianti_persistence` | `TCreateModel.class.php` | **Alinhado** (PascalCase, auditoria, `addAttribute` ordenado, N:1, 1:N, autorrelacionamento, `checkDependencies`, `VIEW`, `//use SystemChangeLogTrait;`) | Concluído |
| `adianti-permission` | *(Inexistente)* | Não gera SQL de `system_program` / `system_group_program` | **P0 (Alta)** |
| `adianti-log` / Config | `TCreateConfigDataBase.class.php`, `TCreateConstants.class.php` | Gera `application.ini` legado (com `Gen00` hardcoded) e `maindatabase.php` sem `char`/`zone` e sem `log.php` | **P0 (Alta)** |
| `adianti-datagrid` | `TCreateFormList.class.php` | Ainda usa padrão básico; faltam recursos 8.7+ (contadores, filtros De/Até, exportação CSV/PDF, ordenação, transformers) | **P1 (Alta)** |
| `adianti-form` + `adianti-form-field-style` | `TCreateForm.class.php`, `TCreateFormGeneric.class.php` | Carrega FKs via `DAO`/`Controller` legado; faltam `TDBCombo`/`TDBUniqueSearch`, máscaras, switches, validadores e escolha de estilo (FormDin vs Adianti) | **P1 (Alta)** |
| `adianti-menuxml` | `TCreateMenu.class.php` | Usa ícones `fa:` antigos, sem `_t{}` e sem `menu-top.xml`/`menu-public.xml` | **P1 (Média)** |
| `adianti-rest` | `TGeneratorHelper::createFilesControllesAndRoutesAPI()` | Referencia `CreateApiControllesFiles` (classe ausente); não gera `AdiantiRecordService` nem rotas RESTful | **P2 (Média)** |
| `adianti-master-detail` | *(Inexistente)* | FKs 1:N já são detectadas no `Gen03`, mas não há geração opcional de tela Mestre-Detalhe (`TFieldList` / `TDataGrid`) | **P2 (Média)** |
| `adianti-report` | *(Inexistente)* | Não gera relatórios tabulares (`TTableWriter` PDF/HTML/XLS/RTF), especialmente úteis para `VIEW`s | **P3 (Baixa)** |
| `adianti-migration` | *(Inexistente)* | Não gera snapshot/migration inicial (`FormDinMigration` `V001`) | **P3 (Baixa)** |

---

## 2. Detalhamento das Sugestões de Melhoria (por Prioridade)

### P0 — Fundação, Configuração e Permissões

#### 2.1. Gerador de SQL de Permissões (`TCreatePermissionSql` — skill `adianti-permission`)
- **Problema atual:** Após gerar o scaffold, todas as telas (`<Classe>Form`, `<Classe>FormList`) retornam *"Permission denied"* no Adianti Template até que sejam cadastradas manualmente em `system_program` e vinculadas a `system_group_program`.
- **Sugestão:** Criar `TCreatePermissionSql.class.php` para gerar automaticamente um script SQL (ex.: `app/database/permissions_sysgen.sql`) contendo:
  - `INSERT` idempotente em `system_program` para cada tela gerada (`<Classe>FormList`, `<Classe>Form`);
  - Vínculo automático ao grupo Administrador (`system_group_program`, `system_group_id = 1`);
  - Comentários orientando a recarga de sessão após execução.

#### 2.2. Modernização de `TCreateConstants.class.php` e `TCreateConfigDataBase.class.php` (skills `adianti_persistence` e `adianti-log`)
- **Problemas atuais identificados:**
  - `TCreateConstants.class.php` gera `application.ini` em vez de `application.php` (padrão mais seguro no Adianti 8), deixa `seed = ` vazio e fixa `logo-link-class = 'index.php?class=Gen00'` (classe interna do SysGen).
  - `TCreateConfigDataBase.class.php` habilita `"slog" => "SystemSqlLogService"` sem gerar `app/config/log.php`, e omite `"char" => "utf8mb4"` e `"zone" => "America/Sao_Paulo"`.
- **Sugestões:**
  - Migrar geração para `app/config/application.php` (ou oferecer opção `.php`/`.ini`), gerando `seed` aleatório seguro (`bin2hex(random_bytes(16))`), corrigindo `logo-link-class` para `WelcomeView` ou tela inicial do sistema gerado, e incluindo chaves comentadas de `request_log` e `public_classes`.
  - Em `TCreateConfigDataBase.class.php`, adicionar `'char' => 'utf8mb4'` e `'zone' => 'America/Sao_Paulo'`, e deixar `'slog'` comentado por padrão (ou acompanhado de um `app/config/log.php` template).

#### 2.3. Separação entre Modo Adianti 8 Puro (`TRecord`) e Modo Legado (`DAO`/`VO`/`Controller`)
- **Problema atual:** `TGeneratorHelper::createFilesFormControllerModelFromTable()` sempre gera `Model` (`TRecord`) **e** simultaneamente `DAO`, `VO` e `Controller` (padrão FormDin4). No Adianti 8, o `TRecord` já substitui `DAO`/`VO`.
- **Sugestão:** Adicionar opção na tela `Gen00` (ex.: *"Arquitetura de Persistência: Adianti 8 (TRecord) vs. FormDin5 + DAO/VO"*), evitando gerar dezenas de arquivos legados quando o projeto usar `TRecord` puro.

---

### P1 — Evolução das Telas de Listagem, Formulário e Menu

#### 2.4. Evolução do `TCreateFormList.class.php` (skill `adianti-datagrid`)
- **Sugestões baseadas na skill `adianti-datagrid` (Adianti 8.7+):**
  - Habilitar `TPageNavigation::enableCounters()` na paginação.
  - Gerar colunas ordenáveis (`setAction` com `order`) e busca rápida.
  - Utilizar transformers padronizados (`TFormDinGridTransformer` para datas `dd/mm/yyyy`, valores monetários `R$`, booleanos `Sim/Não` com badge).
  - Para colunas de data/timestamp, gerar filtro de intervalo (**De / Até**) no formulário de pesquisa.
  - Para FKs N:1 (usando `REFERENCED_TABLE_NAME` já disponível), exibir o relacionamento via notação `{relacao->nome}` na coluna do grid e `TDBCombo` no filtro.
  - Incluir ações de exportação (**CSV** e **PDF**) via `exportAsCSV` / `exportAsPDF` e agrupamento de ações em `TDataGridActionGroup` quando houver mais de 2 ações por linha.
  - Para `TB_TYPE_VIEW`, gerar listagem estritamente somente leitura (sem botão *Cadastrar*, sem ação de edição/exclusão).

#### 2.5. Evolução do `TCreateForm.class.php` e `TCreateFormGeneric.class.php` (skills `adianti-form` e `adianti-form-field-style`)
- **Sugestões baseadas nas skills `adianti-form` e `adianti-form-field-style`:**
  - **FKs modernas:** substituir a carga manual via `new <Ref>Controller()->selectAll()` por `TDBCombo` (ou `TDBUniqueSearch` quando marcado como autocomplete no `Gen03`), apontando diretamente para o banco e para a Model em PascalCase.
  - **Componentes adequados por tipo de coluna:**
    - `boolean` / `tinyint(1)` → `TRadioGroup` ou `TCheckGroup` com `setUseSwitch(true)`;
    - `decimal` / `numeric` → `TNumeric` com `setNumericMask(2, ',', '.', true)`;
    - `date` / `datetime` → `TDate` / `TDateTime` com `setMask('dd/mm/yyyy')` e `setDatabaseMask('yyyy-mm-dd')`;
    - `text` / `longtext` → `TText` (ou `THtmlEditor` opcional);
    - Colunas `NOT NULL` → `addValidation(..., new TRequiredValidator)`.
  - **Omitir colunas automáticas do formulário:** não gerar inputs editáveis para `created_at`, `updated_at`, `deleted_at`, `created_by`, `updated_by`, `deleted_by` e `system_unit_id` (já preenchidas automaticamente pelo `TRecord`).
  - **Estilo de código configurável (`adianti-form-field-style`):** suportar opção na `Gen00` entre o padrão **FormDin** (`TFormDin` / `TFormDinLabelField`) e o padrão **Adianti Nativo** (`BootstrapFormBuilder`).
  - **Persistência via `TRecord`:** no `onSave` / `onEdit`, usar `AdiantiStandardFormTrait` ou `TTransaction::open()` + `$object->store()` diretamente quando estiver no modo Adianti 8.

#### 2.6. Evolução do `TCreateMenu.class.php` (skill `adianti-menuxml`)
- **Sugestões:**
  - Atualizar ícones legados (`fa:book fa-fw`) para o padrão FontAwesome 6 da skill (`fas:table fa-fw`, `fas:eye fa-fw` para Views, `fas:cogs fa-fw` para Procedures).
  - Usar rótulos amigáveis (via `EasyLabel` quando ativo) e suporte a tradução `_t{}` nos grupos (`Cruds`, `Views`, `Procedures`).
  - Permitir gerar arquivos auxiliares (`menu-top.xml` / `menu-public.xml`) compatíveis com o Template 8.

---

### P2 — API REST, Mestre-Detalhe e Experiência do Wizard

#### 2.7. Implementar Gerador de API REST (`TCreateRestService` — skill `adianti-rest`)
- **Problema atual:** `TGeneratorHelper::createFilesControllesAndRoutesAPI()` chama `CreateApiControllesFiles`, classe que não existe no repositório.
- **Sugestão:** Criar `TCreateRestService.class.php` gerando serviços REST nativos do Adianti 8:
  - Classes em `app/service/<Classe>Service.php` estendendo `AdiantiRecordService` com `const DATABASE`, `const ACTIVE_RECORD` (em PascalCase) e `const ATTRIBUTES` (excluindo campos sensíveis/auditoria se desejado);
  - Suporte opcional a `rest-secure.php` (JWT/Bearer) e geração do bloco de rotas amigáveis no `.htaccess`.

#### 2.8. Geração Opcional de Formulário Mestre-Detalhe (skill `adianti-master-detail`)
- **Contexto:** O SysGenAd já identifica todas as FKs do banco no passo `Gen03`.
- **Sugestão:** Quando uma tabela pai possuir tabelas filhas (1:N), permitir marcar no `Gen03` quais relações devem gerar um formulário **Mestre-Detalhe** (`TFieldList` para itens simples ou `TDataGrid` com `generateHiddenFields` + persistência atômica em transação).

#### 2.9. Melhorias no Wizard (`Gen00` a `Gen04`)
- **`Gen00`:** Adicionar seletores para:
  - Modo de persistência (`TRecord` Adianti 8 vs. `DAO`/`VO` legado);
  - Estilo de formulário (`FormDin5` vs. `Adianti Nativo`);
  - Ativação padrão ou comentada de `SystemChangeLogTrait`;
  - Geração automática do SQL de permissões (`system_program`).
- **`Gen02`:** Exibir indicador visual das tabelas que possuem colunas de auditoria/soft delete detectadas.
- **`Gen03`:** Permitir escolher para cada FK entre `TDBCombo`, `TDBUniqueSearch` ou `Mestre-Detalhe` (para relações 1:N).
- **`Gen04`:** Exibir resumo estruturado dos arquivos gerados (Models, Forms, FormLists, Services REST, SQL de Permissões) e link para download/cópia do script de permissões.

---

### P3 — Relatórios, Migrations e Qualidade Contínua

#### 2.10. Gerador de Relatórios Tabulares (`TCreateReport` — skill `adianti-report`)
- Para tabelas marcadas ou especialmente para **Views SQL (`TB_TYPE_VIEW`)**, gerar opcionalmente uma tela de relatório usando `TTableWriter` (PDF, HTML, XLS, RTF) com cabeçalho/rodapé padrão e filtros de pesquisa.

#### 2.11. Gerador de Migration Inicial (`TCreateMigration` — skill `adianti-migration`)
- Gerar opcionalmente uma classe `V001_InitialSchema` estendendo `FormDinMigration` documentando a estrutura base lida do banco de dados.

#### 2.12. Padronização de Extensão de Arquivos (`.php` vs `.class.php`) e PSR-12
- Avaliar migração gradual da extensão dos arquivos gerados de `<Classe>.class.php` para `<Classe>.php` (padrão Adianti 8 / PSR-4), mantendo compatibilidade com o autoloader do Adianti (`AdiantiApplicationLoader`).
- Remover `?>` de fechamento em todos os geradores (`TCreateDAO`, `TCreateVO`, `CreateControllers`, `TCreateForm`, `TCreateFormList`), assim como já foi feito no `TCreateModel`.
- Garantir cobertura de testes PHPUnit (`system/app/tests/`) para cada novo gerador e para todas as combinações de banco (`MySQL`, `PostgreSQL`, `SQLite`, `SQL Server`).

---

## 3. Ordem Recomendada de Execução (Roadmap em Sprints)

1. **Sprint 1 (Fundação):** `TCreatePermissionSql` + modernização de `TCreateConfigDataBase` e `TCreateConstants` (`application.php` + `log.php`) + opção de modo `TRecord` puro na `Gen00`.
2. **Sprint 2 (Telas CRUD):** Evolução de `TCreateFormList` (`adianti-datagrid`) e `TCreateForm` / `TCreateFormGeneric` (`adianti-form` + `adianti-form-field-style`), ocultando colunas de auditoria e usando `TDBCombo`/`TDBUniqueSearch`.
3. **Sprint 3 (Menu e API REST):** Atualização do `TCreateMenu` (`adianti-menuxml`) + implementação do `TCreateRestService` (`adianti-rest`, corrigindo a referência ausente `CreateApiControllesFiles`).
4. **Sprint 4 (Produtividade Avançada):** Mestre-Detalhe opcional (`adianti-master-detail`), gerador de relatórios para Views (`adianti-report`) e migration inicial (`adianti-migration`).
