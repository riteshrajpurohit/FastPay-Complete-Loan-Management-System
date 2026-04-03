<?php
$user = auth_user();
$userId = (int) $user['id'];
$userName = $userData['name'] ?? $user['name'] ?? 'User';
$hasRealOffer = isset($offer['id']) && (int)$offer['id'] > 0;
?>
<div class="card mb-4">
    <div class="section-header">
        <h1>Welcome, <?= h($userName); ?>!</h1>
        <p class="muted">Thanks for completing your KYC</p>
    </div>
</div>

<?php if ($offer): ?>
    <div class="card mb-4 border-success">
        <div class="card-body">
            <div class="text-center mb-4">
                <div class="success-checkmark mb-3">
                    <i class="fas fa-check"></i>
                </div>
                <h2 class="mb-2">Pre-Approved Loan Offer</h2>
                <p class="text-muted">Based on your profile, you are eligible for:</p>
            </div>
            
            <div class="offer-card-large text-center mb-4">
                <div class="offer-amount-large">₹<?= number_format((float)$offer['offered_amount'], 0); ?></div>
                <p class="text-muted mb-4">Pre-approved loan amount</p>
                
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="offer-detail-box">
                            <div class="offer-detail-label">Interest Rate</div>
                            <div class="offer-detail-value"><?= number_format((float)$offer['offered_roi'], 2); ?>% p.a.</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="offer-detail-box">
                            <div class="offer-detail-label">Tenure</div>
                            <div class="offer-detail-value"><?= (int)$offer['offered_tenure']; ?> months</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="offer-detail-box">
                            <div class="offer-detail-label">Monthly EMI</div>
                            <div class="offer-detail-value">₹<?= number_format((float)$offer['monthly_emi'], 0); ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Note:</strong> Pre-approved after lender verification, not immediate; final approval may take some time.
                </div>
            </div>
            
            <div class="d-flex gap-3 justify-content-center">
                <?php if ($hasRealOffer): ?>
                    <form method="post" action="?module=instant_signup&action=accept_offer" id="acceptOfferForm" class="d-inline">
                        <?= csrf_hidden_field(); ?>
                        <input type="hidden" name="offer_id" value="<?= (int)$offer['id']; ?>">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-check me-2"></i>Apply for this Loan
                        </button>
                    </form>
                <?php else: ?>
                    <button type="button" class="btn btn-primary btn-lg" disabled>
                        <i class="fas fa-check me-2"></i>Apply for this Loan (Demo)
                    </button>
                <?php endif; ?>
                <a href="?module=loan_wizard&action=start" class="btn btn-outline-primary btn-lg">
                    <i class="fas fa-edit me-2"></i>Apply Manually for Different Amount
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="section-header">
        <h3>Quick Actions</h3>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="?module=loan&action=index" class="btn btn-secondary">My Applications</a>
        <a href="?module=emi&action=index" class="btn btn-secondary">Payments / EMIs</a>
        <a href="?module=kyc&action=step1" class="btn btn-secondary">KYC Status</a>
    </div>
</div>

<script>
document.getElementById('acceptOfferForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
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
            window.location.href = '?module=loan&action=index';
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

<style>
.offer-card-large {
    background: linear-gradient(135deg, #10B981, #14B8A6);
    color: white;
    border-radius: 20px;
    padding: 2.5rem;
    margin: 2rem 0;
}

.offer-amount-large {
    font-size: 4rem;
    font-weight: 800;
    margin: 1rem 0;
    line-height: 1;
}

.offer-detail-box {
    background: rgba(255, 255, 255, 0.1);
    padding: 1.5rem;
    border-radius: 12px;
    text-align: center;
}

.offer-detail-label {
    font-size: 0.875rem;
    opacity: 0.9;
    margin-bottom: 0.5rem;
}

.offer-detail-value {
    font-size: 1.5rem;
    font-weight: 700;
}
</style>

