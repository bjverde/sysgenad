# Plano de Melhorias v2 — Auditoria de `system/app/control/sysgen`

Este documento consolida os próximos passos evolutivos do **SysGenAd** após a conclusão das Sprints 1 a 4 (164 testes / 482 asserções aprovados), a partir da auditoria direta dos 25 controllers e 9 views em `system/app/control/sysgen/`.

---

## 1. Usar `TDBUniqueSearch` no lugar de `TDBCombo`

### Por que mudar
Hoje, em [TCreateFormGeneric.class.php](file:///d:/wamp64/www/adiantiApp/sysgenad/system/app/control/sysgen/controllers/TCreateFormGeneric.class.php), FKs caem por padrão em `TDBCombo` e só usam `TDBUniqueSearch` quando o usuário configura manualmente `FORM_FKTYPE_AUTOCOMPLETE` no `Gen03`.

- **Problema do `TDBCombo`:** carrega **todos** os registros da tabela referenciada em memória na abertura da tela (`SELECT *`). Em tabelas com milhares de registros (ex.: `cidade`, `pessoa`, `produto`), degrada performance e memória.
- **Vantagem do `TDBUniqueSearch` (Adianti 8.7+):** faz busca assíncrona sob demanda (AJAX), suporta `setMinLength(2)` (ou `setMinLength(0)` para abrir opções ao clicar), exibe máscara personalizada (`setMask('{id} - {nome}')`), e escala para qualquer volume de dados.

### Plano de Implementação
1. **Inverter o padrão em `TCreateFormGeneric::buildFieldSpec()`:** usar `TDBUniqueSearch` como **padrão (default)** para toda FK, mantendo `TDBCombo` apenas como opção explícita (ex.: tabelas de domínio pequeno como `uf` ou `status`).
2. **Detectar coluna de exibição automaticamente:** em vez de fixar `'nome'` em `new TDBUniqueSearch(..., 'id', 'nome')`, inspecionar as colunas da tabela referenciada (já carregadas em sessão) buscando a primeira coluna textual (`nome`, `descricao`, `titulo`, `razao_social`, ou primeira `varchar`).
3. **Atualizar `Gen03` e `TGeneratorHelper::getListFKTypeScreenReferenced()`:** trocar os rótulos antigos (`Select Field` / `Autocomplet`) por `TDBUniqueSearch (Padrão)` e `TDBCombo (Lista Pequena)`.

---

## 2. Mestre-Detalhe: Deve ter também um Fluxo Separado?

### Recomendação: **SIM — Fluxo Híbrido (Integrado + Wizard Dedicado)**

Manter apenas a geração automática dentro do fluxo geral (`Gen00` → `Gen04`) limita cenários reais de negócio. Um **fluxo separado no menu do SysGen** (ex.: `GenMasterDetail01` → `GenMasterDetail02`) traz ganhos decisivos:

| Aspecto | No fluxo geral (`Gen00`–`Gen04`) | No fluxo separado (Wizard Mestre-Detalhe) |
| :--- | :--- | :--- |
| **Quando usar** | Scaffold inicial rápido de todo o banco | Criação sob demanda em projeto já existente ou telas complexas |
| **Múltiplos detalhes** | 1 tabela filha por vez | Permite selecionar **1 tabela Pai + N tabelas Filhas** (ex.: `Pessoa` + `PessoaEndereco` + `PessoaContato` em abas `appendPage`) |
| **Escolha de Padrão** | Padrão único | Escolhe por tabela filha entre **Padrão A (`DataGrid` + `generateHiddenFields`)** e **Padrão B (`TFieldList` inline)** |
| **Cálculos e Totais** | Apenas estrutura CRUD | Permite marcar colunas de `quantidade`, `preco_unitario` e `total` para gerar automaticamente `={quantidade} * {preco_unitario}` e `setTotalUpdateAction` |
| **Menu e Permissões** | Gera tudo junto | Gera apenas o `*MasterDetailForm.php`, o trecho de `menu.xml` e a migration `V00x` incremental de permissão |

### Arquitetura sugerida para o fluxo separado
- **Passo 1 (`GenMD01`):** Selecionar conexão/banco + Tabela Mestre + 1 ou mais Tabelas Detalhe (auto-filtradas pelas FKs reversas).
- **Passo 2 (`GenMD02`):** Para cada detalhe, escolher padrão (`DataGrid` vs `TFieldList`), colunas visíveis e campos de totalização (opcional).
- **Passo 3 (`GenMD03`):** Gerar `<Master>MasterDetailForm.php`, atualizar/gerar migration de permissão e exibir prévia do código.

---

## 3. Novas Funcionalidades Recomendadas (Auditoria de `system/app/control/sysgen`)

1. **Geração Incremental (por tabela única / tela avulsa):**
   - Hoje o SysGen sempre exige percorrer `Gen00` → `Gen04` e copia o skeleton inteiro no `Gen02`. Um modo **"Adicionar a Projeto Existente"** (apontando para a pasta de um projeto Adianti já criado) geraria apenas Model + Form + FormList + Migration `V<próxima>` sem sobrescrever `application.php`, `menu.xml` ou arquivos já customizados.
2. **Preview de Código na Tela (`Gen04`):**
   - Exibir abas com prévia do código gerado (Model, Form, FormList, Migration, REST Service) com botão *"Copiar"* antes de salvar em disco.
3. **Configuração de `TCreateReport` e `TCreateMigration` na UI (`Gen00` / `Gen02`):**
   - Hoje `TCreateReport` é gerado automaticamente para `VIEW`s e `TCreateMigration` está pronto no `TGeneratorHelper`, mas ainda não há checkboxes na `Gen00`/`Gen02` para o usuário escolher gerar relatórios para tabelas comuns ou exportar a migration `V002CreateInitialSchema.php`.
4. **Suporte a Uploads (`TFile` / `TMultiFile` + `AdiantiFileSaveTrait`):**
   - Detectar colunas com prefixo/sufixo sugestivo (`arquivo`, `anexo`, `foto`, `imagem`, `path_`, `url_arquivo`) e gerar `TFile` + `saveFile()` automaticamente no `TCreateForm`.
5. **Geração de `app/config/log.php` e `app/config/permission.php`:**
   - Complementar `TCreateConfigDataBase` gerando também templates seguros de `log.php` e `permission.php` quando o usuário habilitar logs/auditoria na `Gen00`.
6. **Geração de Dashboard Inicial (`WelcomeView` / `DashboardView`):**
   - Gerar um painel inicial com indicadores (`TIndicator` / cards de contagem `Model::count()`) para as principais tabelas selecionadas.
7. **Suporte a Chaves Primárias Compostas e Schemas (`schema.tabela`):**
   - Melhorar `TCreateModel` e `TCreateForm` para avisar/tratar tabelas sem PK simples ou com schema explícito (`PostgreSQL` / `SQL Server`).
8. **Remoção gradual da extensão `.class.php` para `.php`:**
   - Os novos geradores (`TCreateRestService`, `TCreatePermissionMigration`, `TCreateMasterDetailForm`, `TCreateReport`, `TCreateMigration`) já usam `.php` (padrão Adianti 8 / PSR-4). Unificar `TCreateModel`, `TCreateForm`, `TCreateFormList` para `.php` (com flag de compatibilidade se necessário).

---

## 4. Recursos das Skills Já Existentes (`.agents/skills/`) Ainda Não Implementados no SysGenAd

Abaixo estão funcionalidades já documentadas nas skills atuais do repositório que ainda podem ser incorporadas aos geradores do `system/app/control/sysgen/`:

| Skill Existente | O que já foi implementado no SysGenAd | O que ainda pode ser implementado no SysGenAd |
| :--- | :--- | :--- |
| **`adianti-datagrid`** | `BootstrapDatagridWrapper`, colunas ordenáveis, `TFormDinGridTransformer`, filtros De/Até, `enableCounters()`, CSV/PDF, Views somente leitura | Edição inline nativa (`setEditAction`), seleção/exclusão em lote (`TCheckButton` + `setMutationAction`), agrupamento com subtotais (`addGroup`/`setGroupColumn`), totais declarativos (`enableTotal`), `TDataGridActionGroup` automático quando houver > 2 ações e `enableAutoHide()` responsivo |
| **`adianti-form`** | `BootstrapFormBuilder`, `TDBCombo`/`TDBUniqueSearch`, `TNumeric`, `TDate`/`TDateTime`, `TRadioGroup` switch, `TRequiredValidator`, omissão de colunas de auditoria | Formulários em modal (`TModalForm` / `TWindow` com `onClose`), organização automática em abas (`appendPage`) quando a tabela tiver muitas colunas (ex.: > 12 campos), `TFile`/`TMultiFile` + `AdiantiFileSaveTrait` para colunas de arquivo/imagem, e `TEntry::changeMask` para CPF/CNPJ |
| **`adianti_persistence`** | Constantes de auditoria/unidade/soft delete, `addAttribute` ordenado, N:1, 1:N, autorrelacionamento, `checkDependencies()`, Views | Geração opcional de métodos `_to_string` (Virtual Data para DataGrids em relações 1:N) e métodos `loadComposite`/`saveComposite`/`deleteComposite` quando marcado como composição Eager |
| **`adianti-log`** | `//use SystemChangeLogTrait;` nas Models, `// 'request_log' => '1'` em `application.php`, `// "slog"` em `maindatabase.php` | Gerador dedicado de `app/config/log.php` e opção na `Gen00` para ativar (descomentar) `SystemChangeLogTrait`, `slog` e `request_log` de uma só vez |
| **`adianti-permission`** | `TCreatePermissionSql` (`system_program` + `system_group_program`) e `TCreatePermissionMigration` (`V001`) | Suporte opcional a restrição por método/papel (`system_role` e `system_program_method_role`, ex.: restringir `onDelete` apenas ao papel Administrador) e geração de `app/config/permission.php` |
| **`adianti-menuxml`** | `menu.xml` com FontAwesome 6, `_t{}` e ações em PascalCase | Geração opcional de `menu-top.xml` (atalhos principais com `<title>` e `<mobile>N</mobile>`) e `menu-public.xml` quando o sistema tiver páginas públicas (`public_classes`) |
| **`adianti-rest`** | `TCreateRestService` (`AdiantiRecordService` + `ATTRIBUTES` sem campos sensíveis) e `rest-routes.htaccess` | Geração de template `rest.php` (baseado em `rest-secure.php` com JWT/Bearer), suporte a `strict_request = '1'` e endpoints customizados (`AdiantiRestService`) |
| **`adianti-report`** | `TCreateReport` (`TTableWriter` PDF/HTML/XLS/RTF para Views e tabelas) | Suporte ao 4º pilar da skill: **Documentos Livres / Faturas (`THtmlRenderer` + `Dompdf`)** com template HTML + CSS de impressão e geração opcional de `TCreateReport` também para tabelas comuns selecionadas na `Gen02` |
| **`adianti-master-detail`** | `TCreateMasterDetailForm` (Padrão A `DataGrid` + `generateHiddenFields` e Padrão B `TFieldList`) | Fluxo separado (Wizard `GenMD01`–`GenMD03`) suportando 1 Pai + N Filhas em abas, busca de preço/dados com `setChangeAction` e colunas calculadas (`={qtd} * {preco}`) com totalizador |
| **`adianti-migration`** | `TCreatePermissionMigration` (`V001`) e `TCreateMigration` (`V002CreateInitialSchema`) | Incluir `FOREIGN KEY` e índices no DDL de `TCreateMigration`, além de gerar o script entry-point `run_migrations.php` pronto no sistema gerado |
| **`formdin-migration-*`** | *(Usadas apenas via agente de IA)* | Avaliar criação de um utilitário/tela auxiliar no SysGenAd para importar arquivos legados FormDin 4 (`constantes.php`, `menu.php`, `VO`/`DAO`) e gerar o esqueleto inicial Adianti 8 de forma determinística |

---

## 5. Novos Testes a Implementar (`system/app/tests/`)

A auditoria mostrou que os geradores de código estão bem cobertos (164 testes), mas ainda existem lacunas importantes em `system/app/control/sysgen/`:

1. **Controllers ainda sem testes dedicados:**
   - `GenStepHelperTest.php` — validar passos `STEP00`..`STEP04`.
   - `ManualConnectionTest.php` — validar construção de parâmetros de conexão manual.
   - `TSysgenSessionTest.php` — validar leitura/escrita/fallback de sessão.
   - `MessageTest.php` — validar integridade das constantes de mensagem.
2. **Testes de Sintaxe PHP (`php -l`) no Código Gerado (Smoke Tests):**
   - Criar um `GeneratedPhpSyntaxTest.php` que executa `show(false)` em **todos** os geradores (`TCreateModel`, `TCreateForm`, `TCreateFormList`, `TCreateRestService`, `TCreatePermissionMigration`, `TCreateMasterDetailForm`, `TCreateReport`, `TCreateMigration`, `TCreateConstants`, `TCreateConfigDataBase`) e valida com `php -l` que **100% do código PHP gerado tem sintaxe válida no PHP 8.5**!
3. **Testes de Integração com SQLite em Memória:**
   - Executar o SQL gerado por `TCreatePermissionSql` e a migration gerada por `TCreateMigration` contra um banco SQLite em memória (via PDO) para provar que os `CREATE TABLE`, `INSERT INTO system_program`, `INSERT INTO system_group_program` e `INSERT INTO db_migrations` executam sem erro e são realmente idempotentes (rodar 2x sem duplicar registros)!
4. **Testes de `TDBUniqueSearch` e Multi-Detalhe:**
   - Cobrir detecção automática da coluna descritiva da tabela FK e geração de formulários Mestre-Detalhe com múltiplas abas/detalhes.
