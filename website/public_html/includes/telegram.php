<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/telegram.php';

/**
 * Выполняет запрос к Telegram Bot API.
 *
 * В версии 1.0.6 cURL сначала использует сетевой стек хостинга без принудительного
 * IPv4. Это важно для серверов, у которых маршрут к Telegram по IPv4 нестабилен.
 * Повтор через IPv4 выполняется только если первая попытка ушла по IPv6 и завершилась
 * сетевой ошибкой. Потоковый транспорт используется лишь при отсутствии cURL.
 *
 * @return array{
 *   ok:bool,
 *   result:mixed,
 *   description:string,
 *   error_code:int,
 *   http_code:int,
 *   transport:string,
 *   transport_error:string,
 *   transport_errno:int,
 *   primary_ip:string,
 *   total_time:float,
 *   attempts:array<int,array<string,mixed>>
 * }
 */
function telegram_api_request(string $method, array $parameters = []): array
{
    $token = trim((string) TELEGRAM_BOT_TOKEN);
    if ($token === '') {
        return telegram_api_result(false, null, 'Токен Telegram-бота не настроен.');
    }

    $url = 'https://api.telegram.org/bot' . $token . '/' . rawurlencode($method);
    $body = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    $attempts = [];
    $selected = null;

    if (function_exists('curl_init')) {
        $automaticAttempt = telegram_curl_attempt($url, $body, 'curl-auto', null, 4, 7);
        $attempts[] = telegram_public_transport_attempt($automaticAttempt);
        $selected = $automaticAttempt;

        $automaticFailed = !is_string($automaticAttempt['body']) || $automaticAttempt['body'] === '';
        $automaticUsedIpv6 = filter_var(
            (string) $automaticAttempt['primary_ip'],
            FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV6
        ) !== false;

        if ($automaticFailed && $automaticUsedIpv6 && defined('CURL_IPRESOLVE_V4')) {
            $ipv4Attempt = telegram_curl_attempt(
                $url,
                $body,
                'curl-ipv4-fallback',
                CURL_IPRESOLVE_V4,
                3,
                6
            );
            $attempts[] = telegram_public_transport_attempt($ipv4Attempt);
            if (is_string($ipv4Attempt['body']) && $ipv4Attempt['body'] !== '') {
                $selected = $ipv4Attempt;
            } elseif (!is_string($selected['body']) || $selected['body'] === '') {
                $selected = $ipv4Attempt;
            }
        }
    } elseif ((bool) ini_get('allow_url_fopen')) {
        $streamAttempt = telegram_stream_attempt($url, $body);
        $attempts[] = telegram_public_transport_attempt($streamAttempt);
        $selected = $streamAttempt;
    }

    if (!is_array($selected)) {
        return telegram_api_result(
            false,
            null,
            'На сервере недоступны cURL и URL-потоки PHP.',
            0,
            0,
            'none',
            'Нет доступного HTTPS-транспорта.',
            0,
            '',
            0.0,
            $attempts
        );
    }

    $responseBody = $selected['body'];
    $httpCode = (int) $selected['http_code'];
    $transport = (string) $selected['transport'];
    $transportError = (string) $selected['error'];
    $transportErrno = (int) $selected['errno'];
    $primaryIp = (string) $selected['primary_ip'];
    $totalTime = array_sum(array_map(
        static fn(array $attempt): float => (float) ($attempt['total_time'] ?? 0.0),
        $attempts
    ));

    if (!is_string($responseBody) || $responseBody === '') {
        $description = telegram_friendly_transport_error($transportError, $transportErrno);
        error_log('Telegram API transport [' . $method . ']: ' . $transportError);
        return telegram_api_result(
            false,
            null,
            $description,
            0,
            $httpCode,
            $transport,
            $transportError,
            $transportErrno,
            $primaryIp,
            $totalTime,
            $attempts
        );
    }

    $decoded = json_decode($responseBody, true);
    if (!is_array($decoded)) {
        error_log('Telegram API invalid JSON [' . $method . ']: ' . substr($responseBody, 0, 500));
        return telegram_api_result(
            false,
            null,
            'Telegram API вернул некорректный JSON.',
            0,
            $httpCode,
            $transport,
            '',
            0,
            $primaryIp,
            $totalTime,
            $attempts
        );
    }

    $result = telegram_api_result(
        !empty($decoded['ok']),
        $decoded['result'] ?? null,
        (string) ($decoded['description'] ?? ''),
        (int) ($decoded['error_code'] ?? 0),
        $httpCode,
        $transport,
        '',
        0,
        $primaryIp,
        $totalTime,
        $attempts
    );

    if (!$result['ok']) {
        error_log('Telegram API error [' . $method . ']: ' . ($result['description'] ?: 'unknown error'));
    }

    return $result;
}

