<?php
declare(strict_types=1);

/**
 * Shop catalog: digital privileges and balance top-ups (YooKassa-compatible goods).
 * Kept function names for DB/API compatibility (donations table = orders).
 */

function deepworld_donation_tiers(): array
{
    // Classic Minecraft privilege ladder — 30 days, server chosen at checkout.
    // Features match LuckPerms shop groups (no Essentials-only commands).
    return [
        'vip' => [
            'key' => 'vip',
            'product_type' => 'privilege',
            'name' => 'VIP',
            'receipt_name' => 'Цифровая привилегия DeepWorld «VIP» (30 дней)',
            'price' => 199,
            'icon' => 'fa-star',
            'duration' => '30d',
            'duration_days' => 30,
            'duration_label' => '30 дней',
            'blurb' => 'Базовый донат-ранг на 30 дней: префикс и приоритет входа.',
            'features' => [
                'Префикс [VIP] в чате / табе',
                'Приоритет в очереди на полный сервер',
                '+2 чанка к лимиту FTB Chunks',
                'Значок VIP в личном кабинете на срок действия',
            ],
            'sponsor_badge' => 'vip',
            'bonus_points' => 0,
            'bridge_permission' => 'deepworld.rank.vip',
            'bridge_group' => 'vip',
            'priority_support' => false,
        ],
        'premium' => [
            'key' => 'premium',
            'product_type' => 'privilege',
            'name' => 'Premium',
            'receipt_name' => 'Цифровая привилегия DeepWorld «Premium» (30 дней)',
            'price' => 499,
            'icon' => 'fa-gem',
            'featured' => true,
            'duration' => '30d',
            'duration_days' => 30,
            'duration_label' => '30 дней',
            'blurb' => 'Популярный ранг: цветной ник и больше приватов.',
            'features' => [
                'Все возможности VIP',
                'Префикс [Premium] и цветной ник',
                '+5 чанков к лимиту FTB Chunks',
                'Доступ к Premium-зоне спавна',
                'Значок Premium в кабинете',
            ],
            'sponsor_badge' => 'premium',
            'bonus_points' => 0,
            'bridge_permission' => 'deepworld.rank.premium',
            'bridge_group' => 'premium',
            'priority_support' => false,
        ],
        'legend' => [
            'key' => 'legend',
            'product_type' => 'privilege',
            'name' => 'Legend',
            'receipt_name' => 'Цифровая привилегия DeepWorld «Legend» (30 дней)',
            'price' => 999,
            'icon' => 'fa-crown',
            'duration' => '30d',
            'duration_days' => 30,
            'duration_label' => '30 дней',
            'blurb' => 'Продвинутый ранг: больше территории и косметика.',
            'features' => [
                'Все возможности Premium',
                'Префикс [Legend]',
                '+10 чанков к лимиту FTB Chunks',
                'Косметический эффект в табе',
                'Доступ к Legend-зоне спавна',
            ],
            'sponsor_badge' => 'legend',
            'bonus_points' => 0,
            'bridge_permission' => 'deepworld.rank.legend',
            'bridge_group' => 'legend',
            'priority_support' => false,
        ],
        'elite' => [
            'key' => 'elite',
            'product_type' => 'privilege',
            'name' => 'Elite',
            'receipt_name' => 'Цифровая привилегия DeepWorld «Elite» (30 дней)',
            'price' => 1999,
            'icon' => 'fa-fire',
            'duration' => '30d',
            'duration_days' => 30,
            'duration_label' => '30 дней',
            'blurb' => 'Топовый ранг: максимум чанков и эксклюзив сервера.',
            'features' => [
                'Все возможности Legend',
                'Префикс [Elite]',
                '+20 чанков к лимиту FTB Chunks',
                'Доступ к Elite-зоне спавна',
                'Буст генераторов DeepWorld Tech ×1.25 (серверный флаг)',
            ],
            'sponsor_badge' => 'elite',
            'bonus_points' => 0,
            'bridge_permission' => 'deepworld.rank.elite',
            'bridge_group' => 'elite',
            'priority_support' => false,
        ],
    ];
}

