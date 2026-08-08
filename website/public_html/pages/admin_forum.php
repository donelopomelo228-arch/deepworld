<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once app_path('includes/forum.php');

$pageTitle = 'Интеграция форума — DeepWorld';
$pageRobots = 'noindex,nofollow';
$test = null;
$workerResult = null;
$flash = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $action = (string) ($_POST['action'] ?? 'test_api');
    if ($action === 'test_api') {
        $test = forum_api_configured()
            ? forum_api_request('GET', 'core/hello')
            : ['ok' => false, 'status' => 0, 'error' => 'REST API ещё не настроен.', 'duration_ms' => 0, 'data' => []];
    } elseif ($action === 'run_worker') {
        try {
            $workerResult = forum_worker_run(25, 50);
            $flash = 'Worker выполнен.';
        } catch (Throwable $exception) {
            error_log('Admin forum worker: ' . $exception->getMessage());
            $flash = 'Worker завершился с ошибкой. Подробности в журнале.';
        }
    }
}

$queues = forum_queue_stats();
$recentWebhooks = [];
if (db_table_exists('forum_webhook_events')) {
    $recentWebhooks = db()->query(
        "SELECT id,event_type,status,error_message,received_at,processed_at
         FROM forum_webhook_events
         ORDER BY id DESC
         LIMIT 12"
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
}
$failedJobs = [];
if (db_table_exists('forum_sync_queue')) {
    $failedJobs = db()->query(
        "SELECT id,user_id,job_type,attempts,error_message,updated_at
         FROM forum_sync_queue
         WHERE status IN ('failed','pending') AND error_message IS NOT NULL
         ORDER BY id DESC
         LIMIT 12"
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

require_once app_path('includes/header.php');
?>
<main class="dw-admin-page"><div class="container">
<section class="dw-account-hero"><div><span class="dw-eyebrow"><i class="fas fa-comments"></i> Интеграция</span><h1 class="dw-account-title">Invision Community / IPB</h1><p class="dw-account-email">REST API, OAuth-связка, очередь синхронизации и обработка webhook.</p></div><a class="btn btn-outline" href="/pages/admin.php"><i class="fas fa-arrow-left"></i> К панели</a></section>

<div class="dw-admin-stat-grid">
    <article><span>Состояние</span><strong><?= forum_is_configured() ? 'Включено' : 'Подготовлено' ?></strong></article>
    <article><span>Связано аккаунтов</span><strong><?= (int) $queues['links'] ?></strong></article>
    <article><span>Очередь sync</span><strong><?= (int) $queues['sync_pending'] ?> / <?= (int) $queues['sync_failed'] ?></strong></article>
    <article><span>Webhook received</span><strong><?= (int) $queues['webhook_received'] ?></strong></article>
</div>

<?php if ($flash !== ''): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($flash) ?></div></div><?php endif; ?>
<?php if ($test): ?><div class="dw-alert <?= $test['ok'] ? 'dw-alert-success' : 'dw-alert-error' ?>"><i class="fas fa-<?= $test['ok'] ? 'circle-check' : 'circle-exclamation' ?>"></i><div><?= $test['ok'] ? 'REST API форума отвечает корректно.' : e((string) $test['error']) ?> HTTP <?= (int) $test['status'] ?> · <?= (int) $test['duration_ms'] ?> мс</div></div><?php endif; ?>
<?php if ($workerResult): ?><div class="dw-alert dw-alert-success"><i class="fas fa-gears"></i><div>Sync: claimed <?= (int) $workerResult['sync']['claimed'] ?>, done <?= (int) $workerResult['sync']['processed'] ?>, failed <?= (int) $workerResult['sync']['failed'] ?>. Webhooks: processed <?= (int) $workerResult['webhooks']['processed'] ?>, ignored <?= (int) $workerResult['webhooks']['ignored'] ?>, failed <?= (int) $workerResult['webhooks']['failed'] ?>.</div></div><?php endif; ?>

<section class="dw-settings-card"><h2>Готовность конфигурации</h2><div class="dw-diagnostic">
<div class="dw-diagnostic-row"><span>FORUM_ENABLED</span><strong><?= FORUM_ENABLED ? 'true' : 'false' ?></strong></div>
<div class="dw-diagnostic-row"><span>FORUM_URL</span><strong><?= e(FORUM_URL) ?></strong></div>
<div class="dw-diagnostic-row"><span>REST API key</span><strong><?= FORUM_API_KEY !== '' ? 'Настроен' : 'Не задан' ?></strong></div>
<div class="dw-diagnostic-row"><span>OAuth client</span><strong><?= FORUM_OAUTH_CLIENT_ID !== '' && FORUM_OAUTH_CLIENT_SECRET !== '' ? 'Настроен' : 'Не задан' ?></strong></div>
<div class="dw-diagnostic-row"><span>APP_KEY</span><strong><?= app_encryption_ready() ? 'Готов к шифрованию' : 'Нужно задать минимум 32 символа' ?></strong></div>
<div class="dw-diagnostic-row"><span>Worker secret</span><strong><?= forum_worker_secret_configured() ? 'Настроен' : 'Не задан' ?></strong></div>
<div class="dw-diagnostic-row"><span>Webhook URL</span><strong><?= e(APP_URL . '/api/forum_webhook.php') ?></strong></div>
<div class="dw-diagnostic-row"><span>Worker URL</span><strong><?= e(APP_URL . '/api/forum_worker.php') ?></strong></div>
</div>
<form method="post" style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap">
    <?= csrf_field() ?>
    <button class="btn btn-primary" type="submit" name="action" value="test_api"><i class="fas fa-plug-circle-check"></i> Проверить REST API</button>
    <button class="btn btn-outline" type="submit" name="action" value="run_worker"><i class="fas fa-play"></i> Запустить worker сейчас</button>
</form>
</section>

<section class="dw-settings-card"><h2>Очереди</h2><div class="dw-diagnostic">
<div class="dw-diagnostic-row"><span>sync pending / processing / failed / done</span><strong><?= (int) $queues['sync_pending'] ?> / <?= (int) $queues['sync_processing'] ?> / <?= (int) $queues['sync_failed'] ?> / <?= (int) $queues['sync_done'] ?></strong></div>
<div class="dw-diagnostic-row"><span>webhook received / processed / ignored / failed</span><strong><?= (int) $queues['webhook_received'] ?> / <?= (int) $queues['webhook_processed'] ?> / <?= (int) $queues['webhook_ignored'] ?> / <?= (int) $queues['webhook_failed'] ?></strong></div>
</div></section>

<?php if ($failedJobs): ?>
<section class="dw-settings-card"><h2>Проблемные sync-задания</h2>
<div class="dw-diagnostic">
<?php foreach ($failedJobs as $job): ?>
<div class="dw-diagnostic-row"><span>#<?= (int) $job['id'] ?> · <?= e((string) $job['job_type']) ?> · attempts <?= (int) $job['attempts'] ?></span><strong><?= e((string) ($job['error_message'] ?? '')) ?></strong></div>
<?php endforeach; ?>
</div></section>
<?php endif; ?>

<?php if ($recentWebhooks): ?>
<section class="dw-settings-card"><h2>Последние webhook</h2>
<div class="dw-diagnostic">
<?php foreach ($recentWebhooks as $hook): ?>
<div class="dw-diagnostic-row"><span>#<?= (int) $hook['id'] ?> · <?= e((string) $hook['event_type']) ?> · <?= e((string) $hook['status']) ?></span><strong><?= e((string) ($hook['received_at'] ?? '')) ?></strong></div>
<?php endforeach; ?>
</div></section>
<?php endif; ?>

<section class="dw-settings-card"><h2>Порядок подключения IPB</h2><ol class="dw-numbered-list">
<li>Установить Invision Community в отдельный каталог и отдать по пути <code>/forum</code> на том же домене (<code>https://deepworld.site/forum</code>).</li>
<li>Создать REST API key и OAuth client с callback <code><?= e(forum_oauth_redirect_uri()) ?></code>.</li>
<li>Задать <code>APP_KEY</code>, <code>FORUM_*</code> и <code>FORUM_WORKER_SECRET</code> в <code>config/local.php</code>.</li>
<li>Настроить cron на <code>/api/forum_worker.php</code> каждую минуту.</li>
<li>Включить <code>FORUM_ENABLED</code> после успешного теста REST API и OAuth-связки.</li>
</ol></section>
</div></main>
<?php require_once app_path('includes/footer.php'); ?>
