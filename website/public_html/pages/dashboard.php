<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_auth();

$userId = (int) current_user_id();
$user = user_find_by_id($userId);
if (!$user) {
    auth_logout(false);
    redirect('/api/login.php?reason=user_not_found');
}

$stats = [
    'total_logins' => 0,
    'sessions_count' => 1,
    'account_age' => 'Менее дня',
    'last_login' => null,
];
$activities = [];
try {
    if (db_table_exists('login_history')) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM login_history WHERE user_id=? AND success=1');
        $stmt->execute([$userId]);
        $stats['total_logins'] = (int) $stmt->fetchColumn();
    }
    if (db_table_exists('user_sessions')) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM user_sessions WHERE user_id=? AND expires_at>NOW()');
        $stmt->execute([$userId]);
        $stats['sessions_count'] = (int) $stmt->fetchColumn() + 1;
    }
    if (!empty($user['created_at'])) {
        $interval = (new DateTimeImmutable((string) $user['created_at']))->diff(new DateTimeImmutable());
        if ($interval->y > 0) {
            $stats['account_age'] = $interval->y . ' г.';
        } elseif ($interval->m > 0) {
            $stats['account_age'] = $interval->m . ' мес.';
        } elseif ($interval->d > 0) {
            $stats['account_age'] = $interval->d . ' дн.';
        }
    }
    if (!empty($user['last_login'])) {
        $stats['last_login'] = (string) $user['last_login'];
    }
    if (db_table_exists('user_activity')) {
        $stmt = db()->prepare('SELECT activity_type,description,created_at FROM user_activity WHERE user_id=? ORDER BY created_at DESC LIMIT 6');
        $stmt->execute([$userId]);
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $exception) {
    error_log('Dashboard [' . request_id() . ']: ' . $exception->getMessage());
}

