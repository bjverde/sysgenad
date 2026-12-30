# [Enhancement] Geração de `app/config/log.php` e `app/config/permission.php` + Ativação Centralizada de Auditoria/Logs na `Gen00`
Isseu #148

## 🎯 Contexto e Objetivo
Atualmente, o SysGenAd gera `app/config/application.php` e `app/config/maindatabase.php`, deixando comentadas as opções de auditoria e logs (`// use SystemChangeLogTrait;`, `// "slog" => "SystemSqlLogService"`, `// 'request_log' => '1'`) porque os arquivos auxiliares `app/config/log.php` e `app/config/permission.php` não são gerados automaticamente.

Esta melhoria cria os geradores de configuração `app/config/log.php` e `app/config/permission.php` e adiciona uma opção centralizada na tela `Gen00` para ativar (descomentar) de uma só vez todo o stack de auditoria e logs do Adianti Framework 8.7+.

## 🧠 Skills de Referência
- `adianti-log` (`.agents/skills/adianti-log/SKILL.md`)
- `adianti-permission` (`.agents/skills/adianti-permission/SKILL.md`)
- `adianti_persistence` (`.agents/skills/adianti_persistence/SKILL.md`)

---

## 📋 Escopo e Tarefas

### 1. Gerador de `app/config/log.php` e `app/config/permission.php`
- [x] Criar métodos/classes geradoras (ex.: `TCreateConfigLog.class.php` e `TCreateConfigPermission.class.php`, ou extensão de `TCreateConfigDataBase.class.php`) gerando:
  - `app/config/log.php`: configuração padronizada da conexão `'log'` (`host`, `port`, `name`, `user`, `pass`, `type`, `prep => '1'`, `char => 'utf8mb4'`, `zone => 'America/Sao_Paulo'`, com opção de reutilizar o mesmo banco ou SQLite `app/database/log.db`);
  - `app/config/permission.php`: configuração padronizada da conexão `'permission'` compatível com o Adianti Template 8.
- [x] Integrar a geração em `TGeneratorHelper::createFileConfigDataBase()` (ou métodos dedicados chamados na `Gen02`/`Gen04`).

### 2. Opção Centralizada de Auditoria e Logs na `Gen00.class.php`
- [x] Adicionar constante `TableInfo::GEN_ENABLE_AUDIT_LOGS` (`'Y'` / `'N'`, padrão `'N'`).
- [x] Adicionar seletor na tela `Gen00.class.php`: *"Ativar Auditoria e Logs automaticamente (`SystemChangeLogTrait`, `slog`, `request_log`, `log.php`)?"*.
- [x] Quando `GEN_ENABLE_AUDIT_LOGS === 'Y'`:
  - Em `TCreateModel.class.php`: gerar `use SystemChangeLogTrait;` **descomentado** nas Models (exceto `VIEW`s);
  - Em `TCreateConfigDataBase.class.php`: gerar `"slog" => "SystemSqlLogService"` **descomentado** em `maindatabase.php`;
  - Em `TCreateConstants.class.php`: gerar `'request_log' => '1'`, `'request_log_service' => 'SystemRequestLogService'` e `'request_log_types' => 'cli,web,rest'` **descomentados** em `application.php`;
  - Gerar automaticamente `app/config/log.php` e `app/config/permission.php`.

### 3. Testes Automatizados
- [x] Criar testes unitários validando a geração de `app/config/log.php` e `app/config/permission.php`.
- [x] Atualizar `TCreateModelTest.php`, `TCreateConstantsTest.php` e `TCreateConfigDataBaseTest.php` validando ambos os modos (`GEN_ENABLE_AUDIT_LOGS = 'N'` comentado vs `'Y'` ativo).
- [x] Validar sintaxe PHP (`php -l`) em `GeneratedCodeIntegrityTest.php` para `log.php` e `permission.php`.
- [x] Executar toda a suíte PHPUnit sem regressões.

---

## ✅ Critérios de Aceitação
- Com a opção desabilitada (`N`, padrão), o comportamento atual permanece intacto (chaves comentadas, sem risco de erro quando o banco de log não existir).
- Com a opção habilitada (`Y`), `SystemChangeLogTrait`, `slog` e `request_log` são ativados em conjunto e `app/config/log.php` + `app/config/permission.php` são gerados prontos para uso.
- Suíte PHPUnit 100% aprovada e código gerado com sintaxe PHP válida (`php -l`).
