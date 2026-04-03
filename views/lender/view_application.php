<?php
$applicationId = (int) $app['id'];
$kycStatus = $kyc['kyc_status'] ?? 'PENDING';
$cibilScore = (int) ($cibil['score'] ?? 0);
$foir = (float) ($eligibility['foir'] ?? 0);
?>
<div class="card">
    <div class="section-header">
        <h1>Underwriting - Application #<?= $applicationId; ?></h1>
        <p class="muted">Borrower: <?= h($app['user_name']); ?> | Submitted: <?= date('d M Y, h:i A', strtotime($app['created_at'])); ?></p>
    </div>

    <!-- Borrower Profile Summary -->
    <div class="card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3" style="cursor: pointer;" onclick="toggleSection('borrower')">
            <h3>1. Borrower Profile Summary</h3>
            <span id="borrower-toggle">▼</span>
        </div>
        <div id="borrower-section">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-2"><strong>Name:</strong> <?= h($app['user_name']); ?></div>
                    <div class="mb-2"><strong>Email:</strong> <?= h($app['email']); ?></div>
                    <div class="mb-2"><strong>Mobile:</strong> <?= h($app['mobile']); ?></div>
                    <div class="mb-2"><strong>DOB:</strong> <?= $customer['dob'] ? date('d M Y', strtotime($customer['dob'])) : 'N/A'; ?></div>
                    <div class="mb-2"><strong>Gender:</strong> <?= h($customer['gender'] ?? 'N/A'); ?></div>
                    <div class="mb-2"><strong>Marital Status:</strong> <?= h($customer['marital_status'] ?? 'N/A'); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="mb-2"><strong>Father Name:</strong> <?= h($customer['father_name'] ?? 'N/A'); ?></div>
                    <div class="mb-2"><strong>Father Mobile:</strong> <?= h($customer['father_mobile'] ?? 'N/A'); ?></div>
                    <div class="mb-2"><strong>Mother Name:</strong> <?= h($customer['mother_name'] ?? 'N/A'); ?></div>
                    <div class="mb-2"><strong>Mother Mobile:</strong> <?= h($customer['mother_mobile'] ?? 'N/A'); ?></div>
                    <div class="mb-2"><strong>Current Address:</strong> <?= h($customer['current_address'] ?? 'N/A'); ?></div>
                    <div class="mb-2"><strong>City:</strong> <?= h($customer['current_city'] ?? 'N/A'); ?>, <?= h($customer['current_state'] ?? 'N/A'); ?></div>
                </div>
            </div>
            <div class="mt-3">
                <h4>Employment Details</h4>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-2"><strong>Employment Type:</strong> <?= h($customer['employment_type'] ?? 'N/A'); ?></div>
                        <div class="mb-2"><strong>Company:</strong> <?= h($customer['company_name'] ?? 'N/A'); ?></div>
                        <div class="mb-2"><strong>Years in Job:</strong> <?= $customer['years_in_job'] ?? 'N/A'; ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-2"><strong>Monthly Income:</strong> ₹<?= number_format((float)($customer['monthly_income'] ?? 0), 2); ?></div>
                        <div class="mb-2"><strong>Other Income:</strong> ₹<?= number_format((float)($customer['other_income'] ?? 0), 2); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KYC & Identity Checks -->
    <div class="card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3" style="cursor: pointer;" onclick="toggleSection('kyc')">
            <h3>2. KYC & Identity Checks</h3>
            <span id="kyc-toggle">▼</span>
        </div>
        <div id="kyc-section">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-2">
                        <strong>PAN:</strong> 
                        <?php if ($kycBasic['pan'] ?? ''): ?>
                            <?= strtoupper(h($kycBasic['pan'])); ?>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                        <span class="badge bg-<?= ($kycBasic['status'] ?? '') === 'VERIFIED' ? 'success' : 'secondary'; ?>">
                            <?= h($kycBasic['status'] ?? 'PENDING'); ?>
                        </span>
                    </div>
                    <div class="mb-2">
                        <strong>Aadhaar:</strong> 
                        <?php 
                        // Lender can see Aadhaar details - show last 4 digits unmasked
                        if ($kyc['aadhaar_last4'] ?? '') {
                            echo 'Last 4 digits: ' . h($kyc['aadhaar_last4']);
                        } else {
                            echo 'N/A';
                        }
                        ?>
                        <span class="badge bg-<?= $kycStatus === 'VERIFIED' ? 'success' : 'secondary'; ?>">
                            <?= h($kycStatus); ?>
                        </span>
                    </div>
                    <div class="mb-2"><strong>CKYC ID:</strong> <?= h($kyc['ckyc_id'] ?? 'N/A'); ?></div>
                </div>
                <div class="col-md-6">
                    <div>
                        <label for="kyc_remarks" class="form-label">KYC Remarks</label>
                        <textarea id="kyc_remarks" name="kyc_remarks" rows="3" class="form-control" form="decision-form"><?= h($lenderCase['kyc_remarks'] ?? ''); ?></textarea>
                        <small class="muted">These remarks will be saved with your decision.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bank & AA Summary -->
    <div class="card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3" style="cursor: pointer;" onclick="toggleSection('aa')">
            <h3>3. Bank & Account Aggregator Summary</h3>
            <span id="aa-toggle">▼</span>
        </div>
        <div id="aa-section">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-2"><strong>Primary Bank:</strong> <?= h($aa['primary_bank'] ?? 'N/A'); ?></div>
                    <div class="mb-2"><strong>Avg Monthly Income:</strong> ₹<?= number_format((float)($aa['avg_monthly_income'] ?? 0), 2); ?></div>
                    <div class="mb-2"><strong>Avg Balance:</strong> ₹<?= number_format((float)($aa['avg_balance'] ?? 0), 2); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="mb-2"><strong>Total EMI Debits:</strong> ₹<?= number_format((float)($aa['total_emi_debits'] ?? 0), 2); ?></div>
                    <div class="mb-2"><strong>System FOIR:</strong> <?= number_format($foir * 100, 2); ?>%</div>
                    <div class="mb-2">
                        <strong>FOIR Status:</strong>
                        <span class="badge bg-<?= $foir < 0.4 ? 'success' : ($foir < 0.6 ? 'warning' : 'danger'); ?>">
                            <?= $foir < 0.4 ? 'LOW' : ($foir < 0.6 ? 'MEDIUM' : 'HIGH'); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Credit Bureau Summary -->
    <div class="card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3" style="cursor: pointer;" onclick="toggleSection('cibil')">
            <h3>4. Credit Bureau (CIBIL/CRIF) Summary</h3>
            <span id="cibil-toggle">▼</span>
        </div>
        <div id="cibil-section">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-2">
                        <strong>CIBIL Score:</strong> 
                        <?= $cibilScore > 0 ? $cibilScore : 'N/A'; ?>
                        <?php if ($cibilScore > 0): ?>
                            <span class="badge bg-<?= $cibilScore >= 750 ? 'success' : ($cibilScore >= 650 ? 'warning' : 'danger'); ?>">
                                <?= $cibilScore >= 750 ? 'Good' : ($cibilScore >= 650 ? 'Average' : 'Poor'); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="mb-2"><strong>Total Loans:</strong> <?= (int)($cibil['total_loans'] ?? 0); ?></div>
                    <div class="mb-2"><strong>Active Loans:</strong> <?= (int)($cibil['active_loans'] ?? 0); ?></div>
                    <div class="mb-2"><strong>Total Overdue:</strong> ₹<?= number_format((float)($cibil['total_overdue'] ?? 0), 2); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="mb-2"><strong>Max DPD:</strong> <?= (int)($cibil['max_dpd'] ?? 0); ?> days</div>
                    <div class="mb-2"><strong>Unsecured Exposure:</strong> ₹<?= number_format((float)($cibil['unsecured_exposure'] ?? 0), 2); ?></div>
                    <div class="mb-2"><strong>Existing EMI Total:</strong> ₹<?= number_format((float)($cibil['existing_emi_total'] ?? 0), 2); ?></div>
                    <div class="mb-2"><strong>Fetched At:</strong> <?= $cibil['fetched_at'] ? date('d M Y, h:i A', strtotime($cibil['fetched_at'])) : 'N/A'; ?></div>
                </div>
            </div>
            <div class="mt-3">
                <label for="credit_remarks" class="form-label">Credit Remarks</label>
                <textarea id="credit_remarks" name="credit_remarks" rows="3" class="form-control" form="decision-form"><?= h($lenderCase['credit_remarks'] ?? ''); ?></textarea>
                <small class="muted">These remarks will be saved with your decision.</small>
            </div>
        </div>
    </div>

    <!-- Documents Verification -->
    <div class="card mb-4" id="docs-section">
        <div class="d-flex justify-content-between align-items-center mb-3" style="cursor: pointer;" onclick="toggleSection('docs')">
            <h3>5. Documents Verification</h3>
            <span id="docs-toggle">▼</span>
        </div>
        <div id="docs-section-content">
            <?php if (empty($documents)): ?>
                <p class="muted">No documents uploaded yet.</p>
            <?php else: ?>
                <?php foreach ($documents as $doc): ?>
                    <div class="card mb-3">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <strong><?= h($doc['doc_type']); ?></strong><br>
                                <small class="muted"><?= h($doc['file_name'] ?? basename($doc['file_path'])); ?></small><br>
                                <small class="muted">Uploaded: <?= date('d M Y', strtotime($doc['uploaded_at'])); ?></small>
                            </div>
                            <div class="col-md-3">
                                <span class="badge bg-<?= $doc['status'] === 'APPROVED' ? 'success' : ($doc['status'] === 'REJECTED' ? 'danger' : 'warning'); ?>">
                                    <?= h($doc['status'] ?? 'PENDING'); ?>
                                </span>
                            </div>
                            <div class="col-md-5">
                                <form method="post" action="?module=lender&action=verify_doc" class="d-flex gap-2">
                                    <?= csrf_hidden_field(); ?>
                                    <input type="hidden" name="application_id" value="<?= $applicationId; ?>">
                                    <input type="hidden" name="doc_id" value="<?= (int)$doc['id']; ?>">
                                    <select name="status" class="form-select" style="flex: 1;">
                                        <option value="PENDING" <?= ($doc['status'] ?? '') === 'PENDING' ? 'selected' : ''; ?>>PENDING</option>
                                        <option value="APPROVED" <?= ($doc['status'] ?? '') === 'APPROVED' ? 'selected' : ''; ?>>APPROVED</option>
                                        <option value="REJECTED" <?= ($doc['status'] ?? '') === 'REJECTED' ? 'selected' : ''; ?>>REJECTED</option>
                                    </select>
                                    <input type="text" name="remarks" placeholder="Remarks" value="<?= h($doc['remarks'] ?? ''); ?>" class="form-control" style="flex: 1;">
                                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                </form>
                                <a href="?module=documents&action=view&id=<?= (int)$doc['id']; ?>" target="_blank" class="btn btn-secondary btn-sm mt-1">View</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Lender Decision & Sanction Form -->
    <div class="card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>6. Lender Decision & Sanction</h3>
        </div>
        
        <!-- Requested Amount Summary -->
        <div class="card mb-4" style="background: #f8f9fa; border-left: 4px solid #2563EB;">
            <div class="card-body">
                <h5 style="margin-bottom: 16px; color: #2563EB;">Requested Loan Details Summary</h5>
                <div class="row">
                    <div class="col-md-4">
                        <div style="margin-bottom: 12px;">
                            <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Requested Amount</div>
                            <div style="font-size: 18px; font-weight: 600; color: #111827;">
                                ₹<?= number_format((float)($app['requested_amount'] ?? 0), 2); ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="margin-bottom: 12px;">
                            <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Requested Tenure</div>
                            <div style="font-size: 18px; font-weight: 600; color: #111827;">
                                <?= (int)($app['requested_tenure'] ?? 0); ?> months
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div style="margin-bottom: 12px;">
                            <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Loan Purpose</div>
                            <div style="font-size: 18px; font-weight: 600; color: #111827;">
                                <?= !empty($app['purpose']) ? h($app['purpose']) : 'N/A'; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php if ($eligibility): ?>
                    <div class="row mt-3" style="border-top: 1px solid #e5e7eb; padding-top: 12px;">
                        <div class="col-md-4">
                            <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Suggested ROI Range</div>
                            <div style="font-size: 14px; font-weight: 600; color: #111827;">
                                <?= number_format((float)($eligibility['min_roi'] ?? 0), 2); ?>% - <?= number_format((float)($eligibility['max_roi'] ?? 0), 2); ?>%
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Max Tenure</div>
                            <div style="font-size: 14px; font-weight: 600; color: #111827;">
                                <?= (int)($eligibility['max_tenure'] ?? 0); ?> months
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">Risk Band</div>
                            <div>
                                <span class="badge bg-<?= $eligibility['risk_band'] === 'LOW' ? 'success' : ($eligibility['risk_band'] === 'MEDIUM' ? 'warning' : 'danger'); ?>">
                                    <?= h($eligibility['risk_band'] ?? 'N/A'); ?>
                                </span>
                            </div>
                        </div>
                    </div>
            <?php endif; ?>
        </div>
    </div>

        <form id="decision-form" method="post" action="?module=lender&action=decide" class="stack">
            <?= csrf_hidden_field(); ?>
            <input type="hidden" name="application_id" value="<?= $applicationId; ?>">

            <div>
                <label for="decision" class="form-label">Decision *</label>
                <select id="decision" name="decision" class="form-select" required onchange="toggleDecisionFields()">
                    <option value="">Select decision</option>
                    <option value="APPROVE" <?= ($lenderCase['decision'] ?? '') === 'APPROVE' ? 'selected' : ''; ?>>APPROVE</option>
                    <option value="REJECT" <?= ($lenderCase['decision'] ?? '') === 'REJECT' ? 'selected' : ''; ?>>REJECT</option>
                    <option value="NEED_MORE_DOCS" <?= ($lenderCase['decision'] ?? '') === 'NEED_MORE_DOCS' ? 'selected' : ''; ?>>NEED MORE DOCS</option>
                </select>
            </div>

            <div id="approve-fields" style="display: <?= ($lenderCase['decision'] ?? '') === 'APPROVE' ? 'block' : 'none'; ?>;">
                <div class="row">
                    <div class="col-md-4">
                        <label for="sanction_amount" class="form-label">Sanctioned Amount (₹) *</label>
                        <input type="number" step="0.01" id="sanction_amount" name="sanction_amount" 
                               value="<?= $lenderCase['sanction_amount'] ?? ($app['requested_amount'] ?? ''); ?>" 
                               <?php if (!empty($eligibility['eligible_amount']) && (float)$eligibility['eligible_amount'] > 0): ?>
                                   max="<?= $eligibility['eligible_amount']; ?>"
                               <?php endif; ?>
                               required>
                        <?php if (!empty($eligibility['eligible_amount']) && (float)$eligibility['eligible_amount'] > 0): ?>
                            <small class="muted">Max: ₹<?= number_format((float)$eligibility['eligible_amount'], 2); ?></small>
                        <?php else: ?>
                            <small class="muted">Enter sanctioned amount</small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label for="sanction_roi" class="form-label">Sanctioned ROI (%) *</label>
                        <input type="number" step="0.01" id="sanction_roi" name="sanction_roi" 
                               value="<?= $lenderCase['sanction_roi'] ?? ''; ?>" 
                               <?php if (!empty($eligibility['min_roi']) && (float)$eligibility['min_roi'] > 0): ?>
                                   min="<?= $eligibility['min_roi']; ?>"
                               <?php endif; ?>
                               <?php if (!empty($eligibility['max_roi']) && (float)$eligibility['max_roi'] > 0): ?>
                                   max="<?= $eligibility['max_roi']; ?>"
                               <?php endif; ?>
                               required>
                        <?php if (!empty($eligibility['min_roi']) && !empty($eligibility['max_roi']) && (float)$eligibility['min_roi'] > 0 && (float)$eligibility['max_roi'] > 0): ?>
                            <small class="muted">Range: <?= number_format((float)$eligibility['min_roi'], 2); ?>% - <?= number_format((float)$eligibility['max_roi'], 2); ?>%</small>
                        <?php else: ?>
                            <small class="muted">Enter ROI percentage</small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label for="sanction_tenure" class="form-label">Sanctioned Tenure (Months) *</label>
                        <input type="number" id="sanction_tenure" name="sanction_tenure" 
                               value="<?= $lenderCase['sanction_tenure'] ?? ($app['requested_tenure'] ?? ''); ?>" 
                               <?php if (!empty($eligibility['max_tenure']) && (int)$eligibility['max_tenure'] > 0): ?>
                                   max="<?= $eligibility['max_tenure']; ?>"
                               <?php endif; ?>
                               required>
                        <?php if (!empty($eligibility['max_tenure']) && (int)$eligibility['max_tenure'] > 0): ?>
                            <small class="muted">Max: <?= (int)$eligibility['max_tenure']; ?> months</small>
                        <?php else: ?>
                            <small class="muted">Enter tenure in months</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="mt-2">
                    <label for="first_emi_date" class="form-label">First EMI Date *</label>
                    <input type="date" id="first_emi_date" name="first_emi_date" required>
                </div>
            </div>

            <div>
                <label for="internal_score" class="form-label">Internal Risk Score (Optional)</label>
                <input type="text" id="internal_score" name="internal_score" 
                       value="<?= h($lenderCase['internal_score'] ?? ''); ?>" 
                       placeholder="e.g., A, B, C or 1-10">
            </div>

            <div>
                <label for="sanction_notes" class="form-label">Sanction Notes</label>
                <textarea id="sanction_notes" name="sanction_notes" rows="4" class="form-control"><?= h($lenderCase['sanction_notes'] ?? ''); ?></textarea>
            </div>

            <div class="form-check mt-3">
                <input type="checkbox" id="verification_confirmed" name="verification_confirmed" value="1" required class="form-check-input">
                <label for="verification_confirmed" class="form-check-label">
                    All KYC, bank, credit, and documents have been verified to my satisfaction. *
                </label>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="?module=lender&action=index" class="btn btn-secondary">Back to Dashboard</a>
                <button type="submit" class="btn btn-primary">Submit Decision</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleSection(section) {
    const elemId = section === 'docs' ? section + '-section-content' : section + '-section';
    const elem = document.getElementById(elemId);
    const toggle = document.getElementById(section + '-toggle');
    if (!elem || !toggle) return;
    
    if (elem.style.display === 'none') {
        elem.style.display = 'block';
        toggle.textContent = '▼';
    } else {
        elem.style.display = 'none';
        toggle.textContent = '▶';
    }
}

