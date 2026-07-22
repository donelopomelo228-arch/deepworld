<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token']) || strlen($_SESSION['_csrf_token']) < 32) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function request_csrf_token(): ?string
{
    $header = request_header('X-CSRF-Token');
    if ($header !== null) {
        return $header;
    }

    $data = request_data();
    $token = $data['csrf_token'] ?? null;
    return is_string($token) && $token !== '' ? $token : null;
}

function verify_csrf_or_fail(): void
{
    $provided = request_csrf_token();
    $expected = $_SESSION['_csrf_token'] ?? null;

    if (!is_string($expected) || $expected === '' || !is_string($provided) || !hash_equals($expected, $provided)) {
        if (wants_json_response()) {
            json_error('Защитный токен устарел. Обновите страницу и повторите действие.', 419);
        }

        http_response_code(419);
        exit('Защитный токен устарел. Обновите страницу и повторите действие.');
    }
}

function random_token(int $bytes = 32): string
{
    return bin2hex(random_bytes(max(16, $bytes)));
}

function hash_token(string $token): string
{
    return hash('sha256', $token);
}

function secure_equals(string $known, string $provided): bool
{
    return $known !== '' && $provided !== '' && hash_equals($known, $provided);
}
