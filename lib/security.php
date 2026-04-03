<?php
declare(strict_types=1);

/**
 * Security helpers: sanitization, CSRF tokens, password helpers.
 */

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function generate_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    if (!isset($_SESSION['csrf_token'], $token)) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Convenience helper: output hidden CSRF field HTML.
 */
function csrf_hidden_field(): string
{
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . h($token) . '">';
}

/**
 * Generate a UUID v4 string for pseudo CKYC IDs and other identifiers.
 */
function generate_uuid_v4(): string
{
    $data = random_bytes(16);
    // Set version to 0100
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    // Set bits 6-7 to 10
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

/**
 * Encrypt a string for storage using OpenSSL and the app encryption key.
 */
function encrypt_for_storage(string $plaintext): string
{
    global $config;
    $key = hash('sha256', (string)($config['app']['encryption_key'] ?? ''), true);
    $iv = random_bytes(16);

    $ciphertext = openssl_encrypt(
        $plaintext,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA,
        $iv
    );

    if ($ciphertext === false) {
        throw new RuntimeException('Encryption failed');
    }

    return base64_encode($iv . $ciphertext);
}

/**
 * Decrypt a value previously produced by encrypt_for_storage.
 */
function decrypt_from_storage(string $ciphertextEncoded): ?string
{
    global $config;
    $key = hash('sha256', (string)($config['app']['encryption_key'] ?? ''), true);

    $data = base64_decode($ciphertextEncoded, true);
    if ($data === false || strlen($data) < 17) {
        return null;
    }

    $iv = substr($data, 0, 16);
    $ciphertext = substr($data, 16);

    $plaintext = openssl_decrypt(
        $ciphertext,
        'AES-256-CBC',
        $key,
        OPENSSL_RAW_DATA,
        $iv
    );

    return $plaintext === false ? null : $plaintext;
}



