# SysGenAd en
:elephant: SysGenAd is crud scaffolding. Generates PHP code using Adianti FrameWork

**Write less, do more. But "Talk is Cheap. Show me the Code"!** 

The system generator reads a database and generates a CRUD system.

*unfortunately the documentation in English is not complete. The first language is Brazilian Portuguese. Translations are made as soon as possible.*

![Esquema do SysGen](https://raw.githubusercontent.com/bjverde/sysgen/master/images/2-code-gen-database-first.png)

## Works Database
* SqLite
* MySQL
* Ms Sql Server
* PostgreSQL

## Quick Setup (`montar-projeto`)
Use the setup script according to your OS to download/update Adianti (`template` or `framework`), FormDin5, and optional AI skills (`.agents`):

* **Windows (PowerShell):**
  ```powershell
  .\montar-projeto.ps1 -Adianti template -updateFD5 -comIA
  ```
* **Linux / macOS / WSL / Git Bash:**
  ```bash
  chmod +x montar-projeto.sh
  ./montar-projeto.sh --adianti template --updateFD5 --comIA
  ```

---

# SysGenAd pt-br

:elephant: SysGenAd é um sistema gerador sistemas, criando toda estrutura inicial de CRUDs e Menus. Gerando código PHP com Adianti FrameWork e/ou com [FormDin5](https://github.com/bjverde/formDin5). 

**Escreve menos, faça mais. Mas "Falar é fácil. Me mostre o código"!** 

O gerador de sistemas lê um banco de dados, pega os meta dados e gera os menus, crud, consulta para views e telas para procedures. Usando PHP com Adianti FrameWork e [FormDin5](https://github.com/bjverde/formDin5)

![Esquema do SysGen](https://raw.githubusercontent.com/bjverde/sysgen/master/images/2-code-gen-database-first.png)

## Funciona com os bancos
* SqLite
* MySQL
* Ms Sql Server
* PostgreSQL

## Montando e Atualizando o Ambiente (`montar-projeto`)

O projeto disponibiliza scripts automatizados para baixar e atualizar o **Adianti** (`template` ou `framework`), o **FormDin5** (`system/app/lib/widget/FormDin5`) e, opcionalmente, as **skills de IA** (`.agents`). Escolha o script conforme o seu sistema operacional:

### Windows (PowerShell)

Use o script [`montar-projeto.ps1`](montar-projeto.ps1):

```powershell
# Montagem completa (Adianti Template + FormDin5 + Skills de IA)
.\montar-projeto.ps1 -Adianti template -updateFD5 -comIA

# Apenas atualizar o Adianti Framework usando download via ZIP (sem Git)
.\montar-projeto.ps1 -Modo zip -Adianti framework

# Apenas atualizar o FormDin5
.\montar-projeto.ps1 -updateFD5
```

> **Dica (Windows):** caso o PowerShell bloqueie a execução de scripts locais, execute com:
> `powershell -ExecutionPolicy Bypass -File .\montar-projeto.ps1 -Adianti template -updateFD5`

### Linux / macOS / WSL / Git Bash

Use o script [`montar-projeto.sh`](montar-projeto.sh):

```bash
# Conceda permissão de execução (apenas na primeira vez)
chmod +x montar-projeto.sh

# Montagem completa (Adianti Template + FormDin5 + Skills de IA)
./montar-projeto.sh --adianti template --updateFD5 --comIA

# Apenas atualizar o Adianti Framework usando download via ZIP (sem Git)
./montar-projeto.sh --modo zip --adianti framework

# Apenas atualizar o FormDin5
./montar-projeto.sh --updateFD5

# Exibir ajuda completa
./montar-projeto.sh --help
```

### Tabela de Parâmetros

| Finalidade | Windows (`montar-projeto.ps1`) | Linux / macOS (`montar-projeto.sh`) | Descrição |
| :--- | :--- | :--- | :--- |
| **Modo de obtenção** | `-Modo auto\|clone\|zip` | `-m, --modo auto\|clone\|zip` | `auto` (padrão: usa `git clone` se disponível, senão `zip`), `clone` ou `zip` |
| **Base Adianti** | `-Adianti template\|framework` | `-a, --adianti template\|framework` | Baixa/atualiza o `adianti-fork-template` ou `adianti-fork-framework` para a última versão |
| **Atualizar FormDin5** | `-updateFD5` | `--updateFD5` / `--update-fd5` | Atualiza `system/app/lib/widget/FormDin5` com a versão mais recente do FormDin5 |
| **Skills de IA** | `-comIA` | `--comIA` / `--com-ia` | Inclui e atualiza a pasta `.agents` com as skills de IA (opcional) |
| **Ajuda** | *(executar sem parâmetros)* | `-h, --help` | Exibe os parâmetros disponíveis e exemplos de uso |

# Videos Sobre
Abaixo um o funcionamento do SysGenAd e o FormDin5
[![http://img.youtube.com/vi/rlVLS7A_bD8/0.jpg](http://img.youtube.com/vi/rlVLS7A_bD8/0.jpg)](http://www.youtube.com/watch?v=rlVLS7A_bD8 "SysGenAd, um gerador de código para o Adianti 7.2 com FormDin5")



## Ferramentas semelhantes
* SysGen para o ForDin4 - https://github.com/bjverde/sysgen
* ScriptCase - https://www.scriptcase.com.br/
* phpGrid - https://phpgrid.com/php-crud/
* PHP Grid FrameWork - https://www.phpgrid.org/demo-center/
* http://phreeze.com/
* http://www.hkvstore.com/phpmaker/
* https://github.com/nette/php-generator
* https://www.grocerycrud.com/
* https://www.keycdn.com/blog/php-code-generator/
* https://labs.sogeti.com/top-10-post-code-generation-can-simple-pragmatic/
* http://www.telosys.org/index.html
* PHPRunner - https://xlinesoft.com/phprunner
