<?php
declare(strict_types=1);

function auth_cookie_secure(): bool
{
    return app_request_is_https();
}

/** @return array<string,mixed> */
function remember_cookie_options(int $expires): array
{
    return [
        'expires' => $expires,
        'path' => '/',
        'domain' => '',
        'secure' => auth_cookie_secure(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function delete_remember_cookie(): void
{
    setcookie('remember_token', '', remember_cookie_options(time() - 3600));
    unset($_COOKIE['remember_token']);
}

function auth_set_remember_cookie(string $plainToken, int $expiresAt): void
{
    setcookie('remember_token', $plainToken, remember_cookie_options($expiresAt));
    $_COOKIE['remember_token'] = $plainToken;
}

function auth_delete_remember_session_by_cookie(): void
{
    $plainToken = (string) ($_COOKIE['remember_token'] ?? '');
    if ($plainToken === '' || !db_table_exists('user_sessions')) return;
    try {
        db()->prepare('DELETE FROM user_sessions WHERE session_token=?')->execute([hash_token($plainToken)]);
    } catch (Throwable $exception) {
        error_log('Remember session revoke: ' . $exception->getMessage());
    }
    delete_remember_cookie();
}

/** @param array<string,mixed> $user */
function auth_set_session_user(array $user): void
{
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['email'] = (string) $user['email'];
    $_SESSION['role'] = (string) ($user['role'] ?? 'user');
    $_SESSION['avatar'] = (string) ($user['avatar'] ?? '');
    $_SESSION['_auth_refreshed_at'] = time();
    $_SESSION['_last_activity_at'] = time();
}

function auth_create_remember_session(int $userId): void
{
    if (!db_table_exists('user_sessions')) return;

    $plainToken = random_token(32);
    $expiresAt = time() + REMEMBER_TTL;
    db()->prepare(
        'INSERT INTO user_sessions(user_id,session_token,ip_address,user_agent,created_at,last_activity,expires_at)
         VALUES(?,?,?,?,NOW(),NOW(),?)'
    )->execute([
        $userId,
        hash_token($plainToken),
        client_ip(),
        substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
        date('Y-m-d H:i:s', $expiresAt),
    ]);

    // Ограничиваем количество постоянных сессий одного аккаунта.
    db()->prepare(
        'DELETE FROM user_sessions WHERE user_id=? AND id NOT IN (
            SELECT id FROM (SELECT id FROM user_sessions WHERE user_id=? ORDER BY last_activity DESC,id DESC LIMIT 10) recent
         )'
    )->execute([$userId, $userId]);

    auth_set_remember_cookie($plainToken, $expiresAt);
    $_SESSION['_remember_touched_at'] = time();
}

/** @param array<string,mixed> $user */
function auth_login_user(array $user, bool $remember = false): void
{
    auth_delete_remember_session_by_cookie();
    session_regenerate_id(true);
    auth_set_session_user($user);

    try {
        db()->prepare('UPDATE users SET last_login=NOW() WHERE id=?')->execute([(int) $user['id']]);
        if ($remember) {
            auth_create_remember_session((int) $user['id']);
        }
        user_log_activity((int) $user['id'], 'login', 'Успешный вход в аккаунт');
    } catch (Throwable $exception) {
        error_log('Auth login post-processing: ' . $exception->getMessage());
    }
}

function touch_remember_session(): void
{
    $lastTouch = (int) ($_SESSION['_remember_touched_at'] ?? 0);
    if ((time() - $lastTouch) < 300) return;
    $token = (string) ($_COOKIE['remember_token'] ?? '');
    if ($token === '' || !db_table_exists('user_sessions')) {
        return;
    }

    try {
        db()->prepare('UPDATE user_sessions SET last_activity=NOW() WHERE session_token=? AND expires_at>NOW()')
            ->execute([hash_token($token)]);
        $_SESSION['_remember_touched_at'] = time();
    } catch (Throwable $exception) {
        error_log('Remember session touch: ' . $exception->getMessage());
    }
}

/** Восстанавливает PHP-сессию и одновременно ротирует постоянный токен. */
function check_remember_token(): bool
{
    $plainToken = (string) ($_COOKIE['remember_token'] ?? '');
    if ($plainToken === '' || !db_table_exists('user_sessions')) {
        return false;
    }

    try {
        $hash = hash_token($plainToken);
        $stmt = db()->prepare(
            'SELECT u.id,u.username,u.email,u.role,u.avatar,u.is_active,u.status,us.id AS remember_id
             FROM user_sessions us
             INNER JOIN users u ON u.id=us.user_id
             WHERE us.session_token=? AND us.expires_at>NOW() LIMIT 1'
        );
        $stmt->execute([$hash]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user || !(int) ($user['is_active'] ?? 0) || (string) ($user['status'] ?? 'active') === 'blocked') {
            db()->prepare('DELETE FROM user_sessions WHERE session_token=?')->execute([$hash]);
            delete_remember_cookie();
            return false;
        }

        $newPlainToken = random_token(32);
        $newExpiresAt = time() + REMEMBER_TTL;
        db()->beginTransaction();
        db()->prepare('DELETE FROM user_sessions WHERE id=?')->execute([(int) $user['remember_id']]);
        db()->prepare(
            'INSERT INTO user_sessions(user_id,session_token,ip_address,user_agent,created_at,last_activity,expires_at)
             VALUES(?,?,?,?,NOW(),NOW(),?)'
        )->execute([
            (int) $user['id'],
            hash_token($newPlainToken),
            client_ip(),
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            date('Y-m-d H:i:s', $newExpiresAt),
        ]);
        db()->commit();

        session_regenerate_id(true);
        auth_set_session_user($user);
        auth_set_remember_cookie($newPlainToken, $newExpiresAt);
        $_SESSION['_remember_touched_at'] = time();
        return true;
    } catch (Throwable $exception) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        error_log('Remember token restore: ' . $exception->getMessage());
        return false;
    }
}

/** Обновляет роль и статус пользователя не чаще раза в минуту. */
function auth_refresh_session_user(bool $force = false): bool
{
    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    if ($userId < 1) {
        return false;
    }

    $lastRefresh = (int) ($_SESSION['_auth_refreshed_at'] ?? 0);
    if (!$force && (time() - $lastRefresh) < 60) {
        $_SESSION['_last_activity_at'] = time();
        return true;
    }

    try {
        $user = user_find_by_id($userId);
        if (!$user || !(int) ($user['is_active'] ?? 0) || (string) ($user['status'] ?? 'active') === 'blocked') {
            auth_logout(false);
            return false;
        }
        auth_set_session_user($user);
        return true;
    } catch (Throwable $exception) {
        error_log('Auth session refresh: ' . $exception->getMessage());
        return true;
    }
}

function auth_bootstrap(): void
{
    if (!isset($_SESSION['user_id'])) {
        check_remember_token();
    } else {
        $lastActivity = (int) ($_SESSION['_last_activity_at'] ?? time());
        if ((time() - $lastActivity) > SESSION_IDLE_TTL) {
            auth_logout(false);
            return;
        }
        auth_refresh_session_user();
        touch_remember_session();
    }

    if (db_table_exists('user_sessions') && random_int(1, 100) === 1) {
        try {
            db()->exec('DELETE FROM user_sessions WHERE expires_at<=NOW()');
        } catch (Throwable $exception) {
            error_log('Session cleanup: ' . $exception->getMessage());
        }
    }
}

function require_auth(): void
{
    if (!isset($_SESSION['user_id']) && !check_remember_token()) {
        $target = safe_internal_path($_SERVER['REQUEST_URI'] ?? '/pages/dashboard.php');
        redirect('/api/login.php?redirect=' . rawurlencode($target));
    }

    if (!auth_refresh_session_user(true)) {
        redirect('/api/login.php?reason=blocked');
    }
}

function require_auth_api(): void
{
    if (!isset($_SESSION['user_id']) && !check_remember_token()) {
        json_error('Требуется авторизация.', 401);
    }
    if (!auth_refresh_session_user(true)) {
        json_error('Аккаунт недоступен.', 401);
    }
}

function get_user_role(): string
{
    return (string) ($_SESSION['role'] ?? 'user');
}

function is_admin(): bool
{
    return get_user_role() === 'admin';
}

function is_support_staff(): bool
{
    $role = get_user_role();
    return function_exists('user_role_is_staff')
        ? user_role_is_staff($role)
        : in_array($role, ['support', 'moderator', 'admin', 'helper', 'head_moderator', 'curator', 'game_designer'], true);
}

function require_admin(): void
{
    require_auth();
    if (!is_admin()) {
        redirect('/index.php');
    }
}

function require_admin_api(): void
{
    require_auth_api();
    if (!is_admin()) {
        json_error('Доступ запрещён.', 403);
    }
}

function require_support_staff(): void
{
    require_auth();
    if (!is_support_staff()) {
        redirect('/index.php');
    }
}

function auth_logout(bool $redirectAfter = true): void
{
    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    $remember = (string) ($_COOKIE['remember_token'] ?? '');
    try {
        if ($remember !== '' && db_table_exists('user_sessions')) {
            db()->prepare('DELETE FROM user_sessions WHERE session_token=?')->execute([hash_token($remember)]);
        }
        if ($userId !== null) {
            user_log_activity($userId, 'logout', 'Выход из аккаунта');
        }
    } catch (Throwable $exception) {
        error_log('Logout: ' . $exception->getMessage());
    }

    delete_remember_cookie();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'] ?? '',
            'secure' => (bool) ($params['secure'] ?? false),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }

    if ($redirectAfter) {
        redirect('/index.php');
    }
}

/** @deprecated */
function logout(): never
{
    auth_logout(true);
    exit;
}
