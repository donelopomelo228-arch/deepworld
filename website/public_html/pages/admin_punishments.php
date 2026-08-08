<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$pageTitle = 'Наказания — админ';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';
$typeLabels = deepworld_punishment_type_labels();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $action = (string) ($_POST['action'] ?? 'create');
    try {
        if (!db_table_exists('player_punishments')) {
            throw new RuntimeException('Таблица наказаний ещё не создана. Обновите БД.');
        }
        if ($action === 'revoke') {
            $id = (int) ($_POST['id'] ?? 0);
            db()->prepare('UPDATE player_punishments SET revoked_at=NOW() WHERE id=? AND revoked_at IS NULL')->execute([$id]);
            $message = 'Наказание снято.';
        } else {
            $player = trim((string) ($_POST['player_name'] ?? ''));
            $type = (string) ($_POST['type'] ?? 'ban');
            $reason = trim((string) ($_POST['reason'] ?? ''));
            $serverSlug = strtolower(trim((string) ($_POST['server_slug'] ?? '')));
            $staff = trim((string) ($_POST['staff_name'] ?? ($_SESSION['username'] ?? 'Staff')));
            $days = (int) ($_POST['days'] ?? 0);
            if ($player === '' || mb_strlen($player) > 32) {
                throw new InvalidArgumentException('Укажите корректный ник.');
            }
            if (!isset($typeLabels[$type])) {
                $type = 'ban';
            }
            if ($reason === '' || mb_strlen($reason) > 500) {
                throw new InvalidArgumentException('Укажите причину (до 500 символов).');
            }
            $endsAt = $days > 0 ? date('Y-m-d H:i:s', time() + $days * 86400) : null;
            db()->prepare(
                'INSERT INTO player_punishments(player_name,server_slug,type,reason,staff_name,starts_at,ends_at,created_by,created_at)
                 VALUES(?,?,?,?,?,NOW(),?,?,NOW())'
            )->execute([
                $player,
                $serverSlug !== '' ? $serverSlug : null,
                $type,
                $reason,
                mb_substr($staff, 0, 64),
                $endsAt,
                current_user_id(),
            ]);
            $message = 'Наказание добавлено.';
        }
    } catch (Throwable $e) {
        $error = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Не удалось сохранить.';
        error_log('Admin punishments: ' . $e->getMessage());
    }
}

$rows = [];
if (db_table_exists('player_punishments')) {
    $rows = db()->query('SELECT * FROM player_punishments ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC) ?: [];
}
$shopServers = function_exists('deepworld_shop_servers') ? deepworld_shop_servers() : [];

require_once app_path('includes/header.php');
?>
<main class="dw-account-page">
  <div class="container">
    <section class="dw-account-hero">
      <div>
        <span class="dw-eyebrow"><i class="fas fa-gavel"></i> Администрирование</span>
        <h1 class="dw-account-title">Наказания</h1>
        <p class="dw-account-email">Публичная база банов, мутов и предупреждений.</p>
      </div>
      <a class="btn btn-outline" href="/pages/admin.php">К панели</a>
    </section>

    <?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?>
    <?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>

    <section class="dw-settings-card">
      <div class="dw-section-heading"><div><h2>Новая запись</h2><p style="color:var(--dw-muted)">Появится в публичной проверке наказаний.</p></div></div>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="dw-form-grid">
          <div class="dw-field"><label>Ник</label><input name="player_name" maxlength="32" required></div>
          <div class="dw-field"><label>Тип</label>
            <select name="type">
              <?php foreach ($typeLabels as $key => $label): ?>
                <option value="<?= e($key) ?>"><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="dw-field"><label>Сервер (опционально)</label>
            <select name="server_slug">
              <option value="">Весь проект</option>
              <?php foreach ($shopServers as $server): ?>
                <option value="<?= e($server['slug']) ?>"><?= e($server['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="dw-field"><label>Срок (дней, 0 = бессрочно)</label><input type="number" name="days" min="0" max="3650" value="7"></div>
          <div class="dw-field" style="grid-column:1/-1"><label>Причина</label><textarea name="reason" rows="3" maxlength="500" required></textarea></div>
        </div>
        <button class="btn btn-primary" type="submit">Добавить</button>
      </form>
    </section>

    <section class="dw-panel" style="margin-top:22px">
      <div class="dw-panel-heading"><h2>Журнал</h2><span><?= count($rows) ?></span></div>
      <div style="overflow:auto">
        <table style="width:100%">
          <thead><tr><th>ID</th><th>Игрок</th><th>Тип</th><th>Причина</th><th>Срок</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($rows as $row): $active = deepworld_punishment_is_active($row); ?>
              <tr>
                <td>#<?= (int) $row['id'] ?></td>
                <td><strong><?= e((string) $row['player_name']) ?></strong><br><small><?= e((string) ($row['server_slug'] ?: 'проект')) ?></small></td>
                <td><?= e($typeLabels[$row['type']] ?? (string) $row['type']) ?><?= $active ? '' : ' · снято' ?></td>
                <td><?= e((string) $row['reason']) ?></td>
                <td><?= !empty($row['ends_at']) ? e(date('d.m.Y H:i', strtotime((string) $row['ends_at']))) : '∞' ?></td>
                <td>
                  <?php if ($active): ?>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn btn-outline" type="submit">Снять</button></form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6">Пока пусто.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
