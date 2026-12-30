# [Enhancement] Gerador de Dashboard Inicial (`WelcomeView` / `DashboardView`) com `TIndicator`
Isseu #149

## 🎯 Contexto e Objetivo
Hoje, `TCreateConstants.class.php` já aponta `logo-link-class => 'index.php?class=WelcomeView'` e `TCreateMenu` referencia `WelcomeView` nos menus auxiliares (`menu-top.xml` / `menu-public.xml`), porém o SysGenAd ainda não gera uma tela inicial personalizada com indicadores reais do sistema criado.

Esta melhoria cria um gerador de **Dashboard Inicial** (`TCreateDashboard.class.php`), produzindo uma tela `WelcomeView.php` (ou `DashboardView.php`) com cards/indicadores (`TIndicator`) que exibem em tempo real a contagem de registros (`<Model>::count()`) das principais tabelas selecionadas e atalhos diretos para suas listagens (`<Model>FormList`).

## 🧠 Skills de Referência
- `adianti_persistence` (`.agents/skills/adianti_persistence/SKILL.md`)
- `adianti-menuxml` (`.agents/skills/adianti-menuxml/SKILL.md`)
- `adianti-permission` (`.agents/skills/adianti-permission/SKILL.md`)

---

## 📋 Escopo e Tarefas

### 1. Criar Gerador `TCreateDashboard.class.php`
- [x] Criar `TCreateDashboard.class.php` em `system/app/control/sysgen/controllers/` estendendo `TCreateFileContent`.
- [x] Gerar `app/control/WelcomeView.php` (estendendo `TPage`) contendo:
  - Bloco transacional seguro `TTransaction::openFake('maindatabase')` / `TTransaction::close()` com `try/catch` e `TTransaction::rollback()`;
  - Cards/indicadores (até 8 tabelas `TB_TYPE_TABLE` selecionadas, configurável) usando `THtmlRenderer` ou `TElement` Bootstrap 5 (`card` / `info-box`) com:
    - Nome amigável da entidade (respeitando `EasyLabel`);
    - Contagem dinâmica `<Model>::count()`;
    - Ícone FontAwesome 6 e paleta de cores rotativa;
    - Link/ação direta para `<Model>FormList` (`index.php?class=<Model>FormList`).
  - Cabeçalho com nome e versão do sistema gerado (`GEN_SYSTEM_NAME` / `GEN_SYSTEM_VERSION`).

### 2. Integração no Fluxo do SysGenAd e Permissões
- [x] Adicionar `TGeneratorHelper::createFileDashboard($listTables)` e acionar no `Gen04.class.php` (quando `$tpSystem != TP_SYSTEM_REST`).
- [x] Garantir que `WelcomeView` seja incluída em `TCreatePermissionSql` / `TCreatePermissionMigration` (`system_program` + `system_group_program`) para evitar *Permission denied* ao abrir a página inicial.

### 3. Testes Automatizados
- [x] Criar `TCreateDashboardTest.php` em `system/app/tests/control/controllers/` validando geração de `WelcomeView.php`, chamadas `<Model>::count()`, links para `<Model>FormList`, `TTransaction::openFake` e limite de cards.
- [x] Adicionar validação `php -l` em `GeneratedCodeIntegrityTest.php` para `TCreateDashboard`.
- [x] Atualizar `TGeneratorHelperTest.php` validando a criação do arquivo `app/control/WelcomeView.php`.
- [x] Executar toda a suíte PHPUnit sem regressões.

---

## ✅ Critérios de Aceitação
- O sistema gerado passa a conter `app/control/WelcomeView.php` funcional logo após o scaffold, exibindo cards com `Model::count()` e links para as listagens das principais tabelas.
- `WelcomeView` está registrada nas permissões geradas (`permissions_sysgen.sql` e `V001CreateSysGenPermissions.php`).
- Suíte PHPUnit 100% aprovada e código gerado com sintaxe PHP válida (`php -l`).
