<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_admin();
require_once app_path('includes/database_schema.php');
require_once app_path('includes/forum.php');

$pageTitle = 'Состояние системы — DeepWorld';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';

/** @return int<0,max> */
function system_ini_bytes(string $value): int
{
    $value = trim($value);
    if ($value === '') return 0;
    $number = (float) $value;
    return match (strtolower(substr($value, -1))) {
        'g' => (int) ($number * 1024 * 1024 * 1024),
        'm' => (int) ($number * 1024 * 1024),
        'k' => (int) ($number * 1024),
        default => max(0, (int) $number),
    };
}

function system_format_bytes(int $bytes): string
{
    if ($bytes < 1024) return $bytes . ' Б';
    if ($bytes < 1024 ** 2) return number_format($bytes / 1024, 1, ',', ' ') . ' КБ';
    if ($bytes < 1024 ** 3) return number_format($bytes / (1024 ** 2), 1, ',', ' ') . ' МБ';
    return number_format($bytes / (1024 ** 3), 1, ',', ' ') . ' ГБ';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    try {
        $removed = 0;
        if (db_table_exists('user_sessions')) {
            $removed += db()->exec('DELETE FROM user_sessions WHERE expires_at<=NOW()');
        }
        if (db_table_exists('rate_limits')) {
            $removed += db()->exec('DELETE FROM rate_limits WHERE blocked_until<NOW() AND window_started_at<DATE_SUB(NOW(),INTERVAL 2 DAY)');
        }
        if (db_table_exists('server_monitor_samples')) {
            $removed += db()->exec('DELETE FROM server_monitor_samples WHERE created_at<DATE_SUB(NOW(),INTERVAL 30 DAY)');
        }
        if (db_table_exists('forum_webhook_events')) {
            $removed += db()->exec("DELETE FROM forum_webhook_events WHERE created_at<DATE_SUB(NOW(),INTERVAL 90 DAY) AND status IN ('processed','ignored')");
        }
        user_log_activity(current_user_id(), 'system_maintenance', 'Выполнена очистка служебных записей: ' . $removed);
        $message = 'Обслуживание выполнено. Удалено служебных записей: ' . $removed . '.';
    } catch (Throwable $exception) {
        error_log('System maintenance [' . request_id() . ']: ' . $exception->getMessage());
        $error = 'Не удалось выполнить обслуживание. Подробности записаны в журнал.';
    }
}

$requiredExtensions = [
    'pdo_mysql' => ['PDO MySQL', true],
    'mbstring' => ['Multibyte String', true],
    'openssl' => ['OpenSSL', true],
    'fileinfo' => ['Fileinfo', true],
    'json' => ['JSON', true],
    'curl' => ['cURL', false],
    'gd' => ['GD (обработка аватаров)', false],
];
$extensionRows = [];
foreach ($requiredExtensions as $extension => [$label, $required]) {
    $extensionRows[] = [
        'label' => $label,
        'loaded' => extension_loaded($extension),
        'required' => $required,
    ];
}

$directoryRows = [];
foreach (['uploads', 'uploads/avatars', 'uploads/skins', 'downloads'] as $directory) {
    $path = app_path($directory);
    $directoryRows[] = [
        'label' => $directory,
        'exists' => is_dir($path),
        'writable' => is_dir($path) && is_writable($path),
    ];
}

$expectedTables = array_keys(deepworld_required_columns());
foreach (deepworld_table_statements() as $statement) {
    if (preg_match('/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`?([a-zA-Z0-9_]+)/i', $statement, $match)) {
        $expectedTables[] = $match[1];
    }
}
$expectedTables = array_values(array_unique($expectedTables));
$missingTables = array_values(array_filter($expectedTables, static fn (string $table): bool => !db_table_exists($table)));
$missingColumns = [];
foreach (deepworld_required_columns() as $table => $columns) {
    if (!db_table_exists($table)) continue;
    foreach (array_keys($columns) as $column) {
        if (!db_column_exists($table, $column)) $missingColumns[] = $table . '.' . $column;
    }
}

$phpMailerVersion = 'не определена';
try {
    require_once app_path('PHPMailer/src/Exception.php');
    require_once app_path('PHPMailer/src/PHPMailer.php');
    if (defined('PHPMailer\\PHPMailer\\PHPMailer::VERSION')) {
        $phpMailerVersion = \PHPMailer\PHPMailer\PHPMailer::VERSION;
    }
} catch (Throwable) {
}

$uploadLimit = min(
    system_ini_bytes((string) ini_get('upload_max_filesize')),
    system_ini_bytes((string) ini_get('post_max_size'))
);
$criticalReady = PHP_VERSION_ID >= 80100
    && $missingTables === []
    && $missingColumns === []
    && !array_filter($extensionRows, static fn (array $row): bool => $row['required'] && !$row['loaded'])
    && !array_filter($directoryRows, static fn (array $row): bool => !$row['exists'] || !$row['writable']);

