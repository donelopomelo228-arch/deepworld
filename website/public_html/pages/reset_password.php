<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle = 'Новый пароль — DeepWorld';
$pageDescription = 'Создание нового пароля для аккаунта DeepWorld.';
$pageRobots = 'noindex,nofollow';
$error = '';
$message = '';
$plainToken = trim((string) ($_POST['token'] ?? $_GET['token'] ?? ''));
$user = null;

function reset_password_find_user(string $plainToken): ?array
{
    if ($plainToken === '' || strlen($plainToken) > 256 || !db_column_exists('users', 'reset_token')) return null;
    $candidates = [hash_token($plainToken), $plainToken]; // второй вариант — совместимость со старыми ссылками
    $stmt = db()->prepare('SELECT id,username,email,reset_token FROM users WHERE reset_token IN (?,?) AND (reset_token_expires IS NULL OR reset_token_expires>NOW()) LIMIT 1');
    $stmt->execute($candidates);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

try {
    $user = reset_password_find_user($plainToken);
} catch (Throwable $exception) {
    error_log('Reset token lookup [' . request_id() . ']: ' . $exception->getMessage());
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $limit = rate_limit_consume('password_reset.submit', client_ip(), 6, 1800, 1800);

    if (!$limit['allowed']) $error = rate_limit_message($limit['retry_after']);
    elseif (!$user) $error = 'Ссылка восстановления недействительна или срок её действия истёк.';
    elseif (strlen($password) < 8 || strlen($password) > 72) $error = 'Пароль должен содержать от 8 до 72 символов.';
    elseif (!preg_match('/[A-Za-zА-Яа-я]/u', $password) || !preg_match('/\d/', $password)) $error = 'Используйте в пароле буквы и цифры.';
    elseif ($password !== $confirm) $error = 'Пароли не совпадают.';
    else {
        try {
            db()->beginTransaction();
            $update = db()->prepare('UPDATE users SET password_hash=?,reset_token=NULL,reset_token_expires=NULL,updated_at=NOW() WHERE id=? AND reset_token=?');
            $update->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id'], (string) $user['reset_token']]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Ссылка восстановления уже использована.');
            }
            $revoked = user_revoke_auth_sessions((int) $user['id']);
            db()->commit();
            user_log_activity(
                (int) $user['id'],
                'password_reset',
                sprintf(
                    'Пароль восстановлен через email; отозваны сессии: браузер %d, лаунчер %d, игра %d',
                    $revoked['browser'],
                    $revoked['launcher'],
                    $revoked['game']
                )
            );
            try {
                notification_user((int) $user['id'], 'security', 'Пароль восстановлен', 'Пароль аккаунта был изменён через ссылку восстановления.', '/pages/account_settings.php#settings-security', 'fa-key', 'high', null, 'password-reset-' . $user['id'] . '-' . time());
            } catch (Throwable $notificationError) {
                error_log('Password reset notification [' . request_id() . ']: ' . $notificationError->getMessage());
            }
            $message = 'Пароль изменён. Теперь вы можете войти в аккаунт.';
            $user = null;
            $plainToken = '';
        } catch (Throwable $exception) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('Password reset [' . request_id() . ']: ' . $exception->getMessage());
            $error = 'Не удалось изменить пароль. Попробуйте позже.';
        }
    }
}

require_once app_path('includes/header.php');
?>
<main class="dw-auth-page"><div class="container"><div class="dw-auth-shell">
<section class="dw-auth-card"><h1 class="dw-auth-title">Создайте новый пароль</h1><p class="dw-auth-subtitle">После изменения будут завершены постоянные сессии сайта, лаунчера и игры.</p>
<?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>
<?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><a class="btn btn-primary" href="/api/login.php">Перейти ко входу</a>
<?php elseif ($user): ?><form class="dw-auth-form" method="post" data-loading-form><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($plainToken) ?>"><div class="dw-field"><label for="password">Новый пароль</label><input type="password" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password"></div><div class="dw-field"><label for="confirm_password">Повторите пароль</label><input type="password" id="confirm_password" name="confirm_password" minlength="8" maxlength="72" required autocomplete="new-password"></div><div class="dw-auth-actions"><button class="btn btn-primary" type="submit"><i class="fas fa-key"></i> Изменить пароль</button></div></form>
<?php else: ?><div class="dw-alert dw-alert-error"><i class="fas fa-link-slash"></i><div>Ссылка восстановления недействительна или уже использована.</div></div><a class="btn btn-outline" href="/pages/forgot_password.php">Запросить новую ссылку</a><?php endif; ?></section>
<aside class="dw-auth-aside"><span class="dw-badge">Защита аккаунта</span><h2>Новый пароль — новые сессии</h2><p class="dw-auth-subtitle">Не используйте пароль от почты или других сервисов. Подойдёт уникальная фраза с буквами и цифрами.</p></aside>
</div></div></main>
<?php require_once app_path('includes/footer.php'); ?>
