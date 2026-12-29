# AGENTS.md

- `.agents/` — diretório onde ficam as skills dos agentes de IA.

## Idioma e Comunicação

- Responda preferencialmente em **português (pt-BR)**, de forma objetiva e clara.
- Mantenha comentários de código, mensagens de commit e documentação consistentes com o idioma do projeto.

## Boas Práticas e Convenções

- **Fins de linha:** siga o configurado em `.gitattributes` (`LF` para arquivos PHP, HTML, CSS, JS, SQL, JSON, XML, INI, MD, YAML, `.htaccess` e `.sh`; `CRLF` apenas para `.bat`, `.cmd` e `.ps1`).
- **Arquivos ignorados:** respeite o `.gitignore` da raiz e o `system/.gitignore` antes de sugerir ou adicionar arquivos versionados.
- **Alterações mínimas:** faça mudanças focadas no escopo solicitado, evitando refatorações desnecessárias em código não relacionado.
- **Preservação de documentação:** mantenha comentários e docblocks existentes que não façam parte da alteração solicitada.
- **Segurança:** nunca versione credenciais, tokens, senhas ou arquivos de configuração local sensíveis (`.env`).

## Scripts
- Scripts `.sh`, `.bat`, `.cmd` e documentos em UTF-8 sem BOM (o BOM quebra a linha `#!/usr/bin/env bash`). Pode usar acentos e ícones nas mensagens; os de sucesso, aviso e erro já vêm das funções da biblioteca.
- Scripts PowerShell (`.ps1`) devem ser salvos em **UTF-8 com BOM** (`UTF-8-SIG`) para compatibilidade com Windows PowerShell 5.1, evitando corrupção de acentuação e emojis/ícones.
- Em todo script (`.sh`, `.bat`, `.cmd`, `.ps1`) deve ter um cabeçalho informando a codificação exigida (UTF-8 sem BOM ou UTF-8 com BOM para `.ps1`).
- Final de linha sempre respeitar o arquivo `.gitattributes`.


## Arquivos
- Não use emojis ou caracteres especiais em nomes de arquivos


# Diretrizes de Ambiente e Testes

## Diretrizes sobre outro executaveis

### Permissão de Execução:
* É permitido executar comandos do Git no repositório (`git status`, `git diff`, `git log`, `git checkout`, `git branch`, `git branch`, etc.).
* É permitido executar comandos com PHP

## Configuração do PHP e Ferramentas

- **PHP Executável (CLI):** `D:\wamp64\bin\php\php8.5.0\php.exe`
- **PHPUnit Phar:** `D:\wamp64\bin\phpunit\phpunit-13.1.14.phar`
- **Diretório de Execução dos Testes:** `D:\wamp64\www\adiantiApp\sysgenad`

## Comandos para Execução de Testes

### Executar todos os testes:
```powershell
cd D:\wamp64\www\adiantiApp\sysgenad
& "D:\wamp64\bin\php\php8.5.0\php.exe" "D:\wamp64\bin\phpunit\phpunit-13.1.14.phar"
```

### Executar com cobertura de código (Code Coverage):
```powershell
cd D:\wamp64\www\adiantiApp\sysgenad
& "D:\wamp64\bin\php\php8.5.0\php.exe" -d xdebug.mode=coverage "D:\wamp64\bin\phpunit\phpunit-13.1.14.phar" --coverage-html app/tests/phpunit-reports/code-coverage --testdox-html app/tests/phpunit-reports/code-report.html
```
