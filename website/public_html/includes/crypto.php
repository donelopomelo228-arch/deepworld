<?php
declare(strict_types=1);

function app_encryption_ready(): bool
{
    return defined('APP_KEY') && strlen((string) APP_KEY) >= 32 && function_exists('openssl_encrypt');
}

function app_encrypt(string $plaintext): string
{
    if (!app_encryption_ready()) {
        throw new RuntimeException('APP_KEY не настроен или OpenSSL недоступен.');
    }

    $key = hash('sha256', (string) APP_KEY, true);
    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($ciphertext === false) {
        throw new RuntimeException('Не удалось зашифровать значение.');
    }

    return 'v1.' . base64_encode($iv . $tag . $ciphertext);
}

function app_decrypt(string $payload): string
{
    if (!str_starts_with($payload, 'v1.') || !app_encryption_ready()) {
        throw new RuntimeException('Зашифрованное значение недоступно.');
    }

    $decoded = base64_decode(substr($payload, 3), true);
    if (!is_string($decoded) || strlen($decoded) < 29) {
        throw new RuntimeException('Некорректное зашифрованное значение.');
    }

    $iv = substr($decoded, 0, 12);
    $tag = substr($decoded, 12, 16);
    $ciphertext = substr($decoded, 28);
    $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', hash('sha256', (string) APP_KEY, true), OPENSSL_RAW_DATA, $iv, $tag);
    if ($plaintext === false) {
        throw new RuntimeException('Не удалось расшифровать значение.');
    }

    return $plaintext;
}
