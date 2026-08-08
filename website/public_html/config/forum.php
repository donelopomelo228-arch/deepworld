<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

if (!defined('FORUM_ENABLED')) {
    define('FORUM_ENABLED', env_bool('FORUM_ENABLED', false));
}
if (!defined('FORUM_URL')) {
    define('FORUM_URL', rtrim((string) env_value('FORUM_URL', 'https://deepworld.site/forum'), '/'));
}
if (!defined('FORUM_API_KEY')) {
    define('FORUM_API_KEY', (string) env_value('FORUM_API_KEY', ''));
}
if (!defined('FORUM_OAUTH_CLIENT_ID')) {
    define('FORUM_OAUTH_CLIENT_ID', (string) env_value('FORUM_OAUTH_CLIENT_ID', ''));
}
if (!defined('FORUM_OAUTH_CLIENT_SECRET')) {
    define('FORUM_OAUTH_CLIENT_SECRET', (string) env_value('FORUM_OAUTH_CLIENT_SECRET', ''));
}
if (!defined('FORUM_OAUTH_SCOPES')) {
    define('FORUM_OAUTH_SCOPES', (string) env_value('FORUM_OAUTH_SCOPES', 'profile'));
}
if (!defined('FORUM_WEBHOOK_SECRET')) {
    define('FORUM_WEBHOOK_SECRET', (string) env_value('FORUM_WEBHOOK_SECRET', ''));
}
if (!defined('FORUM_HTTP_TIMEOUT')) {
    define('FORUM_HTTP_TIMEOUT', max(2, min(20, (int) env_value('FORUM_HTTP_TIMEOUT', 7))));
}
if (!defined('FORUM_WORKER_SECRET')) {
    define('FORUM_WORKER_SECRET', (string) env_value('FORUM_WORKER_SECRET', ''));
}
if (!defined('FORUM_SYNC_DISPLAY_NAME')) {
    define('FORUM_SYNC_DISPLAY_NAME', env_bool('FORUM_SYNC_DISPLAY_NAME', false));
}
if (!defined('FORUM_GROUP_USER')) {
    define('FORUM_GROUP_USER', (int) env_value('FORUM_GROUP_USER', 0));
}
if (!defined('FORUM_GROUP_SUPPORT')) {
    define('FORUM_GROUP_SUPPORT', (int) env_value('FORUM_GROUP_SUPPORT', 0));
}
if (!defined('FORUM_GROUP_MODERATOR')) {
    define('FORUM_GROUP_MODERATOR', (int) env_value('FORUM_GROUP_MODERATOR', 0));
}
if (!defined('FORUM_GROUP_ADMIN')) {
    define('FORUM_GROUP_ADMIN', (int) env_value('FORUM_GROUP_ADMIN', 0));
}