/** Servers available for privilege purchase. */
function deepworld_shop_servers(): array
{
    $imageMap = [
        'industrial' => '/assets/servers/industrial.jpg',
        'arcane' => '/assets/servers/arcane.jpg',
    ];
    $servers = [];
    if (is_file(app_path('includes/server_catalog.php'))) {
        require_once app_path('includes/server_catalog.php');
        if (function_exists('deepworld_server_catalog')) {
            foreach (deepworld_server_catalog() as $row) {
                $slug = trim((string) ($row['slug'] ?? ''));
                $name = trim((string) ($row['name'] ?? ''));
                if ($slug === '' || $name === '') {
                    continue;
                }
                $servers[$slug] = [
                    'slug' => $slug,
                    'name' => $name,
                    'icon' => trim((string) ($row['icon'] ?? 'fa-server')) ?: 'fa-server',
                    'image' => $imageMap[$slug] ?? '',
                    'version' => trim((string) ($row['version'] ?? '')),
                    'tagline' => trim((string) ($row['tagline'] ?? '')),
                ];
            }
        }
    }
    if ($servers === [] && function_exists('deepworld_servers_fallback')) {
        foreach (deepworld_servers_fallback() as $row) {
            $slug = trim((string) ($row['slug'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));
            if ($slug === '' || $name === '') {
                continue;
            }
            $servers[$slug] = [
                'slug' => $slug,
                'name' => $name,
                'icon' => trim((string) ($row['icon'] ?? 'fa-server')) ?: 'fa-server',
                'image' => $imageMap[$slug] ?? '',
                'version' => trim((string) ($row['version'] ?? '')),
                'tagline' => trim((string) ($row['tagline'] ?? '')),
            ];
        }
    }
    return array_values($servers);
}

/** Human-readable shop product name for receipts / recent purchases. */
function deepworld_shop_product_label(string $tier, float $amount = 0.0): string
{
    $tier = trim($tier);
    if ($tier === '') {
        return 'Товар';
    }

    $defined = deepworld_donation_tier($tier);
    if ($defined !== null) {
        return (string) ($defined['name'] ?? $tier);
    }

    $pack = deepworld_shop_balance_pack($tier);
    if ($pack !== null) {
        return (string) ($pack['label'] ?? 'Пополнение дипликов');
    }

    if ($tier === 'custom' || str_starts_with($tier, 'balance_')) {
        $rub = (int) round($amount);
        return $rub > 0 ? ('Пополнение ' . number_format($rub, 0, ',', ' ') . ' дипликов') : 'Пополнение дипликов';
    }

    $legacy = [
        'spark' => 'VIP', 'traveler' => 'Premium', 'explorer' => 'Legend', 'guardian' => 'Elite',
    ];
    return $legacy[$tier] ?? $tier;
}

function deepworld_shop_server_slugs(): array
{
    return array_map(static fn(array $s): string => (string) $s['slug'], deepworld_shop_servers());
}

/** Balance top-up packs — deepliks (1 ₽ = 1 диплик). */
function deepworld_shop_balance_packs(): array
{
    return [
        ['key' => 'balance_100', 'amount' => 100, 'points' => 100, 'label' => '100 дипликов'],
        ['key' => 'balance_250', 'amount' => 250, 'points' => 250, 'label' => '250 дипликов'],
        ['key' => 'balance_500', 'amount' => 500, 'points' => 500, 'label' => '500 дипликов'],
        ['key' => 'balance_1000', 'amount' => 1000, 'points' => 1000, 'label' => '1 000 дипликов'],
        ['key' => 'balance_2500', 'amount' => 2500, 'points' => 2500, 'label' => '2 500 дипликов'],
    ];
}

function deepworld_deepliks_label(int $amount, bool $withUnit = true): string
{
    $formatted = number_format(max(0, $amount), 0, ',', ' ');
    return $withUnit ? ($formatted . ' диплик' . deepworld_deepliks_plural($amount)) : $formatted;
}

function deepworld_deepliks_plural(int $amount): string
{
    $n = abs($amount) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) {
        return 'ов';
    }
    if ($n1 === 1) {
        return '';
    }
    if ($n1 >= 2 && $n1 <= 4) {
        return 'а';
    }
    return 'ов';
}

/** Human-readable label for bonus_history.reason */
function deepworld_deepliks_reason_label(string $reason): string
{
    $reason = trim($reason);
    if ($reason === '') {
        return 'Операция';
    }

    if (preg_match('/^spend:privilege:(.+)$/', $reason, $m)) {
        $tier = deepworld_donation_tier($m[1]);
        $name = $tier['name'] ?? strtoupper($m[1]);
        return 'Покупка привилегии «' . $name . '»';
    }

    if (preg_match('/^donation:(.+)$/', $reason, $m)) {
        $key = $m[1];
        if ($key === 'custom' || str_starts_with($key, 'balance_')) {
            return 'Пополнение дипликов';
        }
        $tier = deepworld_donation_tier($key);
        if ($tier) {
            return 'Покупка «' . ($tier['name'] ?? $key) . '»';
        }
        $pack = deepworld_shop_balance_pack($key);
        if ($pack) {
            return 'Пополнение: ' . ($pack['label'] ?? $key);
        }
        $sponsorLabels = [
            'vip' => 'VIP', 'premium' => 'Premium', 'legend' => 'Legend', 'elite' => 'Elite',
            'spark' => 'VIP', 'traveler' => 'Premium', 'explorer' => 'Legend', 'guardian' => 'Elite',
        ];
        if (isset($sponsorLabels[$key])) {
            return 'Покупка «' . $sponsorLabels[$key] . '»';
        }
        return 'Пополнение дипликов';
    }

    return $reason;
}

