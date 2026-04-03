<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/db.php';
require_once BASE_PATH . '/lib/eligibility.php';

/**
 * Customer module.
 * Routes: ?module=customer&action=index
 */
function customer_handle(string $action): void
{
    require_login();
    require_role('CUSTOMER');

    switch ($action) {
        case 'index':
        default:
            customer_dashboard();
            break;
    }
}

/**
 * Simple customer dashboard with quick metrics and links.
 */
function customer_dashboard(): void
{
    $user = auth_user();
    $userId = (int) $user['id'];

    // Pre-sanction offer (real or dummy) - for quick visibility on main dashboard
    $stmtOffer = DB::query(
        'SELECT * FROM instant_loan_offers 
         WHERE user_id = :uid AND status = "PENDING"
         ORDER BY created_at DESC LIMIT 1',
        ['uid' => $userId]
    );
    $instantOffer = $stmtOffer->fetch() ?: null;
    $hasRealInstantOffer = $instantOffer !== null;

    if (!$instantOffer) {
        // Dummy offer for UI demo when no real offer exists - same for all customers
        $dummyAmount = 10000.00;
        $dummyRoi = 15.0;
        $dummyTenure = 24;
        $dummyEmi = calculate_emi($dummyAmount, $dummyRoi, $dummyTenure);

        $instantOffer = [
            'id' => 0,
            'offered_amount' => $dummyAmount,
            'offered_roi' => $dummyRoi,
            'offered_tenure' => $dummyTenure,
            'monthly_emi' => $dummyEmi,
        ];
    }

    // Metrics
    $activeLoans = (int) DB::query(
        'SELECT COUNT(*) AS c FROM loan_accounts WHERE user_id = :uid AND status = "ACTIVE"',
        ['uid' => $userId]
    )->fetchColumn();

    $outstanding = (float) DB::query(
        'SELECT COALESCE(SUM(principal), 0) AS total FROM loan_accounts WHERE user_id = :uid AND status = "ACTIVE"',
        ['uid' => $userId]
    )->fetchColumn();

    $stmtEmi = DB::query(
        'SELECT e.*
         FROM emi_schedule e
         JOIN loan_accounts la ON la.id = e.loan_account_id
         WHERE la.user_id = :uid AND e.status = "PENDING"
         ORDER BY e.due_date ASC
         LIMIT 1',
        ['uid' => $userId]
    );
    $upcomingEmi = $stmtEmi->fetch();

    $applications = DB::query(
        'SELECT id, product_id, requested_amount, status, eligible_amount, default_roi, default_tenure_months, created_at
         FROM loan_applications
         WHERE user_id = :uid
         ORDER BY created_at DESC
         LIMIT 5',
        ['uid' => $userId]
    )->fetchAll() ?: [];

    $emis = DB::query(
        'SELECT e.*, la.status AS loan_status
         FROM emi_schedule e
         JOIN loan_accounts la ON la.id = e.loan_account_id
         WHERE la.user_id = :uid
         ORDER BY e.due_date ASC
         LIMIT 8',
        ['uid' => $userId]
    )->fetchAll() ?: [];

    $payments = DB::query(
        'SELECT p.*
         FROM payments p
         JOIN loan_accounts la ON la.id = p.loan_account_id
         WHERE la.user_id = :uid
         ORDER BY p.paid_at DESC
         LIMIT 8',
        ['uid' => $userId]
    )->fetchAll() ?: [];

    // Derive simple credit health label for snapshot (no numeric score)
    // Same logic for all customers - new or existing
    $stmtCibil = DB::query(
        'SELECT score FROM cibil_reports WHERE user_id = :uid ORDER BY fetched_at DESC LIMIT 1',
        ['uid' => $userId]
    );
    $scoreRow = $stmtCibil->fetch();
    $score = $scoreRow ? (int) $scoreRow['score'] : 0;
    if ($score >= 750) {
        $creditStatusLabel = 'Good';
        $creditStatusClass = 'good';
    } elseif ($score >= 680) {
        $creditStatusLabel = 'Fair';
        $creditStatusClass = 'fair';
    } else {
        // Default for new customers or those without CIBIL score - same UI for all
        $creditStatusLabel = $score > 0 ? 'Needs work' : 'Fair';
        $creditStatusClass = $score > 0 ? 'bad' : 'fair';
    }

    // Use new customer layout + dashboard view
    $pageTitle = 'Dashboard';
    $contentView = VIEW_PATH . '/customer/dashboard.php';
    include VIEW_PATH . '/layout/customer_layout.php';
}