/** @return array{body:string|false,http_code:int,transport:string,error:string,errno:int,primary_ip:string,total_time:float} */
function telegram_curl_attempt(
    string $url,
    string $body,
    string $transport,
    ?int $ipResolve,
    int $connectTimeout,
    int $timeout
): array {
    $startedAt = microtime(true);
    $curl = curl_init($url);
    if ($curl === false) {
        return [
            'body' => false,
            'http_code' => 0,
            'transport' => $transport,
            'error' => 'Не удалось инициализировать cURL.',
            'errno' => 0,
            'primary_ip' => '',
            'total_time' => microtime(true) - $startedAt,
        ];
    }

    $options = [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => $connectTimeout,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_NOSIGNAL => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json',
            'Connection: close',
        ],
        CURLOPT_USERAGENT => 'DeepWorld-Telegram/1.0.6',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => false,
    ];
    if ($ipResolve !== null) {
        $options[CURLOPT_IPRESOLVE] = $ipResolve;
    }

    curl_setopt_array($curl, $options);
    $responseBody = curl_exec($curl);
    $httpCode = (int) curl_getinfo(
        $curl,
        defined('CURLINFO_RESPONSE_CODE') ? CURLINFO_RESPONSE_CODE : CURLINFO_HTTP_CODE
    );
    $primaryIp = (string) curl_getinfo($curl, CURLINFO_PRIMARY_IP);
    $totalTime = (float) curl_getinfo($curl, CURLINFO_TOTAL_TIME);
    $errno = $responseBody === false ? (int) curl_errno($curl) : 0;
    $error = $responseBody === false ? trim((string) curl_error($curl)) : '';
    curl_close($curl);

    return [
        'body' => $responseBody,
        'http_code' => $httpCode,
        'transport' => $transport,
        'error' => $error,
        'errno' => $errno,
        'primary_ip' => $primaryIp,
        'total_time' => $totalTime > 0 ? $totalTime : microtime(true) - $startedAt,
    ];
}

/** @return array{body:string|false,http_code:int,transport:string,error:string,errno:int,primary_ip:string,total_time:float} */
function telegram_stream_attempt(string $url, string $body): array
{
    $startedAt = microtime(true);
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\nUser-Agent: DeepWorld-Telegram/1.0.6\r\nConnection: close\r\n",
            'content' => $body,
            'timeout' => 6,
            'ignore_errors' => true,
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'SNI_enabled' => true,
        ],
    ]);

    $response = @file_get_contents($url, false, $context);
    $httpCode = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $match)) {
        $httpCode = (int) $match[1];
    }

    $lastError = error_get_last();
    $error = $response === false
        ? (is_array($lastError) && isset($lastError['message'])
            ? (string) $lastError['message']
            : 'Не удалось выполнить HTTPS-запрос к Telegram API.')
        : '';

    return [
        'body' => $response,
        'http_code' => $httpCode,
        'transport' => 'php-stream',
        'error' => $error,
        'errno' => 0,
        'primary_ip' => '',
        'total_time' => microtime(true) - $startedAt,
    ];
}

/** @param array{body:string|false,http_code:int,transport:string,error:string,errno:int,primary_ip:string,total_time:float} $attempt */
function telegram_public_transport_attempt(array $attempt): array
{
    unset($attempt['body']);
    return $attempt;
}

/** @return array{ok:bool,result:mixed,description:string,error_code:int,http_code:int,transport:string,transport_error:string,transport_errno:int,primary_ip:string,total_time:float,attempts:array<int,array<string,mixed>>} */
function telegram_api_result(
    bool $ok,
    mixed $result,
    string $description = '',
    int $errorCode = 0,
    int $httpCode = 0,
    string $transport = 'none',
    string $transportError = '',
    int $transportErrno = 0,
    string $primaryIp = '',
    float $totalTime = 0.0,
    array $attempts = []
): array {
    return [
        'ok' => $ok,
        'result' => $result,
        'description' => $description,
        'error_code' => $errorCode,
        'http_code' => $httpCode,
        'transport' => $transport,
        'transport_error' => $transportError,
        'transport_errno' => $transportErrno,
        'primary_ip' => $primaryIp,
        'total_time' => $totalTime,
        'attempts' => $attempts,
    ];
}

function telegram_friendly_transport_error(string $error, int $errno = 0): string
{
    $normalized = strtolower($error);

    if ($errno === 28 || str_contains($normalized, 'timed out') || str_contains($normalized, 'timeout')) {
        return 'Сервер не дождался ответа от Telegram API.';
    }
    if ($errno === 6 || str_contains($normalized, 'resolve host') || str_contains($normalized, 'name resolution')) {
        return 'Хостинг не смог определить адрес api.telegram.org (ошибка DNS).';
    }
    if ($errno === 7 || str_contains($normalized, 'failed to connect') || str_contains($normalized, 'connection refused')) {
        return 'Хостинг не смог подключиться к api.telegram.org по HTTPS.';
    }
    if ($errno === 35 || $errno === 60 || str_contains($normalized, 'ssl') || str_contains($normalized, 'certificate')) {
        return 'Не удалось установить защищённое TLS-соединение с Telegram API.';
    }

    return $error !== '' ? $error : 'Telegram API недоступен с текущего сервера.';
}