function deepworld_user_deepliks(int $userId): int
{
    if ($userId <= 0 || !db_column_exists('users', 'balance')) {
        return 0;
    }
    $stmt = db()->prepare('SELECT balance FROM users WHERE id=? LIMIT 1');
    $stmt->execute([$userId]);
    return max(0, (int) ($stmt->fetchColumn() ?: 0));
}

function deepworld_shop_balance_pack(string $key): ?array
{
    foreach (deepworld_shop_balance_packs() as $pack) {
        if ($pack['key'] === $key) {
            return $pack;
        }
    }
    return null;
}

function deepworld_donation_tier(string $key): ?array
{
    $tiers = deepworld_donation_tiers();
    return $tiers[$key] ?? null;
}

function deepworld_donation_resolve_tier(string $tier, float $amount): array
{
    $defined = deepworld_donation_tier($tier);
    if ($defined !== null) {
        return $defined;
    }

    $balance = deepworld_shop_balance_pack($tier);
    if ($balance !== null) {
        $rub = (int) $balance['amount'];
        return [
            'key' => $balance['key'],
            'product_type' => 'balance',
            'name' => $balance['label'],
            'receipt_name' => 'Пополнение дипликов DeepWorld на ' . $rub . ' (1 ₽ = 1 диплик)',
            'price' => $rub,
            'sponsor_badge' => null,
            'bonus_points' => (int) $balance['points'],
            'bridge_permission' => null,
            'bridge_group' => null,
            'priority_support' => false,
            'features' => ['Зачисление дипликов на аккаунт', 'Оплата привилегий без повторного платежа'],
        ];
    }

    // Free-form top-up: any integer amount within shop limits (1 ₽ = 1 диплик).
    if ($tier === 'custom') {
        $rub = (int) round($amount);
        if ($rub < 10 || $rub > 50000) {
            throw new InvalidArgumentException('Сумма пополнения — от 10 до 50 000 дипликов.');
        }
        return [
            'key' => 'custom',
            'product_type' => 'balance',
            'name' => 'Пополнение ' . number_format($rub, 0, ',', ' ') . ' дипликов',
            'receipt_name' => 'Пополнение дипликов DeepWorld на ' . $rub . ' (1 ₽ = 1 диплик)',
            'price' => $rub,
            'sponsor_badge' => null,
            'bonus_points' => $rub,
            'bridge_permission' => null,
            'bridge_group' => null,
            'priority_support' => false,
            'features' => ['Зачисление дипликов на аккаунт'],
        ];
    }

    throw new InvalidArgumentException('Выберите привилегию или пакет дипликов из магазина.');
}

function deepworld_payments_enabled(): bool
{
    return deepworld_yookassa_configured();
}

function deepworld_yookassa_configured(): bool
{
    $shopId = trim((string) env_value('YOOKASSA_SHOP_ID', ''));
    $secret = trim((string) env_value('YOOKASSA_SECRET_KEY', ''));
    return $shopId !== '' && $secret !== '';
}

function deepworld_yookassa_shop_id(): string
{
    return trim((string) env_value('YOOKASSA_SHOP_ID', ''));
}

function deepworld_yookassa_secret_key(): string
{
    return trim((string) env_value('YOOKASSA_SECRET_KEY', ''));
}

function deepworld_yookassa_return_url(string $path = '/pages/donate.php?payment=return'): string
{
    $custom = trim((string) env_value('YOOKASSA_RETURN_URL', ''));
    if ($custom !== '') {
        return $custom;
    }
    if ($path === '' || !str_starts_with($path, '/')) {
        $path = '/pages/donate.php?payment=return';
    }
    return rtrim(APP_URL, '/') . $path;
}

/**
 * @return array{id:string,status:string,confirmation_url:?string,raw:array}
 */
function deepworld_yookassa_create_payment(
    int $donationId,
    float $amount,
    string $description,
    array $metadata = [],
    string $returnUrl = ''
): array {
    if (!deepworld_yookassa_configured()) {
        throw new RuntimeException('ЮKassa не настроена. Укажите YOOKASSA_SHOP_ID и YOOKASSA_SECRET_KEY.');
    }

    $payload = [
        'amount' => [
            'value' => number_format($amount, 2, '.', ''),
            'currency' => 'RUB',
        ],
        'capture' => true,
        'confirmation' => [
            'type' => 'redirect',
            'return_url' => $returnUrl !== '' ? $returnUrl : deepworld_yookassa_return_url(),
        ],
        'description' => mb_substr($description, 0, 128),
        'metadata' => array_merge([
            'donation_id' => (string) $donationId,
            'app' => 'deepworld',
        ], $metadata),
    ];

    $idempotenceKey = 'donation-' . $donationId . '-' . bin2hex(random_bytes(8));
    $response = deepworld_yookassa_request('POST', '/v3/payments', $payload, $idempotenceKey);

    $confirmationUrl = null;
    if (isset($response['confirmation']['confirmation_url'])) {
        $confirmationUrl = (string) $response['confirmation']['confirmation_url'];
    }

    return [
        'id' => (string) ($response['id'] ?? ''),
        'status' => (string) ($response['status'] ?? ''),
        'confirmation_url' => $confirmationUrl,
        'raw' => $response,
    ];
}

