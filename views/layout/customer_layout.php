<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/security.php';

/** @var string|null $pageTitle */
/** @var string|null $contentView */

$user = auth_user();
$fullName = (string) ($user['name'] ?? 'User');
$firstName = explode(' ', $fullName)[0] ?: 'User';
$pageTitle = $pageTitle ?? 'Dashboard';
$isWizardPage = isset($contentView) && strpos((string) $contentView, '/loan_wizard/') !== false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= h($pageTitle); ?> | FastPay</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= CSS_URL; ?>/base.css">
    <link rel="stylesheet" href="<?= CSS_URL; ?>/layout.css">
    <link rel="stylesheet" href="<?= CSS_URL; ?>/customer.css">
</head>
<body class="customer-layout">
    <div class="customer-shell">
        <!-- Top bar -->
        <header class="customer-topbar">
            <div class="customer-topbar-inner">
                <div class="customer-brand">
                    <div class="customer-brand-mark">ZP</div>
                    <div class="customer-brand-text">FastPay</div>
                </div>
                <nav class="customer-nav">
                    <a href="#section-offer">My Limit</a>
                    <a href="#section-applications">My Loans</a>
                    <a href="#section-kyc">KYC</a>
                    <a href="#section-bank">Bank</a>
                    <a href="#section-help">Help</a>
                </nav>
                <div class="customer-topbar-right">
                    <button class="customer-icon-btn" type="button" aria-label="Notifications">
                        <i class="fas fa-bell"></i>
                    </button>
                    <div class="customer-avatar">
                        <?= strtoupper(substr($firstName, 0, 1)); ?>
                    </div>
                    <a href="?module=auth&action=logout" class="customer-logout-link">Logout</a>
                </div>
            </div>
        </header>

        <!-- Hero background -->
        <?php if (!$isWizardPage): ?>
        <div class="customer-hero-bg">
            <div class="customer-hero-inner">
                <div class="customer-hero-greeting">
                    <?php
                    $hour = (int) date('G'); // 0-23 based on server/system clock
                    if ($hour < 12) {
                        $greeting = 'Good morning';
                    } elseif ($hour < 17) {
                        $greeting = 'Good afternoon';
                    } else {
                        $greeting = 'Good evening';
                    }
                    ?>
                    <?= $greeting . ', ' . h($firstName); ?>
                </div>
                <div class="customer-hero-subtitle">
                    Here’s your credit snapshot and quick actions.
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Main -->
        <main class="customer-main">
            <?php
            if (file_exists(VIEW_PATH . '/partials/flash.php')) {
                include VIEW_PATH . '/partials/flash.php';
            }
            if (!empty($contentView) && file_exists($contentView)) {
                include $contentView;
            }
            ?>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


