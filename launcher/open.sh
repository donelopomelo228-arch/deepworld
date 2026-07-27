#!/usr/bin/env bash
# DeepWorld Launcher — standalone release (does NOT use Vite / tauri dev).
# tauri dev kills the whole app when Vite exits — that looked like "closed after login".
set -euo pipefail
ROOT="$(cd "$(dirname "$0")" && pwd)"
BIN="$ROOT/src-tauri/target/release/deepworld-launcher"

if [[ ! -x "$BIN" ]]; then
  echo "Нет release-сборки. Соберите:" >&2
  echo "  cd \"$ROOT\" && npm run build && cargo build --release --manifest-path src-tauri/Cargo.toml" >&2
  exit 1
fi

export DISPLAY="${DISPLAY:-:0}"
export XDG_RUNTIME_DIR="${XDG_RUNTIME_DIR:-/run/user/$(id -u)}"
if [[ -S "$XDG_RUNTIME_DIR/bus" ]]; then
  export DBUS_SESSION_BUS_ADDRESS="${DBUS_SESSION_BUS_ADDRESS:-unix:path=$XDG_RUNTIME_DIR/bus}"
fi

# Applied again inside the binary; set early for WebKit children.
export GDK_BACKEND=x11
export WEBKIT_DISABLE_DMABUF_RENDERER=1
export WEBKIT_DISABLE_COMPOSITING_MODE=1
export GIO_USE_PROXY_RESOLVER=dummy
export NO_PROXY='*'
export no_proxy='*'
unset http_proxy https_proxy HTTP_PROXY HTTPS_PROXY all_proxy ALL_PROXY 2>/dev/null || true

exec "$BIN" "$@"
