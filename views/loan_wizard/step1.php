<?php
$data = $stepData ?? [];
$applicationId = (int) ($_GET['application_id'] ?? 0);
$pan = $data['pan'] ?? '';
$mobile = $data['mobile'] ?? '';
$mobileVerified = (bool)($data['mobile_verified'] ?? false);
$mobileOtpSent = isset($_GET['mobile_otp_sent']) && $_GET['mobile_otp_sent'] == '1';
$mockOtp = $_SESSION['mobile_otp_' . $applicationId] ?? '';

$ckycStatus = $data['ckyc_status'] ?? null;
$ckycVerified = (bool)($data['ckyc_verified'] ?? false);
$ckycId = $data['ckyc_id'] ?? '';
$ckycName = $data['ckyc_name'] ?? '';
$ckycDob = $data['ckyc_dob'] ?? '';
$ckycAddress = $data['ckyc_address'] ?? '';
$ckycFatherName = $data['ckyc_father_name'] ?? '';

$aadhaarVerified = ($data['aadhaar_status'] ?? '') === 'VERIFIED';
$otpSent = isset($_GET['otp_sent']) && $_GET['otp_sent'] == '1';
$aadhaarOtp = $_SESSION['aadhaar_otp_' . $applicationId] ?? '';

$kycComplete = (bool)($data['kyc_complete'] ?? false);
$maskedMobile = $mobile !== '' ? str_repeat('X', max(0, strlen($mobile) - 4)) . substr($mobile, -4) : '';

// Determine if Aadhaar section should be shown (only if CKYC not verified)
$showAadhaar = !$ckycVerified && !$aadhaarVerified;

