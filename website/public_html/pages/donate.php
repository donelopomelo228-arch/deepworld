<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';

$pageTitle = 'Магазин DeepWorld — привилегии';
$pageDescription = 'Магазин DeepWorld: привилегии на 30 дней для выбранного сервера.';
$message = '';
$error = '';
$paymentsLive = deepworld_payments_enabled();
$shopServers = deepworld_shop_servers();
$userBalance = 0;
if (is_authenticated() && db_column_exists('users', 'balance')) {
    try {
        $userBalance = deepworld_user_deepliks((int) current_user_id());
    } catch (Throwable $e) {
    }
}

// Top-up moved to personal cabinet.
if (trim((string) ($_GET['cat'] ?? '')) === 'deepliks') {
    redirect('/pages/dashboard.php#deepliks-topup');
}

$paymentReturn = trim((string) ($_GET['payment'] ?? ''));
if ($paymentReturn === 'return' && is_authenticated() && $paymentsLive) {
    try {
        $uid = (int) current_user_id();
        $stmt = db()->prepare(
            "SELECT id, transaction_id, status FROM donations
             WHERE user_id=? AND payment_method='yookassa' AND status='pending'
             ORDER BY id DESC LIMIT 5"
        );
        $stmt->execute([$uid]);
        $pending = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($pending as $row) {
            $tx = trim((string) ($row['transaction_id'] ?? ''));
            if ($tx === '' || str_starts_with($tx, 'pending-')) {
                continue;
            }
            $payment = deepworld_yookassa_get_payment($tx);
            if (($payment['status'] ?? '') === 'succeeded') {
                deepworld_donation_complete((int) $row['id'], $tx, 'yookassa');
                $message = 'Оплата прошла успешно. Товар выдан.';
                $userBalance = deepworld_user_deepliks($uid);
                break;
            }
            if (in_array(($payment['status'] ?? ''), ['canceled', 'cancelled'], true)) {
                db()->prepare("UPDATE donations SET status='failed' WHERE id=?")->execute([(int) $row['id']]);
            }
        }
        if ($message === '') {
            $message = 'Если оплата прошла, товар появится в течение минуты после подтверждения банка.';
        }
    } catch (Throwable $e) {
        error_log('Shop return: ' . $e->getMessage());
        $error = 'Не удалось проверить статус оплаты. Если средства списаны — напишите в поддержку.';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_auth();
    verify_csrf_or_fail();
    $amount = (float) ($_POST['amount'] ?? 0);
    $tier = trim((string) ($_POST['tier'] ?? ''));
    $serverSlug = trim((string) ($_POST['server_slug'] ?? ''));
    $promoCode = trim((string) ($_POST['promo_code'] ?? ''));
    $payMethod = trim((string) ($_POST['pay_method'] ?? 'card'));

    // Balance packs are purchased only from the cabinet.
    if (deepworld_shop_balance_pack($tier) || $tier === 'custom') {
        $_SESSION['shop_error'] = 'Пополнение дипликов доступно в личном кабинете.';
        header('Location: /pages/dashboard.php#deepliks-topup', true, 303);
        exit;
    }

    $shopReturn = '/pages/donate.php?cat=privileges'
        . ($serverSlug !== '' ? '&server=' . rawurlencode($serverSlug) : '')
        . (deepworld_donation_tier($tier) ? '#product-' . rawurlencode($tier) : '');

    try {
        if ($payMethod === 'deepliks') {
            $started = deepworld_donation_purchase_with_deepliks(
                (int) current_user_id(),
                $tier,
                $serverSlug,
                $promoCode
            );
            $userBalance = (int) ($started['balance'] ?? deepworld_user_deepliks((int) current_user_id()));
            $_SESSION['shop_message'] = 'Привилегия оплачена дипликами. Заказ #' . $started['donation_id']
                . '. Остаток: ' . deepworld_deepliks_label($userBalance) . '.';
            header('Location: ' . $shopReturn, true, 303);
            exit;
        }
        $started = deepworld_donation_start((int) current_user_id(), $amount, $tier, $serverSlug, $promoCode);
        if ($started['mode'] === 'yookassa' && !empty($started['redirect_url'])) {
            $checkout = (string) $started['redirect_url'];
            if (preg_match('#^https://([a-z0-9-]+\\.)?(yoomoney\\.ru|yookassa\\.ru)/#i', $checkout) !== 1) {
                throw new RuntimeException('Некорректный URL оплаты от ЮKassa.');
            }
            header('Location: ' . $checkout, true, 302);
            exit;
        }
        $_SESSION['shop_message'] = 'Заказ #' . $started['donation_id'] . ' создан в тестовом режиме (без списания). '
            . 'Подключите YOOKASSA_SHOP_ID и YOOKASSA_SECRET_KEY в config/local.php.';
        header('Location: ' . $shopReturn, true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $_SESSION['shop_error'] = $e->getMessage();
        header('Location: ' . $shopReturn, true, 303);
        exit;
    } catch (Throwable $e) {
        error_log('Shop order: ' . $e->getMessage());
        $_SESSION['shop_error'] = 'Не удалось создать заказ. Попробуйте позже или обратитесь в поддержку.';
        header('Location: ' . $shopReturn, true, 303);
        exit;
    }
}

$message = (string) ($_SESSION['shop_message'] ?? $message);
$error = (string) ($_SESSION['shop_error'] ?? $error);
unset($_SESSION['shop_message'], $_SESSION['shop_error']);

$tiers = array_values(deepworld_donation_tiers());
$validSlugs = array_map(static fn(array $s): string => (string) $s['slug'], $shopServers);
$serverSlug = trim((string) ($_GET['server'] ?? ''));
if ($serverSlug !== '' && !in_array($serverSlug, $validSlugs, true)) {
    $serverSlug = '';
}
$selectedServer = null;
foreach ($shopServers as $row) {
    if ((string) $row['slug'] === $serverSlug) {
        $selectedServer = $row;
        break;
    }
}

$shopStep = $selectedServer ? 'catalog' : 'server';

$faq = [
    ['q' => 'Что такое диплики?', 'a' => 'Внутренняя валюта DeepWorld: 1 ₽ = 1 диплик. Пополняйте баланс в личном кабинете и тратьте на привилегии.'],
    ['q' => 'Что я покупаю?', 'a' => 'Цифровую привилегию на 30 дней для выбранного сервера.'],
    ['q' => 'Как выбрать сервер?', 'a' => 'Сначала выберите сервер выдачи, затем ранг.'],
    ['q' => 'Как получить заказ?', 'a' => 'После оплаты привилегия ставится в кабинет и в очередь Bridge → LuckPerms.'],
    ['q' => 'Где пополнить диплики?', 'a' => 'В личном кабинете: раздел «Диплики» → пакеты пополнения.'],
    ['q' => 'Где оферта?', 'a' => 'Публичная оферта: /pages/offer.php'],
    ['q' => 'Как проходит оплата?', 'a' => $paymentsLive
        ? 'Карта / СБП через ЮKassa или списание дипликов с баланса кабинета.'
        : 'Платёжный шлюз настраивается. Дипликами можно оплатить привилегию уже сейчас, если баланс есть.'],
];

$isAuth = is_authenticated();
$shopLogin = static function (string $path) {
    return '/api/login.php?redirect=' . rawurlencode($path);
};

require_once app_path('includes/header.php');
?>
<main class="dw-public-page dw-donate-page dw-shop-page" data-shop-page data-shop-step="<?= e($shopStep) ?>" data-shop-server="<?= e($serverSlug) ?>" data-shop-balance="<?= (int) $userBalance ?>">
  <section class="dw-public-hero dw-donate-hero dw-shop-hero">
    <div class="container dw-public-hero-inner">
      <p class="dw-brand-mark">DeepWorld Shop</p>
      <h1><?= $selectedServer ? e((string) $selectedServer['name']) : 'Магазин привилегий' ?></h1>
      <p><?= $selectedServer
          ? e((string) ($selectedServer['tagline'] ?: 'Привилегии на 30 дней для этого мира.'))
          : 'Выберите сервер и ранг на 30 дней. Диплики пополняются в личном кабинете.' ?></p>
    </div>
  </section>

  <div class="container dw-public-content">
    <?php if ($message): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div><?= e($message) ?></div></div><?php endif; ?>
    <?php if ($error): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div><?= e($error) ?></div></div><?php endif; ?>

<?php if ($shopStep === 'server'): ?>
    <p class="dw-shop-prompt">Выберите сервер:</p>
    <?php if ($shopServers === []): ?>
      <div class="dw-empty-state"><i class="fas fa-server"></i><p>Серверы для покупки пока не настроены.</p></div>
    <?php else: ?>
      <?php
        $byVersion = [];
        foreach ($shopServers as $server) {
            $ver = trim((string) ($server['version'] ?? '')) ?: 'Другие';
            $byVersion[$ver][] = $server;
        }
      ?>
      <?php foreach ($byVersion as $version => $group): ?>
        <section class="dw-shop-server-group">
          <h2 class="dw-shop-version"><?= e((string) $version) ?></h2>
          <div class="dw-shop-server-grid">
            <?php foreach ($group as $server):
                $img = trim((string) ($server['image'] ?? ''));
            ?>
              <a class="dw-shop-server-card" href="/pages/donate.php?cat=privileges&amp;server=<?= e(rawurlencode((string) $server['slug'])) ?>">
                <div>
                  <strong><?= e((string) $server['name']) ?></strong>
                  <?php if (!empty($server['tagline'])): ?>
                    <span><?= e((string) $server['tagline']) ?></span>
                  <?php endif; ?>
                </div>
                <?php if ($img !== ''): ?>
                  <span class="dw-shop-server-icon has-image">
                    <img src="<?= e($img) ?>?v=1" alt="" width="72" height="72" loading="lazy">
                  </span>
                <?php else: ?>
                  <span class="dw-shop-server-icon"><i class="fas <?= e((string) ($server['icon'] ?? 'fa-server')) ?>"></i></span>
                <?php endif; ?>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>

    <section class="dw-shop-howto dw-settings-card">
      <span class="dw-section-kicker">Диплики</span>
      <h2>Пополнение в кабинете</h2>
      <p class="dw-muted-note">
        Баланс пополняется в <a href="/pages/dashboard.php#deepliks-topup">личном кабинете</a>
        и тратится на привилегии здесь. Документы:
        <a href="/pages/offer.php">оферта</a> ·
        <a href="/pages/terms.php">условия</a> ·
        <a href="/pages/privacy.php">конфиденциальность</a>
      </p>
    </section>

<?php else: ?>
    <div class="dw-shop-toolbar">
      <a class="dw-shop-back" href="/pages/donate.php"><i class="fas fa-arrow-left"></i> Сменить сервер</a>
      <?php if ($isAuth): ?>
        <a class="btn btn-outline" href="/pages/dashboard.php#deepliks-topup"><i class="fas fa-coins"></i> Пополнить диплики</a>
      <?php endif; ?>
    </div>

    <div class="dw-shop-search-row">
      <label class="dw-shop-search" for="shopSearch">
        <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
        <input id="shopSearch" type="text" placeholder="Поиск товара по названию" data-shop-search autocomplete="off">
      </label>
    </div>

    <div class="dw-shop-product-grid" data-shop-grid>
      <?php foreach ($tiers as $tier): ?>
        <article class="dw-shop-tile" data-shop-tile data-shop-name="<?= e(mb_strtolower((string) $tier['name'])) ?>" id="product-<?= e($tier['key']) ?>">
          <?php if (!empty($tier['featured'])): ?><em class="dw-donate-badge">Хит</em><?php endif; ?>
          <div class="dw-shop-product-visual" data-rank="<?= e($tier['key']) ?>" aria-hidden="true">
            <i class="fas <?= e($tier['icon']) ?>"></i>
            <span><?= e($tier['name']) ?></span>
          </div>
          <h2>[<?= e($tier['name']) ?>] аккаунт</h2>
          <button
            class="btn btn-outline"
            type="button"
            data-shop-open
            data-tier="<?= e($tier['key']) ?>"
            data-name="<?= e($tier['name']) ?>"
            data-price="<?= (int) $tier['price'] ?>"
            data-blurb="<?= e($tier['blurb']) ?>"
            data-duration="<?= e((string) ($tier['duration_label'] ?? '30 дней')) ?>"
            data-features="<?= e(json_encode(array_values($tier['features']), JSON_UNESCAPED_UNICODE)) ?>"
            data-icon="<?= e($tier['icon']) ?>"
          >Подробнее</button>
          <div class="dw-shop-tile-price">от <?= (int) $tier['price'] ?> <i class="fas fa-coins" aria-hidden="true"></i></div>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="dw-shop-modal" data-shop-modal hidden>
      <div class="dw-shop-modal-backdrop" data-shop-close tabindex="-1"></div>
      <div class="dw-shop-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="shopModalTitle">
        <button class="dw-shop-modal-x" type="button" data-shop-close aria-label="Закрыть"><i class="fas fa-xmark"></i></button>
        <div class="dw-shop-modal-grid">
          <div class="dw-shop-modal-product">
            <span class="dw-section-kicker" data-shop-modal-server><?= e((string) ($selectedServer['name'] ?? '')) ?></span>
            <div class="dw-shop-product-visual" data-shop-modal-visual data-rank="">
              <i class="fas fa-crown" data-shop-modal-icon></i>
              <span data-shop-modal-rank>VIP</span>
            </div>
            <h2 id="shopModalTitle" data-shop-modal-title>VIP</h2>
            <p data-shop-modal-blurb></p>
            <p class="dw-shop-modal-duration"><i class="fas fa-clock"></i> <span data-shop-modal-duration>30 дней</span></p>
            <div class="dw-donate-price"><span data-shop-modal-price>199</span> <small>дипликов</small></div>
            <?php if ($isAuth): ?>
              <form method="post" data-loading-form data-shop-buy-form>
                <?= csrf_field() ?>
                <input type="hidden" name="tier" value="" data-shop-field-tier>
                <input type="hidden" name="amount" value="" data-shop-field-amount>
                <input type="hidden" name="server_slug" value="<?= e($serverSlug) ?>">
                <div class="dw-field dw-shop-promo-field">
                  <label for="shopPromo">Промокод</label>
                  <input id="shopPromo" name="promo_code" maxlength="40" placeholder="Необязательно" autocomplete="off">
                </div>
                <div class="dw-shop-pay-toggle">
                  <label><input type="radio" name="pay_method" value="card" checked> Картой / СБП</label>
                  <label><input type="radio" name="pay_method" value="deepliks" data-shop-pay-deepliks> <span data-shop-pay-deepliks-label>Дипликами</span></label>
                </div>
                <button class="btn btn-primary" type="submit" data-shop-submit><?= $paymentsLive ? 'Купить' : 'Оформить' ?></button>
              </form>
            <?php else: ?>
              <a class="btn btn-primary" data-shop-login href="<?= e($shopLogin('/pages/donate.php?cat=privileges&server=' . $serverSlug)) ?>">Войти и купить</a>
            <?php endif; ?>
          </div>
          <div class="dw-shop-modal-features">
            <h3>Возможности привилегии</h3>
            <ul data-shop-modal-features></ul>
          </div>
        </div>
      </div>
    </div>
<?php endif; ?>

    <section class="dw-public-section">
      <div class="dw-section-heading"><div><span class="dw-section-kicker">FAQ</span><h2>Частые вопросы</h2></div></div>
      <div class="dw-faq-list">
        <?php foreach ($faq as $item): ?>
          <details class="dw-faq-item">
            <summary><?= e($item['q']) ?></summary>
            <p><?= e($item['a']) ?></p>
          </details>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="dw-donate-merchant" aria-label="Реквизиты продавца">
      <h2>Реквизиты продавца и предмет расчёта</h2>
      <p>
        Платежи принимает самозанятый <strong>Челноков Даниил Владимирович</strong>,
        ИНН <strong>590811499991</strong>.
      </p>
      <p>
        <strong>Товар / услуга:</strong> цифровые услуги DeepWorld —
        привилегия на выбранном сервере (30 дней) либо пополнение дипликов (1&nbsp;₽ = 1&nbsp;диплик) в личном кабинете.
      </p>
      <p class="dw-donate-merchant-note">Оплата через ЮKassa. Чек формируется автоматически.</p>
    </section>
  </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
