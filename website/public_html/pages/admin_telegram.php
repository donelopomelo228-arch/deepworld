<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/telegram.php');
require_admin();

$pageTitle = 'Telegram-бот — DeepWorld';
$pageDescription = 'Диагностика и настройка Telegram webhook.';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';
$diagnosticsSessionKey = 'deepworld_telegram_diagnostics_v106';

/** @param array<string,mixed> $botResult @param array<string,mixed> $webhookResult */
function telegram_save_admin_diagnostics(array $botResult, array $webhookResult): void
{
    $_SESSION['deepworld_telegram_diagnostics_v106'] = [
        'checked_at' => time(),
        'bot' => $botResult,
        'webhook' => $webhookResult,
    ];
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $action = (string) ($_POST['action'] ?? 'check');

    if ($action === 'check') {
        $botCheck = telegram_get_me();
        $webhookCheck = telegram_get_webhook_info();
        telegram_save_admin_diagnostics($botCheck, $webhookCheck);

        if ($botCheck['ok']) {
            $message = 'Проверка Telegram API выполнена.';
        } elseif ((int) ($botCheck['error_code'] ?? 0) === 401) {
            $error = 'Telegram отклонил токен бота.';
        } else {
            $error = 'Исходящая проверка Telegram API не выполнена: '
                . ($botCheck['description'] ?: 'нет ответа от сети') . '.';
        }
    } elseif ($action === 'delete') {
        $result = telegram_delete_webhook(false);
        if ($result['ok']) {
            $message = 'Webhook отключён.';
            telegram_save_admin_diagnostics(telegram_get_me(), telegram_get_webhook_info());
        } else {
            $error = 'Не удалось отключить webhook: ' . ($result['description'] ?: 'неизвестная ошибка');
        }
    } else {
        $result = telegram_install_webhook(false);
        if ($result['ok']) {
            $message = 'Webhook установлен. Отправьте боту /start для контрольной проверки.';
            telegram_save_admin_diagnostics(telegram_get_me(), telegram_get_webhook_info());
        } else {
            $error = 'Не удалось установить webhook: ' . ($result['description'] ?: 'неизвестная ошибка');
        }
    }
}

$diagnostics = isset($_SESSION[$diagnosticsSessionKey]) && is_array($_SESSION[$diagnosticsSessionKey])
    ? $_SESSION[$diagnosticsSessionKey]
    : [];
$botResult = is_array($diagnostics['bot'] ?? null) ? $diagnostics['bot'] : null;
$webhookResult = is_array($diagnostics['webhook'] ?? null) ? $diagnostics['webhook'] : null;
$checkedAt = (int) ($diagnostics['checked_at'] ?? 0);
$botChecked = is_array($botResult);
$webhookChecked = is_array($webhookResult);

$bot = $botChecked && is_array($botResult['result'] ?? null) ? $botResult['result'] : [];
$webhook = $webhookChecked && is_array($webhookResult['result'] ?? null) ? $webhookResult['result'] : [];
$runtime = telegram_runtime_state_read();

$lastUpdateAt = (int) ($runtime['last_update_at'] ?? 0);
$lastReplyAt = (int) ($runtime['last_reply_at'] ?? 0);
$lastHandlerError = trim((string) ($runtime['last_handler_error'] ?? ''));
$localWebhookWorks = $lastUpdateAt > 0 && $lastReplyAt >= $lastUpdateAt && $lastHandlerError === '';
$localWebhookReceived = $lastUpdateAt > 0;

