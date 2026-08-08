<?php
declare(strict_types=1);

require_once app_path('config/forum.php');

function forum_allows_insecure_http(): bool
{
    return defined('APP_ENV') && in_array(APP_ENV, ['local', 'development', 'dev'], true);
}

function forum_is_configured(): bool
{
    $parts = parse_url(FORUM_URL);
    if (!FORUM_ENABLED || !is_array($parts) || empty($parts['host'])) {
        return false;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if ($scheme === 'https') {
        return true;
    }

    return $scheme === 'http' && forum_allows_insecure_http();
}

function forum_api_configured(): bool
{
    return forum_is_configured() && FORUM_API_KEY !== '';
}

function forum_oauth_configured(): bool
{
    return forum_is_configured()
        && FORUM_OAUTH_CLIENT_ID !== ''
        && FORUM_OAUTH_CLIENT_SECRET !== ''
        && app_encryption_ready();
}

function forum_endpoint_url(string $path): string
{
    $path = '/' . ltrim($path, '/');
    return FORUM_URL . $path;
}

/**
 * @param array<string,mixed> $query
 * @param array<string,mixed>|null $body
 * @return array{ok:bool,status:int,data:array<string,mixed>,error:string,duration_ms:int}
 */
function forum_http_request(
    string $method,
    string $path,
    array $query = [],
    ?array $body = null,
    ?string $bearerToken = null,
    bool $useApiKey = false
): array {
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'data' => [], 'error' => 'Расширение cURL недоступно.', 'duration_ms' => 0];
    }

    $url = forum_endpoint_url($path);
    if ($query !== []) {
        $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    $headers = ['Accept: application/json'];
    if ($bearerToken !== null && $bearerToken !== '') {
        $headers[] = 'Authorization: Bearer ' . $bearerToken;
    }

    $scheme = strtolower((string) (parse_url($url, PHP_URL_SCHEME) ?? 'https'));
    $allowHttp = $scheme === 'http' && forum_allows_insecure_http();
    $protocols = $allowHttp ? (CURLPROTO_HTTPS | CURLPROTO_HTTP) : CURLPROTO_HTTPS;

    $curl = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => FORUM_HTTP_TIMEOUT,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_USERAGENT => 'DeepWorld-Forum-Integration/1.6.0',
        CURLOPT_PROTOCOLS => $protocols,
        CURLOPT_REDIR_PROTOCOLS => $protocols,
        CURLOPT_SSL_VERIFYPEER => !$allowHttp,
        CURLOPT_SSL_VERIFYHOST => $allowHttp ? 0 : 2,
    ];
    if ($useApiKey) {
        $options[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
        $options[CURLOPT_USERPWD] = FORUM_API_KEY . ':';
    }
    if ($body !== null) {
        if (!empty($body['__multipart']) && is_array($body['__multipart'])) {
            $options[CURLOPT_POSTFIELDS] = $body['__multipart'];
        } else {
            $options[CURLOPT_POSTFIELDS] = http_build_query($body, '', '&', PHP_QUERY_RFC3986);
            $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/x-www-form-urlencoded';
        }
    }
    curl_setopt_array($curl, $options);

    $started = microtime(true);
    $raw = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    $duration = (int) round((microtime(true) - $started) * 1000);

    if (!is_string($raw)) {
        return ['ok' => false, 'status' => $status, 'data' => [], 'error' => $error ?: 'Форум не ответил.', 'duration_ms' => $duration];
    }

    try {
        $decoded = json_decode($raw, true, 128, JSON_THROW_ON_ERROR);
        $data = is_array($decoded) ? $decoded : [];
    } catch (JsonException) {
        return ['ok' => false, 'status' => $status, 'data' => [], 'error' => 'Форум вернул некорректный JSON.', 'duration_ms' => $duration];
    }

    $ok = $status >= 200 && $status < 300 && !isset($data['errorCode']);
    $message = (string) ($data['errorMessage'] ?? $error);
    return ['ok' => $ok, 'status' => $status, 'data' => $data, 'error' => $ok ? '' : ($message ?: 'Ошибка форума.'), 'duration_ms' => $duration];
}

/** @return array{ok:bool,status:int,data:array<string,mixed>,error:string,duration_ms:int} */
function forum_api_request(string $method, string $endpoint, array $query = [], ?array $body = null): array
{
    return forum_http_request($method, '/api/' . ltrim($endpoint, '/'), $query, $body, null, true);
}

