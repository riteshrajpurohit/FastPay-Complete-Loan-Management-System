<?php
$data = $stepData ?? [];
$applicationId = (int) ($_GET['application_id'] ?? 0);

// Run eligibility evaluation if not already done (only if product_id exists)
require_once BASE_PATH . '/lib/eligibility.php';
$eligibility = $data['eligibility'] ?? null;
if (!$eligibility) {
    try {
        // Check if product_id exists before running eligibility
        $stmtCheck = DB::query('SELECT product_id FROM loan_applications WHERE id = :id LIMIT 1', ['id' => $applicationId]);
        $appCheck = $stmtCheck->fetch();
        if ($appCheck && (int)($appCheck['product_id'] ?? 0) > 0) {
            $eligibility = run_eligibility($applicationId);
        } else {
            $eligibility = [
                'status' => 'SKIPPED',
                'message' => 'Eligibility evaluation was skipped because required configuration is missing. Please contact support.',
            ];
        }
    } catch (Throwable $e) {
        $eligibility = [
            'status' => 'ERROR',
            'message' => 'Could not evaluate eligibility: ' . $e->getMessage(),
        ];
    }
}

$panVerification = $data['pan_verification'] ?? [];
$personalContact = $data['personal_contact'] ?? [];
$employment = $data['employment'] ?? [];
$loan = $data['loan'] ?? [];
$kyc = $data['kyc'] ?? [];
$aa = $data['aa'] ?? [];
$cibil = $data['cibil'] ?? [];
$documents = $data['documents'] ?? [];
?>
<div class="wizard-shell">
    <div class="wizard-card">
        <div class="wizard-card-header">
            <h1 class="wizard-title">Loan application – Step 7</h1>
            <p class="wizard-subtitle">
                Double-check each section and confirm to submit your application.
            </p>
            <?php include VIEW_PATH . '/loan_wizard/step_indicator.php'; ?>
    </div>

        <div class="wizard-card__body">
    <?php if ($eligibility && $eligibility['status'] !== 'SKIPPED'): ?>
            <div class="wizard-section">
                <h3 class="wizard-section-title">Eligibility Evaluation</h3>
                <div class="card mb-3 <?= $eligibility['status'] === 'ELIGIBLE' ? 'border-success' : 'border-danger'; ?>">
            <?php if ($eligibility['status'] === 'ELIGIBLE'): ?>
                <div class="alert alert-success">
                    <strong>✓ Eligible</strong> - <?= h($eligibility['message'] ?? ''); ?>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-2"><strong>Eligible Amount:</strong> ₹<?= number_format((float)($eligibility['eligible_amount'] ?? 0), 2); ?></div>
                        <div class="mb-2"><strong>Interest Rate:</strong> <?= number_format((float)($eligibility['default_roi'] ?? 0), 2); ?>%</div>
                        <div class="mb-2"><strong>Tenure:</strong> <?= (int)($eligibility['default_tenure'] ?? 0); ?> months</div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-2"><strong>Credit check:</strong> <span class="badge bg-success">Completed ✓</span></div>
                        <div class="mb-2"><strong>Bank statement verification:</strong> <span class="badge bg-success">Verified ✓</span></div>
                        <div class="mb-2"><strong>FOIR:</strong> <?= number_format((float)($eligibility['foir'] ?? 0) * 100, 2); ?>%</div>
                        <div class="mb-2"><strong>Risk Band:</strong> <?= h($eligibility['risk_band'] ?? 'N/A'); ?></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-danger">
                    <strong>Not Eligible</strong> - <?= h($eligibility['message'] ?? ''); ?>
                </div>
            <?php endif; ?>
                </div>
        </div>
    <?php endif; ?>

        <div class="wizard-section">
            <h3 class="wizard-section-title">1. KYC Summary</h3>
            <div class="card mb-3">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-2"><strong>PAN Number:</strong> <?= h($panVerification['pan'] ?? 'N/A'); ?></div>
                        <div class="mb-2">
                            <strong>PAN Status:</strong>
                    <span class="badge bg-<?= ($panVerification['status'] ?? '') === 'VERIFIED' ? 'success' : 'warning'; ?>">
                        <?= h($panVerification['status'] ?? 'PENDING'); ?>
                    </span>
                </div>
                <?php if (!empty($panVerification['dob'])): ?>
                    <div class="mb-2"><strong>DOB (as per PAN):</strong> <?= h($panVerification['dob']); ?></div>
                <?php endif; ?>
                <?php if (!empty($panVerification['name'])): ?>
                    <div class="mb-2"><strong>Name (as per PAN):</strong> <?= h($panVerification['name']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                        <div class="mb-2">
                            <strong>Aadhaar KYC Status:</strong>
                    <span class="badge bg-<?= ($kyc['kyc_status'] ?? '') === 'VERIFIED' ? 'success' : 'warning'; ?>">
                        <?= h($kyc['kyc_status'] ?? 'PENDING'); ?>
                    </span>
                </div>
                <?php 
                // Load CKYC record
                $stmtCkyc = DB::query('SELECT * FROM ckyc_records WHERE user_id = :uid ORDER BY fetched_at DESC LIMIT 1', ['uid' => $userId]);
                $ckycRecord = $stmtCkyc->fetch();
                if ($ckycRecord && $ckycRecord['status'] === 'VERIFIED'): ?>
                    <div class="mb-2">
                        <strong>CKYC Status:</strong>
                        <span class="badge bg-success">VERIFIED ✓</span>
                    </div>
                <?php endif; ?>
                <?php 
                // Load Video KYC
                $videoKyc = $data['video_kyc'] ?? [];
                if (!empty($videoKyc)): ?>
                    <div class="mb-2">
                        <strong>Video KYC Status:</strong>
                        <span class="badge bg-<?= ($videoKyc['status'] ?? '') === 'SUCCESS' ? 'success' : (($videoKyc['status'] ?? '') === 'FAILED' ? 'danger' : 'warning'); ?>">
                            <?= h($videoKyc['status'] ?? 'PENDING'); ?>
                        </span>
                    </div>
                    <?php if (!empty($videoKyc['completed_at'])): ?>
                        <div class="mb-2"><strong>Video KYC Completed:</strong> <?= h(date('d M Y, h:i A', strtotime($videoKyc['completed_at']))); ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
                <a href="?module=loan_wizard&action=step&step=1&application_id=<?= $applicationId; ?>" class="btn btn-sm btn-secondary mt-2">Edit</a>
            </div>
    </div>

        <div class="wizard-section">
            <h3 class="wizard-section-title">2. Personal &amp; Guardian Details + Contact</h3>
            <div class="card mb-3">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-2"><strong>Name:</strong> <?= h($personalContact['name'] ?? 'N/A'); ?></div>
                <div class="mb-2"><strong>DOB:</strong> <?= h($personalContact['dob'] ?? 'N/A'); ?></div>
                <div class="mb-2"><strong>Gender:</strong> <?= h($personalContact['gender'] ?? 'N/A'); ?></div>
                <div class="mb-2"><strong>Marital Status:</strong> <?= h($personalContact['marital_status'] ?? 'N/A'); ?></div>
                <div class="mb-2"><strong>Email:</strong> <?= h($personalContact['email'] ?? 'N/A'); ?></div>
                <div class="mb-2"><strong>Mobile:</strong> <?= h($personalContact['mobile'] ?? 'N/A'); ?></div>
                <?php if (!empty($personalContact['alternate_email'])): ?>
                    <div class="mb-2"><strong>Alternate Email:</strong> <?= h($personalContact['alternate_email']); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <div class="mb-2"><strong>Primary Guardian Type:</strong> <?= h($personalContact['guardian_type'] ?? 'N/A'); ?></div>
                <div class="mb-2"><strong>Primary Guardian Name:</strong> <?= h($personalContact['father_name'] ?? 'N/A'); ?></div>
                <div class="mb-2"><strong>Primary Guardian Mobile:</strong> <?= h($personalContact['father_mobile'] ?? 'N/A'); ?></div>
                <div class="mb-2"><strong>Secondary Guardian Type:</strong> <?= h($personalContact['secondary_guardian_type'] ?? 'N/A'); ?></div>
                <div class="mb-2"><strong>Secondary Guardian Name:</strong> <?= h($personalContact['mother_name'] ?? 'N/A'); ?></div>
                <div class="mb-2"><strong>Secondary Guardian Mobile:</strong> <?= h($personalContact['mother_mobile'] ?? 'N/A'); ?></div>
            </div>
        </div>
        <div class="row mt-2">
            <div class="col-md-6">
                <div class="mb-2"><strong>Communication Address:</strong> <?= h($personalContact['current_address'] ?? 'N/A'); ?></div>
                        <div class="mb-2">
                            <strong>City:</strong> <?= h($personalContact['current_city'] ?? 'N/A'); ?>,
                            <strong>State:</strong> <?= h($personalContact['current_state'] ?? 'N/A'); ?>
                            <?php if (!empty($personalContact['current_pin'])): ?>
                                <strong>PIN:</strong> <?= h($personalContact['current_pin']); ?>
                            <?php endif; ?>
                        </div>
            </div>
            <div class="col-md-6">
                <div class="mb-2"><strong>Main Address (as per Aadhaar):</strong> <?= h($personalContact['main_address'] ?? 'N/A'); ?></div>
                        <div class="mb-2">
                            <strong>City:</strong> <?= h($personalContact['main_city'] ?? 'N/A'); ?>,
                            <strong>State:</strong> <?= h($personalContact['main_state'] ?? 'N/A'); ?>
                            <?php if (!empty($personalContact['main_pin'])): ?>
                                <strong>PIN:</strong> <?= h($personalContact['main_pin']); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <a href="?module=loan_wizard&action=step&step=2&application_id=<?= $applicationId; ?>" class="btn btn-sm btn-secondary mt-2">Edit</a>
            </div>
    </div>

        <div class="wizard-section">
            <h3 class="wizard-section-title">3. Employment &amp; Income Details</h3>
            <div class="card mb-3">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-2"><strong>Employment Type:</strong> <?= h($employment['employment_type'] ?? 'N/A'); ?></div>
                <div class="mb-2"><strong>Company:</strong> <?= h($employment['company_name'] ?? 'N/A'); ?></div>
                <?php if (!empty($employment['years_in_job'])): ?>
                    <div class="mb-2"><strong>Years in Job:</strong> <?= (int)$employment['years_in_job']; ?></div>
                <?php endif; ?>
                <div class="mb-2"><strong>Income Mode:</strong> <?= h($employment['income_mode'] ?? 'N/A'); ?></div>
                        <?php if (($employment['income_mode'] ?? '') === 'ACCOUNT'): ?>
                    <div class="mb-2"><strong>Salary Bank:</strong> <?= h($employment['salary_bank_name'] ?? 'N/A'); ?></div>
                    <div class="mb-2"><strong>Account Type:</strong> <?= h($employment['salary_account_type'] ?? 'N/A'); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <div class="mb-2"><strong>Monthly Income:</strong> ₹<?= number_format((float)($employment['monthly_income'] ?? 0), 2); ?></div>
                <div class="mb-2"><strong>Other Income:</strong> ₹<?= number_format((float)($employment['other_income'] ?? 0), 2); ?></div>
                        <?php if (($employment['income_mode'] ?? '') === 'ACCOUNT'): ?>
                    <div class="mb-2"><strong>Salary Credit:</strong> ₹<?= number_format((float)($employment['salary_avg_credit'] ?? 0), 2); ?></div>
                    <div class="mb-2"><strong>Salary Credit Day:</strong> <?= (int)($employment['salary_credit_day'] ?? 0); ?>th of month</div>
                <?php endif; ?>
            </div>
        </div>
                <a href="?module=loan_wizard&action=step&step=3&application_id=<?= $applicationId; ?>" class="btn btn-sm btn-secondary mt-2">Edit</a>
            </div>
    </div>

        <div class="wizard-section">
            <h3 class="wizard-section-title">4. Loan Details</h3>
            <div class="card mb-3">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-2"><strong>Requested Amount:</strong> ₹<?= number_format((float)($loan['requested_amount'] ?? 0), 2); ?></div>
                <div class="mb-2"><strong>Tenure:</strong> <?= (int)($loan['requested_tenure'] ?? 0); ?> months</div>
            </div>
            <div class="col-md-6">
                <div class="mb-2"><strong>Purpose:</strong> <?= h(formatLoanPurpose($loan['purpose'] ?? '')); ?></div>
                <?php if (!empty($loan['preferred_emi_date'])): ?>
                    <div class="mb-2"><strong>Preferred EMI Date:</strong> <?= (int)$loan['preferred_emi_date']; ?>th of month</div>
                <?php endif; ?>
                <?php if (!empty($loan['repayment_mode'])): ?>
                    <div class="mb-2"><strong>Repayment Mode:</strong> <?= h($loan['repayment_mode']); ?></div>
                <?php endif; ?>
            </div>
        </div>
                <a href="?module=loan_wizard&action=step&step=4&application_id=<?= $applicationId; ?>" class="btn btn-sm btn-secondary mt-2">Edit</a>
            </div>
    </div>

        <div class="wizard-section">
            <h3 class="wizard-section-title">5. Documents</h3>
            <div class="card mb-3">
        <?php if (empty($documents)): ?>
            <p class="muted">No documents uploaded yet.</p>
        <?php else: ?>
                    <ul class="mb-2">
                <?php foreach ($documents as $doc): ?>
                    <li>
                        <?= h($doc['doc_type']); ?> - 
                        <span class="badge bg-<?= $doc['status'] === 'APPROVED' ? 'success' : ($doc['status'] === 'REJECTED' ? 'danger' : 'warning'); ?>">
                            <?= h($doc['status']); ?>
                        </span>
                        <?php if ($doc['status'] === 'APPROVED'): ?> ✓<?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
                <a href="?module=loan_wizard&action=step&step=5&application_id=<?= $applicationId; ?>" class="btn btn-sm btn-secondary mt-2">Edit</a>
            </div>
        </div>

        <?php
        // Load Video KYC data
        $videoKyc = $data['video_kyc'] ?? [];
        ?>
        <div class="wizard-section">
            <h3 class="wizard-section-title">6. Video KYC</h3>
            <div class="card mb-3">
                <?php if (!empty($videoKyc)): ?>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-2">
                                <strong>Status:</strong>
                                <span class="badge bg-<?= ($videoKyc['status'] ?? '') === 'SUCCESS' ? 'success' : (($videoKyc['status'] ?? '') === 'FAILED' ? 'danger' : 'warning'); ?>">
                                    <?= h($videoKyc['status'] ?? 'PENDING'); ?>
                                </span>
                            </div>
                            <div class="mb-2"><strong>Liveliness Check:</strong> <?= h($videoKyc['liveliness'] ?? 'N/A'); ?></div>
                            <div class="mb-2"><strong>ID Match:</strong> <?= h($videoKyc['id_match'] ?? 'N/A'); ?></div>
                        </div>
                        <div class="col-md-6">
                            <?php if (!empty($videoKyc['completed_at'])): ?>
                                <div class="mb-2"><strong>Completed At:</strong> <?= h(date('d M Y, h:i A', strtotime($videoKyc['completed_at']))); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($videoKyc['remarks'])): ?>
                                <div class="mb-2"><strong>Remarks:</strong> <?= h($videoKyc['remarks']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="muted">Video KYC not completed yet.</p>
                <?php endif; ?>
                <a href="?module=loan_wizard&action=step&step=6&application_id=<?= $applicationId; ?>" class="btn btn-sm btn-secondary mt-2">Edit</a>
            </div>
    </div>

        </div>

        <div class="wizard-card__footer" style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
            <a href="?module=loan_wizard&action=step&step=6&application_id=<?= $applicationId; ?>" class="btn btn-outline-secondary">
                Back
            </a>
            <form method="post" action="?module=loan_wizard&action=submit" id="review-form" style="display: flex; align-items: center; gap: 16px; flex: 1; justify-content: flex-end;">
                <?= csrf_hidden_field(); ?>
                <input type="hidden" name="application_id" value="<?= $applicationId; ?>">
                <label style="display: flex; align-items: center; gap: 8px; margin: 0; cursor: pointer; white-space: nowrap;">
                    <input type="checkbox" required style="width: 18px; height: 18px; cursor: pointer; flex-shrink: 0;">
                    <span style="font-size: 14px; color: #334155;">I confirm that all information provided is correct and accurate.</span>
                </label>
                <button type="submit" class="btn btn-primary btn-lg" style="flex-shrink: 0;">Submit application</button>
            </form>
        </div>
    </div>
</div>