require_once app_path('includes/header.php');
?>
<main class="dw-admin-page">
    <div class="container">
        <section class="dw-account-hero">
            <div>
                <span class="dw-eyebrow"><i class="fas fa-stethoscope"></i> Диагностика</span>
                <h1 class="dw-account-title">Состояние системы</h1>
                <p class="dw-account-email">Проверка окружения, базы данных, каталогов и интеграций DeepWorld.</p>
            </div>
            <a class="btn btn-outline" href="/pages/admin.php"><i class="fas fa-arrow-left"></i> К панели</a>
        </section>

        <?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?>
        <?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>

        <div class="dw-admin-stat-grid">
            <article><span>Общая готовность</span><strong><?= $criticalReady ? 'Готово' : 'Требует внимания' ?></strong></article>
            <article><span>Версия проекта</span><strong>1.3.0</strong></article>
            <article><span>PHP</span><strong><?= e(PHP_VERSION) ?></strong></article>
            <article><span>Таблицы</span><strong><?= count($expectedTables) - count($missingTables) ?>/<?= count($expectedTables) ?></strong></article>
        </div>

        <div class="dw-public-grid dw-public-grid-2 dw-system-grid">
            <section class="dw-settings-card">
                <h2>Серверное окружение</h2>
                <div class="dw-diagnostic">
                    <div class="dw-diagnostic-row"><span>PHP 8.1+</span><strong><?= PHP_VERSION_ID >= 80100 ? 'Да' : 'Нет' ?></strong></div>
                    <div class="dw-diagnostic-row"><span>Режим приложения</span><strong><?= e(APP_ENV) ?></strong></div>
                    <div class="dw-diagnostic-row"><span>Отладка</span><strong><?= APP_DEBUG ? 'Включена — отключите на боевом сайте' : 'Отключена' ?></strong></div>
                    <div class="dw-diagnostic-row"><span>Лимит загрузки</span><strong><?= e(system_format_bytes($uploadLimit)) ?></strong></div>
                    <div class="dw-diagnostic-row"><span>PHPMailer</span><strong><?= e($phpMailerVersion) ?></strong></div>
                    <div class="dw-diagnostic-row"><span>APP_KEY</span><strong><?= app_encryption_ready() ? 'Готов' : 'Не настроен' ?></strong></div>
                </div>
            </section>

            <section class="dw-settings-card">
                <h2>Расширения PHP</h2>
                <div class="dw-system-check-list">
                    <?php foreach ($extensionRows as $row): ?>
                        <div class="dw-system-check <?= $row['loaded'] ? 'is-ok' : ($row['required'] ? 'is-error' : 'is-warning') ?>">
                            <i class="fas fa-<?= $row['loaded'] ? 'circle-check' : 'circle-exclamation' ?>"></i>
                            <span><?= e($row['label']) ?><?= $row['required'] ? '' : ' · необязательно' ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="dw-settings-card">
                <h2>Каталоги проекта</h2>
                <div class="dw-system-check-list">
                    <?php foreach ($directoryRows as $row): ?>
                        <?php $ok = $row['exists'] && $row['writable']; ?>
                        <div class="dw-system-check <?= $ok ? 'is-ok' : 'is-error' ?>">
                            <i class="fas fa-<?= $ok ? 'folder-open' : 'folder-minus' ?>"></i>
                            <span><?= e($row['label']) ?></span>
                            <strong><?= !$row['exists'] ? 'не найден' : ($row['writable'] ? 'доступен' : 'нет записи') ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="dw-settings-card">
                <h2>База данных</h2>
                <div class="dw-diagnostic">
                    <div class="dw-diagnostic-row"><span>Подключение</span><strong><?= e(db_current_database()) ?></strong></div>
                    <div class="dw-diagnostic-row"><span>Отсутствующие таблицы</span><strong><?= count($missingTables) ?></strong></div>
                    <div class="dw-diagnostic-row"><span>Отсутствующие поля</span><strong><?= count($missingColumns) ?></strong></div>
                </div>
                <?php if ($missingTables || $missingColumns): ?>
                    <div class="dw-alert dw-alert-warning" style="margin-top:16px"><i class="fas fa-database"></i><div>Запустите <a href="/pages/admin_database.php">обновление структуры базы</a>.</div></div>
                <?php endif; ?>
            </section>

            <section class="dw-settings-card">
                <h2>Будущий форум IPB</h2>
                <div class="dw-diagnostic">
                    <div class="dw-diagnostic-row"><span>Форум включён</span><strong><?= FORUM_ENABLED ? 'Да' : 'Нет' ?></strong></div>
                    <div class="dw-diagnostic-row"><span>REST API</span><strong><?= forum_api_configured() ? 'Настроен' : 'Ожидает настройки' ?></strong></div>
                    <div class="dw-diagnostic-row"><span>OAuth</span><strong><?= forum_oauth_configured() ? 'Настроен' : 'Ожидает настройки' ?></strong></div>
                    <div class="dw-diagnostic-row"><span>Webhook secret</span><strong><?= FORUM_WEBHOOK_SECRET !== '' ? 'Настроен' : 'Не задан' ?></strong></div>
                </div>
                <a class="btn btn-outline" style="margin-top:16px" href="/pages/admin_forum.php"><i class="fas fa-comments"></i> Настройки форума</a>
            </section>

            <section class="dw-settings-card">
                <h2>Обслуживание</h2>
                <p>Удаляет только истёкшие сессии, старые ограничения запросов, старую историю мониторинга и обработанные webhook-события.</p>
                <form method="post" onsubmit="return confirm('Выполнить безопасную очистку служебных записей?')">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary" type="submit"><i class="fas fa-broom"></i> Выполнить обслуживание</button>
                </form>
            </section>
        </div>
    </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
