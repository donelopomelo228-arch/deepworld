#!/usr/bin/env bash
# Собирает папку upload-to-hosting/ — только файлы для заливки на Timeweb.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/upload-to-hosting"
SRC="$ROOT/website/public_html"
REL="$ROOT/industrial/build/release-0.2.0-alpha"

rm -rf "$OUT"
mkdir -p \
  "$OUT/public_html/includes" \
  "$OUT/public_html/api/launcher/v1" \
  "$OUT/public_html/config" \
  "$OUT/public_html/pages" \
  "$OUT/public_html/downloads/modpacks/industrial" \
  "$OUT/admin-upload"

copy() {
  local rel="$1"
  local dest="$OUT/public_html/$rel"
  mkdir -p "$(dirname "$dest")"
  cp -a "$SRC/$rel" "$dest"
}

# --- код сайта ---
copy ".htaccess"
copy "api/.htaccess"
copy "VERSION"
copy "includes/http.php"
copy "includes/bridge.php"
copy "includes/launcher.php"
copy "includes/forum.php"
copy "config/app.php"
copy "config/forum.php"
copy "api/forum_worker.php"
copy "api/launcher/v1/health.php"
copy "api/launcher/v1/publish.php"
copy "pages/admin_launcher.php"
copy "pages/account_settings.php"
copy "pages/admin_forum.php"
copy "pages/admin_users.php"
copy "pages/forum.php"
copy "pages/launcher.php"
copy "pages/servers.php"
copy "includes/site_data.php"
copy "includes/server_catalog.php"
copy "includes/database_schema.php"
copy "includes/header.php"
copy "includes/footer.php"
copy "includes/auth.php"
copy "includes/support.php"
copy "style.css"
copy "script.js"
copy "assets/logo.png"
copy "assets/css/ui.css"
copy "index.php"
copy "pages/donate.php"
copy "pages/admin_donations.php"
copy "pages/dashboard.php"
copy "pages/monitoring.php"
copy "includes/donations.php"
copy "includes/users.php"
copy "api/payments/yookassa_webhook.php"
copy "pages/about.php"
copy "pages/team.php"
copy "api/launcher/v1/catalog.php"
copy "api/monitoring.php"
copy "sitemap.xml"
copy "downloads/.htaccess"
copy "downloads/modpacks/.htaccess"

# --- модпак: URL в манифесте = .../0.2.0-alpha/files/... ---
if [[ -d "$REL/files" ]]; then
  mkdir -p "$OUT/public_html/downloads/modpacks/industrial/0.2.0-alpha"
  ln -sfn "$REL/files" "$OUT/public_html/downloads/modpacks/industrial/0.2.0-alpha/files"
  cp -a "$REL/manifest.json" "$OUT/admin-upload/manifest-industrial-0.2.0-alpha.json"
  [[ -f "$REL/PUBLISH.md" ]] && cp -a "$REL/PUBLISH.md" "$OUT/admin-upload/PUBLISH-industrial.md"
else
  echo "WARN: нет релиза модпака: $REL/files" >&2
fi

cat > "$OUT/README.md" << EOF
# Загрузка на хостинг DeepWorld

Всё из \`public_html/\` → в \`public_html/\` на Timeweb **с теми же путями**.

## Важно

- \`config/local.php\` здесь **нет** — не заливайте свой Docker/local конфиг.
- Модпак — ссылка на релиз (~700 МБ). В FileZilla откройте папку и залейте содержимое.
- Манифест из \`admin-upload/\` публикуйте в \`/pages/admin_launcher.php\`, не кладите в downloads руками.

## Порядок

1. Залить код из \`public_html/\` (includes, api, config, pages, .htaccess, VERSION).
2. Залить модпак в \`downloads/modpacks/industrial/0.2.0-alpha/\`.
3. Сервер slug \`industrial\` на сайте.
4. Админка лаунчера → манифест из \`admin-upload/\` → канал **alpha**, **published**.
5. Лаунчер: выход → вход.

Пересобрать эту папку: \`bash scripts/prepare-hosting-upload.sh\`
EOF

cat > "$OUT/FILEZILLA.txt" << 'EOF'
FileZilla
=========
Локально: upload-to-hosting/public_html/
Сервер:   public_html/

1) Код — Overwrite существующие файлы.
2) Модпак — downloads/modpacks/industrial/0.2.0-alpha/ (~700 МБ).
3) Манифест — только через /pages/admin_launcher.php (файл в admin-upload/).

НЕ ЗАЛИВАТЬ: config/local.php, launcher/, devops/, Docker.
EOF

echo "Готово: $OUT"
find "$OUT" \( -type f -o -type l \) | sed "s|^$OUT/||" | sort
