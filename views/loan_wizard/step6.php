<?php
$data = $stepData ?? [];
$applicationId = (int) ($_GET['application_id'] ?? 0);
$videoKycStatus = $data['video_kyc_status'] ?? '';
$videoKycCompleted = !empty($videoKycStatus) && $videoKycStatus === 'SUCCESS';
?>
<div class="wizard-shell">
    <div class="wizard-card">
        <div class="wizard-card-header">
            <h1 class="wizard-title">Loan application – Step 6</h1>
            <p class="wizard-subtitle">
                Complete a quick video KYC to strengthen your application.
            </p>
    <?php include VIEW_PATH . '/loan_wizard/step_indicator.php'; ?>
        </div>

        <div class="wizard-card__body">
        <div class="wizard-alert">
            <div class="wizard-alert-icon">
                <i class="fas fa-video"></i>
            </div>
            <div>
                <div class="wizard-alert-title">Video KYC Guidelines</div>
                <div>
                    <ul style="margin: 4px 0 0 20px; padding: 0;">
                        <li>Keep your PAN and Aadhaar handy</li>
                        <li>Ensure good lighting and a working camera</li>
                    </ul>
                    <small class="d-block mt-2" style="opacity: 0.8;">Note: This is a simulated Video KYC for development purposes.</small>
                </div>
            </div>
        </div>

        <?php if ($videoKycCompleted): ?>
            <div class="alert alert-success mb-3">
                <strong>✓ Video KYC Completed</strong> - Your video KYC has been verified successfully.
    </div>
    <?php endif; ?>

        <form method="post" action="?module=loan_wizard&action=save_step" class="stack" id="step6-form">
        <?= csrf_hidden_field(); ?>
        <input type="hidden" name="application_id" value="<?= $applicationId; ?>">
        <input type="hidden" name="step" value="6">

            <div class="wizard-section">
                <h3 class="wizard-section-title">Video KYC Verification</h3>

                <?php if (!$videoKycCompleted): ?>
                    <div class="mb-3">
                        <button type="button" class="btn btn-primary" onclick="startVideoKyc()">
                            <i class="fas fa-video"></i> Start Video KYC (Simulated)
                        </button>
            </div>
        <?php else: ?>
                    <div class="mb-3">
                        <button type="button" class="btn btn-secondary" onclick="startVideoKyc()">
                            <i class="fas fa-redo"></i> Retry Video KYC
                        </button>
            </div>
        <?php endif; ?>

                <div id="video-kyc-status" style="display: none;" class="alert alert-info mb-3">
                    <strong>ℹ Connecting to Video KYC provider (simulated)…</strong>
                </div>

                <div id="video-kyc-form-fields" style="display: <?= $videoKycCompleted ? 'none' : 'block'; ?>;">
                    <div class="alert alert-info mb-3">
                        <strong>ℹ Simulated Video KYC</strong><br>
                        Enter the video KYC result below to simulate the API response.
                    </div>

                    <div class="wizard-grid-2">
                        <div class="wizard-field">
                            <label for="video_kyc_status" class="form-label">Video KYC Status *</label>
                            <select id="video_kyc_status" name="video_kyc_status" required>
                                <option value="">Select status</option>
                                <option value="SUCCESS" <?= $videoKycStatus === 'SUCCESS' ? 'selected' : ''; ?>>SUCCESS</option>
                                <option value="FAILED" <?= $videoKycStatus === 'FAILED' ? 'selected' : ''; ?>>FAILED</option>
                                <option value="PENDING" <?= $videoKycStatus === 'PENDING' ? 'selected' : ''; ?>>PENDING</option>
                            </select>
                        </div>

                        <div class="wizard-field">
                            <label for="liveliness" class="form-label">Liveliness Check *</label>
                            <select id="liveliness" name="liveliness" required>
                                <option value="">Select result</option>
                                <option value="PASS" <?= ($data['liveliness'] ?? '') === 'PASS' ? 'selected' : ''; ?>>PASS</option>
                                <option value="FAIL" <?= ($data['liveliness'] ?? '') === 'FAIL' ? 'selected' : ''; ?>>FAIL</option>
                            </select>
            </div>

                        <div class="wizard-field">
                            <label for="id_match" class="form-label">ID Match *</label>
                            <select id="id_match" name="id_match" required>
                                <option value="">Select result</option>
                                <option value="PASS" <?= ($data['id_match'] ?? '') === 'PASS' ? 'selected' : ''; ?>>PASS</option>
                                <option value="FAIL" <?= ($data['id_match'] ?? '') === 'FAIL' ? 'selected' : ''; ?>>FAIL</option>
                            </select>
            </div>

                        <div class="wizard-field" style="grid-column: span 2;">
                            <label for="remarks" class="form-label">Remarks</label>
                            <textarea id="remarks" name="remarks" rows="3"><?= h($data['remarks'] ?? ''); ?></textarea>
                            <small class="muted">Optional notes about the video KYC session</small>
                        </div>
            </div>

                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn btn-primary">Save Video KYC Result</button>
                    </div>
                </div>
            </div>
        </form>
        </div>

        <div class="wizard-card__footer">
            <a href="?module=loan_wizard&action=step&step=5&application_id=<?= $applicationId; ?>" class="btn btn-outline-secondary">
                Back
            </a>
            <?php if ($videoKycCompleted): ?>
                <a href="?module=loan_wizard&action=step&step=7&application_id=<?= $applicationId; ?>" class="btn btn-primary">
                    Next: Review &amp; Submit
                </a>
            <?php else: ?>
                <button type="button" class="btn btn-primary" disabled>Next: Review &amp; Submit</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function startVideoKyc() {
    const statusBox = document.getElementById('video-kyc-status');
    const formFields = document.getElementById('video-kyc-form-fields');
    
    if (statusBox && formFields) {
        statusBox.style.display = 'block';
        
        // Simulate API call delay
        setTimeout(function() {
            statusBox.style.display = 'none';
            formFields.style.display = 'block';
            formFields.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 2000);
    }
}
</script>

<script>
(function() {
    const form = document.getElementById('step6-form');
    if (!form) return;
    let saveTimeout;
    const applicationId = <?= $applicationId; ?>;
    const step = 6;
    const csrfToken = form.querySelector('input[name="csrf_token"]')?.value || '';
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
            .then(response => response.json())
            .then(data => {
                if (data.ok) {
                    const indicator = document.getElementById('save-indicator');
                    if (indicator) {
                        indicator.textContent = 'Saved';
                        indicator.style.color = '#28a745';
                        setTimeout(() => { indicator.textContent = ''; }, 2000);
                    }
                }
            })
            .catch(err => console.error('Auto-save failed:', err));
        }, 1000);
    }
    const footer = document.querySelector('.wizard-card__footer');
    if (footer) {
        const indicator = document.createElement('span');
        indicator.id = 'save-indicator';
        indicator.style.cssText = 'font-size: 12px; color: #6c757d; margin-left: 10px;';
        footer.appendChild(indicator);
    }
    form.addEventListener('input', autoSave);
    form.addEventListener('change', autoSave);
})();
</script>
