# [Enhancement] Suporte Automático a Uploads (`TFile` / `TMultiFile` + `AdiantiFileSaveTrait`)
Isseu #147

## 🎯 Contexto e Objetivo
Atualmente, colunas que armazenam caminhos de arquivos ou imagens (como `arquivo`, `anexo`, `foto`, `imagem`, `path_documento`, `url_arquivo`) são geradas como `TEntry` comum no `TCreateForm.class.php`, exigindo retrabalho manual para adicionar o componente de upload (`TFile` / `TMultiFile`), restrições de extensões, diretório de destino e persistência física com `AdiantiFileSaveTrait`.

Esta melhoria adiciona detecção automática de colunas de arquivo/imagem nos geradores de formulário e listagem, produzindo uploads prontos e seguros no padrão do Adianti Framework 8.7+.

## 🧠 Skills de Referência
- `adianti-form` (`.agents/skills/adianti-form/SKILL.md`)
- `adianti-form-field-style` (`.agents/skills/adianti-form-field-style/SKILL.md`)
- `adianti-datagrid` (`.agents/skills/adianti-datagrid/SKILL.md`)

---

## 📋 Escopo e Tarefas

### 1. Detecção Automática de Colunas de Arquivo/Imagem (`TCreateFormGeneric.class.php`)
- [x] Implementar helpers `isFileColumn($columnName)` e `isImageColumn($columnName)` detectando padrões comuns no nome da coluna (case-insensitive):
  - **Imagens:** `foto`, `imagem`, `img_`, `avatar`, `logo`, `banner`, `capa`, `icone`, `thumb`;
  - **Arquivos genéricos:** `arquivo`, `anexo`, `documento`, `comprovante`, `pdf`, `path_`, `url_arquivo`, `file_`.
- [x] Em `TCreateFormGeneric::buildFieldSpec()` (quando não for formulário de pesquisa):
  - Gerar `new TFile('<coluna>')` com `enableFileHandling()` e `setAllowedExtensions([...])`:
    - Para imagens: `['png', 'jpg', 'jpeg', 'webp']` + `enableImageGallery('160', 120)` (ou preview);
    - Para documentos/anexos: `['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg']`.
  - Permitir configurar opcionalmente `TMultiFile` quando o campo representar múltiplos anexos (ex.: sufixo `_arquivos` / `anexos`).

### 2. Persistência com `AdiantiFileSaveTrait` (`TCreateForm.class.php`)
- [x] Quando a tabela possuir ao menos uma coluna de upload detectada:
  - Incluir `use Adianti\Base\AdiantiFileSaveTrait;` na classe `*Form.php` gerada;
  - No método `onSave()`, após `$object->store()`, gerar chamadas `$this->saveFile($object, $data, '<coluna>', 'app/output/uploads/<tabela>')` (ou `$this->saveFiles(...)` para `TMultiFile`).

### 3. Exibição na Listagem (`TCreateFormList.class.php`)
- [x] Para colunas de imagem detectadas, gerar transformer no `TDataGridColumn` exibindo miniatura (`new TImage($value)` com largura controlada) quando houver valor.
- [x] Para colunas de arquivo/anexo, gerar transformer com link/ícone de download seguro quando houver valor.

### 4. Testes Automatizados
- [x] Adicionar testes em `TCreateFormGenericTest.php`, `TCreateFormTest.php` e `TCreateFormListTest.php` cobrindo detecção de colunas de imagem e arquivo, `TFile`, `AdiantiFileSaveTrait`, `saveFile()` e transformers no grid.
- [x] Validar sintaxe PHP (`php -l`) em `GeneratedCodeIntegrityTest.php` para um formulário com colunas de upload.
- [x] Executar toda a suíte PHPUnit sem regressões.

---

## ✅ Critérios de Aceitação
- Colunas sugestivas (`arquivo`, `anexo`, `foto`, `imagem`, `path_*`, `url_arquivo`) geram automaticamente `TFile` com `enableFileHandling()` e extensões permitidas adequadas.
- Formulários com campos de upload incluem `AdiantiFileSaveTrait` e chamam `$this->saveFile(...)` no `onSave()`.
- Formulários de pesquisa (`*FormList`) não geram `TFile` no filtro de busca.
- Suíte PHPUnit 100% aprovada e código gerado com sintaxe PHP válida (`php -l`).