$avatarUrl = user_avatar_url((string) ($user['avatar'] ?? ''));
$skinUrl = user_skin_url((string) ($user['skin'] ?? ''));
$bio = trim((string) ($user['bio'] ?? ''));
if ($bio !== '' && mb_strlen($bio) > 140) {
    $bio = mb_substr($bio, 0, 137) . '…';
}
$role = (string) ($user['role'] ?? 'user');
$roleIcons = [
    'admin' => 'crown',
    'game_designer' => 'puzzle-piece',
    'curator' => 'compass',
    'head_moderator' => 'shield',
    'moderator' => 'shield-halved',
    'helper' => 'handshake',
    'support' => 'headset',
    'user' => 'user',
];
$deepliks = (int) ($user['balance'] ?? 0);
$deepliksHistory = [];
$sponsorBadge = trim((string) ($user['sponsor_badge'] ?? ''));
$sponsorUntil = trim((string) ($user['sponsor_until'] ?? ''));
$sponsorLabels = [
    'vip' => 'VIP', 'premium' => 'Premium', 'legend' => 'Legend', 'elite' => 'Elite',
    'spark' => 'VIP', 'traveler' => 'Premium', 'explorer' => 'Legend', 'guardian' => 'Elite',
];
$unread = notification_unread_count($userId);
$paymentsLive = deepworld_payments_enabled();
$balancePacks = deepworld_shop_balance_packs();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'topup_deepliks') {
    verify_csrf_or_fail();
    $tier = trim((string) ($_POST['tier'] ?? ''));
    $amount = (float) ($_POST['amount'] ?? 0);
    try {
        if ($tier === 'custom') {
            $amount = (float) (int) round($amount);
            if ($amount < 10 || $amount > 50000) {
                throw new InvalidArgumentException('Укажите сумму от 10 до 50 000 дипликов.');
            }
        } elseif (!deepworld_shop_balance_pack($tier)) {
            throw new InvalidArgumentException('Выберите пакет пополнения или укажите свою сумму.');
        }
        $started = deepworld_donation_start($userId, $amount, $tier, '', '');
        if ($started['mode'] === 'yookassa' && !empty($started['redirect_url'])) {
            $checkout = (string) $started['redirect_url'];
            if (preg_match('#^https://([a-z0-9-]+\\.)?(yoomoney\\.ru|yookassa\\.ru)/#i', $checkout) !== 1) {
                throw new RuntimeException('Некорректный URL оплаты от ЮKassa.');
            }
            header('Location: ' . $checkout, true, 302);
            exit;
        }
        $_SESSION['success_message'] = 'Заказ #' . $started['donation_id'] . ' создан в тестовом режиме. '
            . 'Диплики зачислятся после подключения ЮKassa.';
        header('Location: /pages/dashboard.php#deepliks-topup', true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $_SESSION['error_message'] = $e->getMessage();
        header('Location: /pages/dashboard.php#deepliks-topup', true, 303);
        exit;
    } catch (Throwable $e) {
        error_log('Cabinet topup: ' . $e->getMessage());
        $_SESSION['error_message'] = 'Не удалось создать пополнение. Попробуйте позже.';
        header('Location: /pages/dashboard.php#deepliks-topup', true, 303);
        exit;
    }
}

$paymentReturn = trim((string) ($_GET['payment'] ?? ''));
if ($paymentReturn === 'return' && $paymentsLive) {
    try {
        $stmt = db()->prepare(
            "SELECT id, transaction_id, status FROM donations
             WHERE user_id=? AND payment_method='yookassa' AND status='pending'
             ORDER BY id DESC LIMIT 5"
        );
        $stmt->execute([$userId]);
        $pending = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $paid = false;
        foreach ($pending as $row) {
            $tx = trim((string) ($row['transaction_id'] ?? ''));
            if ($tx === '' || str_starts_with($tx, 'pending-')) {
                continue;
            }
            $payment = deepworld_yookassa_get_payment($tx);
            if (($payment['status'] ?? '') === 'succeeded') {
                deepworld_donation_complete((int) $row['id'], $tx, 'yookassa');
                $_SESSION['success_message'] = 'Оплата прошла успешно. Диплики зачислены.';
                $paid = true;
                break;
            }
            if (in_array(($payment['status'] ?? ''), ['canceled', 'cancelled'], true)) {
                db()->prepare("UPDATE donations SET status='failed' WHERE id=?")->execute([(int) $row['id']]);
            }
        }
        if (!$paid && empty($_SESSION['success_message'])) {
            $_SESSION['success_message'] = 'Если оплата прошла, баланс обновится в течение минуты.';
        }
        header('Location: /pages/dashboard.php#deepliks-topup', true, 303);
        exit;
    } catch (Throwable $e) {
        error_log('Cabinet payment return: ' . $e->getMessage());
        $_SESSION['error_message'] = 'Не удалось проверить оплату. Если средства списаны — напишите в поддержку.';
        header('Location: /pages/dashboard.php#deepliks-topup', true, 303);
        exit;
    }
}

// Refresh balance after possible fulfillment path.
$user = user_find_by_id($userId) ?: $user;
$deepliks = (int) ($user['balance'] ?? 0);

try {
    if (function_exists('deepworld_deepliks_history')) {
        $deepliksHistory = deepworld_deepliks_history($userId, 8);
    }
} catch (Throwable $e) {
}
$successMessage = (string) ($_SESSION['success_message'] ?? '');
$errorMessage = (string) ($_SESSION['error_message'] ?? '');
unset($_SESSION['success_message'], $_SESSION['error_message']);

$pageTitle = 'Профиль — DeepWorld';
$pageDescription = 'Личный кабинет и профиль игрока DeepWorld.';
$pageRobots = 'noindex,nofollow';
require_once app_path('includes/header.php');
?>
<main class="dw-account-page dw-cabinet-page">
<div class="container">

<section class="dw-cabinet-hero">
  <div class="dw-cabinet-hero-main">
    <div class="dw-cabinet-media">
      <div class="dw-account-avatar"><img src="<?= e($avatarUrl) ?>" alt="Аватар <?= e((string) $user['username']) ?>" onerror="this.src='/assets/default-avatar.png'"></div>
      <div class="dw-cabinet-skin-panel">
        <span class="dw-section-kicker">Скин 2D</span>
        <?php if ($skinUrl): ?>
          <canvas class="dw-cabinet-skin-canvas" data-skin-preview="<?= e($skinUrl) ?>" width="120" height="240" role="img" aria-label="Игровой скин <?= e((string) $user['username']) ?>"></canvas>
        <?php else: ?>
          <div class="dw-cabinet-skin-empty">
            <i class="fas fa-user"></i>
            <span>Скин не загружен</span>
            <a href="/pages/account_settings.php">Загрузить</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <div class="dw-cabinet-identity">
      <span class="dw-eyebrow"><i class="fas fa-id-card"></i> Профиль</span>
      <h1 class="dw-account-title"><?= e((string) $user['username']) ?></h1>
      <p class="dw-cabinet-bio"><?= e($bio !== '' ? $bio : 'Исследователь мира DeepWorld.') ?></p>
      <div class="dw-cabinet-badges">
        <span class="dw-role-badge <?= $role === 'admin' ? 'is-admin' : '' ?>"><i class="fas fa-<?= e($roleIcons[$role] ?? 'user') ?>"></i> <?= e(user_role_label($role)) ?></span>
        <?php if ($sponsorBadge !== '' && isset($sponsorLabels[$sponsorBadge])): ?>
          <span class="dw-role-badge is-sponsor"><i class="fas fa-gem"></i> <?= e($sponsorLabels[$sponsorBadge]) ?><?php if ($sponsorUntil !== ''): ?> · до <?= e(date('d.m.Y', strtotime($sponsorUntil))) ?><?php endif; ?></span>
        <?php endif; ?>
      </div>
      <div class="dw-cabinet-meta">
        <span><i class="fas fa-envelope"></i> <?= e((string) $user['email']) ?></span>
        <span><i class="fas fa-calendar"></i> с <?= !empty($user['created_at']) ? e(date('d.m.Y', strtotime((string) $user['created_at']))) : '—' ?></span>
        <span><i class="fas fa-clock"></i> вход <?= $stats['last_login'] ? e(date('d.m.Y H:i', strtotime($stats['last_login']))) : '—' ?></span>
      </div>
    </div>
  </div>
  <div class="dw-cabinet-hero-side">
    <div class="dw-cabinet-deepliks">
      <span class="dw-section-kicker">Диплики</span>
      <strong><?= e(deepworld_deepliks_label($deepliks, false)) ?></strong>
      <small>1 ₽ = 1 диплик</small>
      <a class="btn btn-primary" href="#deepliks-topup"><i class="fas fa-plus"></i> Пополнить</a>
    </div>
    <div class="dw-cabinet-hero-actions">
      <a class="btn btn-outline" href="/pages/account_settings.php"><i class="fas fa-gear"></i> Настройки</a>
      <a class="btn btn-outline" href="/pages/launcher.php"><i class="fas fa-download"></i> Лаунчер</a>
    </div>
  </div>
</section>

<nav class="dw-cabinet-links" aria-label="Разделы кабинета">
  <a href="/pages/donate.php"><i class="fas fa-store"></i><span>Магазин</span></a>
  <a href="/pages/monitoring.php"><i class="fas fa-signal"></i><span>Мониторинг</span></a>
  <a href="/pages/game_profile.php"><i class="fas fa-chart-line"></i><span>Игровая статистика</span></a>
  <a href="/pages/notifications.php"><i class="fas fa-bell"></i><span>Уведомления<?= $unread > 0 ? ' · ' . min(99, $unread) : '' ?></span></a>
  <?php if (user_role_is_staff($role)): ?><a href="/pages/admin_support.php"><i class="fas fa-headset"></i><span>Поддержка</span></a><?php endif; ?>
  <?php if ($role === 'admin'): ?><a href="/pages/admin.php"><i class="fas fa-crown"></i><span>Админка</span></a><?php endif; ?>
</nav>

<div class="dw-cabinet-grid">
  <section class="dw-panel">
    <div class="dw-panel-heading"><h2><i class="fas fa-chart-column"></i> Аккаунт</h2></div>
    <div class="dw-cabinet-stats">
      <div><strong><?= $stats['total_logins'] ?></strong><span>входов</span></div>
      <div><strong><?= e($stats['account_age']) ?></strong><span>возраст</span></div>
      <div><strong><?= $stats['sessions_count'] ?></strong><span>сессии</span></div>
    </div>
    <div class="dw-activity-list dw-cabinet-activity">
      <?php if ($activities): foreach ($activities as $activity): ?>
        <article class="dw-activity-item">
          <span class="dw-activity-dot"></span>
          <div>
            <strong><?= e((string) ($activity['description'] ?? 'Событие')) ?></strong>
            <time datetime="<?= e((string) $activity['created_at']) ?>"><?= e(date('d.m.Y H:i', strtotime((string) $activity['created_at']))) ?></time>
          </div>
        </article>
      <?php endforeach; else: ?>
        <div class="dw-empty-state"><i class="fas fa-wind"></i><p>Активность пока отсутствует.</p></div>
      <?php endif; ?>
    </div>
  </section>

  <section class="dw-panel" id="deepliks-topup">
    <div class="dw-panel-heading">
      <h2><i class="fas fa-coins"></i> Диплики</h2>
      <a class="dw-panel-link" href="/pages/donate.php">Магазин привилегий</a>
    </div>
    <p class="dw-cabinet-topup-lead">Пакет или любая сумма от 10 дипликов.</p>
    <form class="dw-cabinet-custom-topup" method="post" data-loading-form>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="topup_deepliks">
      <input type="hidden" name="tier" value="custom">
      <span class="dw-cabinet-custom-topup-label">Своя сумма</span>
      <div class="dw-cabinet-custom-topup-row">
        <input id="customTopupAmount" name="amount" type="number" inputmode="numeric" min="10" max="50000" step="1" required placeholder="Например, 350" aria-label="Своя сумма пополнения">
        <button class="btn btn-primary" type="submit"><i class="fas fa-coins"></i> <?= $paymentsLive ? 'Пополнить' : 'Заказать' ?></button>
      </div>
    </form>
    <div class="dw-balance-pack-grid dw-cabinet-topup-grid">
      <?php foreach ($balancePacks as $pack): ?>
        <form method="post" data-loading-form>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="topup_deepliks">
          <input type="hidden" name="tier" value="<?= e($pack['key']) ?>">
          <input type="hidden" name="amount" value="<?= (int) $pack['amount'] ?>">
          <button class="dw-balance-pack" type="submit">
            <strong><?= number_format((int) $pack['points'], 0, ',', ' ') ?></strong>
            <span>дипликов · <?= $paymentsLive ? 'Купить' : 'Заказать' ?></span>
          </button>
        </form>
      <?php endforeach; ?>
    </div>
    <div class="dw-deepliks-history">
      <?php if ($deepliksHistory): foreach ($deepliksHistory as $row):
          $amt = (int) ($row['amount'] ?? 0);
          $cls = $amt >= 0 ? 'is-credit' : 'is-debit';
          $sign = $amt >= 0 ? '+' : '';
          $label = deepworld_deepliks_reason_label((string) ($row['reason'] ?? ''));
      ?>
        <article>
          <div>
            <strong><?= e($label) ?></strong>
            <time datetime="<?= e((string) $row['created_at']) ?>"><?= e(date('d.m.Y H:i', strtotime((string) $row['created_at']))) ?></time>
          </div>
          <span class="<?= $cls ?>"><?= $sign . number_format($amt, 0, ',', ' ') ?></span>
        </article>
      <?php endforeach; else: ?>
        <div class="dw-empty-state"><i class="fas fa-coins"></i><p>Пока нет операций.</p></div>
      <?php endif; ?>
    </div>
  </section>
</div>

</div>
</main>
<?php if ($successMessage): ?><script>document.addEventListener('DOMContentLoaded',()=>showNotification(<?= json_encode($successMessage, JSON_UNESCAPED_UNICODE) ?>,'success'));</script><?php endif; ?>
<?php if ($errorMessage): ?><script>document.addEventListener('DOMContentLoaded',()=>showNotification(<?= json_encode($errorMessage, JSON_UNESCAPED_UNICODE) ?>,'error'));</script><?php endif; ?>
<?php require_once app_path('includes/footer.php'); ?>
