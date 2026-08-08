<?php
declare(strict_types=1);

/** @return array<string,string> */
function user_role_labels(): array
{
    return [
        'user' => 'Игрок',
        'helper' => 'Хелпер',
        'moderator' => 'Модератор',
        'head_moderator' => 'Главный модератор',
        'curator' => 'Куратор',
        'game_designer' => 'Гейм дизайнер',
        'support' => 'Агент поддержки',
        'admin' => 'Администратор',
    ];
}

function user_role_label(string $role): string
{
    return user_role_labels()[$role] ?? 'Игрок';
}

function user_role_is_valid(string $role): bool
{
    return array_key_exists($role, user_role_labels());
}

/** Staff roles that can access support console. */
function user_role_is_staff(string $role): bool
{
    return in_array($role, [
        'helper',
        'moderator',
        'head_moderator',
        'curator',
        'game_designer',
        'support',
        'admin',
    ], true);
}

/** Map website role → LuckPerms group name. */
function user_role_luckperms_group(string $role): ?string
{
    $map = [
        'admin' => 'admin',
        'game_designer' => 'game_designer',
        'curator' => 'curator',
        'head_moderator' => 'head_moderator',
        'moderator' => 'moderator',
        'helper' => 'helper',
    ];
    return $map[$role] ?? null;
}

/**
 * Staff roles that are pushed to in-game LuckPerms (permanent groups).
 * Expand when more ranks are wired; keep in sync with Core SYNCED_STAFF_ROLES.
 *
 * @return list<string>
 */
function user_roles_synced_to_luckperms(): array
{
    return ['admin'];
}

function user_avatar_url(?string $avatar, string $fallback = '/assets/default-avatar.png'): string
{
    $avatar = trim((string) $avatar);
    if ($avatar === '') {
        return $fallback;
    }

    if (preg_match('~^https://~i', $avatar)) {
        return $avatar;
    }

    if (str_starts_with($avatar, '/uploads/avatars/')) {
        return '/uploads/avatars/' . rawurlencode(basename($avatar));
    }

    return '/uploads/avatars/' . rawurlencode(basename($avatar));
}

function user_skin_url(?string $skin): ?string
{
    $skin = trim((string) $skin);
    if ($skin === '') {
        return null;
    }
    if (preg_match('~^https://~i', $skin)) {
        return $skin;
    }
    return '/uploads/skins/' . rawurlencode(basename($skin));
}

/** @return array<string,mixed>|null */
function user_find_by_id(int $id): ?array
{
    if ($id < 1 || !db_table_exists('users')) {
        return null;
    }

    $columns = 'id,username,email,role,is_active,status,bio,avatar,skin,balance,created_at,updated_at,last_login';
    foreach (['sponsor_badge', 'sponsor_tier', 'sponsor_until', 'priority_support'] as $extra) {
        if (db_column_exists('users', $extra)) {
            $columns .= ',' . $extra;
        }
    }
    $stmt = db()->prepare(
        'SELECT ' . $columns . ' FROM users WHERE id=? LIMIT 1'
    );
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($user) ? $user : null;
}

/** @return array<string,mixed>|null */
function user_find_by_login(string $login): ?array
{
    $stmt = db()->prepare(
        'SELECT id,username,email,password_hash,role,is_active,status,avatar
         FROM users WHERE username=? OR email=? LIMIT 1'
    );
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($user) ? $user : null;
}

function user_log_activity(?int $userId, string $type, string $description, ?string $ip = null): void
{
    if (!db_table_exists('user_activity')) {
        return;
    }

    try {
        db()->prepare('INSERT INTO user_activity(user_id,activity_type,description,ip_address) VALUES(?,?,?,?)')
            ->execute([$userId, substr($type, 0, 64), substr($description, 0, 500), $ip ?? client_ip()]);
    } catch (Throwable $exception) {
        error_log('User activity: ' . $exception->getMessage());
    }
}

/**
 * Revokes every persistent authentication channel for an account.
 *
 * The current in-memory PHP session is intentionally left alive so a user who
 * changes their own password can continue the current browser session. Callers
 * may run this function inside an existing database transaction.
 *
 * @return array{browser:int,launcher:int,game:int}
 */
