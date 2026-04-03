<?php
declare(strict_types=1);

/**
 * Core configuration and environment bootstrap for FastPay.
 *
 * This file is the single source of truth for:
 * - Environment (APP_ENV)
 * - Base paths and URLs
 * - Database configuration
 * - Error reporting behaviour
 *
 * It also exposes a legacy $config array for backward compatibility with
 * existing libraries (DB wrapper, session bootstrap, etc.).
 */

// --------------------------------------------------------------------------
// Environment
// --------------------------------------------------------------------------

if (!defined('APP_ENV')) {
    // Change to 'production' on live
    define('APP_ENV', 'development');
}

if (!defined('APP_NAME')) {
    define('APP_NAME', 'FastPay');
}

// --------------------------------------------------------------------------
// Paths
// --------------------------------------------------------------------------

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', BASE_PATH . '/public');
}

// Keep APP_PATH for future app/ substructure, but point it to project root for now
if (!defined('APP_PATH')) {
    define('APP_PATH', BASE_PATH);
}

if (!defined('VIEW_PATH')) {
    define('VIEW_PATH', APP_PATH . '/views');
}

if (!defined('MODULE_PATH')) {
    define('MODULE_PATH', APP_PATH . '/modules');
}

if (!defined('STORAGE_PATH')) {
    define('STORAGE_PATH', BASE_PATH . '/storage');
}

if (!defined('DOC_UPLOAD_PATH')) {
    define('DOC_UPLOAD_PATH', STORAGE_PATH . '/documents');
}

if (!defined('DOC_MAX_FILE_SIZE')) {
    define('DOC_MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
}

if (!defined('DOC_ALLOWED_EXTENSIONS')) {
    define('DOC_ALLOWED_EXTENSIONS', 'pdf,jpg,jpeg,png');
}

if (!defined('DOC_ALLOWED_MIME_TYPES')) {
    define('DOC_ALLOWED_MIME_TYPES', [
        'application/pdf',
        'image/jpeg',
        'image/jpg',
        'image/png',
    ]);
}

// --------------------------------------------------------------------------
// Base URL & asset URLs
// --------------------------------------------------------------------------

if (!defined('BASE_URL')) {
    /**
     * Base URL for the public web root.
     *
     * Example (local):
     *   http://localhost/Projects/LOAN_MGMT/public
     *
     * You can override this via environment-specific config if needed.
     */
    define('BASE_URL', 'http://localhost/Projects/LOAN_MGMT/public');
}

if (!defined('ASSET_URL')) {
    define('ASSET_URL', BASE_URL . '/assets');
}

if (!defined('CSS_URL')) {
    define('CSS_URL', ASSET_URL . '/css');
}

if (!defined('JS_URL')) {
    define('JS_URL', ASSET_URL . '/js');
}

if (!defined('IMG_URL')) {
    define('IMG_URL', ASSET_URL . '/img');
}

// --------------------------------------------------------------------------
// Database configuration
// --------------------------------------------------------------------------

if (!defined('DB_DRIVER')) {
    define('DB_DRIVER', 'mysql');
}

if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}

if (!defined('DB_PORT')) {
    define('DB_PORT', 3306);
}

if (!defined('DB_NAME')) {
    define('DB_NAME', 'loan_mgmt');
}

// Preserve existing working credentials; adjust as per your local setup.
if (!defined('DB_USER')) {
    define('DB_USER', 'ritesh');
}

if (!defined('DB_PASS')) {
    define('DB_PASS', 'ritesh');
}

if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

// Legacy $config structure for existing code that expects it.
$config = [
    'db' => [
        'driver'  => DB_DRIVER,
        'host'    => DB_HOST,
        'port'    => DB_PORT,
        'name'    => DB_NAME,
        'user'    => DB_USER,
        'pass'    => DB_PASS,
        'charset' => DB_CHARSET,
    ],
    'app' => [
        // For backward compatibility; newer code should use BASE_URL/ASSET_URL.
        'base_url' => BASE_URL,
        // IMPORTANT: change this in production to a long, random secret key and keep it private.
        'encryption_key' => 'change-this-in-production-to-a-random-secret-key',
    ],
    'session' => [
        'name'       => 'FASTPAYSESSID',
        'lifetime'   => 60 * 60 * 2, // 2 hours
        'secure'     => false,       // set true when serving over HTTPS
        'http_only'  => true,
    ],
];

// --------------------------------------------------------------------------
// Error reporting based on environment
// --------------------------------------------------------------------------

if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
    ini_set('display_errors', '0');
}