// Can proceed to next step?
$canProceed = $mobileVerified && ($ckycVerified || $aadhaarVerified);
?>
<div class="wizard-shell">
    <div class="wizard-card">
        <div class="wizard-card-header">
            <h1 class="wizard-title">Loan application – Step 1</h1>
            <p class="wizard-subtitle">Verify your registered mobile, PAN and KYC to start your application.</p>
    <?php include VIEW_PATH . '/loan_wizard/step_indicator.php'; ?>
        </div>

        <div class="wizard-card__body">
        <?php if ($kycComplete): ?>
            <div class="alert alert-success mb-3">
                <strong>✓ KYC Already Complete</strong> - Your KYC has been verified. You can proceed to the next step.
            </div>
            
            <!-- Show PAN Details when KYC is already complete -->
            <?php if ($ckycVerified || $ckycId || $kycComplete): ?>
                <div class="wizard-section">
                    <?php if ($ckycVerified || $ckycId): ?>
                        <div class="alert alert-success mb-3">
                            <strong>✓ CKYC ID has been fetched successfully</strong>
            </div>
        <?php endif; ?>
                    <div class="card mb-3" style="background-color: #f8f9fa;">
                        <div class="card-body">
                            <div class="wizard-grid-2">
                                <div class="wizard-field">
                                    <label class="form-label text-muted small">PAN Number</label>
                                    <div class="fw-semibold"><?= h($pan ?: 'ABCDE1234F'); ?></div>
                                </div>
                                <div class="wizard-field">
                                    <label class="form-label text-muted small">Name (as per PAN)</label>
                                    <div class="fw-semibold"><?= h($data['pan_name'] ?: 'John Doe'); ?></div>
                                </div>
                                <div class="wizard-field">
                                    <label class="form-label text-muted small">Date of Birth</label>
                                    <div class="fw-semibold"><?= $data['pan_dob'] ? h(date('d M Y', strtotime($data['pan_dob']))) : '15 Jan 1990'; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <!-- Section 1: Registered Details -->
            <div class="wizard-section">
                <h3 class="wizard-section-title">1. Registered Details</h3>
                <div class="wizard-grid-2">
                    <div class="wizard-field">
                        <label class="form-label">PAN Number</label>
                        <input type="text" value="<?= h($pan); ?>" readonly class="form-control" style="background-color: #f5f5f5;">
                        <small class="muted">Pre-filled from signup</small>
                    </div>
                    <div class="wizard-field">
                        <label class="form-label">Registered Mobile</label>
                        <input type="text" value="<?= h($mobile); ?>" readonly class="form-control" style="background-color: #f5f5f5;">
                        <small class="muted">Pre-filled from signup</small>
                    </div>
                </div>
        </div>

            <!-- Section 2: Mobile OTP Verification -->
            <div class="wizard-section">
                <h3 class="wizard-section-title">2. Mobile OTP Verification</h3>
                
                <?php if ($mobileVerified): ?>
                    <div class="alert alert-success mb-3">
                        <strong>✓ Mobile Verified</strong> - Your mobile number has been verified successfully.
                    </div>
                <?php elseif (!$mobileOtpSent): ?>
                    <p class="mb-3">We'll send a one-time password (OTP) to your registered mobile number ending with <strong><?= h($maskedMobile); ?></strong>.</p>
                    <form method="post" action="?module=loan_wizard&action=send_mobile_otp">
                        <?= csrf_hidden_field(); ?>
                        <input type="hidden" name="application_id" value="<?= $applicationId; ?>">
                        <button type="submit" class="btn btn-primary">Send OTP</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info mb-3">
                        <strong>ℹ OTP Sent</strong> - OTP has been sent to your mobile number ending in <strong><?= h($maskedMobile); ?></strong>
        </div>

                    <?php if ($mockOtp): ?>
                        <div class="alert alert-warning mb-3">
                            <strong>ℹ Demo Mode</strong><br>
                            Your OTP (for testing): <strong><?= h($mockOtp); ?></strong>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="?module=loan_wizard&action=verify_mobile_otp">
                        <?= csrf_hidden_field(); ?>
                        <input type="hidden" name="application_id" value="<?= $applicationId; ?>">
                        <div class="wizard-grid-2">
                            <div class="wizard-field">
                                <label for="mobile_otp" class="form-label">Enter OTP *</label>
                                <input
                                    type="text"
                                    id="mobile_otp"
                                    name="otp"
                                    maxlength="6"
                                    pattern="[0-9]{6}"
                                    inputmode="numeric"
                                    placeholder="Enter 6-digit OTP"
                                    required
                                    autofocus
                                    class="form-control"
                                >
                                <small class="muted">OTP sent to mobile ending in <?= h($maskedMobile); ?></small>
        </div>
                </div>
                        <div class="d-flex justify-content-between gap-2 mt-3">
                            <a href="?module=loan_wizard&action=step&step=1&application_id=<?= $applicationId; ?>" class="btn btn-outline-secondary">Resend OTP</a>
                            <button type="submit" class="btn btn-primary">Verify OTP</button>
                    </div>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Section 3: CKYC Verification -->
            <?php if ($mobileVerified): ?>
                <div class="wizard-section">
                    <h3 class="wizard-section-title">3. CKYC Verification</h3>
                    
                    <?php if ($ckycVerified): ?>
                        <div class="alert alert-success mb-3">
                            <strong>✓ CKYC ID has been fetched successfully</strong>
    </div>

                        <div class="card mb-3" style="background-color: #f8f9fa;">
                            <div class="card-body">
                                <div class="wizard-grid-2">
                                    <div class="wizard-field">
                                        <label class="form-label text-muted small">PAN Number</label>
                                        <div class="fw-semibold"><?= h($pan ?: 'ABCDE1234F'); ?></div>
                                    </div>
                                    <div class="wizard-field">
                                        <label class="form-label text-muted small">Name (as per PAN)</label>
                                        <div class="fw-semibold"><?= h($data['pan_name'] ?: 'John Doe'); ?></div>
                                    </div>
                                    <div class="wizard-field">
                                        <label class="form-label text-muted small">Date of Birth</label>
                                        <div class="fw-semibold"><?= $data['pan_dob'] ? h(date('d M Y', strtotime($data['pan_dob']))) : '15 Jan 1990'; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <p class="text-muted">You don't need to complete Aadhaar KYC again.</p>
                    <?php elseif ($ckycStatus === 'NOT_FOUND' || $ckycStatus === 'ERROR'): ?>
                        <div class="alert alert-warning mb-3">
                            <strong>ℹ CKYC Not Available</strong> - CKYC record not found. Please complete Aadhaar KYC to finish this step.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-3">
                            <strong>ℹ CKYC Check</strong> - CKYC verification will be attempted automatically after mobile verification.
                        </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

            <!-- Section 4: Aadhaar KYC Fallback -->
            <?php if ($showAadhaar && $mobileVerified): ?>
                <div class="wizard-section">
                    <h3 class="wizard-section-title">4. Aadhaar KYC (Fallback)</h3>

            <?php if (!$otpSent): ?>
                <form method="post" action="?module=loan_wizard&action=send_aadhaar_otp" class="stack" id="aadhaarForm">
                    <?= csrf_hidden_field(); ?>
                    <input type="hidden" name="application_id" value="<?= $applicationId; ?>">

                            <div class="alert alert-info mb-3">
                        <strong>ℹ Aadhaar KYC via OTP</strong><br>
                                Enter your 12-digit Aadhaar number. An OTP will be sent to your registered mobile number:
                                <strong><?= h($maskedMobile); ?></strong>
                    </div>

                            <div class="wizard-grid-2">
                                <div class="wizard-field">
                        <label for="aadhaar_number" class="form-label">Aadhaar Number *</label>
                                    <input
                                        type="text"
                                        id="aadhaar_number"
                                        name="aadhaar_number"
                                        pattern="[0-9]{12}"
                                        maxlength="12"
                               placeholder="Enter 12-digit Aadhaar" 
                                        inputmode="numeric"
                                        required
                                        class="form-control"
                                    >
                        <small class="muted">12 digits (will be masked for security)</small>
                                </div>
                    </div>

                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn btn-primary">Send OTP (Simulated)</button>
                    </div>
                </form>
            <?php else: ?>
                        <div class="alert alert-success mb-3">
                            <strong>✓ OTP Sent</strong> - OTP has been sent to your mobile number ending in
                            <strong><?= h($maskedMobile); ?></strong>
                </div>

                        <?php if ($aadhaarOtp): ?>
                            <div class="alert alert-info mb-3">
                        <strong>ℹ Demo Mode</strong><br>
                                Your OTP (for testing): <strong><?= h($aadhaarOtp); ?></strong>
                    </div>
                <?php endif; ?>

                <form method="post" action="?module=loan_wizard&action=verify_aadhaar_otp" class="stack" id="otpForm">
                    <?= csrf_hidden_field(); ?>
                    <input type="hidden" name="application_id" value="<?= $applicationId; ?>">

                            <div class="wizard-grid-2">
                                <div class="wizard-field">
                        <label for="otp" class="form-label">Enter OTP *</label>
                                    <input
                                        type="text"
                                        id="otp"
                                        name="otp"
                                        maxlength="6"
                                        pattern="[0-9]{6}"
                               inputmode="numeric" 
                               placeholder="Enter 6-digit OTP" 
                                        required
                                        autofocus
                                        class="form-control"
                                    >
                        <small class="muted">OTP sent to mobile ending in <?= h($maskedMobile); ?></small>
                                </div>
                    </div>

                    <div class="d-flex justify-content-between gap-2 mt-3">
                                <a href="?module=loan_wizard&action=step&step=1&application_id=<?= $applicationId; ?>" class="btn btn-outline-secondary">Resend OTP</a>
                                <button type="submit" class="btn btn-primary">Verify OTP &amp; Complete KYC</button>
        </div>
                </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        </div>

        <div class="wizard-card__footer">
            <a href="?module=customer&action=index" class="btn btn-outline-secondary">Cancel</a>
            <?php 
            // Check if user can proceed - either KYC complete OR mobile verified + (CKYC or Aadhaar verified)
            // For backward compatibility, also allow if kyc_details has VERIFIED status
            $canProceedFinal = $kycComplete || ($mobileVerified && ($ckycVerified || $aadhaarVerified));
            
            // Also check if kyc_details exists with VERIFIED status (backward compatibility)
            if (!$canProceedFinal && isset($data['aadhaar_status']) && $data['aadhaar_status'] === 'VERIFIED') {
                $canProceedFinal = true;
            }
            ?>
            <?php if ($canProceedFinal): ?>
                <a href="?module=loan_wizard&action=step&step=2&application_id=<?= $applicationId; ?>" class="btn btn-primary" id="nextBtn">
                    Next: Personal &amp; Guardian Details
                </a>
        <?php else: ?>
                <button type="button" class="btn btn-primary" disabled title="Complete mobile OTP and KYC to continue">
                    Next: Personal &amp; Guardian Details
                </button>
        <?php endif; ?>
        </div>
</div>
</div>