/** @return array<string,mixed> */
function deepworld_yookassa_get_payment(string $paymentId): array
{
    $paymentId = trim($paymentId);
    if ($paymentId === '') {
        throw new InvalidArgumentException('Пустой payment id.');
    }
    return deepworld_yookassa_request('GET', '/v3/payments/' . rawurlencode($paymentId));
}

/**
 * @param array<string,mixed>|null $body
 * @return array<string,mixed>
 */
function deepworld_yookassa_request(string $method, string $path, ?array $body = null, ?string $idempotenceKey = null): array
{
    $url = 'https://api.yookassa.ru' . $path;
    $headers = [
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode(deepworld_yookassa_shop_id() . ':' . deepworld_yookassa_secret_key()),
    ];
    if ($idempotenceKey !== null && $idempotenceKey !== '') {
        $headers[] = 'Idempotence-Key: ' . $idempotenceKey;
    }

    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('Не удалось инициализировать запрос к ЮKassa.');
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    $raw = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno !== 0) {
        throw new RuntimeException('Ошибка сети ЮKassa: ' . $error);
    }

    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($decoded)) {
        throw new RuntimeException('Некорректный ответ ЮKassa (HTTP ' . $status . ').');
    }
    if ($status < 200 || $status >= 300) {
        $message = (string) ($decoded['description'] ?? $decoded['type'] ?? ('HTTP ' . $status));
        throw new RuntimeException('ЮKassa: ' . $message);
    }

    return $decoded;
}

