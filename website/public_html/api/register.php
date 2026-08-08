<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
if (is_authenticated()) redirect('/pages/dashboard.php');

$pageTitle = 'Регистрация — DeepWorld';
$pageDescription = 'Создание единого аккаунта DeepWorld.';
$error = '';
$username = trim((string) ($_POST['username'] ?? ''));
$email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    $errors = [];
    $limit = rate_limit_consume('registration.ip', client_ip(), 3, 3600, 3600);

    if (!$limit['allowed']) $errors[] = rate_limit_message($limit['retry_after']);
    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) $errors[] = 'Игровой ник: 3–20 символов, латиница, цифры и _.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = 'Введите корректный email.';
    if (strlen($password) < 8 || strlen($password) > 72) $errors[] = 'Пароль должен содержать от 8 до 72 символов.';
    if (!preg_match('/[A-Za-zА-Яа-я]/u', $password) || !preg_match('/\d/', $password)) $errors[] = 'Добавьте в пароль буквы и цифры.';
    if ($password !== $confirm) $errors[] = 'Пароли не совпадают.';
    if (empty($_POST['terms'])) $errors[] = 'Необходимо принять условия использования.';
    if (empty($_POST['rules'])) $errors[] = 'Необходимо ознакомиться с правилами проекта.';
    if (empty($_POST['offer'])) $errors[] = 'Необходимо принять публичную оферту магазина.';

    if ($errors === []) {
        try {
            $stmt = db()->prepare('SELECT id FROM users WHERE username=? OR email=? LIMIT 1');
            $stmt->execute([$username, $email]);
            if ($stmt->fetchColumn()) {
                $errors[] = 'Пользователь с таким именем или email уже существует.';
            } else {
                db()->beginTransaction();
                db()->prepare('INSERT INTO users(username,email,password_hash,role,is_active,status) VALUES(?,?,?,\'user\',1,\'active\')')
                    ->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $userId = (int) db()->lastInsertId();
                user_log_activity($userId, 'registration', 'Создан аккаунт DeepWorld');
                db()->commit();
                try {
                    notification_user($userId, 'system', 'Добро пожаловать в DeepWorld!', 'Настройте профиль, скачайте лаунчер и выберите первый модовый сервер.', '/pages/dashboard.php', 'fa-wand-magic-sparkles', 'normal', null, 'welcome-user-' . $userId);
                } catch (Throwable $notificationError) {
                    error_log('Registration notification [' . request_id() . ']: ' . $notificationError->getMessage());
                }
                auth_login_user(['id' => $userId, 'username' => $username, 'email' => $email, 'role' => 'user', 'avatar' => '']);
                $_SESSION['success_message'] = 'Аккаунт создан. Добро пожаловать в DeepWorld!';
                redirect('/pages/dashboard.php');
            }
        } catch (Throwable $exception) {
            if (db()->inTransaction()) db()->rollBack();
            error_log('Registration [' . request_id() . ']: ' . $exception->getMessage());
            $errors[] = 'Не удалось создать аккаунт. Попробуйте позже.';
        }
    }
    if ($errors !== []) $error = implode("\n", array_unique($errors));
}

require_once app_path('includes/header.php');
?>
<main class="dw-auth-page"><div class="container"><div class="dw-auth-shell">
<section class="dw-auth-card" aria-labelledby="register-title"><h1 id="register-title" class="dw-auth-title">Создать аккаунт</h1><p class="dw-auth-subtitle">Зарегистрируйте DeepWorld ID для доступа к личному кабинету, форуму и лаунчеру.</p>
<?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= nl2br(e($error)) ?></div></div><?php endif; ?>
<form class="dw-auth-form" method="post" data-loading-form><?= csrf_field() ?>
<div class="dw-form-grid"><div class="dw-field"><label for="username">Игровой ник</label><input type="text" id="username" name="username" required maxlength="20" pattern="[A-Za-z0-9_]{3,20}" autocomplete="username" placeholder="Например, Steve" value="<?= e($username) ?>"></div><div class="dw-field"><label for="email">Email</label><input type="email" id="email" name="email" required maxlength="190" autocomplete="email" placeholder="you@example.com" value="<?= e($email) ?>"></div><div class="dw-field"><label for="password">Пароль</label><input type="password" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Буквы и цифры"></div><div class="dw-field"><label for="confirm_password">Повторите пароль</label><input type="password" id="confirm_password" name="confirm_password" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Повторите пароль"></div></div>
<label class="dw-check"><input type="checkbox" name="terms" required <?= !empty($_POST['terms']) ? 'checked' : '' ?>><span>Я принимаю <a href="/pages/terms.php" target="_blank">условия использования</a>.</span></label>
<label class="dw-check"><input type="checkbox" name="rules" required <?= !empty($_POST['rules']) ? 'checked' : '' ?>><span>Я ознакомлен с <a href="/pages/rules.php" target="_blank">правилами проекта</a>.</span></label>
<label class="dw-check"><input type="checkbox" name="offer" required <?= !empty($_POST['offer']) ? 'checked' : '' ?>><span>Я принимаю <a href="/pages/offer.php" target="_blank">публичную оферту</a> магазина цифровых услуг.</span></label>
<div class="dw-auth-actions"><button type="submit" class="btn btn-primary"><i class="fas fa-user-plus"></i> Зарегистрироваться</button></div></form><div class="dw-auth-links"><span>Уже есть аккаунт?</span><a href="/api/login.php">Войти</a></div></section>
<aside class="dw-auth-aside"><span class="dw-badge">Начало приключения</span><h2>Ваш профиль в мире DeepWorld</h2><p class="dw-auth-subtitle">Никнейм станет основой игрового профиля, поэтому выбирайте его внимательно.</p><ul class="dw-feature-list"><li><i class="fas fa-id-card"></i><div><strong>Единый профиль</strong>Сайт, форум, лаунчер и серверы связаны одним аккаунтом.</div></li><li><i class="fas fa-wand-magic-sparkles"></i><div><strong>Скины и аватары</strong>Настройте внешний вид персонажа.</div></li><li><i class="fas fa-users"></i><div><strong>Сообщество</strong>Участвуйте в развитии проекта.</div></li></ul></aside>
</div></div></main>
<?php require_once app_path('includes/footer.php'); ?>
