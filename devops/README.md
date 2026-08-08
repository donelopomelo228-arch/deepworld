# DeepWorld local development

## Что уже в репозитории

| Каталог | Стек |
|---|---|
| `website/` | PHP 8.3 + MariaDB (Docker Compose) |
| `launcher/` | Tauri 2 + React + Rust |
| `core/` | Forge 1.20.1 / Java 17 |
| `server/` | конфиги dedicated-сервера |
| Invision/IPB | отдельно, после покупки лицензии |

## 1. Пакеты хоста (один раз)

```bash
sudo bash devops/setup-host.sh
newgrp docker   # или перелогиньтесь
```

Скрипт ставит Docker, Java 17, PHP (нативно по желанию) и зависимости Tauri.

## 2. Сайт + БД

```bash
# local.php уже можно создать из example; для Docker host БД = "db"
docker compose -f devops/docker-compose.yml up -d
```

- Сайт: http://localhost:8080  
- MariaDB: `localhost:3306` / user `deepworld` / pass `deepworld`  
- phpMyAdmin: `docker compose -f devops/docker-compose.yml --profile tools up -d` → http://localhost:8081  

Схема импортируется из `website/deployment/install.sql` при первом старте.

Конфиг: `website/public_html/config/local.php` (не коммитить).

## 3. Лаунчер

```bash
source ~/.cargo/env
cd launcher
npm ci
npm run check          # TypeScript
npm run desktop:dev    # Tauri + Vite
```

Frontend-only (без desktop): `npm run dev` → http://127.0.0.1:1420

## 4. DeepWorld Core (Forge)

Нужны Java 17 и Gradle Wrapper (добавляется при первой сборке через CI или локально).

```bash
export JAVA_HOME=/usr/lib/jvm/java-17-openjdk
cd core
# после появления gradlew:
./gradlew clean build
```

## 5. Игровой сервер

1. Подготовьте модпак: `industrial/prepare_modpack.sh`  
2. Скопируйте `server/deepworld.env.example` → `server/deepworld.env`  
3. На первых тестах оставьте `DEEPWORLD_REQUIRE_LAUNCHER_AUTH=false`  
4. Bridge token возьмите в `/pages/admin_bridge.php` на локальном сайте  

## 6. Форум Invision Community (IPB)

Движок в репозиторий не входит. После установки в отдельный каталог/БД
и отдачи по пути `/forum` на том же домене:

1. Включите `FORUM_ENABLED` и ключи в `local.php`  
2. Следуйте `website/docs/FORUM_IPB_INTEGRATION.md`  
3. Не кладите файлы IPB внутрь `website/public_html`  

## Быстрые URL

| Сервис | URL |
|---|---|
| Сайт | http://localhost:8080 |
| Launcher API health | http://localhost:8080/api/launcher/v1/health.php |
| Admin DB migrator | http://localhost:8080/pages/admin_database.php |
| Vite UI | http://127.0.0.1:1420 |