/** @return array{ok:bool,status:int,data:array<string,mixed>,error:string,duration_ms:int} */
function forum_oauth_request(string $method, string $endpoint, string $accessToken, array $query = [], ?array $body = null): array
{
    return forum_http_request($method, '/api/' . ltrim($endpoint, '/'), $query, $body, $accessToken, false);
}

function forum_oauth_redirect_uri(): string
{
    return APP_URL . '/api/forum_oauth.php?action=callback';
}

function forum_oauth_authorize_url(string $state): string
{
    return forum_endpoint_url('/oauth/authorize/') . '?' . http_build_query([
        'response_type' => 'code',
        'client_id' => FORUM_OAUTH_CLIENT_ID,
        'redirect_uri' => forum_oauth_redirect_uri(),
        'scope' => FORUM_OAUTH_SCOPES,
        'state' => $state,
    ], '', '&', PHP_QUERY_RFC3986);
}

/** @return array{ok:bool,status:int,data:array<string,mixed>,error:string,duration_ms:int} */
function forum_oauth_exchange_code(string $code): array
{
    return forum_http_request('POST', '/oauth/token/', [], [
        'grant_type' => 'authorization_code',
        'client_id' => FORUM_OAUTH_CLIENT_ID,
        'client_secret' => FORUM_OAUTH_CLIENT_SECRET,
        'redirect_uri' => forum_oauth_redirect_uri(),
        'code' => $code,
    ]);
}

