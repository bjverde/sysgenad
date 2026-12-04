#!/usr/bin/env bash
# ──────────────────────────────────────────────────────────────────────────────
# ATENÇÃO PARA IAs E DESENVOLVEDORES / CODING AGENTS & DEVELOPERS NOTE:
#
# CODIFICAÇÃO DO ARQUIVO: UTF-8 sem BOM (UTF-8 without BOM) e fim de linha LF.
#
# ESTE ARQUIVO DEVE SER SALVO OBRIGATORIAMENTE EM UTF-8 SEM BOM E LF.
# O BOM quebra a linha shebang (#!/usr/bin/env bash) no Linux/macOS/WSL/Git Bash.
# TODAS AS IAs DEVEM PRESERVAR O ENCODING UTF-8 SEM BOM E LF AO EDITAR ESTE ARQUIVO.
# ──────────────────────────────────────────────────────────────────────────────

set -euo pipefail

# ──────────────────────────────────────────────
# PARÂMETROS E CONFIGURAÇÕES
# ──────────────────────────────────────────────
MODO="auto"
ADIANTI=""
COM_IA=false
UPDATE_FD5=false

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$SCRIPT_DIR"
TMP_DIR="$PROJECT_ROOT/tmp"
MSG_EXEMPLO=" Uso: ./montar-projeto.sh [--modo auto|clone|zip] [--adianti template|framework] [--comIA] [--updateFD5]"

# Cores ANSI
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[0;33m'
CYAN='\033[0;36m'
NC='\033[0m'

write_red()    { printf '%b%s%b\n' "$RED" "$1" "$NC"; }
write_green()  { printf '%b%s%b\n' "$GREEN" "$1" "$NC"; }
write_yellow() { printf '%b%s%b\n' "$YELLOW" "$1" "$NC"; }
write_cyan()   { printf '%b%s%b\n' "$CYAN" "$1" "$NC"; }

show_help() {
    cat <<EOF
🚀 Monta ambiente do projeto em Adianti

$MSG_EXEMPLO

Opções:
  -m, --modo <auto|clone|zip>         Define o modo de obtenção (padrão: auto)
  -a, --adianti <template|framework>  Base Adianti (sempre atualiza para a última versão)
      --comIA, --com-ia               Inclui e atualiza a pasta .agents com as skills de IA
      --updateFD5, --update-fd5       Atualiza system/app/lib/widget/FormDin5 com o projeto formDin5
  -h, --help                          Exibe esta ajuda
EOF
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        -m|--modo)
            if [[ $# -lt 2 ]]; then
                write_red " ❌ Erro: o parâmetro '$1' exige um valor (auto, clone ou zip)."
                echo "$MSG_EXEMPLO"
                exit 1
            fi
            MODO="$2"
            shift 2
            ;;
        --modo=*)
            MODO="${1#*=}"
            shift
            ;;
        -a|--adianti)
            if [[ $# -lt 2 ]]; then
                write_red " ❌ Erro: o parâmetro '$1' exige um valor (template ou framework)."
                echo "$MSG_EXEMPLO"
                exit 1
            fi
            ADIANTI="$2"
            shift 2
            ;;
        --adianti=*)
            ADIANTI="${1#*=}"
            shift
            ;;
        --comIA|--com-ia)
            COM_IA=true
            shift
            ;;
        --updateFD5|--update-fd5)
            UPDATE_FD5=true
            shift
            ;;
        -h|--help)
            show_help
            exit 0
            ;;
        *)
            write_red " ❌ Parâmetro desconhecido: '$1'"
            echo "$MSG_EXEMPLO"
            exit 1
            ;;
    esac
done

case "$MODO" in
    auto|clone|zip) ;;
    *)
        write_red " ❌ Modo inválido: '$MODO'. Use: auto, clone ou zip."
        echo "$MSG_EXEMPLO"
        exit 1
        ;;
esac

case "$ADIANTI" in
    ""|template|framework) ;;
    *)
        write_red " ❌ Valor inválido para --adianti: '$ADIANTI'. Use: template ou framework."
        echo "$MSG_EXEMPLO"
        exit 1
        ;;
esac