function telegram_bot_username(): string
{
    return ltrim((string) TELEGRAM_BOT_USERNAME, '@');
}

function telegram_webhook_url(): string
{
    return rtrim((string) DEEPWORLD_SITE_URL, '/')
        . '/api/telegram_webhook.php?key='
        . rawurlencode((string) TELEGRAM_WEBHOOK_KEY);
}

function telegram_get_me(): array
{
    return telegram_api_request('getMe');
}

function telegram_get_webhook_info(): array
{
    return telegram_api_request('getWebhookInfo');
}

function telegram_install_webhook(bool $dropPendingUpdates = false): array
{
    $result = telegram_api_request('setWebhook', [
        'url' => telegram_webhook_url(),
        'secret_token' => (string) TELEGRAM_WEBHOOK_SECRET,
        'allowed_updates' => json_encode(['message'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'drop_pending_updates' => $dropPendingUpdates ? 'true' : 'false',
        'max_connections' => '10',
    ]);

    if ($result['ok']) {
        telegram_api_request('setMyCommands', [
            'commands' => json_encode([
                ['command' => 'start', 'description' => 'Запустить бота или привязать аккаунт'],
                ['command' => 'help', 'description' => 'Показать справку'],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    return $result;
}

function telegram_delete_webhook(bool $dropPendingUpdates = false): array
{
    return telegram_api_request('deleteWebhook', [
        'drop_pending_updates' => $dropPendingUpdates ? 'true' : 'false',
    ]);
}

function telegram_ensure_webhook(): array
{
    $info = telegram_get_webhook_info();
    $currentUrl = is_array($info['result'] ?? null) ? (string) (($info['result']['url'] ?? '')) : '';

    if ($info['ok'] && hash_equals(telegram_webhook_url(), $currentUrl)) {
        return $info;
    }

    return telegram_install_webhook(false);
}

function telegram_send_message(int|string $chatId, string $text, array $options = []): array
{
    $parameters = array_merge([
        'chat_id' => (string) $chatId,
        'text' => $text,
        'link_preview_options' => json_encode(['is_disabled' => true], JSON_UNESCAPED_SLASHES),
    ], $options);

    return telegram_api_request('sendMessage', $parameters);
}

function telegram_runtime_state_path(): string
{
    return app_path('config/.telegram_runtime.json');
}

/** @return array<string,mixed> */
function telegram_runtime_state_read(): array
{
    $path = telegram_runtime_state_path();
    if (!is_file($path) || !is_readable($path)) {
        return [];
    }

    $contents = @file_get_contents($path);
    if (!is_string($contents) || $contents === '') {
        return [];
    }

    $decoded = json_decode($contents, true);
    return is_array($decoded) ? $decoded : [];
}

/** @param array<string,mixed> $changes */
function telegram_runtime_state_update(array $changes): void
{
    $path = telegram_runtime_state_path();
    $state = array_merge(telegram_runtime_state_read(), $changes, ['updated_at' => time()]);
    $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if (!is_string($json)) {
        return;
    }

    $temporary = $path . '.tmp';
    if (@file_put_contents($temporary, $json, LOCK_EX) === false) {
        error_log('Telegram runtime state: не удалось записать временный файл.');
        return;
    }

    if (!@rename($temporary, $path)) {
        @unlink($temporary);
        error_log('Telegram runtime state: не удалось заменить файл состояния.');
    }
}

/** @param array<string,mixed> $update */
function telegram_runtime_record_update(array $update): void
{
    $message = is_array($update['message'] ?? null) ? $update['message'] : [];
    $chatId = (string) ($message['chat']['id'] ?? '');

    telegram_runtime_state_update([
        'last_update_at' => time(),
        'last_update_id' => (int) ($update['update_id'] ?? 0),
        'last_update_type' => $message !== [] ? 'message' : 'other',
        'last_chat_hash' => $chatId !== '' ? substr(hash('sha256', $chatId), 0, 16) : '',
        'last_handler_error' => '',
    ]);
}

/**
 * Отвечает на входящий webhook напрямую. Telegram сам выполнит sendMessage,
 * поэтому обработчик не зависит от исходящего доступа сайта к api.telegram.org.
 */
function telegram_webhook_reply(int|string $chatId, string $text, array $options = []): never
{
    $payload = array_merge([
        'method' => 'sendMessage',
        'chat_id' => (string) $chatId,
        'text' => $text,
        'link_preview_options' => ['is_disabled' => true],
    ], $options);

    telegram_runtime_state_update([
        'last_reply_at' => time(),
        'last_reply_method' => 'sendMessage',
        'last_handler_error' => '',
    ]);

    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
