# [Sprint 1] Fundação: Gerador de Permissões SQL, Modernização de Config/Log e Modo Adianti 8 (`TRecord`)

## 🎯 Contexto e Objetivo
Após o alinhamento do `TCreateModel.class.php` com o Adianti Framework 8, o scaffold gerado pelo SysGenAd ainda precisa de ajustes na camada de configuração e permissões para rodar imediatamente no **Adianti Template 8.7+** sem erros de permissão (*Permission denied*) ou configurações legadas.

Esta Sprint tem como foco construir a fundação do gerador moderno, reduzindo configurações manuais e geração desnecessária de código legado (`DAO`/`VO`).

## 🧠 Skills de Referência
- `adianti-permission` (`.agents/skills/adianti-permission/SKILL.md`)
- `adianti-log` (`.agents/skills/adianti-log/SKILL.md`)
- `adianti_persistence` (`.agents/skills/adianti_persistence/SKILL.md`)

---

## 📋 Escopo e Tarefas

### 1. Gerador de SQL de Permissões (`adianti-permission`)
- [ ] Criar a classe `TCreatePermissionSql.class.php` em `system/app/control/sysgen/controllers/`.
- [ ] Gerar script SQL (ex.: `app/database/permissions_sysgen.sql`) contendo comandos `INSERT` idempotentes em `system_program` para cada tela gerada (`<Classe>FormList`, `<Classe>Form`).
- [ ] Gerar vínculos automáticos em `system_group_program` para o grupo Administrador (`system_group_id = 1`).
- [ ] Integrar a chamada no fluxo de geração em `TGeneratorHelper.class.php` e exibir resumo na tela `Gen04.class.php`.

### 2. Modernização de `TCreateConstants.class.php` e `TCreateConfigDataBase.class.php` (`adianti-log` e `adianti_persistence`)
- [ ] Atualizar `TCreateConstants.class.php` para suportar `app/config/application.php` (padrão recomendado no Adianti 8 em vez de `application.ini`).
- [ ] Gerar `seed` aleatório seguro (`bin2hex(random_bytes(16))`) em vez de deixar vazio.
- [ ] Remover a referência hardcoded `logo-link-class = 'index.php?class=Gen00'` (substituindo por tela inicial do sistema gerado, ex.: `WelcomeView`).
- [ ] Incluir chaves comentadas para `request_log` e `public_classes` conforme as skills `adianti-log` e `adianti-permission`.
- [ ] Atualizar `TCreateConfigDataBase.class.php` para incluir `'char' => 'utf8mb4'` e `'zone' => 'America/Sao_Paulo'`.
- [ ] Deixar `'slog' => 'SystemSqlLogService'` comentado por padrão (ou gerar template de `app/config/log.php` junto) para evitar erro quando o banco `'log'` ainda não estiver criado.

### 3. Modo Adianti 8 (`TRecord`) vs. Legado (`DAO`/`VO`/`Controller`) (`adianti_persistence`)
- [ ] Adicionar opção de configuração na tela `Gen00.class.php` permitindo escolher entre:
  - **Adianti 8 (`TRecord`):** gera apenas `Model` (`TRecord`) + telas;
  - **FormDin5 + DAO/VO (Legado):** mantém geração de `DAO`, `VO` e `Controller`.
- [ ] Respeitar a escolha em `TGeneratorHelper::createFilesFormControllerModelFromTable()`.

### 4. Testes Automatizados
- [ ] Criar `TCreatePermissionSqlTest.php` em `system/app/tests/control/controllers/`.
- [ ] Atualizar `TCreateConstantsTest.php` e `TCreateConfigDataBaseTest.php`.
- [ ] Executar toda a suíte PHPUnit sem regressões.

---

## ✅ Critérios de Aceitação
- O scaffold gera o SQL pronto para liberar todas as telas criadas no Adianti Template (`system_program` e `system_group_program`).
- Os arquivos de configuração gerados seguem os padrões das skills `adianti_persistence` e `adianti-log`, sem referências internas do SysGen (`Gen00`).
- É possível gerar projetos no modo Adianti 8 puro (`TRecord`) sem criar `DAO`/`VO`/`Controller` desnecessários.
- Suíte PHPUnit 100% aprovada.
