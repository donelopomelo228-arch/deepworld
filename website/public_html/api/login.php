<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

$redirectAfterLogin = safe_internal_path($_POST['redirect'] ?? $_GET['redirect'] ?? '/pages/dashboard.php');
if (is_authenticated()) {
    redirect($redirectAfterLogin);
}

$error = '';
$success = '';
$reason = (string) ($_GET['reason'] ?? '');
if ($reason === 'blocked') {
    $error = 'Аккаунт отключён. Обратитесь к администрации проекта.';
} elseif ($reason === 'user_not_found') {
    $error = 'Сессия устарела. Выполните вход ещё раз.';
}

function log_login_attempt(?int $userId, bool $success, ?string $reason = null): void
{
    if (!db_table_exists('login_history')) return;
    try {
        db()->prepare('INSERT INTO login_history(user_id,ip_address,user_agent,success,failure_reason) VALUES(?,?,?,?,?)')
            ->execute([
                $userId,
                client_ip(),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 500),
                $success ? 1 : 0,
                $reason !== null ? substr($reason, 0, 100) : null,
            ]);
    } catch (Throwable $exception) {
        error_log('Login history: ' . $exception->getMessage());
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $login = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);

    if ($login === '' || $password === '') {
        $error = 'Заполните все поля.';
    } elseif (mb_strlen($login) > 190 || strlen($password) > 200) {
        $error = 'Некорректные данные входа.';
    } else {
        $normalizedLogin = mb_strtolower($login);
        $ipLimit = rate_limit_consume('login.ip', client_ip(), 8, 900, 900);
        $accountLimit = rate_limit_consume('login.account', $normalizedLogin, 10, 900, 900);
        if (!$ipLimit['allowed'] || !$accountLimit['allowed']) {
            $error = rate_limit_message(max($ipLimit['retry_after'], $accountLimit['retry_after']));
            log_login_attempt(null, false, 'rate_limit');
        } else {
            try {
                $user = user_find_by_login($login);
                $hash = is_array($user) ? (string) ($user['password_hash'] ?? '') : '$2y$12$5FLB9eXIX6CFpzKns1A1su9D5f1xi9ZTV18ckP3fok8YnRGoNWKS2';
                $valid = password_verify($password, $hash);

                if (!$user || !$valid) {
                    $error = 'Неверный логин или пароль.';
                    log_login_attempt($user ? (int) $user['id'] : null, false, 'invalid_credentials');
                } elseif (!(int) ($user['is_active'] ?? 0) || (string) ($user['status'] ?? 'active') === 'blocked') {
                    $error = 'Аккаунт заблокирован. Обратитесь к администрации.';
                    log_login_attempt((int) $user['id'], false, 'account_blocked');
                } else {
                    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                        db()->prepare('UPDATE users SET password_hash=? WHERE id=?')
                            ->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
                    }
                    auth_login_user($user, $remember);
                    log_login_attempt((int) $user['id'], true);
                    rate_limit_clear('login.account', $normalizedLogin);
                    rate_limit_clear('login.ip', client_ip());
                    redirect($redirectAfterLogin);
                }
            } catch (Throwable $exception) {
                error_log('Login [' . request_id() . ']: ' . $exception->getMessage());
                $error = 'Не удалось выполнить вход. Попробуйте позже.';
            }
        }
    }
}

$pageTitle = 'Вход в аккаунт — DeepWorld';
$pageDescription = 'Вход в личный кабинет DeepWorld';
require_once app_path('includes/header.php');
?>
<main class="dw-auth-page">
    <div class="container">
        <div class="dw-auth-shell">
            <section class="dw-auth-card" aria-labelledby="login-title">
                <h1 id="login-title" class="dw-auth-title">С возвращением</h1>
                <p class="dw-auth-subtitle">Войдите, чтобы управлять профилем, скинами и настройками аккаунта.</p>
                <?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>
                <?php if ($success): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($success) ?></div></div><?php endif; ?>
                <form class="dw-auth-form" method="post" data-loading-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="redirect" value="<?= e($redirectAfterLogin) ?>">
                    <div class="dw-field"><label for="login">Логин или email</label><input type="text" id="login" name="login" autocomplete="username" required maxlength="190" placeholder="Введите логин или email" value="<?= e($_POST['login'] ?? '') ?>"></div>
                    <div class="dw-field"><label for="password">Пароль</label><input type="password" id="password" name="password" autocomplete="current-password" required maxlength="200" placeholder="Введите пароль"></div>
                    <label class="dw-check" for="remember"><input type="checkbox" id="remember" name="remember" <?= isset($_POST['remember']) ? 'checked' : '' ?>><span>Запомнить меня на этом устройстве</span></label>
                    <div class="dw-auth-actions"><button type="submit" class="btn btn-primary"><i class="fas fa-right-to-bracket"></i> Войти</button></div>
                </form>
                <div class="dw-auth-links"><a href="/pages/forgot_password.php">Забыли пароль?</a><a href="/api/register.php">Создать аккаунт</a></div>
            </section>
            <aside class="dw-auth-aside"><span class="dw-badge">DeepWorld ID</span><h2>Один аккаунт для всего проекта</h2><p class="dw-auth-subtitle">Личный кабинет станет единой точкой доступа к сайту, лаунчеру, форуму и игровым сервисам.</p><ul class="dw-feature-list"><li><i class="fas fa-user-shield"></i><div><strong>Безопасность</strong>Управляйте паролем и активными сессиями.</div></li><li><i class="fas fa-shirt"></i><div><strong>Персонализация</strong>Загружайте аватар и Minecraft-скин.</div></li><li><i class="fas fa-gamepad"></i><div><strong>Игровой профиль</strong>Следите за статистикой и серверными операциями.</div></li></ul></aside>
        </div>
    </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
