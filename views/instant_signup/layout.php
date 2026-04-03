<?php
/**
 * Shared layout for instant signup steps.
 */
$stepData = $_SESSION['instant_signup_data'] ?? [];
$currentStep = $currentStep ?? 1;
$totalSteps = 3;
$progress = ($currentStep / $totalSteps) * 100;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle ?? 'Instant Loan Signup'); ?> | FastPay</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= CSS_URL; ?>/instant-signup.css">
</head>
<body class="signup-body">
    <div class="signup-container">
        <!-- Header -->
        <div class="signup-header">
            <a href="?module=landing&action=index" class="signup-logo">
                <div class="logo-mark">ZP</div>
                <span class="logo-text">FastPay</span>
            </a>
            <div class="signup-progress">
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?= $progress; ?>%"></div>
                </div>
                <div class="progress-text">Step <?= $currentStep; ?> of <?= $totalSteps; ?></div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="signup-content">
            <?php include $contentView; ?>
        </div>

        <!-- Footer -->
        <div class="signup-footer">
            <p class="text-muted small">Secure & Encrypted | RBI Regulated</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= JS_URL; ?>/instant-signup.js"></script>
</body>
</html>

