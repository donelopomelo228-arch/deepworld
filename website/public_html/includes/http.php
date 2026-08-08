<?php
declare(strict_types=1);

function request_raw_body(): string
{
    static $raw = null;
    if (is_string($raw)) return $raw;
    $value = file_get_contents('php://input');
    return $raw = is_string($value) ? $value : '';
}

/** @return array<string,mixed> */
function request_json(): array
{
    static $payload = null;
    if (is_array($payload)) {
        return $payload;
    }

    $raw = request_raw_body();
    if (trim($raw) === '') {
        return $payload = [];
    }

    if (strlen($raw) > 1_048_576) {
        json_error('Размер запроса превышает допустимый лимит.', 413);
    }

    try {
        $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        json_error('Некорректный JSON-запрос.', 400);
    }

    return $payload = is_array($decoded) ? $decoded : [];
}

/** @return array<string,mixed> */
function request_data(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (str_contains($contentType, 'application/json')) {
        return request_json();
    }

    return $_POST;
}

function wants_json_response(): bool
{
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    return str_contains($accept, 'application/json')
        || $requestedWith === 'xmlhttprequest'
        || str_contains($contentType, 'application/json');
}

/** @param array<string,mixed> $payload */
function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** @param array<string,mixed> $data */
function json_success(array $data = [], string $message = 'OK', int $status = 200): never
{
    json_response(array_merge(['success' => true, 'message' => $message], $data), $status);
}

/** @param array<string,mixed> $data */
function json_error(string $message, int $status = 400, array $data = []): never
{
    json_response(array_merge(['success' => false, 'message' => $message], $data), $status);
}

function require_method(string ...$methods): void
{
    $requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $allowed = array_values(array_unique(array_map('strtoupper', $methods)));
    if (in_array($requestMethod, $allowed, true)) {
        return;
    }

    header('Allow: ' . implode(', ', $allowed));
    if (wants_json_response()) {
        json_error('Метод не поддерживается.', 405);
    }

    http_response_code(405);
    exit('Method Not Allowed');
}

function require_post(): void
{
    require_method('POST');
}

function safe_internal_path(mixed $value, string $fallback = '/pages/dashboard.php'): string
{
    $path = trim((string) $value);
    if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
        return $fallback;
    }

    $parts = parse_url($path);
    if ($parts === false || isset($parts['scheme'], $parts['host']) || str_contains($path, "\r") || str_contains($path, "\n")) {
        return $fallback;
    }

    return $path;
}

function request_header(string $name): ?string
{
    $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    $candidates = [
        $_SERVER[$key] ?? null,
        $_SERVER['REDIRECT_' . $key] ?? null,
    ];

    // Apache CGI/FastCGI (в т.ч. Timeweb) часто не прокидывает Authorization в PHP.
    if (strcasecmp($name, 'Authorization') === 0) {
        $candidates[] = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
        $candidates[] = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        $candidates[] = $_SERVER['Authorization'] ?? null;
    }

    foreach ($candidates as $value) {
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }
    }

    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $headerName => $value) {
                if (is_string($headerName) && strcasecmp($headerName, $name) === 0 && is_string($value) && trim($value) !== '') {
                    return trim($value);
                }
            }
        }
    }

    return null;
}