function deepworld_donation_log_webhook(?string $paymentId, ?string $status, array $data): void
{
    if (!db_table_exists('webhook_logs')) {
        return;
    }
    try {
        db()->prepare(
            'INSERT INTO webhook_logs(payment_id, status, data, created_at) VALUES(?,?,?,NOW())'
        )->execute([
            $paymentId !== null && $paymentId !== '' ? mb_substr($paymentId, 0, 190) : null,
            $status !== null && $status !== '' ? mb_substr($status, 0, 50) : null,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    } catch (Throwable $e) {
        error_log('webhook_logs insert: ' . $e->getMessage());
    }
}

/**
 * Mark donation paid and run fulfillment exactly once.
 *
 * @return array{ok:bool,already:bool,donation_id:int,message:string}
 */
function deepworld_donation_complete(int $donationId, string $transactionId, string $paymentMethod = 'yookassa'): array
{
    if ($donationId <= 0) {
        throw new InvalidArgumentException('Некорректный donation id.');
    }
    if (!db_table_exists('donations')) {
        throw new RuntimeException('Таблица donations отсутствует.');
    }

    db()->beginTransaction();
    try {
        $stmt = db()->prepare('SELECT * FROM donations WHERE id=? FOR UPDATE');
        $stmt->execute([$donationId]);
        $donation = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donation) {
            db()->rollBack();
            throw new RuntimeException('Донат #' . $donationId . ' не найден.');
        }

        $status = (string) ($donation['status'] ?? 'pending');
        if (in_array($status, ['completed', 'success'], true)) {
            db()->commit();
            return [
                'ok' => true,
                'already' => true,
                'donation_id' => $donationId,
                'message' => 'Уже обработан.',
            ];
        }

        $sql = "UPDATE donations SET status='completed'";
        $params = [];
        if (db_column_exists('donations', 'payment_method')) {
            $sql .= ', payment_method=?';
            $params[] = mb_substr($paymentMethod, 0, 50);
        }
        if (db_column_exists('donations', 'transaction_id') && $transactionId !== '') {
            $sql .= ', transaction_id=?';
            $params[] = mb_substr($transactionId, 0, 190);
        }
        if (db_column_exists('donations', 'completed_at')) {
            $sql .= ', completed_at=COALESCE(completed_at, NOW())';
        }
        $sql .= ' WHERE id=?';
        $params[] = $donationId;
        db()->prepare($sql)->execute($params);

        $donation['status'] = 'completed';
        $donation['transaction_id'] = $transactionId !== '' ? $transactionId : ($donation['transaction_id'] ?? null);
        $donation['payment_method'] = $paymentMethod;

        deepworld_donation_fulfill($donation);

        $promoCode = deepworld_promo_normalize((string) ($donation['promo_code'] ?? ''));
        if ($promoCode !== '') {
            $promo = deepworld_promo_find($promoCode);
            if ($promo) {
                deepworld_promo_mark_used((int) $promo['id'], (int) ($donation['user_id'] ?? 0), $donationId);
            }
        }

        db()->commit();

        return [
            'ok' => true,
            'already' => false,
            'donation_id' => $donationId,
            'message' => 'Донат подтверждён, награды выданы.',
        ];
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }
}

/**
 * Apply site rewards + optional Bridge grants. Idempotent via bonus_history.
 *
 * @param array<string,mixed> $donation
 */
function deepworld_donation_fulfill(array $donation): void
{
    $donationId = (int) ($donation['id'] ?? 0);
    $userId = (int) ($donation['user_id'] ?? 0);
    $amount = (float) ($donation['amount'] ?? 0);
    $tierKey = (string) ($donation['tier'] ?? 'custom');
    $tier = deepworld_donation_resolve_tier($tierKey, $amount);

    if ($donationId <= 0 || $userId <= 0) {
        return;
    }

    // bonus_history unique on donation_id → skip if already fulfilled
    if (db_table_exists('bonus_history')) {
        $exists = db()->prepare('SELECT id FROM bonus_history WHERE donation_id=? LIMIT 1');
        $exists->execute([$donationId]);
        if ($exists->fetchColumn()) {
            return;
        }
    }

    $bonus = (int) ($tier['bonus_points'] ?? max(0, (int) round($amount)));
    $paymentMethod = (string) ($donation['payment_method'] ?? '');
    $paidWithDeepliks = ($paymentMethod === 'deepliks');

    // Privilege paid with deepliks already debited balance; do not credit again.
    if ($paidWithDeepliks) {
        $bonus = 0;
    }

    if (db_column_exists('users', 'balance') && $bonus > 0) {
        db()->prepare('UPDATE users SET balance = balance + ? WHERE id=?')->execute([$bonus, $userId]);
    }

    if (db_table_exists('bonus_history') && !$paidWithDeepliks) {
        db()->prepare(
            'INSERT INTO bonus_history(user_id, donation_id, amount, reason, created_at) VALUES(?,?,?,?,NOW())'
        )->execute([
            $userId,
            $donationId,
            $bonus,
            'donation:' . ($tier['sponsor_badge'] ?? $tierKey),
        ]);
    }

    // Persist highest privilege badge on user (column added by schema migrate).
    if (!empty($tier['sponsor_badge']) && db_column_exists('users', 'sponsor_badge')) {
        $newBadge = (string) $tier['sponsor_badge'];
        $rank = ['vip' => 1, 'premium' => 2, 'legend' => 3, 'elite' => 4, 'spark' => 1, 'traveler' => 2, 'explorer' => 3, 'guardian' => 4];
        $current = db()->prepare('SELECT sponsor_badge FROM users WHERE id=? LIMIT 1');
        $current->execute([$userId]);
        $old = (string) ($current->fetchColumn() ?: '');
        if (($rank[$newBadge] ?? 0) >= ($rank[$old] ?? 0)) {
            $sql = 'UPDATE users SET sponsor_badge=?';
            $params = [$newBadge];
            if (db_column_exists('users', 'sponsor_tier')) {
                $sql .= ', sponsor_tier=?';
                $params[] = $tierKey;
            }
            if (db_column_exists('users', 'sponsor_until')) {
                $days = max(1, (int) ($tier['duration_days'] ?? 30));
                $sql .= ', sponsor_until=DATE_ADD(GREATEST(COALESCE(sponsor_until, NOW()), NOW()), INTERVAL ' . $days . ' DAY)';
            }
            $sql .= ' WHERE id=?';
            $params[] = $userId;
            db()->prepare($sql)->execute($params);
        }
    }

    // Privileges do not grant website support priority.

    $playerName = deepworld_donation_player_name($userId);
    $serverSlug = trim((string) ($donation['server_slug'] ?? ''));
    deepworld_donation_queue_bridge_rewards($donationId, $userId, $playerName, $tier, $serverSlug);

    if (function_exists('notification_user')) {
        $productName = (string) ($tier['name'] ?? $tierKey);
        $serverNote = $serverSlug !== '' ? ' на сервер «' . $serverSlug . '»' : '';
        $durationNote = !empty($tier['duration_label']) ? ' Срок: ' . $tier['duration_label'] . '.' : '';
        notification_user(
            $userId,
            'purchase',
            'Покупка оформлена',
            'Оплачен товар «' . $productName . '»'
                . ($amount > 0 ? (' на ' . number_format($amount, 0, ',', ' ') . ' ₽') : '')
                . $serverNote . '.' . $durationNote,
            '/pages/dashboard.php',
            'fa-gem',
            'high',
            null,
            'donation-' . $donationId . '-fulfilled',
            null
        );
    }
}

function deepworld_donation_player_name(int $userId): string
{
    $stmt = db()->prepare('SELECT username FROM users WHERE id=? LIMIT 1');
    $stmt->execute([$userId]);
    return trim((string) ($stmt->fetchColumn() ?: ''));
}

/**
 * Queue in-game privilege via Bridge (LuckPerms group / permission).
 *
 * @param array<string,mixed> $tier
 */
function deepworld_donation_queue_bridge_rewards(
    int $donationId,
    int $userId,
    string $playerName,
    array $tier,
    string $serverSlug = ''
): void {
    require_once app_path('includes/bridge.php');
    if (!deepworld_bridge_available()) {
        return;
    }
    if ($playerName === '') {
        return;
    }
    if (empty($tier['bridge_permission']) && empty($tier['bridge_group'])) {
        return;
    }

    $autoGrant = env_bool('DONATION_BRIDGE_GRANTS', true);
    if (!$autoGrant) {
        return;
    }

    $serverSlug = trim($serverSlug);
    if ($serverSlug === '') {
        error_log('Shop Bridge: privilege order #' . $donationId . ' has no server_slug');
        return;
    }

    $server = null;
    if (is_file(app_path('includes/server_catalog.php'))) {
        require_once app_path('includes/server_catalog.php');
        if (function_exists('deepworld_find_server')) {
            $server = deepworld_find_server($serverSlug);
        }
    }
    if (!$server && db_table_exists('servers')) {
        $stmt = db()->prepare('SELECT * FROM servers WHERE slug=? LIMIT 1');
        $stmt->execute([$serverSlug]);
        $server = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    if (!$server || empty($server['id'])) {
        error_log('Shop Bridge: server slug not found: ' . $serverSlug);
        return;
    }
    if (empty($server['bridge_enabled'])) {
        error_log('Shop Bridge: bridge disabled for ' . $serverSlug);
        return;
    }

    $productLabel = (string) ($tier['name'] ?? 'VIP');
    $duration = (string) ($tier['duration'] ?? '30d');
    if ($duration === 'forever' || $duration === '') {
        $duration = '30d';
    }

    try {
        if (!empty($tier['bridge_group'])) {
            $group = (string) $tier['bridge_group'];
            deepworld_bridge_queue_command(
                (int) $server['id'],
                'grant_group',
                [
                    'group' => $group,
                    'duration' => $duration,
                ],
                $playerName,
                null,
                $userId,
                null,
                4,
                'donation-' . $donationId . '-group-' . $group
            );
        } elseif (!empty($tier['bridge_permission'])) {
            deepworld_bridge_queue_command(
                (int) $server['id'],
                'grant_permission',
                ['permission' => (string) $tier['bridge_permission'], 'duration' => $duration],
                $playerName,
                null,
                $userId,
                null,
                4,
                'donation-' . $donationId . '-perm-' . (string) $tier['bridge_permission']
            );
        }

        deepworld_bridge_queue_command(
            (int) $server['id'],
            'broadcast',
            ['message' => '§bDeepWorld§f: игрок §e' . $playerName . '§f приобрёл §a' . $productLabel . '§f на 30 дней!'],
            null,
            null,
            $userId,
            null,
            6,
            'donation-' . $donationId . '-thanks'
        );
    } catch (Throwable $e) {
        error_log('Shop Bridge queue: ' . $e->getMessage());
    }
}

/**
 * Create pending shop order and optionally start YooKassa checkout.
 *
 * @return array{donation_id:int,redirect_url:?string,mode:string,amount?:float,promo_label?:string}
 */
function deepworld_donation_start(int $userId, float $amount, string $tierKey, string $serverSlug = '', string $promoCode = ''): array
{
    if ($userId <= 0) {
        throw new InvalidArgumentException('Нужна авторизация.');
    }
    if (!db_table_exists('donations')) {
        throw new RuntimeException('Таблица заказов ещё не создана.');
    }

    $tierKey = trim($tierKey);
    $product = deepworld_donation_resolve_tier($tierKey, $amount);
    $amount = (float) ($product['price'] ?? 0);
    if ($amount < 10 || $amount > 50000) {
        throw new InvalidArgumentException('Некорректная цена товара.');
    }

    $serverSlug = strtolower(trim($serverSlug));
    $isPrivilege = (($product['product_type'] ?? '') === 'privilege');
    if ($isPrivilege) {
        $allowed = deepworld_shop_server_slugs();
        if ($serverSlug === '' || !in_array($serverSlug, $allowed, true)) {
            throw new InvalidArgumentException('Выберите сервер, на который нужно выдать привилегию.');
        }
    } else {
        $serverSlug = '';
    }

    $promoLabel = '';
    $promoId = 0;
    $promoNormalized = deepworld_promo_normalize($promoCode);
    if ($promoNormalized !== '') {
        $applied = deepworld_promo_apply_to_amount($promoNormalized, $amount, $userId);
        $amount = (float) $applied['amount'];
        $promoLabel = (string) $applied['label'];
        $promoId = (int) ($applied['promo']['id'] ?? 0);
        $promoNormalized = deepworld_promo_normalize((string) ($applied['promo']['code'] ?? $promoNormalized));
    } else {
        $promoNormalized = '';
    }

    $columns = ['user_id', 'amount', 'tier'];
    $values = ['?', '?', '?'];
    $params = [$userId, $amount, (string) $product['key']];

    if (db_column_exists('donations', 'server_slug')) {
        $columns[] = 'server_slug';
        $values[] = '?';
        $params[] = $serverSlug !== '' ? $serverSlug : null;
    }
    if (db_column_exists('donations', 'promo_code') && $promoNormalized !== '') {
        $columns[] = 'promo_code';
        $values[] = '?';
        $params[] = $promoNormalized;
    }
    if (db_column_exists('donations', 'payment_method')) {
        $columns[] = 'payment_method';
        $values[] = '?';
        $params[] = deepworld_payments_enabled() ? 'yookassa' : 'test';
    }
    if (db_column_exists('donations', 'transaction_id')) {
        $columns[] = 'transaction_id';
        $values[] = '?';
        $params[] = 'pending-' . bin2hex(random_bytes(8));
    }
    if (db_column_exists('donations', 'status')) {
        $columns[] = 'status';
        $values[] = '?';
        $params[] = 'pending';
    }

    db()->prepare(
        'INSERT INTO donations(' . implode(',', $columns) . ') VALUES(' . implode(',', $values) . ')'
    )->execute($params);
    $donationId = (int) db()->lastInsertId();

    if (!deepworld_payments_enabled()) {
        if ($promoId > 0) {
            deepworld_promo_mark_used($promoId, $userId, $donationId);
        }
        return [
            'donation_id' => $donationId,
            'redirect_url' => null,
            'mode' => 'test',
            'amount' => $amount,
            'promo_label' => $promoLabel,
        ];
    }

    $description = (string) ($product['receipt_name'] ?? ('DeepWorld: ' . ($product['name'] ?? $tierKey)));
    if ($serverSlug !== '') {
        $description .= ' · сервер ' . $serverSlug;
    }
    if ($promoLabel !== '') {
        $description .= ' · промо ' . $promoLabel;
    }
    $description = mb_substr($description . ' · заказ #' . $donationId, 0, 128);
    $isBalance = (($product['product_type'] ?? '') === 'balance');
    $returnUrl = deepworld_yookassa_return_url(
        $isBalance ? '/pages/dashboard.php?payment=return#deepliks-topup' : '/pages/donate.php?payment=return'
    );
    $payment = deepworld_yookassa_create_payment($donationId, $amount, $description, [
        'user_id' => (string) $userId,
        'tier' => (string) $product['key'],
        'product_type' => (string) ($product['product_type'] ?? 'privilege'),
        'server_slug' => $serverSlug,
        'promo_code' => $promoNormalized,
    ], $returnUrl);

    if ($payment['id'] === '') {
        throw new RuntimeException('ЮKassa не вернула id платежа.');
    }

    if (db_column_exists('donations', 'transaction_id')) {
        db()->prepare('UPDATE donations SET transaction_id=? WHERE id=?')->execute([
            mb_substr($payment['id'], 0, 190),
            $donationId,
        ]);
    }

    return [
        'donation_id' => $donationId,
        'redirect_url' => $payment['confirmation_url'],
        'mode' => 'yookassa',
        'amount' => $amount,
        'promo_label' => $promoLabel,
    ];
}

/**
 * Buy a privilege by debiting deepliks (users.balance). Idempotent fulfill via donations row.
 *
 * @return array{donation_id:int,mode:string,amount:float,balance:int}
 */
function deepworld_donation_purchase_with_deepliks(
    int $userId,
    string $tierKey,
    string $serverSlug = '',
    string $promoCode = ''
): array {
    if ($userId <= 0) {
        throw new InvalidArgumentException('Нужна авторизация.');
    }
    if (!db_table_exists('donations') || !db_column_exists('users', 'balance')) {
        throw new RuntimeException('Магазин дипликов ещё не готов.');
    }

    $product = deepworld_donation_resolve_tier(trim($tierKey), 0);
    if (($product['product_type'] ?? '') !== 'privilege') {
        throw new InvalidArgumentException('Дипликами можно оплатить только привилегию.');
    }

    $amount = (float) ($product['price'] ?? 0);
    $serverSlug = strtolower(trim($serverSlug));
    $allowed = deepworld_shop_server_slugs();
    if ($serverSlug === '' || !in_array($serverSlug, $allowed, true)) {
        throw new InvalidArgumentException('Выберите сервер, на который нужно выдать привилегию.');
    }

    $promoLabel = '';
    $promoId = 0;
    $promoNormalized = deepworld_promo_normalize($promoCode);
    if ($promoNormalized !== '') {
        $applied = deepworld_promo_apply_to_amount($promoNormalized, $amount, $userId);
        $amount = (float) $applied['amount'];
        $promoLabel = (string) $applied['label'];
        $promoId = (int) ($applied['promo']['id'] ?? 0);
        $promoNormalized = deepworld_promo_normalize((string) ($applied['promo']['code'] ?? $promoNormalized));
    } else {
        $promoNormalized = '';
    }

    $priceInt = (int) round($amount);
    if ($priceInt < 10) {
        throw new InvalidArgumentException('Некорректная цена.');
    }

    db()->beginTransaction();
    try {
        $lock = db()->prepare('SELECT id, balance FROM users WHERE id=? FOR UPDATE');
        $lock->execute([$userId]);
        $user = $lock->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            throw new RuntimeException('Пользователь не найден.');
        }
        $balance = (int) ($user['balance'] ?? 0);
        if ($balance < $priceInt) {
            throw new InvalidArgumentException(
                'Недостаточно дипликов. Нужно ' . deepworld_deepliks_label($priceInt)
                . ', на счёте ' . deepworld_deepliks_label($balance) . '.'
            );
        }

        db()->prepare('UPDATE users SET balance = balance - ? WHERE id=? AND balance >= ?')
            ->execute([$priceInt, $userId, $priceInt]);
        $check = db()->prepare('SELECT balance FROM users WHERE id=?');
        $check->execute([$userId]);
        $newBalance = (int) $check->fetchColumn();
        if ($newBalance !== $balance - $priceInt) {
            throw new RuntimeException('Не удалось списать диплики. Попробуйте снова.');
        }

        $columns = ['user_id', 'amount', 'tier'];
        $values = ['?', '?', '?'];
        $params = [$userId, $amount, (string) $product['key']];
        if (db_column_exists('donations', 'server_slug')) {
            $columns[] = 'server_slug';
            $values[] = '?';
            $params[] = $serverSlug;
        }
        if (db_column_exists('donations', 'promo_code') && $promoNormalized !== '') {
            $columns[] = 'promo_code';
            $values[] = '?';
            $params[] = $promoNormalized;
        }
        if (db_column_exists('donations', 'payment_method')) {
            $columns[] = 'payment_method';
            $values[] = '?';
            $params[] = 'deepliks';
        }
        if (db_column_exists('donations', 'transaction_id')) {
            $columns[] = 'transaction_id';
            $values[] = '?';
            $params[] = 'deepliks-' . bin2hex(random_bytes(8));
        }
        if (db_column_exists('donations', 'status')) {
            $columns[] = 'status';
            $values[] = '?';
            $params[] = 'pending';
        }
        db()->prepare(
            'INSERT INTO donations(' . implode(',', $columns) . ') VALUES(' . implode(',', $values) . ')'
        )->execute($params);
        $donationId = (int) db()->lastInsertId();

        $donation = [
            'id' => $donationId,
            'user_id' => $userId,
            'amount' => $amount,
            'tier' => (string) $product['key'],
            'server_slug' => $serverSlug,
            'payment_method' => 'deepliks',
            'status' => 'completed',
        ];

        db()->prepare("UPDATE donations SET status='completed'"
            . (db_column_exists('donations', 'completed_at') ? ', completed_at=COALESCE(completed_at, NOW())' : '')
            . ' WHERE id=?')->execute([$donationId]);

        deepworld_donation_fulfill($donation);

        if (db_table_exists('bonus_history')) {
            db()->prepare(
                'INSERT INTO bonus_history(user_id, donation_id, amount, reason, created_at) VALUES(?,?,?,?,NOW())'
            )->execute([$userId, $donationId, -$priceInt, 'spend:privilege:' . $product['key']]);
        }

        if ($promoId > 0) {
            deepworld_promo_mark_used($promoId, $userId, $donationId);
        }

        db()->commit();

        return [
            'donation_id' => $donationId,
            'mode' => 'deepliks',
            'amount' => $amount,
            'balance' => $newBalance,
            'promo_label' => $promoLabel,
        ];
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }
}

/** @return list<array<string,mixed>> */
function deepworld_deepliks_history(int $userId, int $limit = 20): array
{
    if ($userId <= 0 || !db_table_exists('bonus_history')) {
        return [];
    }
    $limit = max(1, min(100, $limit));
    $stmt = db()->prepare(
        'SELECT amount, reason, created_at, donation_id FROM bonus_history WHERE user_id=? ORDER BY id DESC LIMIT ' . $limit
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}
