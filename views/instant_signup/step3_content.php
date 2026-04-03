<?php
$data = $GLOBALS['stepData'] ?? $_SESSION['instant_signup_data'] ?? [];
$aadhaarData = $data['aadhaar_data'] ?? null;
$aadhaarVerified = $data['aadhaar_verified'] ?? false;
$aadhaar = $data['aadhaar'] ?? '';
?>
<div class="signup-card">
    <h1 class="signup-title">Aadhaar Verification</h1>
    <p class="signup-subtitle">Verify your Aadhaar with OTP</p>
    
    <?php if ($aadhaarVerified && $aadhaarData): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>Aadhaar verified successfully!
        </div>
        <div class="card p-3 mb-3">
            <div class="row small">
                <div class="col-6"><strong>Aadhaar:</strong></div>
                <div class="col-6">XXXX XXXX <?= h($aadhaarData['aadhaar']); ?></div>
                <div class="col-6"><strong>Address:</strong></div>
                <div class="col-6"><?= h($aadhaarData['address']); ?></div>
                <div class="col-6"><strong>City:</strong></div>
                <div class="col-6"><?= h($aadhaarData['city']); ?></div>
                <div class="col-6"><strong>Father Name:</strong></div>
                <div class="col-6"><?= h($aadhaarData['father_name']); ?></div>
            </div>
        </div>

        <button type="button" class="btn btn-primary" id="processEligibilityBtn">
            Proceed
        </button>

        <!-- Eligibility processing modal -->
        <div class="modal fade" id="eligibilityModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content text-center p-4">
                    <div id="eligibilityIcon" class="mb-3 text-warning">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                    </div>
                    <p id="eligibilityMessage" class="mb-0">
                        Processing your eligibility... Please wait. It means we are fetching your details from the backend.
                    </p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <form id="aadhaarForm">
            <?= csrf_hidden_field(); ?>
            <div class="form-group">
                <label for="aadhaar" class="form-label">Aadhaar Number *</label>
                <input type="text" id="aadhaar" name="aadhaar" class="form-control" 
                       placeholder="Enter 12-digit Aadhaar" 
                       pattern="[0-9]{12}" 
                       maxlength="12" 
                       value="<?= h($aadhaar); ?>" required autofocus>
                <small class="text-muted">12 digits (will be masked for security)</small>
            </div>
            <button type="submit" class="btn btn-primary" id="sendOtpBtn">
                <i class="fas fa-paper-plane me-2"></i>Verify Aadhaar with OTP (Simulated)
            </button>
        </form>
        
        <form id="otpForm" style="display: none;">
            <?= csrf_hidden_field(); ?>
            <input type="hidden" id="aadhaarValue" name="aadhaar">
            <div class="alert alert-info mt-3" id="otpInfo"></div>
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
});

function updateOtpValue() {
    const otpInputs = document.querySelectorAll('.otp-input');
    const otpValue = Array.from(otpInputs).map(input => input.value).join('');
    document.getElementById('otpValue').value = otpValue;
}

// Send OTP
document.getElementById('aadhaarForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const aadhaar = document.getElementById('aadhaar').value;
    
    const formData = new FormData();
    formData.append('csrf_token', document.querySelector('[name="csrf_token"]').value);
    formData.append('aadhaar', aadhaar);
    formData.append('action', 'send_otp');
    
    const btn = document.getElementById('sendOtpBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Sending...';
    
    try {
        const response = await fetch('?module=instant_signup&action=verify_aadhaar', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        if (result.ok) {
            document.getElementById('aadhaarForm').style.display = 'none';
            document.getElementById('otpForm').style.display = 'block';
            document.getElementById('aadhaarValue').value = aadhaar;
            document.getElementById('otpInfo').innerHTML = 
                '<strong>Your Aadhaar OTP (testing):</strong> <strong>' + result.otp + '</strong>';
            document.querySelector('.otp-input').focus();
        } else {
            alert(result.message || 'Error sending OTP');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Verify Aadhaar with OTP (Simulated)';
        }
    } catch (error) {
        alert('Error sending OTP. Please try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Verify Aadhaar with OTP (Simulated)';
    }
});

// Verify OTP
document.getElementById('otpForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const otp = document.getElementById('otpValue').value;
    const aadhaar = document.getElementById('aadhaarValue').value;
    
    if (otp.length !== 6) {
        alert('Please enter complete OTP');
        return;
    }
    
    const formData = new FormData();
    formData.append('csrf_token', document.querySelectorAll('[name="csrf_token"]')[1].value);
    formData.append('aadhaar', aadhaar);
    formData.append('otp', otp);
    formData.append('action', 'verify_otp');
    
    const btn = this.querySelector('button');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Verifying...';
    
    try {
        const response = await fetch('?module=instant_signup&action=verify_aadhaar', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        if (result.ok) {
            window.location.reload();
        } else {
            alert(result.message || 'Invalid OTP');
            btn.disabled = false;
            btn.innerHTML = 'Verify OTP';
        }
    } catch (error) {
        alert('Error verifying OTP. Please try again.');
        btn.disabled = false;
        btn.innerHTML = 'Verify OTP';
    }
});

// Eligibility processing after Aadhaar verification
document.getElementById('processEligibilityBtn')?.addEventListener('click', function () {
    const modalEl = document.getElementById('eligibilityModal');
    if (!modalEl) {
        window.location.href = '?module=instant_signup&action=finish';
        return;
    }

    const iconEl = document.getElementById('eligibilityIcon');
    const msgEl = document.getElementById('eligibilityMessage');

    if (iconEl && msgEl) {
        iconEl.classList.remove('text-success');
        iconEl.classList.add('text-warning');
        iconEl.innerHTML = '<i class="fas fa-spinner fa-spin fa-2x"></i>';
        msgEl.textContent = 'Processing your eligibility... Please wait. It means we are fetching your details from the backend.';
    }

    const modal = new bootstrap.Modal(modalEl);
    modal.show();

    // Simulate processing visual state, then redirect to backend finish step
    setTimeout(function () {
        if (iconEl && msgEl) {
            iconEl.classList.remove('text-warning');
            iconEl.classList.add('text-success');
            iconEl.innerHTML = '<i class="fas fa-check-circle fa-2x"></i>';
            msgEl.textContent = 'Eligibility processed! Redirecting you to your offers...';
        }

        setTimeout(function () {
            window.location.href = '?module=instant_signup&action=finish';
        }, 800);
    }, 1200);
});
</script>
