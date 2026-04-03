<?php
$data = $GLOBALS['stepData'] ?? $_SESSION['instant_signup_data'] ?? [];
$panData = $data['pan'] ?? null;
$panVerified = $data['pan_verified'] ?? false;
?>
<div class="signup-card">
    <h1 class="signup-title">PAN Verification</h1>
    <p class="signup-subtitle">Verify your PAN for instant KYC</p>
    
    <?php if ($panVerified && $panData): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>PAN verified successfully!
        </div>
        <div class="card p-3 mb-3">
            <div class="row small">
                <div class="col-6"><strong>PAN:</strong></div>
                <div class="col-6"><?= h($panData['pan']); ?></div>
                <div class="col-6"><strong>Name:</strong></div>
                <div class="col-6"><?= h($panData['name']); ?></div>
                <div class="col-6"><strong>DOB:</strong></div>
                <div class="col-6"><?= h($panData['dob']); ?></div>
            </div>
        </div>
        <form method="post" action="?module=instant_signup&action=step&step=2">
            <?= csrf_hidden_field(); ?>
            <button type="submit" class="btn btn-primary">Continue to Aadhaar Verification</button>
        </form>
    <?php else: ?>
        <form id="panForm">
            <?= csrf_hidden_field(); ?>
            <div class="form-group">
                <label for="pan" class="form-label">PAN Number *</label>
                <input type="text" id="pan" name="pan" class="form-control" 
                       placeholder="ABCDE1234F" 
                       pattern="[A-Z]{5}[0-9]{4}[A-Z]{1}" 
                       maxlength="10" 
                       style="text-transform: uppercase;" required autofocus>
                <small class="text-muted">10 characters (e.g., ABCDE1234F)</small>
            </div>

            <div class="form-group mt-3">
                <label for="pan_otp" class="form-label">PAN OTP *</label>
                <input type="text" id="pan_otp" name="pan_otp" class="form-control"
                       placeholder="Enter 6-digit OTP"
                       pattern="[0-9]{6}" maxlength="6" required>
                <small class="text-muted">
                    Your PAN OTP (testing): <strong>123456</strong> (sent to your verified mobile number from Step 1).
                </small>
            </div>

            <button type="submit" class="btn btn-primary mt-3">
                <i class="fas fa-search me-2"></i>Verify PAN (Simulated)
            </button>
        </form>
        
        <div id="panLoading" style="display: none;" class="text-center mt-3">
            <div class="loading-spinner"></div>
            <div class="mt-2">Connecting to PAN service (simulated)…</div>
        </div>
    <?php endif; ?>
</div>

<script>
document.getElementById('panForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const pan = document.getElementById('pan').value.toUpperCase();
    const otpInput = document.getElementById('pan_otp');
    const otp = otpInput ? otpInput.value.trim() : '';

    // Basic OTP validation (simulated OTP = 123456 sent to Step 1 mobile)
    if (!/^[0-9]{6}$/.test(otp)) {
        alert('Please enter a valid 6-digit PAN OTP (testing: 123456).');
        return;
    }
    if (otp !== '123456') {
        alert('Invalid PAN OTP. For testing, please use 123456.');
        return;
    }
    
    document.getElementById('panLoading').style.display = 'block';
    this.style.display = 'none';
    
    const formData = new FormData();
    formData.append('csrf_token', document.querySelector('[name="csrf_token"]').value);
    formData.append('pan', pan);
    
    try {
        const response = await fetch('?module=instant_signup&action=verify_pan', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        if (result.ok) {
            window.location.reload();
        } else {
            alert(result.message || 'PAN verification failed');
            document.getElementById('panLoading').style.display = 'none';
            this.style.display = 'block';
        }
    } catch (error) {
        alert('Error verifying PAN. Please try again.');
        document.getElementById('panLoading').style.display = 'none';
        this.style.display = 'block';
    }
});
</script>
