<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_admin();

$pageTitle = 'Промокоды — админ';
$pageRobots = 'noindex,nofollow';
$message = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf_or_fail();
    $action = (string) ($_POST['action'] ?? 'create');
    try {
        if (!db_table_exists('promo_codes')) {
            throw new RuntimeException('Таблица промокодов ещё не создана. Обновите БД.');
        }
        if ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            db()->prepare('UPDATE promo_codes SET is_active=IF(is_active=1,0,1) WHERE id=?')->execute([$id]);
            $message = 'Статус промокода обновлён.';
        } else {
            $code = deepworld_promo_normalize((string) ($_POST['code'] ?? ''));
            $percent = max(0, min(90, (int) ($_POST['percent_off'] ?? 0)));
            $fixed = max(0.0, (float) ($_POST['fixed_off'] ?? 0));
            $minAmount = max(0.0, (float) ($_POST['min_amount'] ?? 0));
            $maxUses = (int) ($_POST['max_uses'] ?? 0);
            $note = trim((string) ($_POST['note'] ?? ''));
            $validUntil = trim((string) ($_POST['valid_until'] ?? ''));
            if ($code === '' || mb_strlen($code) > 40) {
                throw new InvalidArgumentException('Укажите код (до 40 символов).');
            }
            if ($percent <= 0 && $fixed <= 0) {
                throw new InvalidArgumentException('Укажите скидку в % или в рублях.');
            }
            if ($percent > 0 && $fixed > 0) {
                $fixed = 0;
            }
            db()->prepare(
                'INSERT INTO promo_codes(code,percent_off,fixed_off,min_amount,max_uses,used_count,is_active,valid_until,note,created_by,created_at)
                 VALUES(?,?,?,?,?,0,1,?,?,?,NOW())'
            )->execute([
                $code,
                $percent,
                $fixed,
                $minAmount,
                $maxUses > 0 ? $maxUses : null,
                $validUntil !== '' ? date('Y-m-d H:i:s', strtotime($validUntil)) : null,
                $note !== '' ? mb_substr($note, 0, 255) : null,
                current_user_id(),
            ]);
            $message = 'Промокод ' . $code . ' создан.';
        }
    } catch (Throwable $e) {
        $error = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Не удалось сохранить промокод (возможно, код уже есть).';
        error_log('Admin promos: ' . $e->getMessage());
    }
}

$rows = [];
if (db_table_exists('promo_codes')) {
    $rows = db()->query('SELECT * FROM promo_codes ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

require_once app_path('includes/header.php');
?>
<main class="dw-account-page">
  <div class="container">
    <section class="dw-account-hero">
      <div>
        <span class="dw-eyebrow"><i class="fas fa-ticket"></i> Администрирование</span>
        <h1 class="dw-account-title">Промокоды</h1>
        <p class="dw-account-email">Скидки для магазина: стримы, партнёры, запуски.</p>
      </div>
      <a class="btn btn-outline" href="/pages/admin.php">К панели</a>
    </section>

    <?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?>
    <?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>

    <section class="dw-settings-card">
      <div class="dw-section-heading"><div><h2>Новый промокод</h2></div></div>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="dw-form-grid">
          <div class="dw-field"><label>Код</label><input name="code" maxlength="40" required placeholder="LAUNCH30"></div>
          <div class="dw-field"><label>Скидка %</label><input type="number" name="percent_off" min="0" max="90" value="10"></div>
          <div class="dw-field"><label>Или скидка ₽</label><input type="number" name="fixed_off" min="0" step="1" value="0"></div>
          <div class="dw-field"><label>Мин. сумма заказа</label><input type="number" name="min_amount" min="0" step="1" value="0"></div>
          <div class="dw-field"><label>Лимит использований (0 = ∞)</label><input type="number" name="max_uses" min="0" value="100"></div>
          <div class="dw-field"><label>Действует до</label><input type="datetime-local" name="valid_until"></div>
          <div class="dw-field" style="grid-column:1/-1"><label>Заметка</label><input name="note" maxlength="255" placeholder="Для стрима / запуска"></div>
        </div>
        <button class="btn btn-primary" type="submit">Создать</button>
      </form>
    </section>

    <section class="dw-panel" style="margin-top:22px">
      <div class="dw-panel-heading"><h2>Список</h2><span><?= count($rows) ?></span></div>
      <div style="overflow:auto">
        <table style="width:100%">
          <thead><tr><th>Код</th><th>Скидка</th><th>Использовано</th><th>До</th><th>Статус</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($rows as $row): ?>
              <tr>
                <td><strong><?= e((string) $row['code']) ?></strong><?php if (!empty($row['note'])): ?><br><small><?= e((string) $row['note']) ?></small><?php endif; ?></td>
                <td><?= (int) $row['percent_off'] > 0 ? (int) $row['percent_off'] . '%' : (int) $row['fixed_off'] . ' ₽' ?></td>
                <td><?= (int) $row['used_count'] ?><?= $row['max_uses'] !== null ? ' / ' . (int) $row['max_uses'] : '' ?></td>
                <td><?= !empty($row['valid_until']) ? e(date('d.m.Y H:i', strtotime((string) $row['valid_until']))) : '∞' ?></td>
                <td><?= !empty($row['is_active']) ? 'Активен' : 'Выкл' ?></td>
                <td>
                  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn btn-outline" type="submit">Вкл/Выкл</button></form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6">Промокодов пока нет.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