$botApiReachable = $botChecked && (bool) ($botResult['ok'] ?? false);
$tokenRejected = $botChecked && !$botApiReachable && (int) ($botResult['error_code'] ?? 0) === 401;
if (!$botChecked) {
    $botStatusClass = 'is-maintenance';
    $botStatusText = 'Не проверено';
    $botStatusDescription = 'Исходящий Telegram API проверяется только вручную и не замедляет открытие страницы.';
} elseif ($botApiReachable) {
    $botStatusClass = 'is-online';
    $botStatusText = 'Токен подтверждён';
    $botStatusDescription = 'Telegram API подтвердил токен и вернул данные бота.';
} elseif ($tokenRejected) {
    $botStatusClass = 'is-offline';
    $botStatusText = 'Токен отклонён';
    $botStatusDescription = $botResult['description'] ?: 'Telegram вернул ошибку авторизации.';
} else {
    $botStatusClass = 'is-maintenance';
    $botStatusText = 'Сеть недоступна';
    $botStatusDescription = $botResult['description'] ?: 'Сервер не получил ответ от Telegram API.';
}

$currentWebhookUrl = (string) ($webhook['url'] ?? '');
$expectedWebhookUrl = telegram_webhook_url();
$webhookConfigured = $webhookChecked
    && (bool) ($webhookResult['ok'] ?? false)
    && $currentWebhookUrl !== ''
    && hash_equals($expectedWebhookUrl, $currentWebhookUrl);

$lastWebhookError = trim((string) ($webhook['last_error_message'] ?? ''));
$lastWebhookErrorDate = (int) ($webhook['last_error_date'] ?? 0);
$hasWebhookDeliveryError = $lastWebhookError !== '';
$isWebhookTimeout = $hasWebhookDeliveryError
    && (stripos($lastWebhookError, 'timed out') !== false || stripos($lastWebhookError, 'timeout') !== false);

if ($localWebhookWorks) {
    $webhookStatusClass = 'is-online';
    $webhookStatusText = 'Обработчик работает';
    $webhookHeading = 'Webhook принимает сообщения';
} elseif ($localWebhookReceived) {
    $webhookStatusClass = 'is-maintenance';
    $webhookStatusText = 'Получено без ответа';
    $webhookHeading = 'Webhook требует проверки';
} elseif ($webhookConfigured && !$hasWebhookDeliveryError) {
    $webhookStatusClass = 'is-online';
    $webhookStatusText = 'Настроен';
    $webhookHeading = 'Webhook подключён';
} elseif ($webhookConfigured) {
    $webhookStatusClass = 'is-maintenance';
    $webhookStatusText = 'Есть ошибка доставки';
    $webhookHeading = 'Webhook установлен';
} else {
    $webhookStatusClass = 'is-maintenance';
    $webhookStatusText = $webhookChecked ? 'Настроить' : 'Не проверено';
    $webhookHeading = $webhookChecked ? 'Требуется настройка' : 'Локальная активность не обнаружена';
}

$transportLabel = $botChecked ? (string) ($botResult['transport'] ?? '—') : '—';
$transportTime = $botChecked ? (float) ($botResult['total_time'] ?? 0.0) : 0.0;
$transportIp = $botChecked ? (string) ($botResult['primary_ip'] ?? '') : '';
$attempts = $botChecked && is_array($botResult['attempts'] ?? null) ? $botResult['attempts'] : [];

