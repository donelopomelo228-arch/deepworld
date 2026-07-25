#!/usr/bin/env bash
# Install host packages required for DeepWorld local development (CachyOS/Arch).
# Run once:  bash devops/setup-host.sh
set -euo pipefail

if [[ "${EUID}" -ne 0 ]]; then
  echo "Нужны права root. Запустите: sudo bash devops/setup-host.sh"
  exit 1
fi

pacman -Sy --needed --noconfirm \
  docker docker-compose docker-buildx \
  jdk17-openjdk \
  php php-fpm php-gd \
  base-devel curl wget file openssl \
  appmenu-gtk-module libappindicator-gtk3 librsvg patchelf \
  webkit2gtk-4.1

systemctl enable --now docker

# Allow current login user to use Docker without root.
if [[ -n "${SUDO_USER:-}" ]]; then
  usermod -aG docker "${SUDO_USER}"
  echo "Пользователь ${SUDO_USER} добавлен в группу docker. Перелогиньтесь или выполните: newgrp docker"
fi

echo
echo "Готово. Дальше от имени обычного пользователя:"
echo "  cd $(dirname "$0")/.."
echo "  docker compose -f devops/docker-compose.yml up -d --build"
echo "  # сайт: http://localhost:8080"
echo "  cd launcher && npm run desktop:dev"
