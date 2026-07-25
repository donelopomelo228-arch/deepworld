#!/bin/bash
set -euo pipefail

for dir in uploads uploads/avatars uploads/skins downloads; do
  mkdir -p "/var/www/html/${dir}"
  chown -R www-data:www-data "/var/www/html/${dir}" || true
done

exec apache2-foreground
