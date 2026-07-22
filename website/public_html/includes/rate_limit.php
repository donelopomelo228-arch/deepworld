<?php
declare(strict_types=1);

/**
 * Унифицированный ограничитель частоты запросов.
 *
 * @return array{allowed:bool,retry_after:int,remaining:int}
 */
function rate_limit_consume(
    string $scope,
    string $subject,
    int $maxAttempts,
    int $windowSeconds,
    int $blockSeconds = 0
): array {
    $scope = substr(preg_replace('/[^a-z0-9._-]/i', '', $scope) ?? '', 0, 64);
    $subjectHash = hash('sha256', $subject);
    $maxAttempts = max(1, $maxAttempts);
    $windowSeconds = max(10, $windowSeconds);
    $blockSeconds = max(0, $blockSeconds);

    if ($scope === '' || !function_exists('db_table_exists') || !db_table_exists('rate_limits')) {
        return ['allowed' => true, 'retry_after' => 0, 'remaining' => $maxAttempts];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT * FROM rate_limits WHERE scope=? AND subject_hash=? FOR UPDATE');
        $stmt->execute([$scope, $subjectHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $now = time();

        if ($row) {
            $blockedUntil = !empty($row['blocked_until']) ? strtotime((string) $row['blocked_until']) : false;
            if ($blockedUntil !== false && $blockedUntil > $now) {
                $pdo->commit();
                return ['allowed' => false, 'retry_after' => $blockedUntil - $now, 'remaining' => 0];
            }

            $windowStarted = strtotime((string) $row['window_started_at']) ?: 0;
            if (($windowStarted + $windowSeconds) <= $now) {
                $attempts = 1;
                $windowStartedAt = date('Y-m-d H:i:s', $now);
            } else {
                $attempts = (int) $row['attempts'] + 1;
                $windowStartedAt = (string) $row['window_started_at'];
            }

            $allowed = $attempts <= $maxAttempts;
            $blockedAt = null;
            if (!$allowed && $blockSeconds > 0) {
                $blockedAt = date('Y-m-d H:i:s', $now + $blockSeconds);
            }

            $update = $pdo->prepare('UPDATE rate_limits SET attempts=?,window_started_at=?,blocked_until=?,updated_at=NOW() WHERE id=?');
            $update->execute([$attempts, $windowStartedAt, $blockedAt, (int) $row['id']]);
            $pdo->commit();

            $retryAfter = !$allowed
                ? ($blockedAt !== null ? $blockSeconds : max(1, ($windowStarted + $windowSeconds) - $now))
                : 0;
            return ['allowed' => $allowed, 'retry_after' => $retryAfter, 'remaining' => max(0, $maxAttempts - $attempts)];
        }

        $insert = $pdo->prepare('INSERT INTO rate_limits(scope,subject_hash,attempts,window_started_at,updated_at) VALUES(?,?,1,NOW(),NOW())');
        $insert->execute([$scope, $subjectHash]);
        $pdo->commit();
        return ['allowed' => true, 'retry_after' => 0, 'remaining' => max(0, $maxAttempts - 1)];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Rate limit [' . $scope . ']: ' . $exception->getMessage());
        return ['allowed' => true, 'retry_after' => 0, 'remaining' => $maxAttempts];
    }
}

function rate_limit_clear(string $scope, string $subject): void
{
    if (!function_exists('db_table_exists') || !db_table_exists('rate_limits')) {
        return;
    }

    try {
        db()->prepare('DELETE FROM rate_limits WHERE scope=? AND subject_hash=?')
            ->execute([substr($scope, 0, 64), hash('sha256', $subject)]);
    } catch (Throwable $exception) {
        error_log('Rate limit clear: ' . $exception->getMessage());
    }
}

function rate_limit_message(int $seconds): string
{
    $minutes = max(1, (int) ceil($seconds / 60));
    return 'Слишком много попыток. Повторите через ' . $minutes . ' мин.';
}
