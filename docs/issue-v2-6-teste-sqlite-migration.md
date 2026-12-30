# [Test] Teste de Integração em SQLite In-Memory para `TCreateMigration` (`V002CreateInitialSchema`)

## 🎯 Contexto e Objetivo
Atualmente, `GeneratedCodeIntegrityTest.php` já valida:
1. A sintaxe PHP (`php -l`) de todos os geradores do SysGenAd (incluindo `TCreateMigration`);
2. A execução real e idempotente de `permissions_sysgen.sql` em SQLite in-memory via PDO.

Porém, a migration PHP gerada por `TCreateMigration.class.php` (`V002CreateInitialSchema.php`) ainda é verificada apenas por asserções de string e lint (`php -l`), sem executar de fato o DDL (`CREATE TABLE IF NOT EXISTS ...`) e o controle de versão (`db_migrations`) contra um banco real.

Esta issue adiciona um teste de integração executando a classe gerada por `TCreateMigration` contra um banco **SQLite in-memory (`sqlite::memory:`)**, comprovando que o SQL produzido é executável sem erros e que o ciclo `up()` / `down()` + registro em `db_migrations` é realmente idempotente.

## 🧠 Skills de Referência
- `adianti-migration` (`.agents/skills/adianti-migration/SKILL.md`)

---

## 📋 Escopo e Tarefas

### 1. Execução Real de `V002CreateInitialSchema` em SQLite In-Memory (`GeneratedCodeIntegrityTest.php`)
- [x] Instanciar `TCreateMigration`, adicionar múltiplas tabelas de exemplo (com PK, `varchar`, `int`, `decimal`, `date`, `datetime`, `boolean` e colunas `NOT NULL`) e gerar o código PHP da classe `V002CreateInitialSchema`.
- [x] Carregar a classe gerada em tempo de teste (via arquivo temporário ou `eval`/classe stub de `FormDinMigration` conectada a uma instância `PDO('sqlite::memory:')`).
- [x] Executar `up()` uma primeira vez e verificar via `sqlite_master` que todas as tabelas foram criadas corretamente no SQLite.
- [x] Registrar a execução em `db_migrations` (validando idempotência ao rodar 2x sem duplicar registro nem gerar erro de tabela já existente).
- [x] Executar `down()` e verificar que as tabelas criadas são removidas com segurança na ordem esperada.

### 2. Ajustes de Compatibilidade DDL (se identificados pelo teste)
- [x] Caso a execução real em SQLite revele alguma incompatibilidade sintática no DDL gerado por `TCreateMigration.class.php`, corrigir o gerador garantindo compatibilidade multi-SGBD (`SQLite`, `MySQL`, `PostgreSQL`, `SQL Server`).

### 3. Validação Contínua
- [x] Executar toda a suíte PHPUnit sem regressões.

---

## ✅ Critérios de Aceitação
- O teste executa de fato os comandos `CREATE TABLE` gerados por `TCreateMigration` em SQLite in-memory sem erros de SQL.
- Rodar o fluxo `up()` + registro em `db_migrations` duas vezes comprova idempotência (sem erro de tabela duplicada e exatamente 1 registro `V002` em `db_migrations`).
- O método `down()` remove as tabelas criadas sem erros.
- Suíte PHPUnit 100% aprovada.
