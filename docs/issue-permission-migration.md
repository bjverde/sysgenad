# [Enhancement] Gerar Migration PHP de Permissões (`FormDinMigration`) em paralelo ao SQL (`permissions_sysgen.sql`)

## 🎯 Contexto e Objetivo
Atualmente o SysGenAd gera o script `app/database/permissions_sysgen.sql` (`TCreatePermissionSql.class.php`) com os comandos `INSERT` idempotentes para `system_program` e `system_group_program`.

Para oferecer suporte completo ao ciclo de versionamento automatizado do banco de dados no FormDin 5 (`FormDinMigrationRunner` / `run_migrations.php`), esta melhoria adiciona a geração de uma **Migration PHP** equivalente (`V001CreateSysGenPermissions.php`), mantendo ambos os artefatos (`.sql` e migration PHP) sincronizados. Caso o desenvolvedor opte por executar o `.sql` manualmente, o próprio script já registra a migration como executada na tabela `db_migrations`, garantindo continuidade segura para migrations futuras (`V002`, `V003`, ...).

## 🧠 Skills de Referência
- `adianti-migration` (`.agents/skills/adianti-migration/SKILL.md`)
- `adianti-permission` (`.agents/skills/adianti-permission/SKILL.md`)

---

## 📋 Escopo e Tarefas

### 1. Gerador de Migration PHP de Permissões (`TCreatePermissionMigration.class.php`)
- [ ] Criar `TCreatePermissionMigration.class.php` em `system/app/control/sysgen/controllers/`.
- [ ] Gerar `app/database/migrations/V001CreateSysGenPermissions.php` estendendo `FormDinMigration`, conforme a skill `adianti-migration`:
  - `getVersion(): string` (`'V001'`)
  - `getDescription(): string`
  - `getDatabase(): string` (`'permission'`)
  - `getSystemVersion(): string` (obtida de `GEN_SYSTEM_VERSION`)
  - `up(): void` com os `INSERT`s idempotentes em `system_program` e `system_group_program` (`adianti-permission`)
  - `down(): void` com rollback seguro na ordem de dependências (`system_program_method_role` → `system_user_program` → `system_group_program` → `system_program`)
- [ ] Reaproveitar `TCreatePermissionSql::getProgramsList()` para garantir 100% de consistência entre o `.sql` e a migration PHP.

### 2. Registro de `db_migrations` no Script SQL (`TCreatePermissionSql.class.php`)
- [ ] Adicionar ao final de `app/database/permissions_sysgen.sql` o comando `INSERT` idempotente na tabela `db_migrations` (`script_id`, `description`, `db_name`, `system_version`, `executed_at`, `status = 'success'`), marcando a `V001` como executada.
- [ ] Garantir que, se o dev rodar o `.sql` manualmente, execuções posteriores do `FormDinMigrationRunner` (`php run_migrations.php`) reconheçam a `V001` como aplicada e sigam normalmente a partir das próximas versões.

### 3. Integração no Fluxo do SysGenAd
- [ ] Adicionar `TGeneratorHelper::createFilePermissionsMigration($listTable)` criando o diretório `app/database/migrations` quando necessário.
- [ ] Acionar ambos (`permissions_sysgen.sql` e `V001CreateSysGenPermissions.php`) na tela `Gen04.class.php`.

### 4. Testes Automatizados
- [ ] Atualizar `TCreatePermissionSqlTest.php` validando a instrução idempotente em `db_migrations`.
- [ ] Criar `TCreatePermissionMigrationTest.php` validando estrutura da classe `FormDinMigration`, `up()`, `down()`, versão, banco e consistência com as telas geradas.
- [ ] Executar toda a suíte PHPUnit sem regressões.

---

## ✅ Critérios de Aceitação
- O SysGenAd gera ambos os arquivos: `app/database/permissions_sysgen.sql` e `app/database/migrations/V001CreateSysGenPermissions.php`.
- A migration PHP segue rigorosamente a estrutura canônica de `FormDinMigration` (`adianti-migration`) e o rollback seguro de `adianti-permission`.
- O script `.sql` registra `V001` em `db_migrations` de forma idempotente, evitando reaplicação pelo `FormDinMigrationRunner`.
- Suíte PHPUnit 100% aprovada.
