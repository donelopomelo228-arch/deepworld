<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle = 'Восстановление пароля — DeepWorld';
$pageDescription = 'Восстановление доступа к аккаунту DeepWorld.';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';
$email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $limit = rate_limit_consume('password_reset.ip', client_ip(), 5, 3600, 3600);
    $emailLimit = rate_limit_consume('password_reset.email', $email, 3, 3600, 3600);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $error = 'Введите корректный email.';
    } elseif (!$limit['allowed'] || !$emailLimit['allowed']) {
        $error = rate_limit_message(max($limit['retry_after'], $emailLimit['retry_after']));
    } else {
        $message = 'Если такой email зарегистрирован, мы отправили инструкцию по восстановлению.';
        try {
            $stmt = db()->prepare('SELECT id,username FROM users WHERE email=? AND is_active=1 LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                $plainToken = random_token(32);
                $tokenHash = hash_token($plainToken);
                db()->prepare('UPDATE users SET reset_token=?,reset_token_expires=DATE_ADD(NOW(),INTERVAL 1 HOUR),updated_at=NOW() WHERE id=?')
                    ->execute([$tokenHash, (int) $user['id']]);

                $resetLink = APP_URL . '/pages/reset_password.php?token=' . rawurlencode($plainToken);
                $sent = false;
                require_once app_path('config/mail.php');
                if (function_exists('sendEmail')) {
                    $sent = sendEmail(
                        $email,
                        'DeepWorld — восстановление доступа',
                        '<h2>Восстановление DeepWorld ID</h2><p>Здравствуйте, ' . e((string) $user['username']) . '.</p><p>Ссылка действует один час и предназначена для одного использования:</p><p><a href="' . e($resetLink) . '">Создать новый пароль</a></p><p>Если вы не запрашивали восстановление, просто проигнорируйте письмо.</p>',
                        true
                    );
                }
                user_log_activity((int) $user['id'], 'password_reset_request', 'Запрошено восстановление пароля');
                if (!$sent && APP_DEBUG) $message .= ' DEV: ' . $resetLink;
            }
        } catch (Throwable $exception) {
            error_log('Forgot password [' . request_id() . ']: ' . $exception->getMessage());
        }
    }
}

require_once app_path('includes/header.php');
?>
<main class="dw-auth-page"><div class="container"><div class="dw-auth-shell">
<section class="dw-auth-card"><h1 class="dw-auth-title">Восстановление пароля</h1><p class="dw-auth-subtitle">Укажите email аккаунта. Ответ одинаков для существующих и неизвестных адресов.</p>
<?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>
<?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-envelope-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?>
<form class="dw-auth-form" method="post" data-loading-form><?= csrf_field() ?><div class="dw-field"><label for="email">Email</label><input type="email" id="email" name="email" required maxlength="190" autocomplete="email" placeholder="you@example.com" value="<?= e($email) ?>"></div><div class="dw-auth-actions"><button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Отправить инструкцию</button></div></form>
<div class="dw-auth-links"><a href="/api/login.php"><i class="fas fa-arrow-left"></i> Вернуться ко входу</a></div></section>
<aside class="dw-auth-aside"><span class="dw-badge">Безопасность</span><h2>Одноразовая ссылка</h2><p class="dw-auth-subtitle">Токен хранится в базе только в виде SHA-256-хеша и становится недействительным после смены пароля.</p></aside>
</div></div></main>
<?php require_once app_path('includes/footer.php'); ?>
