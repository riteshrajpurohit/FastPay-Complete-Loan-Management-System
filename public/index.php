<?php
declare(strict_types=1);

// Basic front controller and router using ?module=&action=

// Load core config and libraries
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/url.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/security.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/helpers.php';

// Session bootstrap
if (session_status() === PHP_SESSION_NONE) {
    // Apply session configuration if provided
    if (!empty($config['session']['name'])) {
        session_name($config['session']['name']);
    }
    session_start([
        'cookie_lifetime' => $config['session']['lifetime'] ?? 0,
        'cookie_secure'   => $config['session']['secure'] ?? false,
        'cookie_httponly' => $config['session']['http_only'] ?? true,
        'use_strict_mode' => true,
    ]);
}

// Check if user is authenticated
$isAuthenticated = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);

// Determine module and action from query string
// If not authenticated and no module specified, show landing page
if (!$isAuthenticated && !isset($_GET['module'])) {
    $module = 'landing';
    $action = 'index';
} else {
$module = isset($_GET['module']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['module']) : 'auth';
$action = isset($_GET['action']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['action']) : 'login';
}

$modulePath = __DIR__ . '/../modules/' . $module . '/controller.php';

if (!file_exists($modulePath)) {
    http_response_code(404);
    echo 'Module not found.';
    exit;
}

// Make $action and $config available to controllers
require_once $modulePath;

// Each controller should expose a function {module}_handle($action)
$handlerFunction = $module . '_handle';

if (!function_exists($handlerFunction)) {
    http_response_code(500);
    echo 'Invalid module controller.';
    exit;
}

$handlerFunction($action);


