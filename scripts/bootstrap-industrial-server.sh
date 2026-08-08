#!/usr/bin/env bash
# Bootstrap a DeepWorld Industrial dedicated server from resolved pack mods.
# Usage:
#   ./scripts/bootstrap-industrial-server.sh [/path/to/server-root]
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SERVER_ROOT="${1:-$ROOT/industrial/build/dedicated}"
MC=1.20.1
FORGE=47.4.10
JAVA_BIN="${JAVA_HOME:-$ROOT/.tools/jdk-17.0.16+8}/bin/java"
INSTALLER_URL="https://maven.minecraftforge.net/net/minecraftforge/forge/${MC}-${FORGE}/forge-${MC}-${FORGE}-installer.jar"
MODS_SRC="$ROOT/industrial/build/server/mods"
CORE_JAR="$(ls "$ROOT/core/build/libs"/deepworldcore-*.jar 2>/dev/null | head -1 || true)"
ENV_EXAMPLE="$ROOT/server/deepworld.env.example"

if [[ ! -x "$JAVA_BIN" ]]; then
  JAVA_BIN="$(command -v java || true)"
fi
if [[ -z "$JAVA_BIN" ]]; then
  echo "Java 17 required. Set JAVA_HOME or install Temurin 17." >&2
  exit 1
fi
if [[ ! -d "$MODS_SRC" ]] || [[ -z "$(ls -A "$MODS_SRC" 2>/dev/null || true)" ]]; then
  echo "No server mods in $MODS_SRC — run industrial/tools/resolve_mods.py first." >&2
  exit 1
fi

mkdir -p "$SERVER_ROOT"
cd "$SERVER_ROOT"

if [[ ! -f "libraries/net/minecraftforge/forge/${MC}-${FORGE}/forge-${MC}-${FORGE}-server.jar" ]] \
   && [[ ! -f "run.sh" ]] && [[ ! -f "unix_args.txt" ]]; then
  echo "==> Downloading Forge ${MC}-${FORGE} installer"
  curl -fL --retry 3 -o forge-installer.jar "$INSTALLER_URL"
  echo "==> Installing dedicated server (this downloads Minecraft libraries)"
  "$JAVA_BIN" -jar forge-installer.jar --installServer
  rm -f forge-installer.jar forge-installer.jar.log
fi

mkdir -p mods config
echo "==> Syncing server mods from pack"
# Refresh mod set from curated build (preserve any local-only jars named custom-*)
find mods -maxdepth 1 -type f -name '*.jar' ! -name 'custom-*' -delete 2>/dev/null || true
cp -a "$MODS_SRC"/. mods/
if [[ -n "$CORE_JAR" ]]; then
  cp -a "$CORE_JAR" mods/
  echo "    + $(basename "$CORE_JAR")"
else
  echo "WARNING: deepworldcore JAR missing — Bridge/auth will not work until Core is built." >&2
fi

if [[ ! -f eula.txt ]]; then
  printf 'eula=true\n' > eula.txt
fi

if [[ ! -f server.properties ]]; then
  cat > server.properties <<'EOF'
motd=DeepWorld Industrial
max-players=40
online-mode=false
difficulty=normal
spawn-protection=0
view-distance=8
simulation-distance=6
allow-flight=true
enable-command-block=true
pvp=true
EOF
fi

if [[ ! -f deepworld.env ]]; then
  if [[ -f "$ENV_EXAMPLE" ]]; then
    cp "$ENV_EXAMPLE" deepworld.env
  else
    cat > deepworld.env <<'EOF'
DEEPWORLD_API_URL=https://deepworld.site/api
DEEPWORLD_SERVER_SLUG=industrial
DEEPWORLD_BRIDGE_TOKEN=replace-me
DEEPWORLD_INSTANCE_ID=industrial-local-1
DEEPWORLD_REQUIRE_LAUNCHER_AUTH=false
EOF
  fi
  echo "Created deepworld.env — set DEEPWORLD_BRIDGE_TOKEN from admin Bridge."
fi

# Prefer Forge's generated run script when present.
START_CMD=""
if [[ -f run.sh ]]; then
  START_CMD='./run.sh nogui'
elif [[ -f unix_args.txt ]]; then
  START_CMD="\"$JAVA_BIN\" @user_jvm_args.txt @libraries/net/minecraftforge/forge/${MC}-${FORGE}/unix_args.txt nogui"
else
  FORGE_JAR="$(ls forge-*-universal.jar 2>/dev/null | head -1 || true)"
  if [[ -n "$FORGE_JAR" ]]; then
    START_CMD="\"$JAVA_BIN\" -Xms4G -Xmx8G -jar \"$FORGE_JAR\" nogui"
  fi
fi

# Quote LP template so `source deepworld.env` does not execute `user`.
if [[ -f deepworld.env ]] && grep -q "^DEEPWORLD_PERMISSION_COMMAND=lp " deepworld.env; then
  sed -i "s|^DEEPWORLD_PERMISSION_COMMAND=lp .*|DEEPWORLD_PERMISSION_COMMAND='lp user {player} permission set {permission} true'|" deepworld.env
fi

cat > start-deepworld.sh <<EOF
#!/usr/bin/env bash
set -euo pipefail
cd "\$(dirname "\$0")"
set -a
# shellcheck disable=SC1091
source ./deepworld.env
set +a
export JAVA_HOME="\${JAVA_HOME:-$(dirname "$(dirname "$JAVA_BIN")")}"
export PATH="\$JAVA_HOME/bin:\$PATH"
exec ${START_CMD:-echo 'Forge run script missing — re-run bootstrap' >&2; exit 1}
EOF
chmod +x start-deepworld.sh

# Ignore runtime world data in git if under industrial/build
cat > .gitignore <<'EOF'
world/
world_*/
logs/
crash-reports/
libraries/
versions/
.fabric/
*.log
usercache.json
whitelist.json
ops.json
banned-*.json
usernamecache.json
EOF

echo
echo "Dedicated server ready: $SERVER_ROOT"
echo "  mods: $(find mods -name '*.jar' | wc -l)"
echo "  start: $SERVER_ROOT/start-deepworld.sh"
echo
echo "Next:"
echo "  1) Put Bridge token into deepworld.env"
echo "  2) Enable Bridge for slug industrial in /pages/admin_bridge.php"
echo "  3) Start server and check /deepworld status in console"
echo "  4) Optional CF mods (FTB/LaserIO) still need manual JARs in mods/"
