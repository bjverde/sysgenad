# ──────────────────────────────────────────────────────────────────────────────
# ATENÇÃO PARA IAs E DESENVOLVEDORES / CODING AGENTS & DEVELOPERS NOTE:
#
# CODIFICAÇÃO DO ARQUIVO: UTF-8 com BOM (UTF-8-SIG / UTF-8 with BOM).
#
# ESTE ARQUIVO DEVE SER SALVO OBRIGATORIAMENTE EM UTF-8 COM BOM.
# Caso seja salvo em UTF-8 sem BOM, o Windows PowerShell 5.1 irá ler o script em ANSI,
# corrompendo acentuações e emojis/ícones (como ⚠️, 🚀, 📁, 📂, 🔗, 💡, ✅),
# o que gera erros de exibição e sintaxe (ex: "A cadeia de caracteres não tem o terminador").
# TODAS AS IAs DEVEM PRESERVAR O ENCODING UTF-8 COM BOM AO EDITAR ESTE ARQUIVO.
# ──────────────────────────────────────────────────────────────────────────────

[CmdletBinding()]
param(
    [ValidateSet('auto', 'clone', 'zip')]
    [Alias('Method')]
    [string]$Modo = 'auto',

    [ValidateSet('', 'template', 'framework')]
    [Alias('AdiantiTipo')]
    [string]$Adianti = '',

    [switch]$comIA,

    [switch]$updateFD5
)

# Força o console a utilizar UTF-8 para exibir acentuação e ícones corretamente
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
$OutputEncoding = [System.Text.Encoding]::UTF8

$ErrorActionPreference = 'Stop'

# ──────────────────────────────────────────────
# CONFIGURAÇÕES E CONSTANTES
# ──────────────────────────────────────────────
$ProjectRoot = $PSScriptRoot
$TmpDir = Join-Path -Path $ProjectRoot -ChildPath 'tmp'
$MSG_EXEMPLO = ' Uso: .\montar-projeto.ps1 [-Modo auto|clone|zip] [-Adianti template|framework] [-comIA] [-updateFD5]'

# Ícones via codepoint Unicode (evita erro de parser no PowerShell 5.1 mesmo se o editor remover o BOM)
$IconRocket = [char]::ConvertFromUtf32(0x1F680)
$IconWarn   = "$([char]0x26A0)$([char]0xFE0F)"
$IconCheck  = [char]0x2705
$IconCross  = [char]0x274C
$IconFolder = [char]::ConvertFromUtf32(0x1F4C1)
$IconOpen   = [char]::ConvertFromUtf32(0x1F4C2)
$IconLink   = [char]::ConvertFromUtf32(0x1F517)
$IconBox    = [char]::ConvertFromUtf32(0x1F4E6)
$IconGear   = "$([char]0x2699)$([char]0xFE0F)"
$IconBot    = [char]::ConvertFromUtf32(0x1F916)
$IconBulb   = [char]::ConvertFromUtf32(0x1F4A1)
$IconChart  = [char]::ConvertFromUtf32(0x1F4CA)
$IconSync   = [char]::ConvertFromUtf32(0x1F504)
$IconTimer  = "$([char]0x23F1)$([char]0xFE0F)"

# ──────────────────────────────────────────────
# FUNÇÕES AUXILIARES
# ──────────────────────────────────────────────
function Write-Red    { param([string]$msg) Write-Host $msg -ForegroundColor Red }
function Write-Green  { param([string]$msg) Write-Host $msg -ForegroundColor Green }
function Write-Yellow { param([string]$msg) Write-Host $msg -ForegroundColor Yellow }
function Write-Cyan   { param([string]$msg) Write-Host $msg -ForegroundColor Cyan }

function Resolve-ExecutionMode {
    param(
        [Parameter(Mandatory)]
        [ValidateSet('auto', 'clone', 'zip')]
        [string]$RequestedMode
    )

    $HasGit = [bool](Get-Command git -ErrorAction SilentlyContinue)

    if ($RequestedMode -eq 'auto') {
        if ($HasGit) {
            return 'clone'
        }
        return 'zip'
    }

    if ($RequestedMode -eq 'clone' -and -not $HasGit) {
        Write-Red " $IconCross Git não encontrado no PATH. Instale o Git ou execute com `"-Modo zip`" (ou `"-Modo auto`")."
        Write-Host $MSG_EXEMPLO
        exit 1
    }

    return $RequestedMode
}

