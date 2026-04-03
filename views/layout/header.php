<?php
declare(strict_types=1);

// Shared layout header with modern light dashboard theme.

$currentModule = $_GET['module'] ?? 'auth';
$layoutMinimal = $layoutMinimal ?? false;

// Compute body classes with area-specific scope (admin / lender)
$bodyClass = $layoutMinimal ? 'auth-body' : 'app-body';
if (!$layoutMinimal && $currentModule === 'admin') {
    $bodyClass .= ' admin-layout';
} elseif (!$layoutMinimal && $currentModule === 'lender') {
    $bodyClass .= ' lender-layout';
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= isset($pageTitle) ? h($pageTitle) . ' | ' : '' ?>FastPay</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= CSS_URL; ?>/base.css">
    <link rel="stylesheet" href="<?= CSS_URL; ?>/layout.css">
    <?php if ($currentModule === 'admin'): ?>
        <link rel="stylesheet" href="<?= CSS_URL; ?>/admin.css">
    <?php elseif ($currentModule === 'lender'): ?>
        <link rel="stylesheet" href="<?= CSS_URL; ?>/lender.css">
    <?php endif; ?>
</head>
<body class="<?= h($bodyClass); ?>">
<?php if ($layoutMinimal): ?>
    <div class="auth-shell">
        <div class="auth-card shadow-sm">
<?php else: ?>
    <div class="app-shell">
        <aside class="app-sidebar">
            <?php if ($currentModule === 'lender'): ?>
                <?php
                // Get user and filter for lender sidebar
                if (function_exists('auth_user')) {
                    $lenderUser = auth_user();
                } else {
                    $lenderUser = ['name' => 'Lender', 'email' => '', 'mobile' => ''];
                }
                $lenderFilter = $_GET['filter'] ?? 'new';
                ?>
                <div class="sidebar-logo">
                    <div class="logo-mark">ZP</div>
                    <div class="logo-text">FastPay</div>
                </div>
                <div class="lender-profile-section" style="padding: 20px; border-bottom: 1px solid #e5e7eb; margin-bottom: 16px;">
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
                        <div class="avatar" style="width: 48px; height: 48px; border-radius: 50%; background: #2563EB; color: white; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 600;">
                            <?= strtoupper(substr($lenderUser['name'] ?? 'L', 0, 1)); ?>
                        </div>
                        <div style="flex: 1;">
                            <div style="font-weight: 600; font-size: 16px; color: #111827;"><?= h($lenderUser['name'] ?? 'Lender'); ?></div>
                            <div style="font-size: 13px; color: #6b7280;"><?= h($lenderUser['email'] ?? ''); ?></div>
                        </div>
                    </div>
                    <div style="font-size: 14px; color: #6b7280; margin-top: 8px;">
                        <div><strong>Role:</strong> Lender</div>
                        <?php if (!empty($lenderUser['mobile'])): ?>
                            <div style="margin-top: 4px;"><strong>Mobile:</strong> <?= h($lenderUser['mobile']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="sidebar-nav">
                    <div class="sidebar-section">Applications</div>
                    <a class="sidebar-item <?= $lenderFilter === 'new' ? 'is-active' : ''; ?>" href="?module=lender&action=index&filter=new">
                        New Applications
                    </a>
                    <a class="sidebar-item <?= $lenderFilter === 'in_review' ? 'is-active' : ''; ?>" href="?module=lender&action=index&filter=in_review">
                        In Review
                    </a>
                    <a class="sidebar-item <?= $lenderFilter === 'approved' ? 'is-active' : ''; ?>" href="?module=lender&action=index&filter=approved">
                        Approved
                    </a>
                    <a class="sidebar-item <?= $lenderFilter === 'rejected' ? 'is-active' : ''; ?>" href="?module=lender&action=index&filter=rejected">
                        Rejected
                    </a>
                </div>
            <?php else: ?>
            <div class="sidebar-logo">
                <div class="logo-mark">ZP</div>
                <div class="logo-text">FastPay</div>
            </div>
            <div class="sidebar-nav">
                <div class="sidebar-section">Menu</div>
                <a class="sidebar-item <?= $currentModule === 'customer' ? 'is-active' : ''; ?>" href="?module=customer&action=index">Overview</a>
                <a class="sidebar-item <?= $currentModule === 'loan' ? 'is-active' : ''; ?>" href="?module=loan&action=index">Loans</a>
                <a class="sidebar-item <?= $currentModule === 'emi' ? 'is-active' : ''; ?>" href="?module=emi&action=index">Payments / EMIs</a>
            </div>
            <?php endif; ?>
        </aside>
        <div class="app-main">
            <header class="app-topbar">
                <div class="topbar-title">
                    <?php if ($currentModule === 'lender'): ?>
                        Lender Dashboard
                    <?php else: ?>
                        <?= isset($pageTitle) ? h($pageTitle) : 'Dashboard'; ?>
                    <?php endif; ?>
                </div>
                <div class="topbar-actions">
                    <div class="search-box">
                        <input type="search" placeholder="Search..." />
                    </div>
                    <button class="icon-btn" aria-label="Notifications">🔔</button>
                    <?php if ($currentModule === 'lender' && isset($lenderUser)): ?>
                        <div class="avatar" style="background: #2563EB; color: white;">
                            <?= strtoupper(substr($lenderUser['name'] ?? 'L', 0, 1)); ?>
                        </div>
                    <?php else: ?>
                    <div class="avatar">U</div>
                    <?php endif; ?>
                    <a href="?module=auth&action=logout" class="btn btn-sm btn-outline-secondary ms-2" title="Logout">Logout</a>
                </div>
            </header>
            <main class="app-content">
<?php 
if (!$layoutMinimal && file_exists(VIEW_PATH . '/partials/flash.php')) {
    include VIEW_PATH . '/partials/flash.php';
}
?>
<?php endif; ?>
