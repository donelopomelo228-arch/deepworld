# Подготовка форума Invision Community/IPB

DeepWorld 1.3.0 содержит подготовительный интеграционный слой. Сам движок форума в релиз не входит.

## Рекомендуемая схема

```text
Сайт:   https://deepworld.site
Форум:  https://forum.deepworld.site
```

Форум рекомендуется устанавливать в отдельный document root и отдельную базу данных. Не размещайте файлы Invision внутри `public_html` основного сайта.

## Уже реализовано

- публичная страница `/community`;
- настройка URL, API key, OAuth и webhook через `config/local.php`;
- OAuth-привязка аккаунта DeepWorld к участнику форума;
- получение профиля участника через `core/me`;
- безопасное шифрование access/refresh token с `APP_KEY`;
- таблицы привязок, очереди синхронизации и webhook-событий;
- защита webhook общим секретом и дедупликация повторных событий;
- административная диагностика `/pages/admin_forum.php`;
- постановка в очередь изменений профиля и аватара.

## Настройка после установки Invision Community

1. Выпустите API key с минимально необходимыми разрешениями.
2. Создайте OAuth-клиент с callback:

```text
https://deepworld.site/api/forum_oauth.php?action=callback
```

3. Укажите в `config/local.php`:

```php
'FORUM_ENABLED' => true,
'FORUM_URL' => 'https://forum.deepworld.site',
'FORUM_API_KEY' => '...',
'FORUM_OAUTH_CLIENT_ID' => '...',
'FORUM_OAUTH_CLIENT_SECRET' => '...',
'FORUM_OAUTH_SCOPES' => 'profile',
'FORUM_WEBHOOK_SECRET' => '...',
```

4. Настройте webhook на:

```text
https://deepworld.site/api/forum_webhook.php
```

Секрет передавайте заголовком `X-DeepWorld-Webhook-Secret`. Если панель форума не позволяет задать заголовок, допустим параметр `?secret=...`, но он менее предпочтителен из-за журналирования URL.

## Следующий этап после установки форума

- уточнить названия OAuth scopes и доступные REST endpoints для установленной версии;
- реализовать worker очереди `forum_sync_queue`;
- синхронизировать email, display name и аватар;
- связать группы форума с ролями сайта;
- вывести последние темы и непрочитанные сообщения;
- определить модель единого входа: OAuth-связка либо официальный login handler/SSO;
- добавить обработку webhook-событий участников, тем и модерации.

## Ограничение текущего релиза

Пока Invision Community не установлен и не настроены реальные OAuth/API credentials, модуль работает в режиме готовой заготовки и не выполняет сетевую синхронизацию.