function Convert-GitIgnorePatternToRegex {
    param([string]$Pattern)

    $Anchored = $false
    if ($Pattern.StartsWith('/')) {
        $Anchored = $true
        $Pattern = $Pattern.Substring(1)
    } elseif ($Pattern.Contains('/')) {
        $Anchored = $true
    }

    $DirOnly = $Pattern.EndsWith('/')
    if ($DirOnly) {
        $Pattern = $Pattern.TrimEnd('/')
    }

    $Escaped = [regex]::Escape($Pattern)
    $Escaped = $Escaped -replace '\\\*\\\*\\/', '(.*/)?'
    $Escaped = $Escaped -replace '\\\*\\\*', '.*'
    $Escaped = $Escaped -replace '\\\*', '[^/]*'
    $Escaped = $Escaped -replace '\\\?', '[^/]'

    $Prefix = if ($Anchored) { '^' } else { '(^|.*/)' }
    $Suffix = if ($DirOnly) { '(/.*)?$' } else { '(/.*)?$' }

    return "$Prefix$Escaped$Suffix"
}

function Get-IgnoredRelativePathsFallback {
    param(
        [Parameter(Mandatory)]
        [string]$TargetDir,

        [Parameter(Mandatory)]
        [string[]]$RelativePaths
    )

    $IgnoredSet = New-Object 'System.Collections.Generic.HashSet[string]' ([System.StringComparer]::OrdinalIgnoreCase)
    $GitIgnorePath = Join-Path -Path $TargetDir -ChildPath '.gitignore'
    if (-not (Test-Path -LiteralPath $GitIgnorePath)) {
        return $IgnoredSet
    }

    $Rules = @()
    foreach ($RawLine in (Get-Content -LiteralPath $GitIgnorePath -Encoding UTF8)) {
        $Line = $RawLine.Trim()
        if ([string]::IsNullOrWhiteSpace($Line) -or $Line.StartsWith('#')) {
            continue
        }
        $Negated = $false
        if ($Line.StartsWith('!')) {
            $Negated = $true
            $Line = $Line.Substring(1)
        }
        $Rules += @{
            Negated = $Negated
            Regex   = (Convert-GitIgnorePatternToRegex -Pattern $Line)
        }
    }

    foreach ($RelPath in $RelativePaths) {
        $IsIgnored = $false
        foreach ($Rule in $Rules) {
            if ($RelPath -match $Rule.Regex) {
                $IsIgnored = -not $Rule.Negated
            }
        }
        if ($IsIgnored) {
            [void]$IgnoredSet.Add($RelPath)
        }
    }

    return $IgnoredSet
}

