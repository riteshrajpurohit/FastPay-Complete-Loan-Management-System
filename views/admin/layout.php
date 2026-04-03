<?php
declare(strict_types=1);

// Admin-specific layout with sidebar

$currentAction = $_GET['action'] ?? 'index';
$currentModule = 'admin';

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= isset($pageTitle) ? h($pageTitle) . ' | ' : '' ?>Admin | FastPay</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= CSS_URL; ?>/base.css">
    <link rel="stylesheet" href="<?= CSS_URL; ?>/layout.css">
    <link rel="stylesheet" href="<?= CSS_URL; ?>/admin.css">
</head>
<body class="admin-layout">
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="logo">FastPay Admin</div>
        <nav>
            <a href="?module=admin&action=dashboard" class="nav-item <?= $currentAction === 'dashboard' || $currentAction === 'index' ? 'active' : ''; ?>">
                <i class="fas fa-home me-2"></i>Dashboard
            </a>
            <a href="?module=admin&action=customers" class="nav-item <?= $currentAction === 'customers' || $currentAction === 'customer_view' ? 'active' : ''; ?>">
                <i class="fas fa-users me-2"></i>Customers
            </a>
            <a href="?module=admin&action=lenders" class="nav-item <?= $currentAction === 'lenders' || $currentAction === 'lender_view' ? 'active' : ''; ?>">
                <i class="fas fa-handshake me-2"></i>Lenders
            </a>
            <a href="?module=admin&action=applications" class="nav-item <?= $currentAction === 'applications' || $currentAction === 'application_view' ? 'active' : ''; ?>">
                <i class="fas fa-file-invoice me-2"></i>Applications
            </a>
        </nav>
    </aside>
    <div class="admin-content-wrapper">
        <header class="admin-topbar">
            <h4 class="mb-0"><?= isset($pageTitle) ? h($pageTitle) : 'Admin Panel'; ?></h4>
            <div class="admin-topbar-right">
                <?php if (isset($_SESSION['user'])): ?>
                    <span class="admin-user-info"><?= h($_SESSION['user']['name']); ?> (<?= h($_SESSION['user']['role']); ?>)</span>
                <?php endif; ?>
                <a href="?module=auth&action=logout" class="admin-logout-btn">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </header>

