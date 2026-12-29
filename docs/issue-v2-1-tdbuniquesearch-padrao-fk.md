# [Enhancement] Usar `TDBUniqueSearch` como Padrão para FKs no Lugar de `TDBCombo`

## 🎯 Contexto e Objetivo
Atualmente, em `TCreateFormGeneric::buildFieldSpec()`, campos de Chave Estrangeira (FK) utilizam `TDBCombo` como padrão e só geram `TDBUniqueSearch` quando configurados manualmente como `FORM_FKTYPE_AUTOCOMPLETE` no `Gen03`.

- **Problema do `TDBCombo`:** carrega **todos** os registros da tabela referenciada em memória na abertura da tela (`SELECT *`), degradando performance e consumo de memória em tabelas com alto volume de dados (ex.: `cidade`, `pessoa`, `produto`).
- **Vantagem do `TDBUniqueSearch` (Adianti 8.7+):** realiza busca assíncrona sob demanda (AJAX), suporta `setMinLength(2)` e `setMask('{id} - {<coluna_descritiva>}')`, escalando para qualquer volume de dados.

## 🧠 Skills de Referência
- `adianti-form` (`.agents/skills/adianti-form/SKILL.md`)
- `adianti-form-field-style` (`.agents/skills/adianti-form-field-style/SKILL.md`)
- `adianti-datagrid` (`.agents/skills/adianti-datagrid/SKILL.md`)

---

## 📋 Escopo e Tarefas

### 1. Inverter Padrão de FK em `TCreateFormGeneric.class.php`
- [x] Alterar `TCreateFormGeneric::buildFieldSpec()` para usar `TDBUniqueSearch` como **padrão (default)** para toda FK.
- [x] Manter `TDBCombo` disponível apenas quando o campo for explicitamente configurado como `FORM_FKTYPE_SELECT` (tabelas de domínio pequeno como `uf` ou `status`).
- [x] Configurar `setMinLength(2)` e `setMask('{<pk>} - {<coluna_descritiva>}')` no `TDBUniqueSearch` gerado.

### 2. Detecção Automática da Coluna Descritiva da Tabela Referenciada
- [x] Implementar método `TCreateFormGeneric::detectDisplayColumn($refTable, $refTableColumns = null)` para evitar o hardcode de `'nome'`.
- [x] Priorizar colunas textuais comuns (`nome`, `name`, `descricao`, `description`, `titulo`, `title`, `razao_social`, `sigla`, `label`) e, na ausência delas, a primeira coluna textual (`varchar`/`char`/`text`), mantendo `'nome'` apenas como último fallback.
- [x] Consultar automaticamente as colunas da tabela referenciada já carregadas na sessão (`TSysgenSession`) quando disponíveis, e permitir injeção explícita para testes.
- [x] Reaproveitar a coluna descritiva detectada também na exibição `{relacao-><coluna>}` em `TCreateFormList.class.php`.

### 3. Atualização de Rótulos no `Gen03` e `TGeneratorHelper`
- [x] Atualizar `TGeneratorHelper::getListFKTypeScreenReferenced()` trocando os rótulos legados (`Select Field` / `Autocomplet`) por `TDBUniqueSearch (Padrão)` e `TDBCombo (Lista Pequena)`.

### 4. Testes Automatizados
- [x] Atualizar `TCreateFormTest.php`, `TCreateFormListTest.php` e `TCreateFormGenericTest.php` para o novo padrão `TDBUniqueSearch`.
- [x] Adicionar testes específicos para detecção automática da coluna descritiva (`descricao`, `titulo`, `razao_social`, primeira `varchar`, fallback `'nome'`) e para seleção explícita de `TDBCombo`.
- [x] Executar toda a suíte PHPUnit (incluindo `GeneratedCodeIntegrityTest`) sem regressões.

---

## ✅ Critérios de Aceitação
- Toda coluna FK gera `TDBUniqueSearch` por padrão, com `setMinLength(2)` e `setMask(...)`.
- Colunas FK explicitamente configuradas como `FORM_FKTYPE_SELECT` continuam gerando `TDBCombo`.
- A coluna de exibição da tabela referenciada é detectada automaticamente (sem depender de `'nome'` hardcoded quando os metadados da tabela estiverem disponíveis).
- Suíte PHPUnit 100% aprovada e código gerado com sintaxe PHP válida (`php -l`).
