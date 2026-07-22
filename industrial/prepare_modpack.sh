#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")" && pwd)"
SOURCE="${1:-}"
INSTANCE="${2:-}"
VERSION="${VERSION:-0.1.0-alpha}"
BASE_URL="${BASE_URL:-https://cdn.deepworld.site/modpacks/industrial/${VERSION}}"
if [[ -z "$SOURCE" ]]; then
  read -r -p "ZIP archive or instance directory: " SOURCE
fi
python3 "$ROOT/tools/import_modpack.py" "$SOURCE" --output "$ROOT/build/imported" \
  --slug deepworld-industrial --name "DeepWorld Industrial" --version "$VERSION" \
  --minecraft 1.20.1 --loader forge --loader-version 47.4.10
if [[ -z "$INSTANCE" ]]; then
  echo "Import complete. Audit: $ROOT/build/imported/reports/AUDIT.md"
  exit 0
fi
python3 "$ROOT/tools/extract_launch_profile.py" "$INSTANCE" --platform linux --arch x64 \
  --output "$ROOT/build/imported/launch-profile.linux-x64.json" \
  --copy-runtime-to "$ROOT/build/imported/runtime-linux-x64"
python3 "$ROOT/tools/build_release.py" \
  --client "$ROOT/build/imported/client" \
  --runtime "$ROOT/build/imported/runtime-linux-x64" \
  --import-profile "$ROOT/build/imported/import-profile.json" \
  --launch-profile "$ROOT/build/imported/launch-profile.linux-x64.json" \
  --base-url "$BASE_URL" --output "$ROOT/build/release-$VERSION" --strict
