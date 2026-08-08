#!/usr/bin/env bash
# Download CurseForge JARs listed in industrial/mods.json → industrial/manual_mods/
# Requires CURSEFORGE_API_KEY (or ~/.config/deepworld/curseforge.env).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/industrial/manual_mods"
MODS_JSON="$ROOT/industrial/mods.json"
mkdir -p "$OUT"

if [[ -f "${HOME}/.config/deepworld/curseforge.env" ]]; then
  # shellcheck disable=SC1091
  source "${HOME}/.config/deepworld/curseforge.env"
fi
API_KEY="${CURSEFORGE_API_KEY:-}"
if [[ -z "$API_KEY" ]]; then
  echo "CURSEFORGE_API_KEY не задан. Положите ключ в ~/.config/deepworld/curseforge.env" >&2
  echo "или скачайте вручную FTB Library/Teams/Chunks/Quests и LaserIO в $OUT" >&2
  exit 1
fi

python3 - <<'PY' "$MODS_JSON" "$OUT" "$API_KEY"
import json, sys, urllib.request
from pathlib import Path

mods_json, out_dir, api_key = Path(sys.argv[1]), Path(sys.argv[2]), sys.argv[3]
data = json.loads(mods_json.read_text(encoding="utf-8"))
game_versions = ["1.20.1"]
mod_loaders = ["Forge"]

def api(path: str):
    req = urllib.request.Request(
        "https://api.curseforge.com" + path,
        headers={"Accept": "application/json", "x-api-key": api_key},
    )
    with urllib.request.urlopen(req, timeout=60) as resp:
        return json.load(resp)

for entry in data.get("curseforge", []):
    pid = int(entry["project_id"])
    slug = entry["slug"]
    files = api(f"/v1/mods/{pid}/files?gameVersion=1.20.1&modLoaderType=1&pageSize=20")
    items = files.get("data") or []
    if not items:
        print(f"SKIP {slug}: no 1.20.1 Forge files", file=sys.stderr)
        continue
    # Prefer newest release
    items.sort(key=lambda f: f.get("fileDate") or "", reverse=True)
    file_info = items[0]
    file_id = file_info["id"]
    name = file_info["fileName"]
    dest = out_dir / name
    if dest.exists():
        print(f"OK exists {name}")
        continue
    dl = api(f"/v1/mods/{pid}/files/{file_id}/download-url")
    url = dl.get("data")
    if not url:
        print(f"SKIP {slug}: no download url", file=sys.stderr)
        continue
    print(f"GET {name}")
    req = urllib.request.Request(url, headers={"User-Agent": "DeepWorldIndustrial/1.0"})
    with urllib.request.urlopen(req, timeout=120) as resp, open(dest, "wb") as fh:
        fh.write(resp.read())
    print(f"SAVED {dest}")
PY

echo "Скопируйте JAR из $OUT в industrial/build/client/mods и industrial/build/server/mods (и dedicated)."
