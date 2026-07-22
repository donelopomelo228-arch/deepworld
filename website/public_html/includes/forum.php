<?php
declare(strict_types=1);

require_once app_path('config/forum.php');

function forum_is_configured(): bool
{
    $parts = parse_url(FORUM_URL);
    return FORUM_ENABLED
        && is_array($parts)
        && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
        && !empty($parts['host']);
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

    $curl = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => FORUM_HTTP_TIMEOUT,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_USERAGENT => 'DeepWorld-Forum-Integration/1.3.0',
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if ($useApiKey) {
        $options[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
        $options[CURLOPT_USERPWD] = FORUM_API_KEY . ':';
    }
    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = http_build_query($body, '', '&', PHP_QUERY_RFC3986);
        $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/x-www-form-urlencoded';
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
