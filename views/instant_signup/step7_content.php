<?php
$data = $GLOBALS['stepData'] ?? $_SESSION['instant_signup_data'] ?? [];
$offer = $data['offer'] ?? null;
$checkingEligibility = !$offer && !isset($_GET['offer']);
?>
<div class="signup-card">
    <?php if ($checkingEligibility): ?>
        <div class="loading-overlay" id="loadingOverlay">
            <div class="loading-spinner"></div>
            <div class="loading-text">Checking your eligibility...</div>
            <div class="text-muted small mt-2">This may take a few seconds</div>
        </div>
        
        <h1 class="signup-title">Almost There!</h1>
        <p class="signup-subtitle">We're checking your eligibility for an instant loan</p>
        
        <script>
        // Auto-check eligibility on page load
        document.addEventListener('DOMContentLoaded', async function() {
            const formData = new FormData();
            formData.append('csrf_token', '<?= csrf_token(); ?>');
            
            try {
                const response = await fetch('?module=instant_signup&action=check_eligibility', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                if (result.ok) {
                    // Store offer in session and reload
                    window.location.href = '?module=instant_signup&action=step&step=7&offer=1';
                } else {
                    document.getElementById('loadingOverlay').innerHTML = 
                        '<div class="alert alert-danger">' + (result.message || 'Unable to check eligibility') + '</div>';
                }
            } catch (error) {
                document.getElementById('loadingOverlay').innerHTML = 
                    '<div class="alert alert-danger">Error checking eligibility. Please try again.</div>';
            }
        });
        </script>
    <?php else: ?>
        <div class="success-checkmark">
            <i class="fas fa-check"></i>
        </div>
        
        <h1 class="signup-title">Congratulations!</h1>
        <p class="signup-subtitle">You're pre-approved for an instant loan</p>
        
        <div class="offer-card">
            <div class="offer-amount">₹<?= number_format((float)($offer['amount'] ?? 0), 0); ?></div>
            <p class="mb-4">Pre-approved loan amount</p>
            
            <div class="offer-details">
                <div class="offer-detail-item">
                    <div class="offer-detail-label">Interest Rate</div>
                    <div class="offer-detail-value"><?= number_format((float)($offer['roi'] ?? 0), 2); ?>% p.a.</div>
                </div>
                <div class="offer-detail-item">
                    <div class="offer-detail-label">Tenure</div>
                    <div class="offer-detail-value"><?= (int)($offer['tenure'] ?? 0); ?> months</div>
                </div>
                <div class="offer-detail-item">
                    <div class="offer-detail-label">Monthly EMI</div>
                    <div class="offer-detail-value">₹<?= number_format((float)($offer['emi'] ?? 0), 0); ?></div>
                </div>
                <div class="offer-detail-item">
                    <div class="offer-detail-label">Processing Fee</div>
                    <div class="offer-detail-value">₹<?= number_format((float)($offer['processing_fee'] ?? 0), 0); ?></div>
                </div>
            </div>
            
            <div class="mt-4 pt-4 border-top border-white border-opacity-25">
                <div class="d-flex justify-content-between mb-2">
                    <span>Loan Amount:</span>
                    <strong>₹<?= number_format((float)($offer['amount'] ?? 0), 0); ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Processing Fee:</span>
                    <strong>- ₹<?= number_format((float)($offer['processing_fee'] ?? 0), 0); ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Platform Fee:</span>
                    <strong>- ₹<?= number_format((float)($offer['platform_fee'] ?? 0), 0); ?></strong>
                </div>
                <div class="d-flex justify-content-between pt-2 border-top border-white border-opacity-25">
                    <span><strong>Net Disbursal:</strong></span>
                    <strong class="fs-4">₹<?= number_format((float)($offer['net_disbursal'] ?? 0), 0); ?></strong>
                </div>
            </div>
        </div>
        
        <form id="acceptOfferForm">
            <?= csrf_hidden_field(); ?>
            <button type="submit" class="btn btn-primary btn-lg mb-3">
                <i class="fas fa-bolt me-2"></i>Accept & Get Instant Loan
            </button>
        </form>
        
        <a href="?module=loan_wizard&action=start" class="btn btn-outline-primary">
            I want to apply for more
        </a>
        
        <script>
        document.getElementById('acceptOfferForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('csrf_token', document.querySelector('[name="csrf_token"]').value);
            
            // Show loading
            const btn = this.querySelector('button');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
            
            try {
                const response = await fetch('?module=instant_signup&action=accept_offer', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                if (result.ok) {
                    window.location.href = '?module=instant_signup&action=success';
                } else {
                    alert(result.message || 'Error accepting offer');
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            } catch (error) {
                alert('Error processing request. Please try again.');
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        });
        </script>
    <?php endif; ?>
</div>

