<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/telegram.php');
require_auth();

$pageTitle = 'Подключение Telegram — DeepWorld';
$pageRobots = 'noindex,nofollow';
$error = '';
$connectUrl = '';
$connectCommand = '';
$schemaReady = false;

$requiredColumns = ['telegram_chat_id', 'telegram_code', 'telegram_code_expires'];
$missingColumns = array_values(array_filter(
    $requiredColumns,
    static fn (string $column): bool => !db_column_exists('users', $column)
));
$schemaReady = $missingColumns === [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();

    if (!$schemaReady) {
        $error = 'Не удалось подготовить структуру базы для Telegram. Обновите базу через административную панель.';
    } else {
        try {
            $stmt = db()->prepare('SELECT telegram_chat_id FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([current_user_id()]);

            if ((string) $stmt->fetchColumn() !== '') {
                $_SESSION['message'] = 'Telegram уже подключён.';
                redirect('/pages/account_settings.php#settings-connections');
            }

            $code = bin2hex(random_bytes(16));
            $stmt = db()->prepare(
                'UPDATE users
                 SET telegram_code = ?, telegram_code_expires = DATE_ADD(NOW(), INTERVAL 10 MINUTE)
                 WHERE id = ?'
            );
            $stmt->execute([$code, current_user_id()]);

            $_SESSION['telegram_link_code'] = $code;
            $connectCommand = '/start ' . $code;
            $connectUrl = 'https://t.me/' . rawurlencode(telegram_bot_username()) . '?start=' . rawurlencode($code);
        } catch (Throwable $e) {
            error_log('Telegram link: ' . $e->getMessage());
            $error = 'Не удалось создать код подключения. Попробуйте ещё раз.';
        }
    }
}

require_once app_path('includes/header.php');
?>
<main class="dw-auth-page">
    <div class="container">
        <div class="dw-auth-shell">
            <section class="dw-auth-card">
                <span class="dw-eyebrow"><i class="fab fa-telegram-plane"></i> Подключения</span>
                <h1 class="dw-auth-title">Подключение Telegram</h1>
                <p class="dw-auth-subtitle">Создайте одноразовый код и запустите бота. Код действует 10 минут.</p>

                <?php if (!$schemaReady): ?>
                    <div class="dw-alert dw-alert-error">
                        <i class="fas fa-database"></i>
                        <div>
                            Для Telegram ещё не подготовлены поля базы данных.
                            <?php if (is_admin()): ?>
                                Откройте <a href="/pages/admin_database.php">управление базой данных</a> и нажмите «Проверить и обновить».
                            <?php else: ?>
                                Сообщите администратору проекта.
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($error): ?>
                    <div class="dw-alert dw-alert-error">
                        <i class="fas fa-circle-exclamation"></i>
                        <div><?= e($error) ?></div>
                    </div>
                <?php elseif ($connectUrl): ?>
                    <div class="dw-alert dw-alert-success">
                        <i class="fas fa-circle-check"></i>
                        <div>Код создан. Откройте специальную ссылку и нажмите кнопку запуска в Telegram.</div>
                    </div>


                    <div class="dw-auth-actions">
                        <a class="btn btn-primary" href="<?= e($connectUrl) ?>" target="_blank" rel="noopener noreferrer">
                            <i class="fab fa-telegram-plane"></i> Открыть Telegram-бота
                        </a>
                        <a class="btn btn-outline" href="/pages/account_settings.php#settings-connections">
                            <i class="fas fa-arrow-left"></i> В настройки
                        </a>
                    </div>

                    <div class="dw-settings-card" style="margin-top:22px;padding:18px">
                        <div class="dw-section-heading" style="margin-bottom:12px">
                            <div>
                                <span class="dw-section-kicker">Резервный способ</span>
                                <h2 style="font-size:1.05rem">Команда с кодом</h2>
                            </div>
                        </div>
                        <div class="dw-copy-row">
                            <code class="dw-copy-value"><?= e($connectCommand) ?></code>
                            <button class="dw-icon-button" type="button" data-copy="<?= e($connectCommand) ?>" aria-label="Скопировать команду">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>

                    <p class="dw-form-hint">
                        Важно: обычная команда <code>/start</code> только открывает приветствие и не привязывает аккаунт.
                        Используйте кнопку выше или отправьте боту команду целиком вместе с кодом. Создание кода не выполняет
                        исходящих запросов к Telegram API и поэтому не зависит от временных сетевых ограничений хостинга.
                    </p>
                <?php else: ?>
                    <form method="post" data-loading-form>
                        <?= csrf_field() ?>
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-key"></i> Создать код подключения
                        </button>
                    </form>
                    <div class="dw-auth-links">
                        <a href="/pages/account_settings.php#settings-connections">Вернуться в настройки</a>
                    </div>
                <?php endif; ?>
            </section>

            <aside class="dw-auth-aside">
                <span class="dw-badge">Уведомления</span>
                <h2>Связь с аккаунтом</h2>
                <p class="dw-auth-subtitle">Telegram пригодится для уведомлений о входах, важных изменениях и событиях проекта.</p>
                <ul class="dw-feature-list" style="margin-top:20px">
                    <li><i class="fas fa-shield-halved"></i><div>Код одноразовый и автоматически истекает.</div></li>
                    <li><i class="fas fa-link"></i><div>Специальная ссылка передаёт боту код привязки.</div></li>
                    <li><i class="fas fa-link-slash"></i><div>Подключение можно отключить в любой момент.</div></li>
                </ul>
            </aside>
        </div>
    </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
