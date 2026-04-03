<?php
$data = $stepData ?? [];
?>
<div class="signup-card">
    <h1 class="signup-title">Bank Account Details</h1>
    <p class="signup-subtitle">For instant loan disbursal</p>
    
    <form method="post" action="?module=instant_signup&action=step&step=6">
        <?= csrf_hidden_field(); ?>
        <div class="form-group">
            <label for="bank_name" class="form-label">Bank Name *</label>
            <input type="text" id="bank_name" name="bank_name" class="form-control" 
                   placeholder="Enter bank name" 
                   value="<?= h($data['bank_name'] ?? ''); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="account_number" class="form-label">Account Number *</label>
            <input type="text" id="account_number" name="account_number" class="form-control" 
                   placeholder="Enter account number" 
                   value="<?= h($data['account_number'] ?? ''); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="ifsc_code" class="form-label">IFSC Code *</label>
            <input type="text" id="ifsc_code" name="ifsc_code" class="form-control" 
                   placeholder="e.g., HDFC0001234" 
                   pattern="[A-Z]{4}0[A-Z0-9]{6}" 
                   style="text-transform: uppercase;" 
                   value="<?= h($data['ifsc_code'] ?? ''); ?>" required>
            <small class="text-muted">11 characters (e.g., HDFC0001234)</small>
        </div>
        
        <div class="form-group">
            <label for="account_holder_name" class="form-label">Account Holder Name *</label>
            <input type="text" id="account_holder_name" name="account_holder_name" class="form-control" 
                   placeholder="Enter account holder name" 
                   value="<?= h($data['account_holder_name'] ?? ''); ?>" required>
        </div>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            Funds will be disbursed to this account within 2 hours of approval.
        </div>
        
        <button type="submit" class="btn btn-primary">Continue</button>
    </form>
</div>

