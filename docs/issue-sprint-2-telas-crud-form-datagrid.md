# [Sprint 2] Telas CRUD Modernas: Evolução de `TCreateFormList` e `TCreateForm`

## 🎯 Contexto e Objetivo
Os geradores de telas `TCreateFormList.class.php`, `TCreateForm.class.php` e `TCreateFormGeneric.class.php` ainda geram componentes baseados no fluxo antigo (carregando FKs via `DAO`/`Controller` e sem aproveitar os recursos modernos do Adianti 8.7+).

Esta Sprint tem como objetivo alinhar a geração das telas de listagem e cadastro às convenções atuais do Adianti Framework 8.7+, reduzindo drasticamente a necessidade de ajustes manuais após o scaffold.

## 🧠 Skills de Referência
- `adianti-datagrid` (`.agents/skills/adianti-datagrid/SKILL.md`)
- `adianti-form` (`.agents/skills/adianti-form/SKILL.md`)
- `adianti-form-field-style` (`.agents/skills/adianti-form-field-style/SKILL.md`)
- `adianti-codegen` (`.agents/skills/adianti-codegen/SKILL.md`)

---

## 📋 Escopo e Tarefas

### 1. Evolução da Listagem em `TCreateFormList.class.php` (`adianti-datagrid` e `adianti-codegen`)
- [x] Habilitar `TPageNavigation::enableCounters()` na paginação.
- [x] Gerar colunas ordenáveis (`setAction` com `order`) e suporte a busca rápida.
- [x] Aplicar formatação brasileira padronizada (`TFormDinGridTransformer` para datas `dd/mm/yyyy`, moeda `R$` e booleanos `Sim/Não`).
- [x] Gerar filtro de intervalo (**De / Até**) no formulário de busca para colunas de data/timestamp.
- [x] Para colunas FK (usando `REFERENCED_TABLE_NAME`), exibir o valor relacionado via `{relacao->nome}` no grid e gerar `TDBCombo` no filtro.
- [x] Adicionar ações de exportação (**CSV** e **PDF**) via `exportAsCSV` e `exportAsPDF`.
- [x] Agrupar ações de linha em `TDataGridActionGroup` quando houver mais de 2 ações.
- [x] Para `TableInfo::TB_TYPE_VIEW`, gerar tela estritamente somente leitura (sem botão *Cadastrar* e sem ações de edição/exclusão).

### 2. Evolução do Cadastro em `TCreateForm.class.php` e `TCreateFormGeneric.class.php` (`adianti-form` e `adianti-form-field-style`)
- [x] **Omitir colunas automáticas de auditoria e unidade** do formulário editável (`created_at`, `updated_at`, `deleted_at`, `created_by`, `updated_by`, `deleted_by`, `system_unit_id`).
- [x] Substituir o carregamento manual de FKs via `Controller`/`DAO` por `TDBCombo` (ou `TDBUniqueSearch` quando configurado como autocomplete no `Gen03`), referenciando a Model em PascalCase.
- [x] Mapear tipos de coluna para componentes modernos do Adianti 8.7+:
  - `boolean` / `tinyint(1)` → `TRadioGroup` ou `TCheckGroup` com `setUseSwitch(true)`;
  - `decimal` / `numeric` → `TNumeric` com `setNumericMask(2, ',', '.', true)`;
  - `date` / `datetime` → `TDate` / `TDateTime` com `setMask(...)` e `setDatabaseMask(...)`;
  - Colunas `NOT NULL` → `addValidation(..., new TRequiredValidator)`.
- [x] Adicionar opção na tela `Gen00.class.php` para escolher o estilo de código dos campos conforme a skill `adianti-form-field-style`:
  - **FormDin (Padrão):** `TFormDin` / `TFormDinLabelField`;
  - **Adianti Nativo:** `BootstrapFormBuilder`.
- [x] No modo `TRecord` (Adianti 8), gerar `onSave` e `onEdit` usando `TTransaction::open()` / `AdiantiStandardFormTrait` diretamente sobre a Model em vez de `DAO`/`VO`.

### 3. Qualidade e Testes Automatizados
- [x] Remover tag de fechamento `?>` nos arquivos gerados por `TCreateForm` e `TCreateFormList`.
- [x] Atualizar e expandir `TCreateFormGenericTest.php`, `TCreateFormTest.php` e `TCreateFormListTest.php`.
- [x] Executar toda a suíte PHPUnit sem regressões.

---

## ✅ Critérios de Aceitação
- Telas de listagem (`*FormList`) geram paginação com contadores, filtros de data De/Até, exportação CSV/PDF e respeito total ao modo somente leitura em Views.
- Telas de cadastro (`*Form`) não expõem campos de auditoria automática, usam `TDBCombo`/`TDBUniqueSearch` para FKs e aplicam validadores/máscaras adequados.
- É possível alternar entre o estilo FormDin e o estilo Adianti nativo conforme `adianti-form-field-style`.
- Suíte PHPUnit 100% aprovada.
