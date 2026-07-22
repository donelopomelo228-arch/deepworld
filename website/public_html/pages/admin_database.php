<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/database_schema.php');
require_admin();

$pageTitle = 'База данных — DeepWorld';
$pageDescription = 'Проверка структуры базы данных DeepWorld.';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';
$migrationResult = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    try {
        $migrationResult = deepworld_migrate_database();
        $message = 'Структура базы данных успешно обновлена и повторно проверена.';
    } catch (Throwable $e) {
        error_log('Admin database: ' . $e->getMessage());
        $error = 'Не удалось завершить обновление: ' . $e->getMessage();
    }
}

$status = deepworld_schema_status(true);
$ready = deepworld_schema_is_ready($status);
$databaseName = db_current_database();
$serverVersion = '';
$tableCount = 0;
try {
    $serverVersion = (string) db()->getAttribute(PDO::ATTR_SERVER_VERSION);
    $tableCount = (int) db()->query(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
    )->fetchColumn();
} catch (Throwable $e) {
    error_log('Database diagnostics: ' . $e->getMessage());
}

require_once app_path('includes/header.php');
?>
<main class="dw-account-page">
    <div class="container">
        <section class="dw-account-hero">
            <div>
                <span class="dw-eyebrow"><i class="fas fa-database"></i> Администрирование</span>
                <h1 class="dw-account-title">Структура базы данных</h1>
                <p class="dw-account-email">Проверка таблиц и совместимости текущей базы с кодом сайта.</p>
            </div>
            <a class="btn btn-outline" href="/pages/admin.php"><i class="fas fa-arrow-left"></i> К панели</a>
        </section>

        <?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?>
        <?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>

        <section class="dw-settings-card" style="margin-bottom:22px">
            <div class="dw-section-heading">
                <div>
                    <span class="dw-section-kicker">Подключение</span>
                    <h2><?= $databaseName !== '' ? e($databaseName) : 'База не определена' ?></h2>
                    <p style="margin:6px 0 0;color:var(--dw-muted)">Сервер: <?= e($serverVersion ?: 'не определён') ?> · обнаружено таблиц: <?= $tableCount ?></p>
                </div>
                <span class="dw-status-badge <?= $databaseName !== '' ? 'is-online' : 'is-offline' ?>"><?= $databaseName !== '' ? 'Подключено' : 'Ошибка' ?></span>
            </div>
        </section>

        <section class="dw-settings-card">
            <div class="dw-section-heading">
                <div>
                    <span class="dw-section-kicker">Состояние</span>
                    <h2><?= $ready ? 'База готова к работе' : 'Требуется обновление' ?></h2>
                    <p style="margin:6px 0 0;color:var(--dw-muted)">Миграция создаёт только недостающие таблицы и поля. Существующие данные не удаляются.</p>
                </div>
                <span class="dw-status-badge <?= $ready ? 'is-online' : 'is-maintenance' ?>"><?= $ready ? 'Готово' : 'Проверить' ?></span>
            </div>
            <form method="post" data-loading-form>
                <?= csrf_field() ?>
                <button class="btn btn-primary" type="submit"><i class="fas fa-wand-magic-sparkles"></i> Проверить и обновить</button>
            </form>
        </section>

        <section class="dw-panel" style="margin-top:22px">
            <div class="dw-panel-heading"><h2>Таблицы проекта</h2></div>
            <div style="overflow:auto">
                <table style="width:100%">
                    <thead><tr><th>Таблица</th><th>Статус</th><th>Недостающие поля</th></tr></thead>
                    <tbody>
                    <?php foreach ($status as $table => $item): ?>
                        <tr>
                            <td><code><?= e($table) ?></code></td>
                            <td><?= $item['exists'] ? '<span class="dw-status-badge is-online">Создана</span>' : '<span class="dw-status-badge is-offline">Отсутствует</span>' ?></td>
                            <td><?= $item['missing_columns'] ? e(implode(', ', $item['missing_columns'])) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if ($migrationResult && !empty($migrationResult['messages'])): ?>
            <section class="dw-settings-card">
                <h2>Выполненные изменения</h2>
                <ul class="dw-feature-list">
                    <?php foreach ($migrationResult['messages'] as $item): ?><li><i class="fas fa-check"></i><div><?= e($item) ?></div></li><?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