# ──────────────────────────────────────────────
# FUNÇÕES AUXILIARES
# ──────────────────────────────────────────────
resolve_execution_mode() {
    local requested="$1"
    local has_git=false
    if command -v git >/dev/null 2>&1; then
        has_git=true
    fi

    if [[ "$requested" == "auto" ]]; then
        if [[ "$has_git" == true ]]; then
            echo "clone"
        else
            echo "zip"
        fi
        return
    fi

    if [[ "$requested" == "clone" && "$has_git" == false ]]; then
        write_red ' ❌ Git não encontrado no PATH. Instale o Git ou execute com "--modo zip" (ou "--modo auto").'
        echo "$MSG_EXEMPLO"
        exit 1
    fi

    echo "$requested"
}

download_file() {
    local url="$1"
    local dest="$2"

    if command -v curl >/dev/null 2>&1; then
        curl -fsSL "$url" -o "$dest"
    elif command -v wget >/dev/null 2>&1; then
        wget -qO "$dest" "$url"
    else
        write_red " ❌ Nem 'curl' nem 'wget' foram encontrados para baixar '$url'."
        exit 1
    fi
}

extract_zip() {
    local zip_path="$1"
    local dest_dir="$2"

    mkdir -p "$dest_dir"
    if command -v unzip >/dev/null 2>&1; then
        unzip -q -o "$zip_path" -d "$dest_dir"
    elif command -v python3 >/dev/null 2>&1; then
        python3 -m zipfile -e "$zip_path" "$dest_dir"
    else
        write_red " ❌ Nem 'unzip' nem 'python3' foram encontrados para descompactar '$zip_path'."
        exit 1
    fi
}

# Carrega caminhos ignorados no array associativo IGNORED_MAP
declare -A IGNORED_MAP=()

