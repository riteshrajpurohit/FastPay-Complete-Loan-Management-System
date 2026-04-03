<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/security.php';

/**
 * Dashboard controller - Redirects to customer dashboard for consistency.
 * 
 * Routes:
 * - ?module=dashboard&action=home (GET) - Redirects to customer dashboard
 * 
 * All customers should see the same dashboard regardless of URL.
 */
function dashboard_handle(string $action): void
{
    require_login();
    require_role('CUSTOMER');
    
    // Redirect to customer dashboard to ensure everyone sees the same dashboard
    header('Location: ?module=customer&action=index');
    exit;
}

