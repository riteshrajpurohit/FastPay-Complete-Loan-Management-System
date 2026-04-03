<?php
$data = $stepData ?? [];
$applicationId = (int) ($_GET['application_id'] ?? 0);
$incomeMode = $data['income_mode'] ?? '';
?>
<div class="wizard-shell">
    <div class="wizard-card">
        <div class="wizard-card-header">
            <h1 class="wizard-title">Loan application – Step 3</h1>
            <p class="wizard-subtitle">
                Tell us about your employment and income so we can assess repayment capacity.
            </p>
            <?php include VIEW_PATH . '/loan_wizard/step_indicator.php'; ?>
    </div>

        <div class="wizard-card__body">
        <form method="post" action="?module=loan_wizard&action=save_step" class="stack" id="step3-form">
        <?= csrf_hidden_field(); ?>
        <input type="hidden" name="application_id" value="<?= $applicationId; ?>">
        <input type="hidden" name="step" value="3">

            <div class="wizard-section">
                <h3 class="wizard-section-title">Employment Details</h3>
                <div class="wizard-grid-2">
                    <div class="wizard-field">
            <label for="employment_type" class="form-label">Employment Type *</label>
            <select id="employment_type" name="employment_type" required>
                <option value="">Select type</option>
                <option value="SALARIED" <?= ($data['employment_type'] ?? '') === 'SALARIED' ? 'selected' : ''; ?>>Salaried</option>
                <option value="SELF_EMPLOYED" <?= ($data['employment_type'] ?? '') === 'SELF_EMPLOYED' ? 'selected' : ''; ?>>Self-employed</option>
                <option value="BUSINESS" <?= ($data['employment_type'] ?? '') === 'BUSINESS' ? 'selected' : ''; ?>>Business</option>
                <option value="OTHER" <?= ($data['employment_type'] ?? '') === 'OTHER' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>

                    <div class="wizard-field">
            <label for="company_name" class="form-label">Company/Business Name</label>
                        <input
                            type="text"
                            id="company_name"
                            name="company_name"
                            value="<?= h($data['company_name'] ?? ''); ?>"
                        >
                    </div>

                    <div class="wizard-field">
                        <label for="years_in_job" class="form-label">Years in Current Job/Business</label>
                        <input
                            type="number"
                            id="years_in_job"
                            name="years_in_job"
                            value="<?= h($data['years_in_job'] ?? ''); ?>"
                            min="0"
                            max="50"
                        >
                    </div>
                </div>
        </div>

            <div class="wizard-section">
                <h3 class="wizard-section-title">Mode of Income</h3>

                <div class="wizard-grid-2">
                    <div class="wizard-field">
            <label for="income_mode" class="form-label">Income Mode *</label>
            <select id="income_mode" name="income_mode" required onchange="toggleIncomeFields()">
                <option value="">Select mode</option>
                <option value="CASH" <?= $incomeMode === 'CASH' ? 'selected' : ''; ?>>CASH</option>
                            <option value="ACCOUNT" <?= $incomeMode === 'ACCOUNT' ? 'selected' : ''; ?>>
                                ACCOUNT (Salary credited to bank)
                            </option>
            </select>
                    </div>
        </div>

        <div id="cashIncomeFields" style="display: <?= $incomeMode === 'CASH' ? 'block' : 'none'; ?>;">
                    <div class="wizard-grid-2">
                        <div class="wizard-field">
                <label for="monthly_income" class="form-label">Monthly Cash Income (₹) *</label>
                            <input
                                type="number"
                                id="monthly_income"
                                name="monthly_income"
                                value="<?= h($data['monthly_income'] ?? ''); ?>"
                                min="0"
                                step="0.01"
                                <?= $incomeMode === 'CASH' ? 'required' : ''; ?>
                            >
                        </div>
            </div>
        </div>

        <div id="accountIncomeFields" style="display: <?= $incomeMode === 'ACCOUNT' ? 'block' : 'none'; ?>;">
                    <div class="wizard-grid-2">
                        <div class="wizard-field">
                <label for="salary_bank_name" class="form-label">Bank Name *</label>
                            <input
                                type="text"
                                id="salary_bank_name"
                                name="salary_bank_name"
                                value="<?= h($data['salary_bank_name'] ?? ''); ?>"
                                <?= $incomeMode === 'ACCOUNT' ? 'required' : ''; ?>
                            >
            </div>

                        <div class="wizard-field">
                <label for="salary_account_type" class="form-label">Account Type *</label>
                            <select
                                id="salary_account_type"
                                name="salary_account_type"
                                <?= $incomeMode === 'ACCOUNT' ? 'required' : ''; ?>
                            >
                    <option value="">Select type</option>
                    <option value="SAVINGS" <?= ($data['salary_account_type'] ?? '') === 'SAVINGS' ? 'selected' : ''; ?>>Savings</option>
                    <option value="CURRENT" <?= ($data['salary_account_type'] ?? '') === 'CURRENT' ? 'selected' : ''; ?>>Current</option>
                </select>
            </div>

                        <div class="wizard-field">
                <label for="salary_avg_credit" class="form-label">Salary Credit (₹) *</label>
                            <input
                                type="number"
                                id="salary_avg_credit"
                                name="salary_avg_credit"
                                value="<?= h($data['salary_avg_credit'] ?? ''); ?>"
                                min="0"
                                step="0.01"
                                <?= $incomeMode === 'ACCOUNT' ? 'required' : ''; ?>
                            >
            </div>

                        <div class="wizard-field">
                <label for="salary_credit_day" class="form-label">Salary Credit Date (Day of Month) *</label>
                            <input
                                type="number"
                                id="salary_credit_day"
                                name="salary_credit_day"
                                value="<?= h($data['salary_credit_day'] ?? ''); ?>"
                                min="1"
                                max="31"
                                <?= $incomeMode === 'ACCOUNT' ? 'required' : ''; ?>
                            >
        </div>

                        <div class="wizard-field">
                            <label for="monthly_income_account" class="form-label">Monthly Income (₹) *</label>
                            <input
                                type="number"
                                id="monthly_income_account"
                                name="monthly_income"
                                value="<?= h($data['monthly_income'] ?? ''); ?>"
                                min="0"
                                step="0.01"
                                <?= $incomeMode === 'ACCOUNT' ? 'required' : ''; ?>
                            >
                        </div>
            </div>
        </div>

                <div class="wizard-grid-2 mt-3">
                    <div class="wizard-field">
            <label for="other_income" class="form-label">Other Income (₹)</label>
                        <input
                            type="number"
                            id="other_income"
                            name="other_income"
                            value="<?= h($data['other_income'] ?? ''); ?>"
                            min="0"
                            step="0.01"
                        >
                    </div>
        </div>
        </div>

        </form>
        </div>

        <div class="wizard-card__footer">
            <a href="?module=loan_wizard&action=step&step=2&application_id=<?= $applicationId; ?>" class="btn btn-outline-secondary">
                Back
            </a>
            <button type="submit" form="step3-form" class="btn btn-primary">Next: Loan Details</button>
        </div>
    </div>