function user_revoke_auth_sessions(int $userId): array
{
    if ($userId < 1) {
        throw new InvalidArgumentException('Некорректный пользователь.');
    }

    $result = ['browser' => 0, 'launcher' => 0, 'game' => 0];
    $pdo = db();

    if (db_table_exists('user_sessions')) {
        $stmt = $pdo->prepare('DELETE FROM user_sessions WHERE user_id=?');
        $stmt->execute([$userId]);
        $result['browser'] = $stmt->rowCount();
    }

    if (db_table_exists('launcher_auth_tokens')) {
        if (db_column_exists('launcher_auth_tokens', 'revoked_at')) {
            $stmt = $pdo->prepare(
                'UPDATE launcher_auth_tokens SET revoked_at=NOW() WHERE user_id=? AND revoked_at IS NULL'
            );
        } else {
            // Compatibility with an unfinished pre-migration table.
            $stmt = $pdo->prepare('DELETE FROM launcher_auth_tokens WHERE user_id=?');
        }
        $stmt->execute([$userId]);
        $result['launcher'] = $stmt->rowCount();
    }

    if (db_table_exists('launcher_game_sessions')) {
        if (db_column_exists('launcher_game_sessions', 'revoked_at')) {
            $stmt = $pdo->prepare(
                'UPDATE launcher_game_sessions SET revoked_at=NOW() WHERE user_id=? AND revoked_at IS NULL'
            );
        } else {
            // Compatibility with an unfinished pre-migration table.
            $stmt = $pdo->prepare('DELETE FROM launcher_game_sessions WHERE user_id=?');
        }
        $stmt->execute([$userId]);
        $result['game'] = $stmt->rowCount();
    }

    return $result;
}

function user_delete_uploaded_file(?string $value, string $directory): void
{
    $name = basename(trim((string) $value));
    if ($name === '' || $name === 'default-avatar.png') {
        return;
    }

    $path = app_path('uploads/' . trim($directory, '/') . '/' . $name);
    $realDirectory = realpath(app_path('uploads/' . trim($directory, '/')));
    $realPath = realpath($path);
    if ($realDirectory !== false && $realPath !== false && str_starts_with($realPath, $realDirectory . DIRECTORY_SEPARATOR) && is_file($realPath)) {
        @unlink($realPath);
    }
}

/**
 * Удаляет аккаунт и зависимые персональные данные в одной транзакции.
 * Игровые/аудитные записи с nullable user_id сохраняются обезличенными.
 */
function user_delete_account(int $userId, int $actorId): void
{
    if ($userId < 1) {
        throw new InvalidArgumentException('Некорректный пользователь.');
    }
    if ($userId === $actorId) {
        throw new RuntimeException('Нельзя удалить собственный аккаунт из панели.');
    }

    $user = user_find_by_id($userId);
    if (!$user) {
        throw new RuntimeException('Пользователь не найден.');
    }
    if (($user['role'] ?? '') === 'admin') {
        $count = (int) db()->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn();
        if ($count <= 1) {
            throw new RuntimeException('Нельзя удалить последнего активного администратора.');
        }
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach (['user_sessions', 'launcher_auth_tokens', 'launcher_game_sessions', 'skin_history', 'notification_reads', 'forum_account_links', 'bonus_history'] as $table) {
            if (db_table_exists($table)) {
                $pdo->prepare("DELETE FROM `{$table}` WHERE user_id=?")->execute([$userId]);
            }
        }
        foreach (['login_history', 'user_activity', 'download_logs', 'support_tickets', 'donations', 'launcher_crash_reports'] as $table) {
            if (db_table_exists($table) && db_column_exists($table, 'user_id')) {
                $pdo->prepare("UPDATE `{$table}` SET user_id=NULL WHERE user_id=?")->execute([$userId]);
            }
        }
        if (db_table_exists('notifications')) {
            $pdo->prepare('DELETE FROM notifications WHERE user_id=?')->execute([$userId]);
            $pdo->prepare('UPDATE notifications SET created_by=NULL WHERE created_by=?')->execute([$userId]);
        }
        if (db_table_exists('support_messages')) {
            $pdo->prepare('UPDATE support_messages SET sender_id=NULL WHERE sender_id=?')->execute([$userId]);
        }
        if (db_table_exists('bridge_player_stats')) {
            $pdo->prepare('UPDATE bridge_player_stats SET user_id=NULL WHERE user_id=?')->execute([$userId]);
        }
        if (db_table_exists('bridge_commands')) {
            $pdo->prepare('UPDATE bridge_commands SET user_id=NULL WHERE user_id=?')->execute([$userId]);
            $pdo->prepare('UPDATE bridge_commands SET created_by=NULL WHERE created_by=?')->execute([$userId]);
        }
        if (db_table_exists('forum_sync_queue')) {
            $pdo->prepare('UPDATE forum_sync_queue SET user_id=NULL WHERE user_id=?')->execute([$userId]);
        }
        $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);
        user_log_activity($actorId, 'admin_user_delete', 'Удалён аккаунт ' . (string) $user['username']);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    user_delete_uploaded_file((string) ($user['avatar'] ?? ''), 'avatars');
    user_delete_uploaded_file((string) ($user['skin'] ?? ''), 'skins');
}

function csv_safe_cell(mixed $value): string
{
    $text = (string) $value;
    if ($text !== '' && preg_match('/^[=+\-@\t\r]/', $text)) {
        return "'" . $text;
    }
    return $text;
}