require_once app_path('includes/header.php');
?>
<main class="dw-account-page">
    <div class="container">
        <section class="dw-account-hero">
            <div>
                <span class="dw-eyebrow"><i class="fab fa-telegram-plane"></i> Администрирование</span>
                <h1 class="dw-account-title">Telegram-бот</h1>
                <p class="dw-account-email">Входящий webhook и исходящий Telegram API диагностируются независимо.</p>
            </div>
            <a class="btn btn-outline" href="/pages/admin.php"><i class="fas fa-arrow-left"></i> К панели</a>
        </section>

        <?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?>
        <?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>

        <div class="dw-account-grid">
            <section class="dw-settings-card">
                <div class="dw-section-heading">
                    <div>
                        <span class="dw-section-kicker">Исходящий Telegram API</span>
                        <h2>@<?= e((string) ($bot['username'] ?? telegram_bot_username())) ?></h2>
                        <p style="margin:6px 0 0;color:var(--dw-muted)"><?= e($botStatusDescription) ?></p>
                    </div>
                    <span class="dw-status-badge <?= e($botStatusClass) ?>"><?= e($botStatusText) ?></span>
                </div>
            </section>

            <section class="dw-settings-card">
                <div class="dw-section-heading">
                    <div>
                        <span class="dw-section-kicker">Входящий webhook</span>
                        <h2><?= e($webhookHeading) ?></h2>
                        <p style="margin:6px 0 0;color:var(--dw-muted)">
                            <?php if ($lastUpdateAt > 0): ?>
                                Последнее сообщение: <?= e(date('d.m.Y H:i:s', $lastUpdateAt)) ?>
                            <?php elseif ($webhookChecked): ?>
                                Ожидающих обновлений: <?= (int) ($webhook['pending_update_count'] ?? 0) ?>
                            <?php else: ?>
                                Отправьте боту /start для локальной проверки.
                            <?php endif; ?>
                        </p>
                    </div>
                    <span class="dw-status-badge <?= e($webhookStatusClass) ?>"><?= e($webhookStatusText) ?></span>
                </div>
            </section>
        </div>

        <?php if ($hasWebhookDeliveryError): ?>
            <div class="dw-alert dw-alert-error" style="margin-top:22px">
                <i class="fas fa-triangle-exclamation"></i>
                <div>
                    <strong><?= $isWebhookTimeout ? 'Telegram не дождался ответа webhook' : 'Последняя ошибка доставки Telegram' ?></strong><br>
                    <?= e($lastWebhookError) ?>
                    <?php if ($lastWebhookErrorDate > 0): ?>
                        <br><small><?= e(date('d.m.Y H:i:s', $lastWebhookErrorDate)) ?></small>
                    <?php endif; ?>
                    <?php if ($isWebhookTimeout && $localWebhookWorks): ?>
                        <p style="margin:10px 0 0">Локальный журнал уже подтверждает успешную обработку более нового сообщения. Запись Telegram является исторической.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($botChecked && !$botApiReachable && !$tokenRejected): ?>
            <div class="dw-alert dw-alert-warning" style="margin-top:22px">
                <i class="fas fa-network-wired"></i>
                <div>
                    <strong>Не прошла только исходящая проверка API.</strong><br>
                    Входящий webhook может продолжать работать: ответы на <code>/start</code> возвращаются прямо в HTTP-ответе Telegram
                    и не требуют отдельного соединения сайта с <code>api.telegram.org</code>. Клиент 1.0.6 использует сетевой стек хостинга
                    автоматически и больше не принуждает все запросы к IPv4.
                </div>
            </div>
        <?php endif; ?>

        <?php if ($lastHandlerError !== ''): ?>
            <div class="dw-alert dw-alert-error" style="margin-top:22px">
                <i class="fas fa-code"></i>
                <div><strong>Последняя ошибка обработчика:</strong><br><?= e($lastHandlerError) ?></div>
            </div>
        <?php endif; ?>

        <section class="dw-panel" style="margin-top:22px">
            <div class="dw-panel-heading"><h2>Диагностика подключения</h2></div>
            <div class="dw-diagnostic-list">
                <div class="dw-diagnostic-row"><span>Адрес сайта</span><strong><?= e((string) DEEPWORLD_SITE_URL) ?></strong></div>
                <div class="dw-diagnostic-row"><span>Исходящий API</span><strong><?= e($botStatusText) ?></strong></div>
                <div class="dw-diagnostic-row"><span>Последняя ручная проверка</span><strong><?= $checkedAt > 0 ? e(date('d.m.Y H:i:s', $checkedAt)) : 'Не запускалась' ?></strong></div>
                <div class="dw-diagnostic-row"><span>HTTP-код Telegram API</span><strong><?= $botChecked && (int) ($botResult['http_code'] ?? 0) > 0 ? (int) $botResult['http_code'] : '—' ?></strong></div>
                <div class="dw-diagnostic-row"><span>Сетевой транспорт</span><strong><?= e($transportLabel) ?></strong></div>
                <div class="dw-diagnostic-row"><span>IP Telegram API</span><strong><?= $transportIp !== '' ? e($transportIp) : '—' ?></strong></div>
                <div class="dw-diagnostic-row"><span>Время запроса</span><strong><?= $transportTime > 0 ? e(number_format($transportTime, 3, '.', '') . ' с') : '—' ?></strong></div>
                <div class="dw-diagnostic-row"><span>Последнее входящее обновление</span><strong><?= $lastUpdateAt > 0 ? e(date('d.m.Y H:i:s', $lastUpdateAt)) : 'Ещё не получено' ?></strong></div>
                <div class="dw-diagnostic-row"><span>Последний webhook-ответ</span><strong><?= $lastReplyAt > 0 ? e(date('d.m.Y H:i:s', $lastReplyAt)) : 'Ещё не отправлен' ?></strong></div>
                <div class="dw-diagnostic-row"><span>Настроенный webhook</span><strong><?= $currentWebhookUrl !== '' ? e(preg_replace('/\?key=.*/', '?key=••••••', $currentWebhookUrl) ?? $currentWebhookUrl) : ($webhookChecked ? 'Не установлен' : 'Не проверялся') ?></strong></div>
                <div class="dw-diagnostic-row"><span>Ожидаемый адрес</span><strong><?= e(preg_replace('/\?key=.*/', '?key=••••••', $expectedWebhookUrl) ?? $expectedWebhookUrl) ?></strong></div>
                <div class="dw-diagnostic-row"><span>IP webhook у Telegram</span><strong><?= !empty($webhook['ip_address']) ? e((string) $webhook['ip_address']) : '—' ?></strong></div>
            </div>
        </section>

        <?php if ($attempts !== []): ?>
            <section class="dw-panel" style="margin-top:22px">
                <div class="dw-panel-heading"><h2>Сетевые попытки</h2></div>
                <div class="table-responsive">
                    <table class="dw-table">
                        <thead><tr><th>Транспорт</th><th>IP</th><th>HTTP</th><th>Время</th><th>Результат</th></tr></thead>
                        <tbody>
                        <?php foreach ($attempts as $attempt): ?>
                            <tr>
                                <td><?= e((string) ($attempt['transport'] ?? '—')) ?></td>
                                <td><?= e((string) ($attempt['primary_ip'] ?? '—') ?: '—') ?></td>
                                <td><?= (int) ($attempt['http_code'] ?? 0) ?: '—' ?></td>
                                <td><?= e(number_format((float) ($attempt['total_time'] ?? 0.0), 3, '.', '') . ' с') ?></td>
                                <td><?= !empty($attempt['error']) ? e((string) $attempt['error']) : 'Ответ получен' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <section class="dw-settings-card" style="margin-top:22px">
            <div class="dw-section-heading">
                <div>
                    <span class="dw-section-kicker">Управление</span>
                    <h2>Подключение Telegram к сайту</h2>
                    <p style="margin:6px 0 0;color:var(--dw-muted)">Обычное открытие страницы больше не выполняет внешние сетевые запросы.</p>
                </div>
            </div>
            <div class="dw-auth-actions">
                <form method="post" data-loading-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="check">
                    <button class="btn btn-primary" type="submit"><i class="fas fa-stethoscope"></i> Проверить Telegram API</button>
                </form>
                <form method="post" data-loading-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="install">
                    <button class="btn btn-outline" type="submit"><i class="fas fa-plug-circle-bolt"></i> Установить webhook заново</button>
                </form>
                <form method="post" data-loading-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <button class="btn btn-outline" type="submit"><i class="fas fa-link-slash"></i> Отключить webhook</button>
                </form>
                <a class="btn btn-outline" href="/pages/admin_telegram.php"><i class="fas fa-rotate"></i> Обновить страницу</a>
                <a class="btn btn-outline" href="https://t.me/<?= e(telegram_bot_username()) ?>" target="_blank" rel="noopener"><i class="fab fa-telegram-plane"></i> Открыть бота</a>
            </div>
        </section>
    </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
