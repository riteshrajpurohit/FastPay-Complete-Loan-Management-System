<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/db.php';

/**
 * Landing page controller.
 * 
 * Routes:
 * - ?module=landing&action=index (GET) - Landing page
 */
function landing_handle(string $action): void
{
    switch ($action) {
        case 'index':
            landing_show_index();
            break;
        default:
            landing_show_index();
            break;
    }
}

/**
 * Show landing page.
 */
function landing_show_index(): void
{
    // Get stats for counters (mock data for now)
    $stats = [
        'loans_disbursed' => 12500,
        'active_users' => 8500,
        'total_amount' => 125000000,
    ];
    
    $pageTitle = 'Get Instant Loans in Minutes | FastPay';
    $layoutMinimal = false;
    include VIEW_PATH . '/landing/index.php';
}

