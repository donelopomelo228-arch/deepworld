<?php
declare(strict_types=1);

/** Labels for public punishment types. */
function deepworld_punishment_type_labels(): array
{
    return [
        'ban' => 'Бан',
        'mute' => 'Мут',
        'warn' => 'Предупреждение',
        'kick' => 'Кик',
    ];
}

function deepworld_punishment_is_active(array $row): bool
{
    if (!empty($row['revoked_at'])) {
        return false;
    }
    $ends = trim((string) ($row['ends_at'] ?? ''));
    if ($ends === '') {
        return true;
    }
    return strtotime($ends) > time();
}

/**
 * @return list<array<string,mixed>>
 */
function deepworld_punishments_lookup(string $playerName, int $limit = 50): array
{
    if (!db_table_exists('player_punishments')) {
        return [];
    }
    $playerName = trim($playerName);
    if ($playerName === '' || mb_strlen($playerName) > 32) {
        return [];
    }
    $stmt = db()->prepare(
        'SELECT * FROM player_punishments
         WHERE player_name=?
         ORDER BY created_at DESC
         LIMIT ' . max(1, min(100, $limit))
    );
    $stmt->execute([$playerName]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * @return list<array<string,mixed>>
 */
function deepworld_punishments_recent(int $limit = 20): array
{
    if (!db_table_exists('player_punishments')) {
        return [];
    }
    $limit = max(1, min(50, $limit));
    return db()->query(
        'SELECT * FROM player_punishments
         WHERE revoked_at IS NULL
         ORDER BY created_at DESC
         LIMIT ' . $limit
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * Leaderboard rows from Bridge stats.
 *
 * @return list<array<string,mixed>>
 */
function deepworld_leaderboard(string $metric = 'playtime', string $serverSlug = '', int $limit = 50): array
{
    if (!db_table_exists('bridge_player_stats') || !db_table_exists('servers')) {
        return [];
    }

    $limit = max(1, min(100, $limit));
    $order = match ($metric) {
        'kills' => 'p.kills DESC, p.playtime_seconds DESC',
        'kd' => '(p.kills / GREATEST(p.deaths, 1)) DESC, p.kills DESC',
        'advancements' => 'p.advancements DESC, p.playtime_seconds DESC',
        default => 'p.playtime_seconds DESC, p.kills DESC',
    };

    $sql = 'SELECT p.player_name, p.player_uuid, p.playtime_seconds, p.kills, p.deaths, p.advancements,
                   p.online, p.last_seen_at, s.name AS server_name, s.slug AS server_slug, s.icon
            FROM bridge_player_stats p
            JOIN servers s ON s.id = p.server_id';
    $params = [];
    $serverSlug = strtolower(trim($serverSlug));
    if ($serverSlug !== '') {
        $sql .= ' WHERE s.slug = ?';
        $params[] = $serverSlug;
    }
    $sql .= ' ORDER BY ' . $order . ' LIMIT ' . $limit;

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function deepworld_promo_normalize(string $code): string
{
    return strtoupper(preg_replace('/\s+/', '', trim($code)) ?? '');
}

/**
 * @return array<string,mixed>|null
 */
function deepworld_promo_find(string $code): ?array
{
    if (!db_table_exists('promo_codes')) {
        return null;
    }
    $code = deepworld_promo_normalize($code);
    if ($code === '' || mb_strlen($code) > 40) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM promo_codes WHERE code=? LIMIT 1');
    $stmt->execute([$code]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Validate promo for checkout. Returns promo row or throws.
 *
 * @return array{promo:array<string,mixed>,amount:float,label:string}
 */
function deepworld_promo_apply_to_amount(string $code, float $amount, int $userId): array
{
    $promo = deepworld_promo_find($code);
    if (!$promo || empty($promo['is_active'])) {
        throw new InvalidArgumentException('Промокод не найден или отключён.');
    }
    $now = time();
    if (!empty($promo['valid_from']) && strtotime((string) $promo['valid_from']) > $now) {
        throw new InvalidArgumentException('Промокод ещё не активен.');
    }
    if (!empty($promo['valid_until']) && strtotime((string) $promo['valid_until']) < $now) {
        throw new InvalidArgumentException('Срок действия промокода истёк.');
    }
    $maxUses = (int) ($promo['max_uses'] ?? 0);
    if ($maxUses > 0 && (int) ($promo['used_count'] ?? 0) >= $maxUses) {
        throw new InvalidArgumentException('Промокод уже исчерпан.');
    }
    if ($userId > 0 && db_table_exists('promo_redemptions')) {
        $stmt = db()->prepare('SELECT id FROM promo_redemptions WHERE promo_id=? AND user_id=? LIMIT 1');
        $stmt->execute([(int) $promo['id'], $userId]);
        if ($stmt->fetchColumn()) {
            throw new InvalidArgumentException('Вы уже использовали этот промокод.');
        }
    }
    if ($userId > 0 && db_table_exists('donations') && db_column_exists('donations', 'promo_code')) {
        $stmt = db()->prepare(
            "SELECT id FROM donations WHERE user_id=? AND promo_code=? AND status='pending' LIMIT 1"
        );
        $stmt->execute([$userId, deepworld_promo_normalize((string) $promo['code'])]);
        if ($stmt->fetchColumn()) {
            throw new InvalidArgumentException('У вас уже есть неоплаченный заказ с этим промокодом.');
        }
    }

    $minAmount = (float) ($promo['min_amount'] ?? 0);
    if ($minAmount > 0 && $amount < $minAmount) {
        throw new InvalidArgumentException('Минимальная сумма для промокода — ' . (int) $minAmount . ' ₽.');
    }

    $percent = max(0, min(90, (int) ($promo['percent_off'] ?? 0)));
    $fixed = max(0.0, (float) ($promo['fixed_off'] ?? 0));
    $newAmount = $amount;
    $label = '';
    if ($percent > 0) {
        $newAmount = round($amount * (100 - $percent) / 100, 2);
        $label = '−' . $percent . '%';
    } elseif ($fixed > 0) {
        $newAmount = max(10.0, round($amount - $fixed, 2));
        $label = '−' . (int) $fixed . ' ₽';
    } else {
        throw new InvalidArgumentException('Промокод не даёт скидку на покупку.');
    }

    if ($newAmount < 10) {
        $newAmount = 10.0;
    }

    return [
        'promo' => $promo,
        'amount' => $newAmount,
        'label' => $label,
    ];
}

function deepworld_promo_mark_used(int $promoId, int $userId, ?int $donationId = null): void
{
    if ($promoId <= 0 || $userId <= 0 || !db_table_exists('promo_codes')) {
        return;
    }
    db()->prepare('UPDATE promo_codes SET used_count=used_count+1 WHERE id=?')->execute([$promoId]);
    if (db_table_exists('promo_redemptions')) {
        try {
            db()->prepare(
                'INSERT INTO promo_redemptions(promo_id,user_id,donation_id,created_at) VALUES(?,?,?,NOW())'
            )->execute([$promoId, $userId, $donationId]);
        } catch (Throwable $e) {
            // Unique conflict — already redeemed.
        }
    }
}
