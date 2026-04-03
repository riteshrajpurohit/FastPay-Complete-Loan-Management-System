<?php
$data = $stepData ?? [];
$applicationId = (int) ($_GET['application_id'] ?? 0);
$panVerified = ($data['pan_status'] ?? '') === 'VERIFIED';
// Check if Aadhaar verified - check kyc_details or main_address
$aadhaarVerified = ($data['aadhaar_status'] ?? '') === 'VERIFIED' || !empty($data['main_address']);
?>
<div class="wizard-shell">
    <div class="wizard-card">
        <div class="wizard-card-header">
            <h1 class="wizard-title">Loan application – Step 2</h1>
            <p class="wizard-subtitle">
                Provide your personal, guardian, and contact details so we can verify your identity.
            </p>
            <?php include VIEW_PATH . '/loan_wizard/step_indicator.php'; ?>
    </div>

        <div class="wizard-card__body">
    <form method="post" action="?module=loan_wizard&action=save_step" class="stack" id="step2-form">
        <?= csrf_hidden_field(); ?>
        <input type="hidden" name="application_id" value="<?= $applicationId; ?>">
        <input type="hidden" name="step" value="2">

            <div class="wizard-section">
                <h3 class="wizard-section-title">Personal Details</h3>
                <div class="wizard-grid-2">
                    <div class="wizard-field">
            <label for="name" class="form-label">Full Name *</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="<?= h($data['name'] ?? ''); ?>"
                            <?= $panVerified ? 'readonly' : 'required'; ?>
                        >
            <?php if ($panVerified): ?>
                <small class="muted">✓ Pre-filled from PAN verification; not editable</small>
            <?php endif; ?>
        </div>

                    <div class="wizard-field">
            <label for="dob" class="form-label">Date of Birth (as per PAN) *</label>
                        <input
                            type="date"
                            id="dob"
                            name="dob"
                            value="<?= h($data['dob'] ?? ''); ?>"
                            <?= $panVerified ? 'readonly' : 'required'; ?>
                        >
            <?php if ($panVerified): ?>
                <small class="muted">✓ Pre-filled from PAN verification; not editable</small>
            <?php endif; ?>
        </div>

                    <div class="wizard-field">
            <label for="pan" class="form-label">PAN *</label>
                        <input
                            type="text"
                            id="pan"
                            name="pan"
                            value="<?= h($data['pan'] ?? ''); ?>"
                            pattern="[A-Z]{5}[0-9]{4}[A-Z]"
                            maxlength="10"
                            required
                            readonly
                            style="background-color: #f5f5f5;"
                        >
        </div>

                    <div class="wizard-field">
            <label for="gender" class="form-label">Gender</label>
            <select id="gender" name="gender">
                <option value="">Select</option>
                <option value="MALE" <?= ($data['gender'] ?? '') === 'MALE' ? 'selected' : ''; ?>>Male</option>
                <option value="FEMALE" <?= ($data['gender'] ?? '') === 'FEMALE' ? 'selected' : ''; ?>>Female</option>
                <option value="OTHER" <?= ($data['gender'] ?? '') === 'OTHER' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>

                    <div class="wizard-field">
            <label for="marital_status" class="form-label">Marital Status *</label>
            <select id="marital_status" name="marital_status" required>
                <option value="">Select status</option>
                <option value="SINGLE" <?= ($data['marital_status'] ?? '') === 'SINGLE' ? 'selected' : ''; ?>>Single</option>
                <option value="MARRIED" <?= ($data['marital_status'] ?? '') === 'MARRIED' ? 'selected' : ''; ?>>Married</option>
                <option value="DIVORCED" <?= ($data['marital_status'] ?? '') === 'DIVORCED' ? 'selected' : ''; ?>>Divorced</option>
                <option value="WIDOWED" <?= ($data['marital_status'] ?? '') === 'WIDOWED' ? 'selected' : ''; ?>>Widowed</option>
            </select>
        </div>
                </div>
        </div>

            <div class="wizard-section">
                <h3 class="wizard-section-title">Guardian Details</h3>
                <div class="wizard-grid-2">
                    <div class="wizard-field">
                        <label for="guardian_type" class="form-label">Primary Guardian Type *</label>
                        <select id="guardian_type" name="guardian_type" required>
                            <option value="">Select</option>
                            <option value="FATHER" <?= ($data['guardian_type'] ?? '') === 'FATHER' ? 'selected' : ''; ?>>Father</option>
                            <option value="MOTHER" <?= ($data['guardian_type'] ?? '') === 'MOTHER' ? 'selected' : ''; ?>>Mother</option>
                            <option value="SPOUSE" <?= ($data['guardian_type'] ?? '') === 'SPOUSE' ? 'selected' : ''; ?>>Spouse</option>
                        </select>
                    </div>

                    <div class="wizard-field">
                        <label for="father_name" class="form-label">Primary Guardian Name *</label>
                        <input
                            type="text"
                            id="father_name"
                            name="father_name"
                            value="<?= h($data['father_name'] ?? ''); ?>"
                            required
                        >
                    </div>

                    <div class="wizard-field">
            <label for="father_mobile" class="form-label">Primary Guardian Mobile Number *</label>
                        <input
                            type="tel"
                            id="father_mobile"
                            name="father_mobile"
                            value="<?= h($data['father_mobile'] ?? ''); ?>"
                            pattern="[0-9]{10}"
                            maxlength="10"
                            required
                        >
            <small class="muted">10 digits</small>
        </div>

                    <div class="wizard-field">
                        <label for="secondary_guardian_type" class="form-label">Secondary Guardian Type *</label>
                        <select id="secondary_guardian_type" name="secondary_guardian_type" required>
                            <option value="">Select</option>
                            <option value="FATHER" <?= ($data['secondary_guardian_type'] ?? '') === 'FATHER' ? 'selected' : ''; ?>>Father</option>
                            <option value="MOTHER" <?= ($data['secondary_guardian_type'] ?? '') === 'MOTHER' ? 'selected' : ''; ?>>Mother</option>
                            <option value="SPOUSE" <?= ($data['secondary_guardian_type'] ?? '') === 'SPOUSE' ? 'selected' : ''; ?>>Spouse</option>
                        </select>
                    </div>

                    <div class="wizard-field">
                        <label for="mother_name" class="form-label">Secondary Guardian Name *</label>
                        <input
                            type="text"
                            id="mother_name"
                            name="mother_name"
                            value="<?= h($data['mother_name'] ?? ''); ?>"
                            required
                        >
        </div>

                    <div class="wizard-field">
            <label for="mother_mobile" class="form-label">Secondary Guardian Mobile Number *</label>
                        <input
                            type="tel"
                            id="mother_mobile"
                            name="mother_mobile"
                            value="<?= h($data['mother_mobile'] ?? ''); ?>"
                            pattern="[0-9]{10}"
                            maxlength="10"
                            required
                        >
            <small class="muted">10 digits</small>
        </div>

                    <div class="wizard-field">
            <label for="alternate_email" class="form-label">Alternate Email (Optional)</label>
                        <input
                            type="email"
                            id="alternate_email"
                            name="alternate_email"
                            value="<?= h($data['alternate_email'] ?? ''); ?>"
                        >
        </div>
        </div>
        </div>

            <div class="wizard-section">
                <h4>Communication Address</h4>
                <div class="wizard-grid-2">
                    <div class="wizard-field" style="grid-column: span 2;">
                        <label for="current_address" class="form-label">Communication Address *</label>
            <textarea id="current_address" name="current_address" rows="3" required><?= h($data['current_address'] ?? ''); ?></textarea>
        </div>

                    <div class="wizard-field">
                <label for="current_city" class="form-label">City *</label>
                        <input
                            type="text"
                            id="current_city"
                            name="current_city"
                            value="<?= h($data['current_city'] ?? ''); ?>"
                            required
                        >
            </div>
                    <div class="wizard-field">
                <label for="current_state" class="form-label">State *</label>
                        <input
                            type="text"
                            id="current_state"
                            name="current_state"
                            value="<?= h($data['current_state'] ?? ''); ?>"
                            required
                        >
            </div>
                    <div class="wizard-field">
                <label for="current_pin" class="form-label">PIN Code *</label>
                        <input
                            type="text"
                            id="current_pin"
                            name="current_pin"
                            value="<?= h($data['current_pin'] ?? ''); ?>"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            required
                        >
        </div>

                    <div class="wizard-field">
            <label for="address_type" class="form-label">Address Type</label>
            <select id="address_type" name="address_type">
                <option value="">Select</option>
                <option value="OWNED" <?= ($data['address_type'] ?? '') === 'OWNED' ? 'selected' : ''; ?>>Owned</option>
                <option value="RENTED" <?= ($data['address_type'] ?? '') === 'RENTED' ? 'selected' : ''; ?>>Rented</option>
            </select>
                    </div>
        </div>

                <h4 class="mt-3">Main Address (as per Aadhaar)</h4>
        <?php if ($aadhaarVerified): ?>
            <?php 
            $mainAddressShort = trim(($data['main_address'] ?? '') . ', ' . ($data['main_city'] ?? '') . ', ' . ($data['main_state'] ?? '') . ' - ' . ($data['main_pin'] ?? ''));
            $mainAddressShort = rtrim($mainAddressShort, ', -');
            ?>
            <div class="card mb-3" style="background-color: #f8f9fa;">
                <div class="card-body">
                    <div class="fw-semibold"><?= h($mainAddressShort ?: 'Address not available'); ?></div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">
                <strong>⚠ Main Address Not Available</strong><br>
                Verify Aadhaar in Step 1 to fetch main address.
        </div>
        <?php endif; ?>
        </div>

        <div class="wizard-card__footer">
            <a href="?module=loan_wizard&action=step&step=1&application_id=<?= $applicationId; ?>" class="btn btn-outline-secondary">
                Back
            </a>
            <button type="submit" form="step2-form" class="btn btn-primary">Next: Employment Details</button>
        </div>
    </form>
