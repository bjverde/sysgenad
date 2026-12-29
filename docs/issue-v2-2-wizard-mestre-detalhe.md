# [Enhancement] Fluxo Separado — Wizard Dedicado de Mestre-Detalhe (`GenMD01`–`GenMD03`)

## 🎯 Contexto e Objetivo
Atualmente, a geração de formulários Mestre-Detalhe ocorre apenas dentro do fluxo geral do scaffold (`Gen00` → `Gen04`), gerando 1 detalhe por vez e exigindo percorrer todas as etapas do gerador completo.

Para atender cenários reais de negócio e projetos Adianti já existentes, esta melhoria cria um **fluxo híbrido**, mantendo a opção rápida no fluxo geral e adicionando um **Wizard Dedicado de Mestre-Detalhe** acessível diretamente no menu do SysGenAd (`GenMD01` → `GenMD02` → `GenMD03`).

## 🧠 Skills de Referência
- `adianti-master-detail` (`.agents/skills/adianti-master-detail/SKILL.md`)
- `adianti-form` (`.agents/skills/adianti-form/SKILL.md`)
- `adianti-menuxml` (`.agents/skills/adianti-menuxml/SKILL.md`)
- `adianti-migration` (`.agents/skills/adianti-migration/SKILL.md`)

---

## 📋 Escopo e Tarefas

### 1. Evolução do Gerador `TCreateMasterDetailForm.class.php` (Multi-Detalhe e Totais)
- [ ] Suportar **1 tabela Pai + N tabelas Filhas** organizadas em abas (`$this->form->appendPage(...)`).
- [ ] Permitir configurar **por tabela filha** o padrão de detalhe:
  - **Padrão A:** `TDataGrid` + `generateHiddenFields()` com edição/exclusão inline;
  - **Padrão B:** `TFieldList` inline.
- [ ] Suportar colunas calculadas e totalização opcional por detalhe (ex.: marcar colunas de `quantidade`, `preco_unitario` e `total` para gerar `={quantidade} * {preco_unitario}`, `setTotalUpdateAction` e busca automática de preço/dados com `setChangeAction`).
- [ ] Garantir persistência atômica (mestre + todos os detalhes) em uma única `TTransaction` com rollback em caso de erro.

### 2. Wizard Dedicado no Menu do SysGen (`GenMD01` → `GenMD02` → `GenMD03`)
- [ ] **Passo 1 (`GenMD01`):** Selecionar conexão/banco + Tabela Mestre + 1 ou mais Tabelas Detalhe (auto-filtradas pelas FKs reversas).
- [ ] **Passo 2 (`GenMD02`):** Para cada tabela detalhe selecionada, configurar padrão (`DataGrid` vs `TFieldList`), colunas visíveis e campos de cálculo/totalização (opcional).
- [ ] **Passo 3 (`GenMD03`):** Gerar `<Master>MasterDetailForm.php`, exibir prévia do código com botão *"Copiar"*, trecho pronto para `menu.xml` e migration incremental `V00x` de permissão (`FormDinMigration`).
- [ ] Registrar entrada do Wizard Mestre-Detalhe no `system/menu.xml` do SysGenAd.

### 3. Testes Automatizados
- [ ] Expandir `TCreateMasterDetailFormTest.php` cobrindo múltiplos detalhes em abas, combinação de `DataGrid` + `TFieldList` na mesma tela e campos calculados/totais.
- [ ] Adicionar validação `php -l` em `GeneratedCodeIntegrityTest.php` para o formulário Multi-Detalhe.
- [ ] Executar toda a suíte PHPUnit sem regressões.

---

## ✅ Critérios de Aceitação
- O desenvolvedor consegue abrir o Wizard dedicado (`GenMD01`–`GenMD03`) diretamente pelo menu do SysGenAd sem precisar regenerar o projeto inteiro.
- É possível gerar formulários com 1 tabela Mestre e múltiplas tabelas Detalhe em abas, cada uma com seu padrão (`DataGrid` ou `TFieldList`) e cálculos/totais opcionais.
- O wizard entrega o `*MasterDetailForm.php`, o trecho de `menu.xml` e a migration incremental de permissão prontos para uso.
- Suíte PHPUnit 100% aprovada e código gerado com sintaxe PHP válida (`php -l`).
