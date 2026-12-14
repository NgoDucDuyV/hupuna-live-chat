#!/usr/bin/env bash
# Version must match in the plugin header, HPLC_VERSION and readme.txt "Stable tag" (and the git tag when given).
set -euo pipefail
cd "$(dirname "$0")/.."
HEADER=$(grep -m1 -E '^\s*\*\s*Version:' hupuna-live-chat.php | sed -E 's/.*Version:\s*//' | tr -d '\r ')
STABLE=$(grep -m1 -E '^Stable tag:' readme.txt | sed -E 's/Stable tag:\s*//' | tr -d '\r ')
CONST=$(grep -m1 -E "define\(\s*'HPLC_VERSION'" hupuna-live-chat.php | sed -E "s/.*'HPLC_VERSION',\s*'([^']+)'.*/\1/")
echo "header=$HEADER stable=$STABLE const=$CONST tag=${1:-}"
[ "$HEADER" = "$STABLE" ] && [ "$HEADER" = "$CONST" ] || { echo "Version mismatch"; exit 1; }
[ -z "${1:-}" ] || [ "$1" = "$HEADER" ] || { echo "Tag differs from Version"; exit 1; }