function Get-IgnoredRelativePaths {
    param(
        [Parameter(Mandatory)]
        [string]$TargetDir,

        [Parameter(Mandatory)]
        [string[]]$RelativePaths
    )

    $IgnoredSet = New-Object 'System.Collections.Generic.HashSet[string]' ([System.StringComparer]::OrdinalIgnoreCase)
    if ($RelativePaths.Count -eq 0) {
        return $IgnoredSet
    }

    $GitIgnorePath = Join-Path -Path $TargetDir -ChildPath '.gitignore'
    if (-not (Test-Path -LiteralPath $GitIgnorePath)) {
        return $IgnoredSet
    }

    $GitCmd = Get-Command git -ErrorAction SilentlyContinue
    if (-not $GitCmd) {
        return (Get-IgnoredRelativePathsFallback -TargetDir $TargetDir -RelativePaths $RelativePaths)
    }

    $Psi = New-Object System.Diagnostics.ProcessStartInfo
    $Psi.FileName = $GitCmd.Source
    $Psi.Arguments = "-C `"$TargetDir`" check-ignore --no-index --stdin -z"
    $Psi.UseShellExecute = $false
    $Psi.RedirectStandardInput = $true
    $Psi.RedirectStandardOutput = $true
    $Psi.RedirectStandardError = $true
    $Psi.StandardOutputEncoding = [System.Text.Encoding]::UTF8
    $Psi.CreateNoWindow = $true

    $Proc = [System.Diagnostics.Process]::Start($Psi)
    try {
        # Lê stdout e stderr de forma assíncrona antes de escrever no stdin para evitar deadlock no buffer do pipe
        $OutTask = $Proc.StandardOutput.ReadToEndAsync()
        $ErrTask = $Proc.StandardError.ReadToEndAsync()

        $Utf8NoBom = New-Object System.Text.UTF8Encoding($false)
        $Writer = New-Object System.IO.StreamWriter($Proc.StandardInput.BaseStream, $Utf8NoBom)
        foreach ($RelPath in $RelativePaths) {
            $Writer.Write($RelPath)
            $Writer.Write([char]0)
        }
        $Writer.Flush()
        $Writer.Close()

        $Stdout = $OutTask.GetAwaiter().GetResult()
        $null = $ErrTask.GetAwaiter().GetResult()
        $Proc.WaitForExit()

        # exit 0 = algum caminho ignorado; exit 1 = nenhum caminho ignorado
        if ($Proc.ExitCode -ne 0 -and $Proc.ExitCode -ne 1) {
            return (Get-IgnoredRelativePathsFallback -TargetDir $TargetDir -RelativePaths $RelativePaths)
        }

        foreach ($Entry in ($Stdout -split [char]0)) {
            if (-not [string]::IsNullOrEmpty($Entry)) {
                [void]$IgnoredSet.Add($Entry)
            }
        }
    } finally {
        $Proc.Dispose()
    }

    return $IgnoredSet
}

function Copy-DirectoryContent {
    param(
        [Parameter(Mandatory)]
        [string]$SourceDir,

        [Parameter(Mandatory)]
        [string]$TargetDir,

        [Parameter(Mandatory)]
        [ValidateSet('Replace', 'GitIgnore', 'PreserveExisting')]
        [string]$UpdatePolicy
    )

    if (-not [System.IO.Directory]::Exists($SourceDir)) {
        throw "Diretório de origem não encontrado: '$SourceDir'."
    }

    if ($UpdatePolicy -eq 'Replace' -and [System.IO.Directory]::Exists($TargetDir)) {
        Write-Yellow "   $IconSync Removendo versão anterior em '$TargetDir'..."
        Remove-Item -LiteralPath $TargetDir -Recurse -Force
    }

    [void][System.IO.Directory]::CreateDirectory($TargetDir)

    $SourceRootNorm = (Resolve-Path -LiteralPath $SourceDir).Path.TrimEnd('\', '/')
    $TargetRootNorm = (Resolve-Path -LiteralPath $TargetDir).Path.TrimEnd('\', '/')
    $PrefixLen = $SourceRootNorm.Length + 1

    # Enumeração rápida via .NET + List (evita concatenação O(N^2) de arrays no PowerShell)
    $AllFiles = New-Object 'System.Collections.Generic.List[string]'
    $RelUnixList = New-Object 'System.Collections.Generic.List[string]'

    foreach ($FullPath in [System.IO.Directory]::EnumerateFiles($SourceRootNorm, '*', [System.IO.SearchOption]::AllDirectories)) {
        $RelWin = $FullPath.Substring($PrefixLen)
        if ($RelWin -eq '.git' -or $RelWin.StartsWith('.git\') -or $RelWin.StartsWith('.git/') -or $RelWin.Contains('\.git\') -or $RelWin.Contains('/.git/')) {
            continue
        }
        [void]$AllFiles.Add($RelWin)
        if ($UpdatePolicy -eq 'GitIgnore') {
            [void]$RelUnixList.Add(($RelWin -replace '\\', '/'))
        }
    }

    $IgnoredSet = $null
    if ($UpdatePolicy -eq 'GitIgnore') {
        $IgnoredSet = Get-IgnoredRelativePaths -TargetDir $TargetRootNorm -RelativePaths $RelUnixList.ToArray()
    }

    $CreatedDirs = New-Object 'System.Collections.Generic.HashSet[string]' ([System.StringComparer]::OrdinalIgnoreCase)
    $CopiedNew = 0
    $UpdatedIgnored = 0
    $Preserved = 0

    for ($i = 0; $i -lt $AllFiles.Count; $i++) {
        $RelWin = $AllFiles[$i]
        $SrcPath = [System.IO.Path]::Combine($SourceRootNorm, $RelWin)
        $DestPath = [System.IO.Path]::Combine($TargetRootNorm, $RelWin)
        $DestDir = [System.IO.Path]::GetDirectoryName($DestPath)

        if ($CreatedDirs.Add($DestDir)) {
            if (-not [System.IO.Directory]::Exists($DestDir)) {
                [void][System.IO.Directory]::CreateDirectory($DestDir)
            }
        }

        $Exists = [System.IO.File]::Exists($DestPath)
        if ($UpdatePolicy -eq 'Replace') {
            [System.IO.File]::Copy($SrcPath, $DestPath, $true)
            $CopiedNew++
        } elseif ($UpdatePolicy -eq 'GitIgnore') {
            if (-not $Exists) {
                [System.IO.File]::Copy($SrcPath, $DestPath, $false)
                $CopiedNew++
            } elseif ($IgnoredSet.Contains($RelUnixList[$i])) {
                [System.IO.File]::Copy($SrcPath, $DestPath, $true)
                $UpdatedIgnored++
            } else {
                $Preserved++
            }
        } else {
            if (-not $Exists) {
                [System.IO.File]::Copy($SrcPath, $DestPath, $false)
                $CopiedNew++
            } else {
                $Preserved++
            }
        }
    }

    if ($UpdatePolicy -eq 'GitIgnore') {
        Write-Cyan "   $IconChart Novos: $CopiedNew | Atualizados (.gitignore): $UpdatedIgnored | Preservados: $Preserved"
    } elseif ($UpdatePolicy -eq 'Replace') {
        Write-Cyan "   $IconChart Arquivos instalados: $CopiedNew"
    } else {
        Write-Cyan "   $IconChart Novos: $CopiedNew | Preservados: $Preserved"
    }
}

function Resolve-RepoSourceDir {
    param(
        [Parameter(Mandatory)]
        [string]$RepoRootDir,

        [object]$SubPath = ''
    )

    if ($null -eq $SubPath) {
        return $RepoRootDir
    }

    $Candidates = @($SubPath) | Where-Object { -not [string]::IsNullOrWhiteSpace([string]$_) }
    if ($Candidates.Count -eq 0) {
        return $RepoRootDir
    }

    foreach ($Candidate in $Candidates) {
        $FullCandidate = Join-Path -Path $RepoRootDir -ChildPath ([string]$Candidate)
        if ([System.IO.Directory]::Exists($FullCandidate)) {
            return $FullCandidate
        }
    }

    $FirstPath = Join-Path -Path $RepoRootDir -ChildPath ([string]$Candidates[0])
    throw "Diretório de origem não encontrado: '$FirstPath'."
}

function Show-RepositoryVersion {
    param(
        [Parameter(Mandatory)]
        [string]$RepoName,

        [Parameter(Mandatory)]
        [string]$ProjectRoot
    )

    if ($RepoName -eq 'adianti-fork-template' -or $RepoName -eq 'adianti-fork-framework') {
        $VersionFile = Join-Path -Path $ProjectRoot -ChildPath 'system\lib\VERSION'
        if ([System.IO.File]::Exists($VersionFile)) {
            $AdiantiVersion = [System.IO.File]::ReadAllText($VersionFile, [System.Text.Encoding]::UTF8).Trim()
            if (-not [string]::IsNullOrWhiteSpace($AdiantiVersion)) {
                Write-Green "   $IconCheck Atualizado para a versão $AdiantiVersion"
            }
        }
        return
    }

    if ($RepoName -eq 'formDin5') {
        $HelperFile = Join-Path -Path $ProjectRoot -ChildPath 'system\app\lib\widget\FormDin5\helpers\FormDinHelper.class.php'
        if ([System.IO.File]::Exists($HelperFile)) {
            $Content = [System.IO.File]::ReadAllText($HelperFile, [System.Text.Encoding]::UTF8)
            if ($Content -match "const\s+FORMDIN_VERSION\s*=\s*['""]([^'""]+)['""]") {
                $FormDinVersion = $Matches[1]
                Write-Green "   $IconCheck Atualizado para a versão $FormDinVersion"
            }
        }
    }
}

function Expand-ZipFast {
    param(
        [Parameter(Mandatory)]
        [string]$ZipPath,

        [Parameter(Mandatory)]
        [string]$DestinationPath
    )

    Add-Type -AssemblyName System.IO.Compression.FileSystem
    [System.IO.Compression.ZipFile]::ExtractToDirectory($ZipPath, $DestinationPath)
}

function Install-RepoViaClone {
    param(
        [Parameter(Mandatory)]
        [string]$Name,

        [Parameter(Mandatory)]
        [string]$RepoUrl,

        [Parameter(Mandatory)]
        [string]$TargetDir,

        [Parameter(Mandatory)]
        [string]$TmpDir,

        [object]$SubPath = '',

        [Parameter(Mandatory)]
        [ValidateSet('Replace', 'GitIgnore', 'PreserveExisting')]
        [string]$UpdatePolicy
    )

    if (-not (Test-Path -LiteralPath $TmpDir)) {
        New-Item -ItemType Directory -Path $TmpDir -Force | Out-Null
    }

    $TempCloneDir = Join-Path -Path $TmpDir -ChildPath "$Name-clone"
    try {
        if (Test-Path -LiteralPath $TempCloneDir) {
            Remove-Item -LiteralPath $TempCloneDir -Recurse -Force
        }

        Write-Cyan "   $IconLink Clonando '$RepoUrl' (--depth 1) em área temporária..."
        git clone --depth 1 --single-branch $RepoUrl $TempCloneDir
        if ($LASTEXITCODE -ne 0) {
            throw "Falha ao clonar o repositório '$RepoUrl' (código $LASTEXITCODE)."
        }

        $SourceDir = Resolve-RepoSourceDir -RepoRootDir $TempCloneDir -SubPath $SubPath

        Write-Cyan "   $IconOpen Aplicando arquivos em '$TargetDir' (política: $UpdatePolicy)..."
        Copy-DirectoryContent -SourceDir $SourceDir -TargetDir $TargetDir -UpdatePolicy $UpdatePolicy

        Write-Green "   $IconCheck Repositório '$Name' montado com sucesso em '$TargetDir'."
    } finally {
        if (Test-Path -LiteralPath $TempCloneDir) {
            Remove-Item -LiteralPath $TempCloneDir -Recurse -Force -ErrorAction SilentlyContinue
        }
    }
}

function Install-RepoViaZip {
    param(
        [Parameter(Mandatory)]
        [string]$Name,

        [Parameter(Mandatory)]
        [string]$ZipUrl,

        [Parameter(Mandatory)]
        [string]$TargetDir,

        [Parameter(Mandatory)]
        [string]$TmpDir,

        [object]$SubPath = '',

        [Parameter(Mandatory)]
        [ValidateSet('Replace', 'GitIgnore', 'PreserveExisting')]
        [string]$UpdatePolicy
    )

    if (-not (Test-Path -LiteralPath $TmpDir)) {
        New-Item -ItemType Directory -Path $TmpDir -Force | Out-Null
    }

    $ZipPath = Join-Path -Path $TmpDir -ChildPath "$Name.zip"
    $ExtractDir = Join-Path -Path $TmpDir -ChildPath "$Name-extract"
    $PreviousProgressPreference = $ProgressPreference

    try {
        if (Test-Path -LiteralPath $ExtractDir) {
            Remove-Item -LiteralPath $ExtractDir -Recurse -Force
        }

        # Desativa barra de progresso do PowerShell 5.1 para evitar lentidão no Invoke-WebRequest
        $ProgressPreference = 'SilentlyContinue'
        Write-Cyan "   $IconLink Baixando ZIP de '$ZipUrl'..."
        Invoke-WebRequest -Uri $ZipUrl -OutFile $ZipPath -UseBasicParsing

        Write-Cyan "   $IconBox Descompactando '$ZipPath'..."
        Expand-ZipFast -ZipPath $ZipPath -DestinationPath $ExtractDir

        $ExtractedItems = @(Get-ChildItem -LiteralPath $ExtractDir -Force)
        $RepoRootDir = if ($ExtractedItems.Count -eq 1 -and $ExtractedItems[0].PSIsContainer) {
            $ExtractedItems[0].FullName
        } else {
            $ExtractDir
        }

        $SourceDir = Resolve-RepoSourceDir -RepoRootDir $RepoRootDir -SubPath $SubPath

        Write-Cyan "   $IconOpen Aplicando arquivos em '$TargetDir' (política: $UpdatePolicy)..."
        Copy-DirectoryContent -SourceDir $SourceDir -TargetDir $TargetDir -UpdatePolicy $UpdatePolicy

        Write-Green "   $IconCheck Repositório '$Name' montado via ZIP com sucesso em '$TargetDir'."
    } finally {
        $ProgressPreference = $PreviousProgressPreference
        if (Test-Path -LiteralPath $ExtractDir) {
            Remove-Item -LiteralPath $ExtractDir -Recurse -Force -ErrorAction SilentlyContinue
        }
        if (Test-Path -LiteralPath $ZipPath) {
            Remove-Item -LiteralPath $ZipPath -Force -ErrorAction SilentlyContinue
        }
    }
}

function Install-ProjectRepository {
    param(
        [Parameter(Mandatory)]
        [string]$Name,

        [Parameter(Mandatory)]
        [string]$RepoUrl,

        [Parameter(Mandatory)]
        [string]$ZipUrl,

        [Parameter(Mandatory)]
        [string]$TargetDir,

        [Parameter(Mandatory)]
        [string]$TmpDir,

        [object]$SubPath = '',

        [Parameter(Mandatory)]
        [ValidateSet('Replace', 'GitIgnore', 'PreserveExisting')]
        [string]$UpdatePolicy,

        [Parameter(Mandatory)]
        [ValidateSet('clone', 'zip')]
        [string]$ModoEfetivo,

        [int]$Step = 1,

        [int]$TotalSteps = 1
    )

    Write-Green " Etapa $Step/$TotalSteps - Montando: $Name"

    if ($ModoEfetivo -eq 'clone') {
        Install-RepoViaClone `
            -Name $Name `
            -RepoUrl $RepoUrl `
            -TargetDir $TargetDir `
            -TmpDir $TmpDir `
            -SubPath $SubPath `
            -UpdatePolicy $UpdatePolicy
        return
    }

    Install-RepoViaZip `
        -Name $Name `
        -ZipUrl $ZipUrl `
        -TargetDir $TargetDir `
        -TmpDir $TmpDir `
        -SubPath $SubPath `
        -UpdatePolicy $UpdatePolicy
}

# ──────────────────────────────────────────────
# LISTA DE REPOSITÓRIOS A MONTAR
# ──────────────────────────────────────────────
$ModoEfetivo = Resolve-ExecutionMode -RequestedMode $Modo
$Repositorios = @()

if ($comIA) {
    $Repositorios += @{
        Name         = 'skill-antigravity'
        RepoUrl      = 'https://github.com/bjverde/skill-antigravity.git'
        ZipUrl       = 'https://github.com/bjverde/skill-antigravity/archive/HEAD.zip'
        TargetDir    = Join-Path -Path $ProjectRoot -ChildPath '.agents'
        SubPath      = ''
        UpdatePolicy = 'Replace'
    }
}

if ($Adianti -eq 'framework') {
    $Repositorios += @{
        Name         = 'adianti-fork-framework'
        RepoUrl      = 'https://github.com/bjverde/adianti-fork-framework.git'
        ZipUrl       = 'https://github.com/bjverde/adianti-fork-framework/archive/HEAD.zip'
        TargetDir    = Join-Path -Path $ProjectRoot -ChildPath 'system'
        SubPath      = 'framework'
        UpdatePolicy = 'GitIgnore'
    }
} elseif ($Adianti -eq 'template') {
    $Repositorios += @{
        Name         = 'adianti-fork-template'
        RepoUrl      = 'https://github.com/bjverde/adianti-fork-template.git'
        ZipUrl       = 'https://github.com/bjverde/adianti-fork-template/archive/HEAD.zip'
        TargetDir    = Join-Path -Path $ProjectRoot -ChildPath 'system'
        SubPath      = 'template'
        UpdatePolicy = 'GitIgnore'
    }
}

if ($updateFD5) {
    $Repositorios += @{
        Name         = 'formDin5'
        RepoUrl      = 'https://github.com/bjverde/formDin5.git'
        ZipUrl       = 'https://github.com/bjverde/formDin5/archive/HEAD.zip'
        TargetDir    = Join-Path -Path $ProjectRoot -ChildPath 'system\app\lib\widget\FormDin5'
        SubPath      = 'FormDin5\lib\widget\FormDin5'
        UpdatePolicy = 'Replace'
    }
}

# ──────────────────────────────────────────────
# INÍCIO / APRESENTAÇÃO
# ──────────────────────────────────────────────
$TIME_INICIO = Get-Date

Clear-Host

Write-Host ''
Write-Green " $IconRocket Monta ambiente do projeto em Adianti"
Write-Host ''
Write-Yellow " $IconWarn  Aviso Inicial:"
if ($Repositorios.Count -eq 0) {
    Write-Yellow '    • É necessário informar o que deseja montar ou atualizar (-Adianti, -comIA e/ou -updateFD5).'
} else {
    if ($comIA) {
        Write-Yellow '    • A pasta .agents/ será apagada e atualizada com a versão mais recente.'
    }
    if ($updateFD5) {
        Write-Yellow '    • A pasta system/app/lib/widget/FormDin5/ será apagada e atualizada com a versão mais recente.'
    }
    if (-not [string]::IsNullOrWhiteSpace($Adianti)) {
        Write-Yellow '    • Na pasta system/, arquivos listados no system/.gitignore serão atualizados;'
        Write-Yellow '      arquivos fora do .gitignore (versionados) serão preservados.'
    }
}
Write-Host ''
Write-Yellow " $IconFolder Pasta Raiz                  : $ProjectRoot"
Write-Yellow " $IconGear  Modo (-Modo)                : $Modo (efetivo: $ModoEfetivo)"
if (-not [string]::IsNullOrWhiteSpace($Adianti)) {
    Write-Yellow " $IconBox Base Adianti (-Adianti)     : $Adianti (adianti-fork-$Adianti)"
} else {
    Write-Yellow " $IconBox Base Adianti (-Adianti)     : Não informado (use -Adianti template ou -Adianti framework)"
}
if ($comIA) {
    Write-Yellow " $IconBot Skills IA (-comIA)          : Sim (.agents será atualizada)"
} else {
    Write-Yellow " $IconBot Skills IA (-comIA)          : Não (use -comIA para incluir .agents)"
}
if ($updateFD5) {
    Write-Yellow " $IconBox FormDin5 (-updateFD5)       : Sim (system/app/lib/widget/FormDin5 será atualizada)"
} else {
    Write-Yellow " $IconBox FormDin5 (-updateFD5)       : Não (use -updateFD5 para atualizar FormDin5)"
}
Write-Yellow " $IconBox Etapas a executar           : $($Repositorios.Count)"
Write-Host ''
Write-Yellow " $IconBulb Dica de Parâmetros:"
Write-Yellow '    -Modo      : auto (padrão: clone se Git existir, senão zip), clone ou zip'
Write-Yellow '    -Adianti   : template (adianti-fork-template) ou framework (adianti-fork-framework) — sempre atualiza para a última versão'
Write-Yellow '    -comIA     : Inclui e atualiza a pasta .agents com as skills de IA (opcional)'
Write-Yellow '    -updateFD5 : Atualiza system/app/lib/widget/FormDin5 com o projeto formDin5 (opcional)'
Write-Host ''
Write-Host $MSG_EXEMPLO
Write-Host ''

if ($Repositorios.Count -eq 0) {
    Write-Yellow " $IconWarn  Nenhuma ação selecionada. Informe ao menos um parâmetro acima para executar."
    Write-Host ''
    exit 0
}

# ──────────────────────────────────────────────
# EXECUÇÃO DAS ETAPAS
# ──────────────────────────────────────────────
$TotalSteps = $Repositorios.Count
for ($i = 0; $i -lt $TotalSteps; $i++) {
    $Repo = $Repositorios[$i]
    Install-ProjectRepository `
        -Name $Repo.Name `
        -RepoUrl $Repo.RepoUrl `
        -ZipUrl $Repo.ZipUrl `
        -TargetDir $Repo.TargetDir `
        -TmpDir $TmpDir `
        -SubPath $Repo.SubPath `
        -UpdatePolicy $Repo.UpdatePolicy `
        -ModoEfetivo $ModoEfetivo `
        -Step ($i + 1) `
        -TotalSteps $TotalSteps
    Show-RepositoryVersion -RepoName $Repo.Name -ProjectRoot $ProjectRoot
    Write-Host ''
}

# ──────────────────────────────────────────────
# FIM
# ──────────────────────────────────────────────
$TIME_FIM = Get-Date
$TIME_SCRIPT = [int]($TIME_FIM - $TIME_INICIO).TotalSeconds

Write-Yellow " $IconTimer  O script levou $TIME_SCRIPT segundos para executar."
Write-Green  " $IconCheck Finalizado !!"
Write-Host ''
