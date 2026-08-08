# Подготовка форума Invision Community/IPB

DeepWorld Web 1.6.0 содержит рабочий интеграционный слой. Сам движок форума в
репозиторий не входит и ставится отдельно.

## Рекомендуемая схема

```text
Сайт:     https://deepworld.site
Лендинг:  https://deepworld.site/community   (страница сайта)
Форум:    https://deepworld.site/forum       (Invision, отдельный document root)
Worker:   https://deepworld.site/api/forum_worker.php
```

Invision ставится в **отдельный каталог и отдельную БД**, но отдаётся по пути
`/forum` на том же домене. Так форум выглядит частью сайта, без поддомена.

Не размещайте файлы Invision внутри `public_html` основного сайта — это ломает
rewrites и PHP-роутинг DeepWorld.

### Как отдать `/forum` на Timeweb / Apache

1. Установите Invision в соседний каталог, например:

```text
/home/uXXXXX/deepworld.site/public_html/     ← сайт DeepWorld
/home/uXXXXX/deepworld.site/forum_app/       ← Invision (вне web root сайта)
```

2. В панели хостинга или в `.htaccess` / vhost основного домена проксируйте
   или сделайте Alias на `/forum` → `forum_app`.

Пример Alias (если хостинг позволяет):

```apache
Alias /forum /home/uXXXXX/deepworld.site/forum_app
<Directory /home/uXXXXX/deepworld.site/forum_app>
    AllowOverride All
    Require all granted
</Directory>
```

Если Alias недоступен — отдельный document root через reverse proxy
(`ProxyPass /forum ...`) или установку Invision в subdirectory с корректным
`RewriteBase /forum/` и base URL в AdminCP.

3. В AdminCP Invision укажите base URL:

```text
https://deepworld.site/forum
```

4. В `config/local.php` сайта:

```php
'FORUM_URL' => 'https://deepworld.site/forum',
```

Поддомен `forum.deepworld.site` по-прежнему допустим, но не рекомендуется:
теряется ощущение единого сайта.

## Реализовано

- публичная страница `/community`;
- настройка URL, API key, OAuth, webhook и worker через `config/local.php`;
- OAuth-привязка DeepWorld ID ↔ участник форума;
- refresh OAuth access token;
- очередь `forum_sync_queue` и worker `/api/forum_worker.php`;
- синхронизация email (и опционально display name);
- best-effort синхронизация аватара;
- маппинг ролей сайта → групп Invision (`FORUM_GROUP_*`);
- приём и обработка webhook (unlink при удалении/бане, обновление кэша профиля);
- административная диагностика и ручной запуск worker в `/pages/admin_forum.php`.

## Настройка после установки Invision Community

1. Выпустите API key с доступом к `core/hello`, `core/members`, `forums/topics`.
2. Создайте OAuth-клиент с callback:

```text
https://deepworld.site/api/forum_oauth.php?action=callback
```

3. Укажите в `public_html/config/local.php`:

```php
'FORUM_ENABLED' => true,
'FORUM_URL' => 'https://deepworld.site/forum',
'FORUM_API_KEY' => '...',
'FORUM_OAUTH_CLIENT_ID' => '...',
'FORUM_OAUTH_CLIENT_SECRET' => '...',
'FORUM_OAUTH_SCOPES' => 'profile',
'FORUM_WEBHOOK_SECRET' => '...',
'FORUM_WORKER_SECRET' => '...',
'FORUM_GROUP_USER' => 0,
'FORUM_GROUP_SUPPORT' => 0,
'FORUM_GROUP_MODERATOR' => 0,
'FORUM_GROUP_ADMIN' => 0,
```

4. Настройте webhook на:

```text
https://deepworld.site/api/forum_webhook.php
```

Секрет передавайте заголовком `X-DeepWorld-Webhook-Secret`. Если панель форума
не позволяет задать заголовок, допустим параметр `?secret=...`.

5. Добавьте cron каждую минуту:

```bash
curl -fsS -H "X-DeepWorld-Worker-Key: YOUR_WORKER_SECRET" \
  "https://deepworld.site/api/forum_worker.php" >/dev/null
```

6. На Timeweb откройте `/pages/admin_database.php` → «Проверить и обновить»,
   затем `/pages/admin_forum.php` → «Проверить REST API».

## Поведение синхронизации

| Событие сайта | Задание | Действие на форуме |
|---|---|---|
| Изменение email/профиля | `profile_updated` | `POST core/members/{id}` |
| Смена аватара | `avatar_updated` | multipart `photo` (best-effort) |
| OAuth-связка / смена роли | `member_linked` / `role_updated` | группа + refresh `core/me` |
| Webhook delete/ban | — | удаление локальной привязки |
| Webhook profile update | — | обновление кэша имени/email |

## Ограничения

- Пока Invision не установлен и credentials пустые, модуль безопасен и не
  выполняет сетевые вызовы.
- Полноценный SSO login-handler Invision не внедрён: используется OAuth-связка.
- Точные scopes и поля photo зависят от версии Invision — проверяйте AdminCP API.
