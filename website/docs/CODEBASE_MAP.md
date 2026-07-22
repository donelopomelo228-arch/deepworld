# Карта кодовой базы DeepWorld 1.3.0

## Точка входа

- `public_html/config/bootstrap.php` — инициализация приложения, сессий, базы, HTTP/security/auth helpers.
- `public_html/config/app.php` — общие параметры и загрузка `config/local.php`.
- `public_html/index.php` — главная страница.

## Конфигурация

- `config/database.php` — PDO;
- `config/mail.php` — SMTP;
- `config/telegram.php` — Telegram;
- `config/forum.php` — Invision Community/IPB.

## Общие сервисы

- `includes/auth.php` — вход, выход, remember sessions и роли;
- `includes/security.php` — CSRF и токены;
- `includes/http.php` — JSON/HTTP helpers;
- `includes/rate_limit.php` — ограничения запросов;
- `includes/users.php` — пользовательские операции;
- `includes/notifications.php` — уведомления;
- `includes/support.php` — тикеты и чат;
- `includes/server_monitor.php` — мониторинг;
- `includes/bridge.php` — DeepWorld Bridge;
- `includes/forum.php` — форумная интеграция;
- `includes/database_schema.php` — безопасная миграция схемы.

## API

API разделено на:

- браузерные операции с session/CSRF;
- публичное чтение новостей, серверов и мониторинга;
- серверные endpoints с Bearer token: Bridge и heartbeat;
- webhook endpoints со своими секретами: Telegram и форум.

## Страницы

- публичные страницы находятся в `pages/`;
- пользовательские страницы вызывают `require_auth()`;
- support/moderator/admin — `require_support_agent()`;
- административные страницы — `require_admin()`.

## Данные и файлы

- `uploads/avatars` и `uploads/skins` — пользовательские изображения, PHP-выполнение запрещено;
- `downloads` — закрыто для прямого просмотра, выдача через API;
- `deployment/install.sql` — чистая установка;
- `deployment/local.php.example` — локальная конфигурация Timeweb.
