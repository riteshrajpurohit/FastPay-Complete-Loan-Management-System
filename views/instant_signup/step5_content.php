<?php
$data = $stepData ?? [];
?>
<div class="signup-card">
    <h1 class="signup-title">Employment & Income</h1>
    <p class="signup-subtitle">Tell us about your employment and income</p>
    
    <form method="post" action="?module=instant_signup&action=step&step=5">
        <?= csrf_hidden_field(); ?>
        <div class="form-group">
            <label for="employment_type" class="form-label">Employment Type *</label>
            <select id="employment_type" name="employment_type" class="form-control" required>
                <option value="">Select type</option>
                <option value="SALARIED" <?= ($data['employment_type'] ?? '') === 'SALARIED' ? 'selected' : ''; ?>>Salaried</option>
                <option value="SELF_EMPLOYED" <?= ($data['employment_type'] ?? '') === 'SELF_EMPLOYED' ? 'selected' : ''; ?>>Self-Employed</option>
                <option value="BUSINESS" <?= ($data['employment_type'] ?? '') === 'BUSINESS' ? 'selected' : ''; ?>>Business</option>
                <option value="OTHER" <?= ($data['employment_type'] ?? '') === 'OTHER' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="monthly_income" class="form-label">Monthly Income (₹) *</label>
            <input type="number" id="monthly_income" name="monthly_income" class="form-control" 
                   placeholder="Enter monthly income" 
                   value="<?= h($data['monthly_income'] ?? ''); ?>" 
                   min="0" step="0.01" required>
        </div>
        
        <div class="form-group">
            <label for="income_mode" class="form-label">Income Mode *</label>
            <select id="income_mode" name="income_mode" class="form-control" required>
                <option value="">Select mode</option>
                <option value="CASH" <?= ($data['income_mode'] ?? '') === 'CASH' ? 'selected' : ''; ?>>Cash</option>
                <option value="ACCOUNT" <?= ($data['income_mode'] ?? '') === 'ACCOUNT' ? 'selected' : ''; ?>>Bank Account (Salary Credit)</option>
            </select>
        </div>
        
        <div id="accountFields" style="display: <?= ($data['income_mode'] ?? '') === 'ACCOUNT' ? 'block' : 'none'; ?>;">
            <div class="form-group">
                <label for="salary_bank_name" class="form-label">Bank Name</label>
                <input type="text" id="salary_bank_name" name="salary_bank_name" class="form-control" 
                       placeholder="Enter bank name" 
                       value="<?= h($data['salary_bank_name'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="salary_account_type" class="form-label">Account Type</label>
                <select id="salary_account_type" name="salary_account_type" class="form-control">
                    <option value="">Select type</option>
                    <option value="SAVINGS" <?= ($data['salary_account_type'] ?? '') === 'SAVINGS' ? 'selected' : ''; ?>>Savings</option>
                    <option value="CURRENT" <?= ($data['salary_account_type'] ?? '') === 'CURRENT' ? 'selected' : ''; ?>>Current</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="salary_avg_credit" class="form-label">Last 3 Months Avg Salary Credit (₹)</label>
                <input type="number" id="salary_avg_credit" name="salary_avg_credit" class="form-control" 
                       placeholder="Enter average salary credit" 
                       value="<?= h($data['salary_avg_credit'] ?? ''); ?>" 
                       min="0" step="0.01">
            </div>
            
            <div class="form-group">
                <label for="salary_credit_day" class="form-label">Salary Credit Day (Day of Month)</label>
                <input type="number" id="salary_credit_day" name="salary_credit_day" class="form-control" 
                       placeholder="e.g., 5" 
                       value="<?= h($data['salary_credit_day'] ?? ''); ?>" 
                       min="1" max="31">
            </div>
        </div>
        
        <button type="submit" class="btn btn-primary">Continue</button>
    </form>
</div>

<script>
document.getElementById('income_mode').addEventListener('change', function() {
    document.getElementById('accountFields').style.display = this.value === 'ACCOUNT' ? 'block' : 'none';
});
</script>

