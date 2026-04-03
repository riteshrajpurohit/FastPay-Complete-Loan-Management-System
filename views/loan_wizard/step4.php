<?php
$data = $stepData ?? [];
$applicationId = (int) ($_GET['application_id'] ?? 0);
?>
<div class="wizard-shell">
    <div class="wizard-card">
        <div class="wizard-card-header">
            <h1 class="wizard-title">Loan application – Step 4</h1>
            <p class="wizard-subtitle">
                Select your loan amount, tenure, and purpose as per your requirement.
            </p>
            <?php include VIEW_PATH . '/loan_wizard/step_indicator.php'; ?>
    </div>

        <div class="wizard-card__body">
        <form method="post" action="?module=loan_wizard&action=save_step" class="stack" id="step4-form">
        <?= csrf_hidden_field(); ?>
        <input type="hidden" name="application_id" value="<?= $applicationId; ?>">
        <input type="hidden" name="step" value="4">

            <div class="wizard-section">
                <h3 class="wizard-section-title">Loan Requirements</h3>
                <div class="wizard-grid-2">
                    <div class="wizard-field">
            <label for="requested_amount" class="form-label">Requested Amount (₹) *</label>
                        <input
                            type="number"
                            id="requested_amount"
                            name="requested_amount"
                   value="<?= h($data['requested_amount'] ?? ''); ?>" 
                            min="0"
                            step="0.01"
                            required
                        >
        </div>

                    <div class="wizard-field">
            <label for="requested_tenure" class="form-label">Requested Tenure (Months) *</label>
                        <input
                            type="number"
                            id="requested_tenure"
                            name="requested_tenure"
                   value="<?= h($data['requested_tenure'] ?? ''); ?>" 
                            min="0"
                            required
                        >
        </div>

                    <div class="wizard-field">
            <label for="purpose" class="form-label">Purpose of Loan</label>
            <select id="purpose" name="purpose" class="form-select">
                <option value="">Select purpose</option>
                <option value="HOME_RENOVATION" <?= ($data['purpose'] ?? '') === 'HOME_RENOVATION' ? 'selected' : ''; ?>>Home Renovation</option>
                <option value="EDUCATION" <?= ($data['purpose'] ?? '') === 'EDUCATION' ? 'selected' : ''; ?>>Education</option>
                <option value="MEDICAL" <?= ($data['purpose'] ?? '') === 'MEDICAL' ? 'selected' : ''; ?>>Medical Expenses</option>
                <option value="WEDDING" <?= ($data['purpose'] ?? '') === 'WEDDING' ? 'selected' : ''; ?>>Wedding</option>
                <option value="BUSINESS_EXPANSION" <?= ($data['purpose'] ?? '') === 'BUSINESS_EXPANSION' ? 'selected' : ''; ?>>Business Expansion</option>
                <option value="DEBT_CONSOLIDATION" <?= ($data['purpose'] ?? '') === 'DEBT_CONSOLIDATION' ? 'selected' : ''; ?>>Debt Consolidation</option>
                <option value="VEHICLE_PURCHASE" <?= ($data['purpose'] ?? '') === 'VEHICLE_PURCHASE' ? 'selected' : ''; ?>>Vehicle Purchase</option>
                <option value="TRAVEL" <?= ($data['purpose'] ?? '') === 'TRAVEL' ? 'selected' : ''; ?>>Travel</option>
                <option value="PERSONAL" <?= ($data['purpose'] ?? '') === 'PERSONAL' ? 'selected' : ''; ?>>Personal Use</option>
                <option value="OTHER" <?= ($data['purpose'] ?? '') === 'OTHER' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>

                    <div class="wizard-field">
            <label for="preferred_emi_date" class="form-label">Preferred EMI Date (Day of Month)</label>
                        <input
                            type="number"
                            id="preferred_emi_date"
                            name="preferred_emi_date"
                   value="<?= h($data['preferred_emi_date'] ?? ''); ?>" 
                            min="1"
                            max="28"
                        >
            <small class="muted">Between 1-28</small>
                    </div>
                </div>
            </div>
        </form>
        </div>

        <div class="wizard-card__footer">
            <a href="?module=loan_wizard&action=step&step=3&application_id=<?= $applicationId; ?>" class="btn btn-outline-secondary">
                Back
            </a>
            <button type="submit" form="step4-form" class="btn btn-primary">Next: Documents</button>
        </div>
    </div>
</div>

<script>
(function() {
    const form = document.getElementById('step4-form');
    if (!form) return;
    let saveTimeout;
    const applicationId = <?= $applicationId; ?>;
    const step = 4;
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
