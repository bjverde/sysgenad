# [Sprint 3] Menu XML Moderno e Gerador de API REST Nativa (`AdiantiRecordService`)

## 🎯 Contexto e Objetivo
Atualmente, `TCreateMenu.class.php` ainda gera `menu.xml` com ícones legados (`fa:`) e sem suporte a internacionalização (`_t{}`). Além disso, o fluxo de geração de API REST em `TGeneratorHelper::createFilesControllesAndRoutesAPI()` referencia a classe `CreateApiControllesFiles`, que não existe no repositório.

Esta Sprint moderniza a geração de menus e implementa um gerador completo de serviços REST nativos do Adianti Framework 8.

## 🧠 Skills de Referência
- `adianti-menuxml` (`.agents/skills/adianti-menuxml/SKILL.md`)
- `adianti-rest` (`.agents/skills/adianti-rest/SKILL.md`)
- `adianti-permission` (`.agents/skills/adianti-permission/SKILL.md`)

---

## 📋 Escopo e Tarefas

### 1. Modernização de `TCreateMenu.class.php` (`adianti-menuxml`)
- [x] Atualizar ícones legados (`fa:book fa-fw`) para o padrão FontAwesome 6 (`fas:table fa-fw` para Tabelas, `fas:eye fa-fw` para Views, `fas:cogs fa-fw` para Procedures).
- [x] Aplicar rótulos legíveis (respeitando `EasyLabel` quando habilitado) e tradução `_t{}` nos grupos principais (`Cruds`, `Views`, `Procedures`).
- [x] Garantir consistência total entre `<action>` no `menu.xml` e as classes em PascalCase (`<Classe>FormList`, `<Classe>Form`).
- [x] Permitir geração opcional de arquivos auxiliares suportados pelo Template 8 (`menu-top.xml` / `menu-public.xml`).

### 2. Implementação do Gerador de API REST (`adianti-rest`)
- [x] Criar a classe `TCreateRestService.class.php` em `system/app/control/sysgen/controllers/` (substituindo a referência quebrada `CreateApiControllesFiles`).
- [x] Gerar classes em `app/service/<Classe>Service.php` estendendo `AdiantiRecordService`:
  - `const DATABASE = 'maindatabase';`
  - `const ACTIVE_RECORD = '<Classe>';` (PascalCase)
  - `const ATTRIBUTES = [...]` (listando os atributos permitidos e protegendo campos sensíveis quando aplicável).
- [x] Gerar opcionalmente as regras de rotas RESTful no `.htaccess` e template de configuração para `rest-secure.php` (autenticação JWT / Bearer / `REST_KEY`) conforme a skill `adianti-rest`.
- [x] Reativar/expor a opção de geração REST (`TP_SYSTEM_REST` / `TP_SYSTEM_FORM_REST`) na tela `Gen00.class.php`.

### 3. Testes Automatizados
- [x] Atualizar `TCreateMenuTest.php` validando ícones FontAwesome 6, `_t{}` e `<action>` em PascalCase.
- [x] Criar `TCreateRestServiceTest.php` cobrindo geração de `AdiantiRecordService`, `ATTRIBUTES` e rotas.
- [x] Executar toda a suíte PHPUnit sem regressões.

---

## ✅ Critérios de Aceitação
- `menu.xml` gerado segue rigorosamente a skill `adianti-menuxml` e abre todas as telas em PascalCase corretamente.
- A geração de API REST funciona de ponta a ponta sem erros de classe inexistente, produzindo serviços `AdiantiRecordService` prontos para uso conforme a skill `adianti-rest`.
- Suíte PHPUnit 100% aprovada.