</div>
    </div>
</div>

<script>
(function() {
    const form = document.getElementById('step2-form');
    if (!form) return;

    let saveTimeout;
    const applicationId = <?= $applicationId; ?>;
    const step = 2;
    const csrfToken = form.querySelector('input[name="csrf_token"]')?.value || '';

    // Auto-save function with debouncing
    function autoSave() {
        clearTimeout(saveTimeout);
        saveTimeout = setTimeout(() => {
            const formData = new FormData(form);
            formData.append('application_id', applicationId);
            formData.append('step', step);
            formData.append('csrf_token', csrfToken);

            fetch('?module=loan_wizard&action=auto_save_step', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.ok) {
                    // Show subtle save indicator
                    const indicator = document.getElementById('save-indicator');
                    if (indicator) {
                        indicator.textContent = '✓ Saved';
                        indicator.style.color = '#28a745';
                        setTimeout(() => {
                            indicator.textContent = '';
                        }, 3000);
                    }
                } else {
                    // Even if save failed, don't show error for auto-save (user will see on final submit)
                    console.log('Auto-save note:', data.message || 'Some fields may need attention');
                }
            })
            .catch(err => {
                // Silently fail for auto-save - don't interrupt user
                console.log('Auto-save: Data will be saved on next action');
            });
        }, 1000); // Wait 1 second after user stops typing
    }

    // Add save indicator
    const footer = document.querySelector('.wizard-card__footer');
    if (footer) {
        const indicator = document.createElement('span');
        indicator.id = 'save-indicator';
        indicator.style.cssText = 'font-size: 12px; color: #6c757d; margin-left: 10px;';
        footer.appendChild(indicator);
    }

    // Listen to all form field changes
    form.addEventListener('input', autoSave);
    form.addEventListener('change', autoSave);
})();
</script>
