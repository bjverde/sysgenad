# [Sprint 4] Produtividade Avançada: Mestre-Detalhe, Relatórios Tabulares e Migration Inicial

## 🎯 Contexto e Objetivo
Com a fundação, CRUDs, Menu e API REST modernizados nas Sprints anteriores, esta Sprint adiciona recursos avançados de produtividade ao SysGenAd, aproveitando os metadados de relacionamentos (1:N) e Views já lidos do banco de dados para gerar artefatos de alto valor sem exigir chamadas recorrentes à IA.

## 🧠 Skills de Referência
- `adianti-master-detail` (`.agents/skills/adianti-master-detail/SKILL.md`)
- `adianti-report` (`.agents/skills/adianti-report/SKILL.md`)
- `adianti-migration` (`.agents/skills/adianti-migration/SKILL.md`)
- `adianti_persistence` (`.agents/skills/adianti_persistence/SKILL.md`)

---

## 📋 Escopo e Tarefas

### 1. Gerador Opcional de Formulário Mestre-Detalhe (`adianti-master-detail`)
- [ ] Na tela `Gen03.class.php`, permitir marcar relações 1:N (tabelas pai/filha já detectadas em `FK_FIELDS_TABLE_SELECTED`) para geração como **Mestre-Detalhe**.
- [ ] Criar gerador (ou extensão de `TCreateForm`) suportando:
  - `TFieldList` para linhas dinâmicas simples; ou
  - `TDataGrid` com `generateHiddenFields`, edição/exclusão inline de itens e recálculo de totais;
  - Persistência atômica (mestre + detalhes) dentro de uma única `TTransaction` com rollback em caso de erro.

### 2. Gerador de Relatórios Tabulares (`adianti-report`)
- [ ] Criar `TCreateReport.class.php` em `system/app/control/sysgen/controllers/` (habilitável opcionalmente para tabelas e especialmente recomendado para `TableInfo::TB_TYPE_VIEW`).
- [ ] Gerar telas de relatório usando `TTableWriter` multiformato (`PDF`, `HTML`, `XLS`, `RTF`), com `addStyle`, `setHeaderCallback`, `setFooterCallback` e filtros de pesquisa compatíveis com a Model/View.

### 3. Gerador de Migration Inicial (`adianti-migration`)
- [ ] Criar `TCreateMigration.class.php` para gerar opcionalmente uma migration inicial `V001` estendendo `FormDinMigration`, registrando o snapshot DDL das tabelas selecionadas no SysGen.

### 4. Padronização Final e Testes Automatizados
- [ ] Avaliar e padronizar a extensão dos arquivos gerados (`.php` vs `.class.php`) e remover `?>` restantes nos geradores legados (`TCreateDAO`, `TCreateVO`, `CreateControllers`).
- [ ] Criar testes unitários em `system/app/tests/control/controllers/` para Mestre-Detalhe, `TCreateReport` e `TCreateMigration`.
- [ ] Executar toda a suíte PHPUnit sem regressões.

---

## ✅ Critérios de Aceitação
- Tabelas 1:N marcadas no `Gen03` geram formulários Mestre-Detalhe funcionais e atômicos seguindo `adianti-master-detail`.
- Views/tabelas selecionadas geram relatórios multiformato (`TTableWriter`) seguindo `adianti-report`.
- O gerador consegue exportar uma migration inicial `V001` compatível com `FormDinMigration` (`adianti-migration`).
- Suíte PHPUnit 100% aprovada.
