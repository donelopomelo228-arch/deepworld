<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once app_path('includes/forum.php');

$pageTitle = 'Интеграция форума — DeepWorld';
$pageRobots = 'noindex,nofollow';
$test = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $test = forum_api_configured()
        ? forum_api_request('GET', 'core/hello')
        : ['ok' => false, 'status' => 0, 'error' => 'REST API ещё не настроен.', 'duration_ms' => 0, 'data' => []];
}
$links = db_table_exists('forum_account_links') ? (int) db()->query('SELECT COUNT(*) FROM forum_account_links')->fetchColumn() : 0;
$webhooks = db_table_exists('forum_webhook_events') ? (int) db()->query('SELECT COUNT(*) FROM forum_webhook_events')->fetchColumn() : 0;

require_once app_path('includes/header.php');
?>
<main class="dw-admin-page"><div class="container">
<section class="dw-account-hero"><div><span class="dw-eyebrow"><i class="fas fa-comments"></i> Интеграция</span><h1 class="dw-account-title">Invision Community / IPB</h1><p class="dw-account-email">Подготовленная REST API, OAuth и webhook-интеграция будущего форума.</p></div><a class="btn btn-outline" href="/pages/admin.php"><i class="fas fa-arrow-left"></i> К панели</a></section>
<div class="dw-admin-stat-grid"><article><span>Состояние</span><strong><?= forum_is_configured() ? 'Включено' : 'Подготовлено' ?></strong></article><article><span>Связано аккаунтов</span><strong><?= $links ?></strong></article><article><span>Принято webhook</span><strong><?= $webhooks ?></strong></article></div>
<?php if ($test): ?><div class="dw-alert <?= $test['ok'] ? 'dw-alert-success' : 'dw-alert-error' ?>"><i class="fas fa-<?= $test['ok'] ? 'circle-check' : 'circle-exclamation' ?>"></i><div><?= $test['ok'] ? 'REST API форума отвечает корректно.' : e((string) $test['error']) ?> HTTP <?= (int) $test['status'] ?> · <?= (int) $test['duration_ms'] ?> мс</div></div><?php endif; ?>
<section class="dw-settings-card"><h2>Готовность конфигурации</h2><div class="dw-diagnostic">
<div class="dw-diagnostic-row"><span>FORUM_ENABLED</span><strong><?= FORUM_ENABLED ? 'true' : 'false' ?></strong></div>
<div class="dw-diagnostic-row"><span>FORUM_URL</span><strong><?= e(FORUM_URL) ?></strong></div>
<div class="dw-diagnostic-row"><span>REST API key</span><strong><?= FORUM_API_KEY !== '' ? 'Настроен' : 'Не задан' ?></strong></div>
<div class="dw-diagnostic-row"><span>OAuth client</span><strong><?= FORUM_OAUTH_CLIENT_ID !== '' && FORUM_OAUTH_CLIENT_SECRET !== '' ? 'Настроен' : 'Не задан' ?></strong></div>
<div class="dw-diagnostic-row"><span>APP_KEY</span><strong><?= app_encryption_ready() ? 'Готов к шифрованию' : 'Нужно задать минимум 32 символа' ?></strong></div>
<div class="dw-diagnostic-row"><span>Webhook URL</span><strong><?= e(APP_URL . '/api/forum_webhook.php?secret=***') ?></strong></div>
</div><form method="post" style="margin-top:18px"><?= csrf_field() ?><button class="btn btn-primary" type="submit"><i class="fas fa-plug-circle-check"></i> Проверить REST API</button></form></section>
<section class="dw-settings-card"><h2>Порядок подключения IPB</h2><ol class="dw-numbered-list"><li>Установить Invision Community на <code>forum.deepworld.site</code>.</li><li>Создать REST API key только с необходимыми endpoint’ами.</li><li>Создать OAuth client с callback <code><?= e(forum_oauth_redirect_uri()) ?></code>.</li><li>Задать APP_KEY и параметры FORUM_* в окружении.</li><li>Включить FORUM_ENABLED после проверки интеграции.</li></ol></section>
</div></main>
<?php require_once app_path('includes/footer.php'); ?>
