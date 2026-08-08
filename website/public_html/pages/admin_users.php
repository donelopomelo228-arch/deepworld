<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$pageTitle = 'Пользователи — DeepWorld';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $action = (string) ($_POST['action'] ?? '');
    $targetId = (int) ($_POST['user_id'] ?? 0);
    try {
        if ($targetId < 1) throw new RuntimeException('Некорректный пользователь.');
        $target = user_find_by_id($targetId);
        if (!$target) throw new RuntimeException('Пользователь не найден.');

        if ($action === 'delete') {
            user_delete_account($targetId, (int) current_user_id());
            $message = 'Пользователь и связанные персональные данные удалены.';
        } elseif ($action === 'toggle') {
            if ($targetId === current_user_id()) throw new RuntimeException('Нельзя отключить собственный аккаунт.');
            if (($target['role'] ?? '') === 'admin' && (int) ($target['is_active'] ?? 0) === 1) {
                $activeAdmins = (int) db()->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn();
                if ($activeAdmins <= 1) throw new RuntimeException('Нельзя отключить последнего активного администратора.');
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE users SET is_active=IF(is_active=1,0,1),updated_at=NOW() WHERE id=?')->execute([$targetId]);
                user_revoke_auth_sessions($targetId);
                $pdo->commit();
            } catch (Throwable $transactionError) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $transactionError;
            }
            $message = 'Статус пользователя изменён. Все его постоянные сессии отозваны.';
            user_log_activity((int) current_user_id(), 'admin_user_toggle', 'Изменён статус пользователя ' . (string) $target['username']);
        } elseif ($action === 'update') {
            $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
            $role = (string) ($_POST['role'] ?? 'user');
            $isActive = !empty($_POST['is_active']) ? 1 : 0;
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) throw new RuntimeException('Некорректный email.');
            if (!user_role_is_valid($role)) throw new RuntimeException('Некорректная роль.');
            if ($targetId === current_user_id() && ($role !== 'admin' || $isActive !== 1)) {
                throw new RuntimeException('Нельзя снять роль администратора или отключить собственный аккаунт.');
            }
            if (($target['role'] ?? '') === 'admin'
                && (int) ($target['is_active'] ?? 0) === 1
                && ($role !== 'admin' || $isActive !== 1)) {
                $activeAdmins = (int) db()->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn();
                if ($activeAdmins <= 1) throw new RuntimeException('Нельзя изменить последнего активного администратора.');
            }
            $duplicate = db()->prepare('SELECT id FROM users WHERE email=? AND id<>? LIMIT 1');
            $duplicate->execute([$email, $targetId]);
            if ($duplicate->fetchColumn()) throw new RuntimeException('Этот email уже используется другим аккаунтом.');
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE users SET email=?,role=?,is_active=?,updated_at=NOW() WHERE id=?')
                    ->execute([$email, $role, $isActive, $targetId]);
                user_revoke_auth_sessions($targetId);
                $pdo->commit();
            } catch (Throwable $transactionError) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $transactionError;
            }
            $message = 'Данные пользователя обновлены. Сессии сайта, лаунчера и игры завершены.';
            user_log_activity((int) current_user_id(), 'admin_user_update', 'Обновлён пользователь ' . (string) $target['username']);
            $previousRole = (string) ($target['role'] ?? 'user');
            if ($role !== $previousRole) {
                try {
                    require_once app_path('includes/bridge.php');
                    $bridgeQueued = deepworld_bridge_sync_staff_role(
                        (string) ($target['username'] ?? ''),
                        $previousRole,
                        $role,
                        $targetId,
                        (int) current_user_id()
                    );
                    if ($bridgeQueued > 0) {
                        $message .= ' Игровая роль поставлена в очередь Bridge (' . $bridgeQueued . ').';
                    }
                } catch (Throwable $bridgeError) {
                    error_log('Bridge staff role sync [' . request_id() . ']: ' . $bridgeError->getMessage());
                }
            }
            try {
                require_once app_path('includes/forum.php');
                if (forum_account_link($targetId) !== null) {
                    if ($email !== (string) ($target['email'] ?? '')) {
                        forum_record_sync_job('profile_updated', [
                            'email' => $email,
                            'username' => (string) ($target['username'] ?? ''),
                        ], $targetId);
                    }
                    if ($role !== $previousRole) {
                        forum_record_sync_job('role_updated', ['role' => $role], $targetId);
                    }
                }
            } catch (Throwable $forumError) {
                error_log('Forum role/profile sync [' . request_id() . ']: ' . $forumError->getMessage());
            }
        } else {
            throw new RuntimeException('Неизвестное действие.');
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$search = trim((string) ($_GET['search'] ?? ''));
$roleFilter = trim((string) ($_GET['role'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 20;
$where = [];
$params = [];
if ($search !== '') { $where[] = '(username LIKE ? OR email LIKE ?)'; $params[] = '%' . $search . '%'; $params[] = '%' . $search . '%'; }
if (user_role_is_valid($roleFilter)) { $where[] = 'role=?'; $params[] = $roleFilter; }
if (in_array($statusFilter, ['active','inactive'], true)) { $where[] = 'is_active=?'; $params[] = $statusFilter === 'active' ? 1 : 0; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total = 0;
$users = [];
try {
    $stmt = db()->prepare('SELECT COUNT(*) FROM users' . $whereSql); $stmt->execute($params); $total = (int) $stmt->fetchColumn();
    $offset = ($page - 1) * $limit;
    $stmt = db()->prepare('SELECT id,username,email,role,is_active,created_at,last_login FROM users' . $whereSql . ' ORDER BY id DESC LIMIT ' . $limit . ' OFFSET ' . $offset);
    $stmt->execute($params); $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('Admin users [' . request_id() . ']: ' . $exception->getMessage());
    $error = 'Не удалось получить пользователей.';
}
$pages = max(1, (int) ceil($total / $limit));
$editId = (int) ($_GET['edit'] ?? 0);
$editUser = $editId > 0 ? user_find_by_id($editId) : null;

require_once app_path('includes/header.php');
?>
<main class="dw-account-page"><div class="container">
<section class="dw-account-hero"><div><span class="dw-eyebrow"><i class="fas fa-users-gear"></i> Администрирование</span><h1 class="dw-account-title">Пользователи</h1><p class="dw-account-email">Поиск, роли и состояние аккаунтов.</p></div><a class="btn btn-outline" href="/pages/admin.php">К панели</a></section>
<?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?><?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>
<section class="dw-settings-card"><form method="get"><div class="dw-form-grid"><div class="dw-field"><label for="search">Поиск</label><input id="search" name="search" value="<?= e($search) ?>" placeholder="Ник или email"></div><div class="dw-field"><label for="role">Роль</label><select id="role" name="role"><option value="">Все</option><?php foreach (user_role_labels() as $key => $label): ?><option value="<?= e($key) ?>" <?= $roleFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div><div class="dw-field"><label for="status">Статус</label><select id="status" name="status"><option value="">Все</option><option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Активные</option><option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Отключённые</option></select></div></div><div class="dw-public-actions" style="justify-content:flex-start"><button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Найти</button><a class="btn btn-outline" href="/pages/admin_users.php">Сбросить</a></div></form></section>
<?php if ($editUser): ?><section class="dw-settings-card"><h2>Редактирование: <?= e((string) $editUser['username']) ?></h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="user_id" value="<?= (int) $editUser['id'] ?>"><div class="dw-form-grid"><div class="dw-field"><label>Ник</label><input value="<?= e((string) $editUser['username']) ?>" disabled></div><div class="dw-field"><label>Email</label><input type="email" name="email" maxlength="190" value="<?= e((string) $editUser['email']) ?>" required></div><div class="dw-field"><label>Роль</label><select name="role"><?php foreach (user_role_labels() as $key => $label): ?><option value="<?= e($key) ?>" <?= ($editUser['role'] ?? 'user') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div></div><label class="dw-check" style="margin-top:18px"><input type="checkbox" name="is_active" <?= !empty($editUser['is_active']) ? 'checked' : '' ?>><span>Аккаунт активен</span></label><div class="dw-public-actions" style="justify-content:flex-start"><button class="btn btn-primary" type="submit">Сохранить</button><a class="btn btn-outline" href="/pages/admin_users.php">Закрыть</a></div></form></section><?php endif; ?>
<section class="dw-panel" style="margin-top:22px"><div class="dw-panel-heading"><h2>Найдено: <?= $total ?></h2></div><div class="dw-table-scroll"><table class="dw-table"><thead><tr><th>ID</th><th>Пользователь</th><th>Роль</th><th>Статус</th><th>Регистрация</th><th>Действия</th></tr></thead><tbody><?php foreach ($users as $row): ?><tr><td><?= (int) $row['id'] ?></td><td><strong><?= e((string) $row['username']) ?></strong><br><small><?= e((string) $row['email']) ?></small></td><td><?= e(user_role_label((string) $row['role'])) ?></td><td><?= !empty($row['is_active']) ? 'Активен' : 'Отключён' ?></td><td><?= !empty($row['created_at']) ? e(date('d.m.Y', strtotime((string) $row['created_at']))) : '—' ?></td><td><div class="dw-inline-actions"><a class="btn btn-outline" href="?edit=<?= (int) $row['id'] ?>">Изменить</a><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>"><button class="btn btn-outline" type="submit">Статус</button></form><?php if ((int) $row['id'] !== current_user_id()): ?><form method="post" onsubmit="return confirm('Удалить пользователя и связанные персональные данные?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>"><button class="btn btn-danger" type="submit">Удалить</button></form><?php endif; ?></div></td></tr><?php endforeach; ?><?php if (!$users): ?><tr><td colspan="6">Пользователи не найдены.</td></tr><?php endif; ?></tbody></table></div></section>
<?php if ($pages > 1): ?><nav class="dw-pagination" style="margin-top:22px"><?php for ($i = 1; $i <= $pages; $i++): $query = $_GET; $query['page'] = $i; ?><a class="<?= $i === $page ? 'active' : '' ?>" href="?<?= e(http_build_query($query)) ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
</div></main>
<?php require_once app_path('includes/footer.php'); ?>
