<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Authentication & authorization helpers.
 *
 * Session structure:
 * $_SESSION['user'] = [
 *   'id'   => (int),
 *   'role' => 'CUSTOMER'|'ADMIN'|'LENDER',
 *   'name' => string,
 * ];
 */

/**
 * Log in user and regenerate session ID to prevent fixation.
 *
 * @param array{id:int, role:string, name:string} $user
 */
function auth_login(array $user): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id'   => (int) $user['id'],
        'role' => (string) $user['role'],
        'name' => (string) $user['name'],
    ];
}

function auth_logout(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    unset($_SESSION['user']);
}

/**
 * Get current user array or null.
 *
 * @return array{id:int, role:string, name:string}|null
 */
function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function auth_user_id(): ?int
{
    return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
}

function require_login(): void
{
    if (!auth_user()) {
        header('Location: ?module=auth&action=login');
        exit;
    }
}

/**
 * Ensure current user has required role.
 *
 * @param string|array<int,string> $roles
 */
function require_role($roles): void
{
    $user = auth_user();
    if (!$user) {
        header('Location: ?module=auth&action=login');
        exit;
    }

    $allowedRoles = is_array($roles) ? $roles : [$roles];
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

// Backwards-compat alias if older code calls this.
function auth_require_login(): void
{
    require_login();
}

