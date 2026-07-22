<?php
declare(strict_types=1);
require_once dirname(__DIR__, 4) . '/config/bootstrap.php';
require_post();

$data = request_json();
$login = trim((string) ($data['login'] ?? ''));
$password = (string) ($data['password'] ?? '');
$device = [
    'device_id' => $data['device_id'] ?? '',
    'device_name' => $data['device_name'] ?? 'DeepWorld Launcher',
    'platform' => $data['platform'] ?? 'unknown',
    'app_version' => $data['app_version'] ?? 'development',
];

if ($login === '' || $password === '' || mb_strlen($login) > 190 || strlen($password) > 200) {
    json_error('Введите логин и пароль.', 422, ['code' => 'invalid_credentials']);
}

$normalizedLogin = mb_strtolower($login);
$ipLimit = rate_limit_consume('launcher.login.ip', client_ip(), 10, 900, 900);
$accountLimit = rate_limit_consume('launcher.login.account', $normalizedLogin, 12, 900, 900);
if (!$ipLimit['allowed'] || !$accountLimit['allowed']) {
    json_error(rate_limit_message(max($ipLimit['retry_after'], $accountLimit['retry_after'])), 429, [
        'code' => 'rate_limited',
        'retry_after' => max($ipLimit['retry_after'], $accountLimit['retry_after']),
    ]);
}

try {
    launcher_device_id($device['device_id']);
    $user = user_find_by_login($login);
    $dummyHash = '$2y$12$5FLB9eXIX6CFpzKns1A1su9D5f1xi9ZTV18ckP3fok8YnRGoNWKS2';
    $hash = is_array($user) ? (string) ($user['password_hash'] ?? '') : $dummyHash;
    $valid = password_verify($password, $hash);
    if (!$user || !$valid) {
        if (db_table_exists('login_history')) {
            db()->prepare('INSERT INTO login_history(user_id,ip_address,user_agent,success,failure_reason) VALUES(?,?,?,?,?)')
                ->execute([$user['id'] ?? null, client_ip(), 'DeepWorld Launcher', 0, 'invalid_credentials']);
        }
        json_error('Неверный логин или пароль.', 401, ['code' => 'invalid_credentials']);
    }
    if (!(int) ($user['is_active'] ?? 0) || (string) ($user['status'] ?? 'active') === 'blocked') {
        json_error('Аккаунт заблокирован.', 403, ['code' => 'account_blocked']);
    }
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash=? WHERE id=?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
    }
    $tokens = launcher_issue_token_pair($user, $device);
    if (db_table_exists('login_history')) {
        db()->prepare('INSERT INTO login_history(user_id,ip_address,user_agent,success,failure_reason) VALUES(?,?,?,?,NULL)')
            ->execute([(int) $user['id'], client_ip(), 'DeepWorld Launcher', 1]);
    }
    rate_limit_clear('launcher.login.account', $normalizedLogin);
    rate_limit_clear('launcher.login.ip', client_ip());
    json_success([
        'user' => launcher_user_payload($user),
        'tokens' => $tokens,
        'limits' => ['max_accounts' => 5, 'max_devices' => LAUNCHER_MAX_DEVICES],
    ], 'Вход выполнен.');
} catch (InvalidArgumentException $exception) {
    json_error($exception->getMessage(), 422, ['code' => 'invalid_device']);
} catch (Throwable $exception) {
    error_log('Launcher login [' . request_id() . ']: ' . $exception->getMessage());
    json_error('Не удалось выполнить вход.', 500, ['code' => 'launcher_login_failed', 'request_id' => request_id()]);
}