function toggleDecisionFields() {
    const decision = document.getElementById('decision').value;
    const approveFields = document.getElementById('approve-fields');
    if (decision === 'APPROVE') {
        approveFields.style.display = 'block';
        approveFields.querySelectorAll('input[required]').forEach(input => input.required = true);
    } else {
        approveFields.style.display = 'none';
        approveFields.querySelectorAll('input[required]').forEach(input => input.required = false);
    }
}

// Initialize - collapse all sections except first
document.addEventListener('DOMContentLoaded', function() {
    ['kyc', 'aa', 'cibil', 'docs'].forEach(section => {
        toggleSection(section);
    });
    
    // If URL has hash (e.g., #docs-section), scroll to it and expand
    if (window.location.hash) {
        const hash = window.location.hash.substring(1); // Remove #
        const targetElement = document.getElementById(hash);
        if (targetElement) {
            // Expand the section if it's collapsed
            if (hash === 'docs-section') {
                const docsContent = document.getElementById('docs-section-content');
                const docsToggle = document.getElementById('docs-toggle');
                if (docsContent && docsContent.style.display === 'none') {
                    docsContent.style.display = 'block';
                    if (docsToggle) docsToggle.textContent = '▼';
                }
            }
            
            // Smooth scroll to element with offset for fixed header
            setTimeout(function() {
                const offset = 80; // Adjust based on your header height
                const elementPosition = targetElement.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - offset;
                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            }, 100);
        }
    }
});
</script>

