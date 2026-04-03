<?php
$offer = $offer ?? [];
$loanAccountId = $_SESSION['instant_signup_data']['loan_account_id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Approved! | FastPay</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= CSS_URL; ?>/instant-signup.css">
</head>
<body class="signup-body">
    <div class="signup-container">
        <div class="signup-content">
            <div class="signup-card text-center">
                <div class="success-checkmark">
                    <i class="fas fa-check"></i>
                </div>
                
                <h1 class="signup-title">Your Loan is Approved!</h1>
                <p class="signup-subtitle">Congratulations! Your instant loan has been approved and will be disbursed within 2 hours.</p>
                
                <div class="offer-card mt-4">
                    <div class="offer-amount">₹<?= number_format((float)($offer['offered_amount'] ?? 0), 0); ?></div>
                    <p class="mb-4">Approved Loan Amount</p>
                    
                    <div class="offer-details">
                        <div class="offer-detail-item">
                            <div class="offer-detail-label">Interest Rate</div>
                            <div class="offer-detail-value"><?= number_format((float)($offer['offered_roi'] ?? 0), 2); ?>% p.a.</div>
                        </div>
                        <div class="offer-detail-item">
                            <div class="offer-detail-label">Tenure</div>
                            <div class="offer-detail-value"><?= (int)($offer['offered_tenure'] ?? 0); ?> months</div>
                        </div>
                        <div class="offer-detail-item">
                            <div class="offer-detail-label">Monthly EMI</div>
                            <div class="offer-detail-value">₹<?= number_format((float)($offer['monthly_emi'] ?? 0), 0); ?></div>
                        </div>
                        <div class="offer-detail-item">
                            <div class="offer-detail-label">Net Disbursal</div>
                            <div class="offer-detail-value">₹<?= number_format((float)($offer['net_disbursal'] ?? 0), 0); ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="alert alert-info mt-4">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Disbursal:</strong> Funds will be credited to your account within 2 hours.<br>
                    <strong>Loan Account:</strong> #<?= str_pad((string)$loanAccountId, 8, '0', STR_PAD_LEFT); ?>
                </div>
                
                <div class="mt-4">
                    <a href="?module=customer&action=index" class="btn btn-primary btn-lg me-2">
                        <i class="fas fa-tachometer-alt me-2"></i>View Dashboard
                    </a>
                    <a href="?module=loan_wizard&action=start" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-plus me-2"></i>Apply for More
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

