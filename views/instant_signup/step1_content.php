<?php
$data = $GLOBALS['stepData'] ?? $_SESSION['instant_signup_data'] ?? [];
$mobile = $data['mobile'] ?? '';
$otpVerified = $data['otp_verified'] ?? false;
$otpSent = isset($_GET['otp_sent']) && $_GET['otp_sent'] == '1';
$mockOtp = $_SESSION['instant_signup_otp'] ?? '';
?>
<div class="signup-card">
    <h1 class="signup-title">Basic Details</h1>
    <p class="signup-subtitle">Enter your basic information to get started</p>

    <?php if ($otpVerified): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>Mobile number verified successfully!
        </div>
        <form method="post" action="?module=instant_signup&action=step&step=1">
            <?= csrf_hidden_field(); ?>
            <input type="hidden" name="name" value="<?= h($data['name'] ?? ''); ?>">
            <input type="hidden" name="dob" value="<?= h($data['dob'] ?? ''); ?>">
            <input type="hidden" name="email" value="<?= h($data['email'] ?? ''); ?>">
            <input type="hidden" name="mobile" value="<?= h($mobile); ?>">
            <input type="hidden" name="password" value="<?= h($data['password'] ?? ''); ?>">
            <button type="submit" class="btn btn-primary">Continue to PAN Verification</button>
        </form>
    <?php elseif ($otpSent): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>OTP sent to <?= h(substr($mobile, -4)); ?>
        </div>
        <?php if ($mockOtp): ?>
            <div class="alert alert-warning">
                <strong>Your OTP (testing):</strong> <strong><?= h($mockOtp); ?></strong>
            </div>
        <?php endif; ?>
        
        <form id="otpForm" class="stack">
            <?= csrf_hidden_field(); ?>
            <div class="form-group">
                <label class="form-label">Enter OTP</label>
                <div class="otp-container">
                    <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autofocus>
                    <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                    <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                    <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                    <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                    <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                </div>
                <input type="hidden" id="otpValue" name="otp">
            </div>
            <button type="submit" class="btn btn-primary">Verify OTP</button>
            <a href="?module=instant_signup&action=step&step=1&resend=1" class="btn btn-outline-primary mt-2">Resend OTP</a>
        </form>
    <?php else: ?>
        <form method="post" action="?module=instant_signup&action=step&step=1" id="basicForm">
            <?= csrf_hidden_field(); ?>
            <div class="form-group">
                <label for="name" class="form-label">Full Name *</label>
                <input type="text" id="name" name="name" class="form-control" 
                       placeholder="Enter your full name" 
                       value="<?= h($data['name'] ?? ''); ?>" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="dob" class="form-label">Date of Birth *</label>
                <input type="date" id="dob" name="dob" class="form-control" 
                       value="<?= h($data['dob'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email" class="form-label">Email Address *</label>
                <input type="email" id="email" name="email" class="form-control" 
                       placeholder="Enter your email" 
                       value="<?= h($data['email'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="mobile" class="form-label">Mobile number (linked to bank account) *</label>
                <input type="tel" id="mobile" name="mobile" class="form-control" 
                       placeholder="Enter 10-digit mobile number" 
                       pattern="[0-9]{10}" maxlength="10" 
                       value="<?= h($mobile); ?>" required>
                <small class="text-muted">We'll send an OTP to verify your number</small>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">Password *</label>
                <input type="password" id="password" name="password" class="form-control" 
                       placeholder="Create a strong password" required minlength="6">
                <small class="text-muted">Minimum 6 characters</small>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-paper-plane me-2"></i>Send OTP
            </button>
        </form>
    <?php endif; ?>
</div>

<script>
// Auto-move OTP inputs
document.querySelectorAll('.otp-input').forEach((input, index, inputs) => {
    input.addEventListener('input', function(e) {
        if (this.value.length === 1 && index < inputs.length - 1) {
            inputs[index + 1].focus();
        }
        updateOtpValue();
    });
    
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace' && this.value === '' && index > 0) {
            inputs[index - 1].focus();
        }
    });
});

function updateOtpValue() {
    const otpInputs = document.querySelectorAll('.otp-input');
    const otpValue = Array.from(otpInputs).map(input => input.value).join('');
    const otpInput = document.getElementById('otpValue');
    if (otpInput) {
        otpInput.value = otpValue;
    }
}

// OTP form submission
document.getElementById('otpForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const otp = document.getElementById('otpValue').value;
    
    if (otp.length !== 6) {
        alert('Please enter complete OTP');
        return;
    }
    
    const formData = new FormData();
    formData.append('csrf_token', document.querySelector('[name="csrf_token"]').value);
    formData.append('otp', otp);
    
    try {
        const response = await fetch('?module=instant_signup&action=verify_otp', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        if (result.ok) {
            window.location.reload();
        } else {
            alert(result.message || 'Invalid OTP');
        }
    } catch (error) {
        alert('Error verifying OTP. Please try again.');
    }
});
</script>