/** @return array<string,mixed>|null */
function forum_account_link(int $userId): ?array
{
    if (!db_table_exists('forum_account_links')) return null;
    $stmt = db()->prepare('SELECT user_id,forum_member_id,forum_name,forum_email,scopes,token_expires_at,last_synced_at,created_at FROM forum_account_links WHERE user_id=? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

/** @return array<int,array<string,mixed>> */
function forum_recent_topics(int $limit = 6): array
{
    if (!forum_api_configured()) return [];
    $limit = max(1, min(20, $limit));
    $result = forum_api_request('GET', 'forums/topics', ['sortBy' => 'date', 'sortDir' => 'desc', 'perPage' => $limit]);
    if (!$result['ok']) {
        error_log('Forum recent topics: ' . $result['error']);
        return [];
    }
    $items = $result['data']['results'] ?? $result['data'];
    return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
}

function forum_record_sync_job(string $type, array $payload, ?int $userId = null): void
{
    if (!db_table_exists('forum_sync_queue')) return;
    db()->prepare('INSERT INTO forum_sync_queue(user_id,job_type,payload,status,available_at,created_at,updated_at) VALUES(?,?,?,\'pending\',NOW(),NOW(),NOW())')
        ->execute([$userId, substr($type, 0, 64), json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
}

/** @return array{ok:bool,status:int,data:array<string,mixed>,error:string,duration_ms:int} */
function forum_oauth_refresh(string $refreshToken): array
{
    return forum_http_request('POST', '/oauth/token/', [], [
        'grant_type' => 'refresh_token',
        'client_id' => FORUM_OAUTH_CLIENT_ID,
        'client_secret' => FORUM_OAUTH_CLIENT_SECRET,
        'refresh_token' => $refreshToken,
    ]);
}

/**
 * @return array<string,mixed>|null Full link row including ciphertext tokens.
 */
function forum_account_link_full(int $userId): ?array
{
    if (!db_table_exists('forum_account_links')) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM forum_account_links WHERE user_id=? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

/**
 * @param array<string,mixed> $link
 * @return array{access_token:string,refresh_token:string}|null
 */
function forum_link_ensure_access_token(array $link): ?array
{
    try {
        $access = app_decrypt((string) ($link['access_token_ciphertext'] ?? ''));
    } catch (Throwable) {
        $access = '';
    }

    $refreshCipher = (string) ($link['refresh_token_ciphertext'] ?? '');
    $refresh = '';
    if ($refreshCipher !== '') {
        try {
            $refresh = app_decrypt($refreshCipher);
        } catch (Throwable) {
            $refresh = '';
        }
    }

    $expiresAt = strtotime((string) ($link['token_expires_at'] ?? '')) ?: 0;
    $needsRefresh = $access === '' || ($expiresAt > 0 && $expiresAt <= (time() + 90));
    if (!$needsRefresh) {
        return ['access_token' => $access, 'refresh_token' => $refresh];
    }
    if ($refresh === '') {
        return $access !== '' ? ['access_token' => $access, 'refresh_token' => ''] : null;
    }

    $result = forum_oauth_refresh($refresh);
    if (!$result['ok']) {
        error_log('Forum OAuth refresh: ' . $result['error']);
        return $access !== '' ? ['access_token' => $access, 'refresh_token' => $refresh] : null;
    }

    $newAccess = (string) ($result['data']['access_token'] ?? '');
    if ($newAccess === '') {
        return null;
    }
    $newRefresh = (string) ($result['data']['refresh_token'] ?? $refresh);
    $expiresIn = max(60, (int) ($result['data']['expires_in'] ?? 3600));
    $scopes = (string) ($result['data']['scope'] ?? ($link['scopes'] ?? FORUM_OAUTH_SCOPES));

    db()->prepare(
        'UPDATE forum_account_links SET access_token_ciphertext=?, refresh_token_ciphertext=?, scopes=?, token_expires_at=?, updated_at=NOW() WHERE user_id=?'
    )->execute([
        app_encrypt($newAccess),
        $newRefresh !== '' ? app_encrypt($newRefresh) : null,
        $scopes,
        date('Y-m-d H:i:s', time() + $expiresIn),
        (int) $link['user_id'],
    ]);

    return ['access_token' => $newAccess, 'refresh_token' => $newRefresh];
}

function forum_group_id_for_role(string $role): int
{
    $map = [
        'user' => defined('FORUM_GROUP_USER') ? (int) FORUM_GROUP_USER : 0,
        'support' => defined('FORUM_GROUP_SUPPORT') ? (int) FORUM_GROUP_SUPPORT : 0,
        'moderator' => defined('FORUM_GROUP_MODERATOR') ? (int) FORUM_GROUP_MODERATOR : 0,
        'admin' => defined('FORUM_GROUP_ADMIN') ? (int) FORUM_GROUP_ADMIN : 0,
    ];
    return max(0, $map[$role] ?? 0);
}

/**
 * @param array<string,mixed> $fields
 * @return array{ok:bool,status:int,data:array<string,mixed>,error:string,duration_ms:int}
 */
function forum_update_member(int $memberId, array $fields): array
{
    if ($memberId < 1 || $fields === []) {
        return ['ok' => false, 'status' => 0, 'data' => [], 'error' => 'Пустое обновление участника.', 'duration_ms' => 0];
    }
    return forum_api_request('POST', 'core/members/' . $memberId, [], $fields);
}

/**
 * Best-effort avatar push: download public URL and POST as multipart photo.
 *
 * @return array{ok:bool,status:int,data:array<string,mixed>,error:string,duration_ms:int}
 */
function forum_update_member_photo(int $memberId, string $avatarUrl): array
{
    if ($memberId < 1 || $avatarUrl === '' || !function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'data' => [], 'error' => 'Аватар недоступен для синхронизации.', 'duration_ms' => 0];
    }

    $tmp = tempnam(sys_get_temp_dir(), 'dwavatar_');
    if ($tmp === false) {
        return ['ok' => false, 'status' => 0, 'data' => [], 'error' => 'Не удалось создать временный файл.', 'duration_ms' => 0];
    }

    $download = curl_init($avatarUrl);
    $fp = fopen($tmp, 'wb');
    if ($fp === false) {
        @unlink($tmp);
        return ['ok' => false, 'status' => 0, 'data' => [], 'error' => 'Не удалось открыть временный файл.', 'duration_ms' => 0];
    }
    curl_setopt_array($download, [
        CURLOPT_FILE => $fp,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => FORUM_HTTP_TIMEOUT,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        CURLOPT_USERAGENT => 'DeepWorld-Forum-Integration/1.6.0',
    ]);
    $okDownload = curl_exec($download);
    $httpStatus = (int) curl_getinfo($download, CURLINFO_RESPONSE_CODE);
    curl_close($download);
    fclose($fp);

    if ($okDownload === false || $httpStatus >= 400 || !is_file($tmp) || filesize($tmp) < 32) {
        @unlink($tmp);
        return ['ok' => false, 'status' => $httpStatus, 'data' => [], 'error' => 'Не удалось скачать аватар сайта.', 'duration_ms' => 0];
    }

    $mime = 'image/png';
    if (function_exists('mime_content_type')) {
        $detected = mime_content_type($tmp);
        if (is_string($detected) && str_starts_with($detected, 'image/')) {
            $mime = $detected;
        }
    }

    $extension = match ($mime) {
        'image/jpeg', 'image/jpg' => 'jpg',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        default => 'png',
    };

    try {
        $result = forum_api_request('POST', 'core/members/' . $memberId, [], [
            '__multipart' => [
                'photo' => new CURLFile($tmp, $mime, 'avatar.' . $extension),
            ],
        ]);
    } finally {
        @unlink($tmp);
    }

    return $result;
}

/**
 * @param array<string,mixed> $job
 * @return array{ok:bool,error:string}
 */
function forum_sync_handle_job(array $job): array
{
    $type = (string) ($job['job_type'] ?? '');
    $userId = (int) ($job['user_id'] ?? 0);
    $payload = [];
    if (!empty($job['payload'])) {
        try {
            $decoded = json_decode((string) $job['payload'], true, 64, JSON_THROW_ON_ERROR);
            $payload = is_array($decoded) ? $decoded : [];
        } catch (JsonException) {
            $payload = [];
        }
    }

    if (!forum_api_configured()) {
        return ['ok' => false, 'error' => 'Форум API не настроен.'];
    }

    $link = $userId > 0 ? forum_account_link_full($userId) : null;
    if ($link === null && $type !== 'webhook_mirror') {
        return ['ok' => false, 'error' => 'Привязка форума не найдена.'];
    }

    $memberId = (int) ($link['forum_member_id'] ?? ($payload['forum_member_id'] ?? 0));
    if ($memberId < 1) {
        return ['ok' => false, 'error' => 'Некорректный ID участника форума.'];
    }

    if ($type === 'profile_updated') {
        $fields = [];
        if (!empty($payload['email'])) {
            $fields['email'] = (string) $payload['email'];
        }
        if (!empty($payload['username']) && defined('FORUM_SYNC_DISPLAY_NAME') && FORUM_SYNC_DISPLAY_NAME) {
            $fields['name'] = (string) $payload['username'];
        }
        if ($fields === []) {
            return ['ok' => true, 'error' => ''];
        }
        $result = forum_update_member($memberId, $fields);
        if (!$result['ok']) {
            return ['ok' => false, 'error' => $result['error']];
        }
        db()->prepare('UPDATE forum_account_links SET forum_email=COALESCE(?,forum_email), forum_name=COALESCE(?,forum_name), last_synced_at=NOW(), updated_at=NOW() WHERE user_id=?')
            ->execute([
                $fields['email'] ?? null,
                $fields['name'] ?? null,
                $userId,
            ]);
        return ['ok' => true, 'error' => ''];
    }

    if ($type === 'avatar_updated') {
        $avatarUrl = (string) ($payload['avatar_url'] ?? '');
        if ($avatarUrl === '') {
            return ['ok' => true, 'error' => ''];
        }
        $result = forum_update_member_photo($memberId, $avatarUrl);
        if (!$result['ok']) {
            // Photo endpoint differs by IPS version — keep soft-fail with retry budget.
            return ['ok' => false, 'error' => $result['error']];
        }
        db()->prepare('UPDATE forum_account_links SET last_synced_at=NOW(), updated_at=NOW() WHERE user_id=?')->execute([$userId]);
        return ['ok' => true, 'error' => ''];
    }

    if ($type === 'member_linked' || $type === 'role_updated') {
        $user = $userId > 0 ? user_find_by_id($userId) : null;
        $role = is_array($user) ? (string) ($user['role'] ?? 'user') : 'user';
        $groupId = forum_group_id_for_role($role);
        if ($groupId > 0) {
            $result = forum_update_member($memberId, ['group' => $groupId]);
            if (!$result['ok']) {
                return ['ok' => false, 'error' => $result['error']];
            }
        }
        // Refresh cached profile via OAuth if possible.
        $tokens = forum_link_ensure_access_token($link);
        if ($tokens !== null) {
            $me = forum_oauth_request('GET', 'core/me', $tokens['access_token']);
            if ($me['ok']) {
                db()->prepare('UPDATE forum_account_links SET forum_name=?, forum_email=?, last_synced_at=NOW(), updated_at=NOW() WHERE user_id=?')
                    ->execute([
                        (string) ($me['data']['name'] ?? $me['data']['displayName'] ?? ($link['forum_name'] ?? '')),
                        (string) ($me['data']['email'] ?? ($link['forum_email'] ?? '')),
                        $userId,
                    ]);
            }
        } else {
            db()->prepare('UPDATE forum_account_links SET last_synced_at=NOW(), updated_at=NOW() WHERE user_id=?')->execute([$userId]);
        }
        return ['ok' => true, 'error' => ''];
    }

    return ['ok' => false, 'error' => 'Неизвестный тип задания: ' . $type];
}

/**
 * @return array{claimed:int,processed:int,failed:int,errors:array<int,string>}
 */
function forum_sync_run_batch(int $limit = 20): array
{
    $stats = ['claimed' => 0, 'processed' => 0, 'failed' => 0, 'errors' => []];
    if (!db_table_exists('forum_sync_queue')) {
        return $stats;
    }

    $limit = max(1, min(100, $limit));
    $stmt = db()->prepare(
        "SELECT * FROM forum_sync_queue
         WHERE status='pending' AND available_at<=NOW()
         ORDER BY id ASC
         LIMIT {$limit}"
    );
    $stmt->execute();
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($jobs as $job) {
        $id = (int) $job['id'];
        $claim = db()->prepare("UPDATE forum_sync_queue SET status='processing', attempts=attempts+1, updated_at=NOW() WHERE id=? AND status='pending'");
        $claim->execute([$id]);
        if ($claim->rowCount() < 1) {
            continue;
        }
        $stats['claimed']++;

        $result = forum_sync_handle_job($job);
        if ($result['ok']) {
            db()->prepare("UPDATE forum_sync_queue SET status='done', processed_at=NOW(), error_message=NULL, updated_at=NOW() WHERE id=?")
                ->execute([$id]);
            $stats['processed']++;
            continue;
        }

        $attempts = (int) ($job['attempts'] ?? 0) + 1;
        $error = substr($result['error'], 0, 500);
        $stats['failed']++;
        $stats['errors'][] = "#{$id}: {$error}";

        if ($attempts >= 8) {
            db()->prepare("UPDATE forum_sync_queue SET status='failed', error_message=?, processed_at=NOW(), updated_at=NOW() WHERE id=?")
                ->execute([$error, $id]);
        } else {
            $delayMinutes = min(120, (int) (2 ** min(6, $attempts)));
            db()->prepare("UPDATE forum_sync_queue SET status='pending', error_message=?, available_at=DATE_ADD(NOW(), INTERVAL {$delayMinutes} MINUTE), updated_at=NOW() WHERE id=?")
                ->execute([$error, $id]);
        }
    }

    return $stats;
}

/**
 * @param array<string,mixed> $event
 * @return array{ok:bool,status:string,error:string}
 */
function forum_webhook_handle_event(array $event): array
{
    $type = strtolower((string) ($event['event_type'] ?? ''));
    $payload = [];
    try {
        $decoded = json_decode((string) ($event['payload'] ?? '{}'), true, 128, JSON_THROW_ON_ERROR);
        $payload = is_array($decoded) ? $decoded : [];
    } catch (JsonException) {
        $payload = [];
    }

    $memberId = (int) ($payload['id'] ?? $payload['member']['id'] ?? $payload['memberId'] ?? $payload['author']['id'] ?? 0);

    // Member removed / banned → drop local link.
    if (preg_match('/member.*(delete|ban|terminat)/', $type) === 1 || in_array($type, ['member_deleted', 'member_banned', 'core.member.delete', 'core.member.ban'], true)) {
        if ($memberId > 0 && db_table_exists('forum_account_links')) {
            db()->prepare('DELETE FROM forum_account_links WHERE forum_member_id=?')->execute([$memberId]);
        }
        return ['ok' => true, 'status' => 'processed', 'error' => ''];
    }

    // Profile changes on forum side → refresh cached name/email if linked.
    if (preg_match('/member.*(update|edit|profile)/', $type) === 1 || in_array($type, ['member_updated', 'core.member.update'], true)) {
        if ($memberId > 0 && db_table_exists('forum_account_links')) {
            $name = (string) ($payload['name'] ?? $payload['member']['name'] ?? $payload['displayName'] ?? '');
            $email = (string) ($payload['email'] ?? $payload['member']['email'] ?? '');
            if ($name !== '' || $email !== '') {
                db()->prepare(
                    'UPDATE forum_account_links SET forum_name=COALESCE(NULLIF(?,\'\'),forum_name), forum_email=COALESCE(NULLIF(?,\'\'),forum_email), last_synced_at=NOW(), updated_at=NOW() WHERE forum_member_id=?'
                )->execute([$name, $email, $memberId]);
            }
        }
        return ['ok' => true, 'status' => 'processed', 'error' => ''];
    }

    // Topics and other events are accepted for audit but need no local action yet.
    return ['ok' => true, 'status' => 'ignored', 'error' => ''];
}

/**
 * @return array{claimed:int,processed:int,ignored:int,failed:int,errors:array<int,string>}
 */
function forum_webhook_run_batch(int $limit = 50): array
{
    $stats = ['claimed' => 0, 'processed' => 0, 'ignored' => 0, 'failed' => 0, 'errors' => []];
    if (!db_table_exists('forum_webhook_events')) {
        return $stats;
    }

    $limit = max(1, min(200, $limit));
    $stmt = db()->prepare(
        "SELECT * FROM forum_webhook_events
         WHERE status='received'
         ORDER BY id ASC
         LIMIT {$limit}"
    );
    $stmt->execute();
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($events as $event) {
        $id = (int) $event['id'];
        $claim = db()->prepare("UPDATE forum_webhook_events SET status='processing' WHERE id=? AND status='received'");
        $claim->execute([$id]);
        if ($claim->rowCount() < 1) {
            continue;
        }
        $stats['claimed']++;

        $result = forum_webhook_handle_event($event);
        if (!$result['ok']) {
            $error = substr($result['error'], 0, 500);
            db()->prepare("UPDATE forum_webhook_events SET status='failed', error_message=?, processed_at=NOW() WHERE id=?")
                ->execute([$error, $id]);
            $stats['failed']++;
            $stats['errors'][] = "#{$id}: {$error}";
            continue;
        }

        $status = $result['status'] === 'ignored' ? 'ignored' : 'processed';
        db()->prepare("UPDATE forum_webhook_events SET status=?, error_message=NULL, processed_at=NOW() WHERE id=?")
            ->execute([$status, $id]);
        $stats[$status === 'ignored' ? 'ignored' : 'processed']++;
    }

    return $stats;
}

/**
 * @return array{sync:array<string,mixed>,webhooks:array<string,mixed>}
 */
function forum_worker_run(int $syncLimit = 20, int $webhookLimit = 50): array
{
    return [
        'sync' => forum_sync_run_batch($syncLimit),
        'webhooks' => forum_webhook_run_batch($webhookLimit),
    ];
}

/** @return array<string,int> */
function forum_queue_stats(): array
{
    $stats = [
        'sync_pending' => 0,
        'sync_processing' => 0,
        'sync_failed' => 0,
        'sync_done' => 0,
        'webhook_received' => 0,
        'webhook_processed' => 0,
        'webhook_ignored' => 0,
        'webhook_failed' => 0,
        'links' => 0,
    ];

    if (db_table_exists('forum_account_links')) {
        $stats['links'] = (int) db()->query('SELECT COUNT(*) FROM forum_account_links')->fetchColumn();
    }
    if (db_table_exists('forum_sync_queue')) {
        foreach (db()->query('SELECT status, COUNT(*) AS c FROM forum_sync_queue GROUP BY status')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = 'sync_' . (string) $row['status'];
            if (array_key_exists($key, $stats)) {
                $stats[$key] = (int) $row['c'];
            }
        }
    }
    if (db_table_exists('forum_webhook_events')) {
        foreach (db()->query('SELECT status, COUNT(*) AS c FROM forum_webhook_events GROUP BY status')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = 'webhook_' . (string) $row['status'];
            if (array_key_exists($key, $stats)) {
                $stats[$key] = (int) $row['c'];
            }
        }
    }

    return $stats;
}

function forum_worker_secret_configured(): bool
{
    return defined('FORUM_WORKER_SECRET') && FORUM_WORKER_SECRET !== '';
}

function forum_worker_authorize_request(): bool
{
    if (!forum_worker_secret_configured()) {
        return false;
    }
    $provided = request_header('X-DeepWorld-Worker-Key')
        ?? request_header('Authorization')
        ?? (string) ($_GET['key'] ?? $_POST['key'] ?? '');
    if (str_starts_with(strtolower($provided), 'bearer ')) {
        $provided = trim(substr($provided, 7));
    }
    return secure_equals(FORUM_WORKER_SECRET, $provided);
}
