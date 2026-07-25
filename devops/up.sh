#!/usr/bin/env bash
# Bring up the local website + MariaDB stack.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "${ROOT}"

if ! command -v docker >/dev/null 2>&1; then
  echo "Docker не установлен. Сначала выполните:"
  echo "  sudo bash devops/setup-host.sh"
  echo "  newgrp docker"
  exit 1
fi

if [[ ! -f website/public_html/config/local.php ]]; then
  echo "Создаю website/public_html/config/local.php из example..."
  cp website/deployment/local.php.example website/public_html/config/local.php
  echo "Заполните DB_* (для Docker: DB_HOST=db, user/pass deepworld) и APP_KEY."
fi

docker compose -f devops/docker-compose.yml up -d --build
echo
echo "Сайт:              http://localhost:8080"
echo "Launcher health:   http://localhost:8080/api/launcher/v1/health.php"
echo "phpMyAdmin:        docker compose -f devops/docker-compose.yml --profile tools up -d"
echo "                   → http://localhost:8081"