load_ignored_paths_fallback() {
    local target_dir="$1"
    local gitignore_file="$target_dir/.gitignore"
    shift
    local rel_paths=("$@")

    IGNORED_MAP=()
    [[ -f "$gitignore_file" ]] || return 0

    local -a rules_negated=()
    local -a rules_pattern=()
    local line negated

    while IFS= read -r line || [[ -n "$line" ]]; do
        line="${line%$'\r'}"
        line="${line#"${line%%[![:space:]]*}"}"
        line="${line%"${line##*[![:space:]]}"}"
        [[ -z "$line" || "${line:0:1}" == "#" ]] && continue

        negated=false
        if [[ "${line:0:1}" == "!" ]]; then
            negated=true
            line="${line:1}"
        fi
        rules_negated+=("$negated")
        rules_pattern+=("$line")
    done < "$gitignore_file"

    local rel i pat neg is_ignored anchored
    for rel in "${rel_paths[@]}"; do
        is_ignored=false
        for ((i = 0; i < ${#rules_pattern[@]}; i++)); do
            pat="${rules_pattern[$i]}"
            neg="${rules_negated[$i]}"
            anchored=false
            if [[ "${pat:0:1}" == "/" ]]; then
                anchored=true
                pat="${pat:1}"
            elif [[ "$pat" == *"/"* ]]; then
                anchored=true
            fi
            pat="${pat%/}"

            if [[ "$anchored" == true ]]; then
                # shellcheck disable=SC2053
                if [[ "$rel" == $pat || "$rel" == $pat/* ]]; then
                    if [[ "$neg" == true ]]; then is_ignored=false; else is_ignored=true; fi
                fi
            else
                # shellcheck disable=SC2053
                if [[ "$rel" == $pat || "$rel" == */$pat || "$rel" == $pat/* || "$rel" == */$pat/* ]]; then
                    if [[ "$neg" == true ]]; then is_ignored=false; else is_ignored=true; fi
                fi
            fi
        done
        if [[ "$is_ignored" == true ]]; then
            IGNORED_MAP["$rel"]=1
        fi
    done
}

load_ignored_paths() {
    local target_dir="$1"
    shift
    local rel_paths=("$@")

    IGNORED_MAP=()
    [[ ${#rel_paths[@]} -eq 0 ]] && return 0
    [[ -f "$target_dir/.gitignore" ]] || return 0

    if ! command -v git >/dev/null 2>&1; then
        load_ignored_paths_fallback "$target_dir" "${rel_paths[@]}"
        return 0
    fi

    local ignored_entry
    while IFS= read -r -d '' ignored_entry; do
        [[ -n "$ignored_entry" ]] && IGNORED_MAP["$ignored_entry"]=1
    done < <(printf '%s\0' "${rel_paths[@]}" | git -C "$target_dir" check-ignore --no-index --stdin -z 2>/dev/null || true)
}

copy_directory_content() {
    local source_dir="$1"
    local target_dir="$2"
    local update_policy="$3"

    if [[ ! -d "$source_dir" ]]; then
        write_red " ❌ Diretório de origem não encontrado: '$source_dir'."
        exit 1
    fi

    if [[ "$update_policy" == "Replace" && -d "$target_dir" ]]; then
        write_yellow "   🔄 Removendo versão anterior em '$target_dir'..."
        rm -rf "$target_dir"
    fi

    mkdir -p "$target_dir"

    local -a rel_files=()
    local abs_source
    abs_source="$(cd "$source_dir" && pwd)"

    while IFS= read -r -d '' file; do
        rel_files+=("${file#./}")
    done < <(cd "$abs_source" && find . -type f -not -path './.git/*' -not -path './.git' -print0)

    if [[ "$update_policy" == "GitIgnore" && ${#rel_files[@]} -gt 0 ]]; then
        load_ignored_paths "$target_dir" "${rel_files[@]}"
    fi

    local copied_new=0
    local updated_ignored=0
    local preserved=0
    local rel src_path dest_path dest_dir

    for rel in "${rel_files[@]}"; do
        src_path="$abs_source/$rel"
        dest_path="$target_dir/$rel"
        dest_dir="$(dirname "$dest_path")"
        [[ -d "$dest_dir" ]] || mkdir -p "$dest_dir"

        if [[ "$update_policy" == "Replace" ]]; then
            cp -f "$src_path" "$dest_path"
            copied_new=$((copied_new + 1))
        elif [[ "$update_policy" == "GitIgnore" ]]; then
            if [[ ! -e "$dest_path" ]]; then
                cp "$src_path" "$dest_path"
                copied_new=$((copied_new + 1))
            elif [[ -n "${IGNORED_MAP[$rel]:-}" ]]; then
                cp -f "$src_path" "$dest_path"
                updated_ignored=$((updated_ignored + 1))
            else
                preserved=$((preserved + 1))
            fi
        else
            if [[ ! -e "$dest_path" ]]; then
                cp "$src_path" "$dest_path"
                copied_new=$((copied_new + 1))
            else
                preserved=$((preserved + 1))
            fi
        fi
    done

    if [[ "$update_policy" == "GitIgnore" ]]; then
        write_cyan "   📊 Novos: $copied_new | Atualizados (.gitignore): $updated_ignored | Preservados: $preserved"
    elif [[ "$update_policy" == "Replace" ]]; then
        write_cyan "   📊 Arquivos instalados: $copied_new"
    else
        write_cyan "   📊 Novos: $copied_new | Preservados: $preserved"
    fi
}

show_repository_version() {
    local repo_name="$1"

    if [[ "$repo_name" == "adianti-fork-template" || "$repo_name" == "adianti-fork-framework" ]]; then
        local version_file="$PROJECT_ROOT/system/lib/VERSION"
        if [[ -f "$version_file" ]]; then
            local adianti_version
            adianti_version="$(tr -d '[:space:]' < "$version_file")"
            if [[ -n "$adianti_version" ]]; then
                write_green "   ✅ Atualizado para a versão $adianti_version"
            fi
        fi
        return
    fi

    if [[ "$repo_name" == "formDin5" ]]; then
        local helper_file="$PROJECT_ROOT/system/app/lib/widget/FormDin5/helpers/FormDinHelper.class.php"
        if [[ -f "$helper_file" ]]; then
            local formdin_version
            formdin_version="$(sed -nE "s/.*const[[:space:]]+FORMDIN_VERSION[[:space:]]*=[[:space:]]*['\"]([^'\"]+)['\"].*/\1/p" "$helper_file" | head -n 1)"
            if [[ -n "$formdin_version" ]]; then
                write_green "   ✅ Atualizado para a versão $formdin_version"
            fi
        fi
    fi
}

install_repo_via_clone() {
    local name="$1"
    local repo_url="$2"
    local target_dir="$3"
    local sub_path="$4"
    local update_policy="$5"

    mkdir -p "$TMP_DIR"
    local temp_clone_dir="$TMP_DIR/${name}-clone"
    rm -rf "$temp_clone_dir"

    write_cyan "   🔗 Clonando '$repo_url' (--depth 1) em área temporária..."
    git clone --depth 1 --single-branch "$repo_url" "$temp_clone_dir"

    local source_dir="$temp_clone_dir"
    if [[ -n "$sub_path" ]]; then
        source_dir="$temp_clone_dir/$sub_path"
    fi

    write_cyan "   📂 Aplicando arquivos em '$target_dir' (política: $update_policy)..."
    copy_directory_content "$source_dir" "$target_dir" "$update_policy"

    rm -rf "$temp_clone_dir"
    write_green "   ✅ Repositório '$name' montado com sucesso em '$target_dir'."
}

install_repo_via_zip() {
    local name="$1"
    local zip_url="$2"
    local target_dir="$3"
    local sub_path="$4"
    local update_policy="$5"

    mkdir -p "$TMP_DIR"
    local zip_path="$TMP_DIR/${name}.zip"
    local extract_dir="$TMP_DIR/${name}-extract"
    rm -rf "$extract_dir" "$zip_path"

    write_cyan "   🔗 Baixando ZIP de '$zip_url'..."
    download_file "$zip_url" "$zip_path"

    write_cyan "   📦 Descompactando '$zip_path'..."
    extract_zip "$zip_path" "$extract_dir"

    local repo_root_dir="$extract_dir"
    local -a top_items=()
    while IFS= read -r -d '' entry; do
        top_items+=("$entry")
    done < <(find "$extract_dir" -mindepth 1 -maxdepth 1 -print0)

    if [[ ${#top_items[@]} -eq 1 && -d "${top_items[0]}" ]]; then
        repo_root_dir="${top_items[0]}"
    fi

    local source_dir="$repo_root_dir"
    if [[ -n "$sub_path" ]]; then
        source_dir="$repo_root_dir/$sub_path"
    fi

    write_cyan "   📂 Aplicando arquivos em '$target_dir' (política: $update_policy)..."
    copy_directory_content "$source_dir" "$target_dir" "$update_policy"

    rm -rf "$extract_dir" "$zip_path"
    write_green "   ✅ Repositório '$name' montado via ZIP com sucesso em '$target_dir'."
}

install_project_repository() {
    local name="$1"
    local repo_url="$2"
    local zip_url="$3"
    local target_dir="$4"
    local sub_path="$5"
    local update_policy="$6"
    local modo_efetivo="$7"
    local step="$8"
    local total_steps="$9"

    write_green " Etapa $step/$total_steps - Montando: $name"

    if [[ "$modo_efetivo" == "clone" ]]; then
        install_repo_via_clone "$name" "$repo_url" "$target_dir" "$sub_path" "$update_policy"
    else
        install_repo_via_zip "$name" "$zip_url" "$target_dir" "$sub_path" "$update_policy"
    fi
}

# ──────────────────────────────────────────────
# LISTA DE REPOSITÓRIOS A MONTAR
# ──────────────────────────────────────────────
MODO_EFETIVO="$(resolve_execution_mode "$MODO")"

declare -a REPO_NAMES=()
declare -a REPO_URLS=()
declare -a REPO_ZIPS=()
declare -a REPO_TARGETS=()
declare -a REPO_SUBPATHS=()
declare -a REPO_POLICIES=()

if [[ "$COM_IA" == true ]]; then
    REPO_NAMES+=("skill-antigravity")
    REPO_URLS+=("https://github.com/bjverde/skill-antigravity.git")
    REPO_ZIPS+=("https://github.com/bjverde/skill-antigravity/archive/HEAD.zip")
    REPO_TARGETS+=("$PROJECT_ROOT/.agents")
    REPO_SUBPATHS+=("")
    REPO_POLICIES+=("Replace")
fi

if [[ "$ADIANTI" == "framework" ]]; then
    REPO_NAMES+=("adianti-fork-framework")
    REPO_URLS+=("https://github.com/bjverde/adianti-fork-framework.git")
    REPO_ZIPS+=("https://github.com/bjverde/adianti-fork-framework/archive/HEAD.zip")
    REPO_TARGETS+=("$PROJECT_ROOT/system")
    REPO_SUBPATHS+=("framework")
    REPO_POLICIES+=("GitIgnore")
elif [[ "$ADIANTI" == "template" ]]; then
    REPO_NAMES+=("adianti-fork-template")
    REPO_URLS+=("https://github.com/bjverde/adianti-fork-template.git")
    REPO_ZIPS+=("https://github.com/bjverde/adianti-fork-template/archive/HEAD.zip")
    REPO_TARGETS+=("$PROJECT_ROOT/system")
    REPO_SUBPATHS+=("template")
    REPO_POLICIES+=("GitIgnore")
fi

if [[ "$UPDATE_FD5" == true ]]; then
    REPO_NAMES+=("formDin5")
    REPO_URLS+=("https://github.com/bjverde/formDin5.git")
    REPO_ZIPS+=("https://github.com/bjverde/formDin5/archive/HEAD.zip")
    REPO_TARGETS+=("$PROJECT_ROOT/system/app/lib/widget/FormDin5")
    REPO_SUBPATHS+=("FormDin5/lib/widget/FormDin5")
    REPO_POLICIES+=("Replace")
fi

# ──────────────────────────────────────────────
# INÍCIO / APRESENTAÇÃO
# ──────────────────────────────────────────────
SECONDS=0
if [[ -t 1 ]]; then
    clear || true
fi

echo ""
write_green " 🚀 Monta ambiente do projeto em Adianti"
echo ""
write_yellow " ⚠️  Aviso Inicial:"
if [[ ${#REPO_NAMES[@]} -eq 0 ]]; then
    write_yellow "    • É necessário informar o que deseja montar ou atualizar (--adianti, --comIA e/ou --updateFD5)."
else
    if [[ "$COM_IA" == true ]]; then
        write_yellow "    • A pasta .agents/ será apagada e atualizada com a versão mais recente."
    fi
    if [[ "$UPDATE_FD5" == true ]]; then
        write_yellow "    • A pasta system/app/lib/widget/FormDin5/ será apagada e atualizada com a versão mais recente."
    fi
    if [[ -n "$ADIANTI" ]]; then
        write_yellow "    • Na pasta system/, arquivos listados no system/.gitignore serão atualizados;"
        write_yellow "      arquivos fora do .gitignore (versionados) serão preservados."
    fi
fi
echo ""
write_yellow " 📁 Pasta Raiz                  : $PROJECT_ROOT"
write_yellow " ⚙️  Modo (--modo)               : $MODO (efetivo: $MODO_EFETIVO)"
if [[ -n "$ADIANTI" ]]; then
    write_yellow " 📦 Base Adianti (--adianti)    : $ADIANTI (adianti-fork-$ADIANTI)"
else
    write_yellow " 📦 Base Adianti (--adianti)    : Não informado (use --adianti template ou --adianti framework)"
fi
if [[ "$COM_IA" == true ]]; then
    write_yellow " 🤖 Skills IA (--comIA)         : Sim (.agents será atualizada)"
else
    write_yellow " 🤖 Skills IA (--comIA)         : Não (use --comIA para incluir .agents)"
fi
if [[ "$UPDATE_FD5" == true ]]; then
    write_yellow " 📦 FormDin5 (--updateFD5)      : Sim (system/app/lib/widget/FormDin5 será atualizada)"
else
    write_yellow " 📦 FormDin5 (--updateFD5)      : Não (use --updateFD5 para atualizar FormDin5)"
fi
write_yellow " 📦 Etapas a executar           : ${#REPO_NAMES[@]}"
echo ""
write_yellow " 💡 Dica de Parâmetros:"
write_yellow "    --modo      : auto (padrão: clone se Git existir, senão zip), clone ou zip"
write_yellow "    --adianti   : template (adianti-fork-template) ou framework (adianti-fork-framework) — sempre atualiza para a última versão"
write_yellow "    --comIA     : Inclui e atualiza a pasta .agents com as skills de IA (opcional)"
write_yellow "    --updateFD5 : Atualiza system/app/lib/widget/FormDin5 com o projeto formDin5 (opcional)"
echo ""
echo "$MSG_EXEMPLO"
echo ""

if [[ ${#REPO_NAMES[@]} -eq 0 ]]; then
    write_yellow " ⚠️  Nenhuma ação selecionada. Informe ao menos um parâmetro acima para executar."
    echo ""
    exit 0
fi

# ──────────────────────────────────────────────
# EXECUÇÃO DAS ETAPAS
# ──────────────────────────────────────────────
TOTAL_STEPS=${#REPO_NAMES[@]}
for ((i = 0; i < TOTAL_STEPS; i++)); do
    install_project_repository \
        "${REPO_NAMES[$i]}" \
        "${REPO_URLS[$i]}" \
        "${REPO_ZIPS[$i]}" \
        "${REPO_TARGETS[$i]}" \
        "${REPO_SUBPATHS[$i]}" \
        "${REPO_POLICIES[$i]}" \
        "$MODO_EFETIVO" \
        "$((i + 1))" \
        "$TOTAL_STEPS"
    show_repository_version "${REPO_NAMES[$i]}"
    echo ""
done

# ──────────────────────────────────────────────
# FIM
# ──────────────────────────────────────────────
write_yellow " ⏱️  O script levou ${SECONDS} segundos para executar."
write_green  " ✅ Finalizado !!"
echo ""
