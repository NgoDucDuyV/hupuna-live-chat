#!/usr/bin/env bash
# Build build/hupuna-live-chat-<version>.zip with only the files WordPress.org receives (same set as .distignore leaves).
set -euo pipefail
cd "$(dirname "$0")/.."
VERSION=$(grep -m1 -E "define\(\s*'HPLC_VERSION'" hupuna-live-chat.php | sed -E "s/.*'HPLC_VERSION',\s*'([^']+)'.*/\1/")
STAGE=$(mktemp -d)
mkdir -p "$STAGE/hupuna-live-chat" build
cp hupuna-live-chat.php uninstall.php readme.txt "$STAGE/hupuna-live-chat/"
cp -r includes admin "$STAGE/hupuna-live-chat/"
# Bundled translations: the compiled files only (*.json is the source for bin/build-translations.php).
mkdir -p "$STAGE/hupuna-live-chat/languages"
cp languages/*.mo languages/*.l10n.php languages/*.po "$STAGE/hupuna-live-chat/languages/"
find "$STAGE" -name ".*" -type f -delete
OUT="$PWD/build/hupuna-live-chat-$VERSION.zip"
rm -f "$OUT"
# Forward-slash paths: use zip when available, else bsdtar (Windows tar.exe). Never PowerShell 5.1 Compress-Archive.
if command -v zip >/dev/null 2>&1; then (cd "$STAGE" && zip -qr "$OUT" hupuna-live-chat); elif [ -x /c/Windows/System32/tar.exe ]; then (cd "$STAGE" && /c/Windows/System32/tar.exe -a -c -f "$(cygpath -w "$OUT")" hupuna-live-chat); else echo "Need zip or Windows tar.exe" >&2; exit 1; fi
rm -rf "$STAGE"
echo "$OUT"