</div>

<script>
function toggleIncomeFields() {
    const incomeMode = document.getElementById('income_mode').value;
    const cashFields = document.getElementById('cashIncomeFields');
    const accountFields = document.getElementById('accountIncomeFields');
    
    if (incomeMode === 'CASH') {
        cashFields.style.display = 'block';
        accountFields.style.display = 'none';
        // Make cash income required
        document.getElementById('monthly_income').required = true;
        // Make account fields not required
        document.getElementById('salary_bank_name').required = false;
        document.getElementById('salary_account_type').required = false;
        document.getElementById('salary_avg_credit').required = false;
        document.getElementById('salary_credit_day').required = false;
        document.getElementById('monthly_income_account').required = false;
    } else if (incomeMode === 'ACCOUNT') {
        cashFields.style.display = 'none';
        accountFields.style.display = 'block';
        // Make cash income not required
        document.getElementById('monthly_income').required = false;
        // Make account fields required
        document.getElementById('salary_bank_name').required = true;
        document.getElementById('salary_account_type').required = true;
        document.getElementById('salary_avg_credit').required = true;
        document.getElementById('salary_credit_day').required = true;
        document.getElementById('monthly_income_account').required = true;
    } else {
        cashFields.style.display = 'none';
        accountFields.style.display = 'none';
    }
}
</script>

<script>
(function() {
    const form = document.getElementById('step3-form');
    if (!form) return;

    let saveTimeout;
    const applicationId = <?= $applicationId; ?>;
    const step = 3;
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
