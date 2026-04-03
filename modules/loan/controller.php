<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/db.php';
require_once BASE_PATH . '/lib/eligibility.php';
require_once BASE_PATH . '/lib/emi.php';
require_once BASE_PATH . '/lib/documents.php';

/**
 * Loan module.
 *
 * Routes:
 * - ?module=loan&action=index           : list user's applications
 * - ?module=loan&action=apply          : show apply form
 * - ?module=loan&action=apply_submit   : create DRAFT + run eligibility
 * - ?module=loan&action=esign          : show sanction/agreement + OTP form
 * - ?module=loan&action=esign_send_otp : send OTP for e-sign
 * - ?module=loan&action=esign_verify   : verify OTP and mark agreement_signed
 */
function loan_handle(string $action): void
{
    require_login();
    require_role('CUSTOMER');

    switch ($action) {
        case 'apply':
            loan_show_apply_form();
            break;

        case 'apply_submit':
            loan_handle_apply_submit();
            break;

        case 'esign':
            loan_show_esign();
            break;

        case 'esign_send_otp':
            loan_esign_send_otp();
            break;

        case 'esign_verify':
            loan_esign_verify();
            break;

        case 'lender_manual':
            loan_handle_lender_manual();
            break;

        case 'delete':
            loan_delete_application();
            break;

        case 'index':
        default:
            loan_list_applications();
            break;
    }
}

function loan_list_applications(): void
{
    $user = auth_user();
    $userId = (int) $user['id'];

    // Get all applications with lender and admin decisions
    $stmt = DB::query(
        'SELECT la.*,
                (SELECT COUNT(*) FROM documents d WHERE d.loan_application_id = la.id AND (d.status IS NULL OR d.status != "REPLACED")) AS doc_count,
                (SELECT COUNT(*) FROM documents d WHERE d.loan_application_id = la.id AND d.status = "APPROVED") AS doc_approved_count,
                lc.decision AS lender_decision,
                lc.verification_status,
                lc.sanction_amount,
                lc.sanction_roi,
                lc.sanction_tenure,
                lc.sanction_notes,
                lc.decision_at,
                la.admin_sanction_amount,
                la.admin_platform_fee,
                la.admin_processing_fee,
                la.admin_other_charges,
                la.admin_final_roi,
                la.admin_final_tenure,
                la.admin_notes,
                la.admin_approved_at
         FROM loan_applications la
         LEFT JOIN lender_cases lc ON lc.loan_application_id = la.id
         WHERE la.user_id = :uid
         ORDER BY la.created_at DESC',
        ['uid' => $userId]
    );
    $applications = $stmt->fetchAll() ?: [];

    // Get KYC status for user
    $stmtKyc = DB::query(
        'SELECT kyc_status FROM kyc_details WHERE user_id = :uid LIMIT 1',
        ['uid' => $userId]
    );
    $kyc = $stmtKyc->fetch();
    $kycStatus = $kyc['kyc_status'] ?? 'PENDING';

    $pageTitle = 'My Applications';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="card" style="background: linear-gradient(135deg, #2563EB, #0EA5E9); color: white; border: none;">
        <div class="section-header" style="color: white;">
            <div>
                <h1 style="color: white; margin: 0;">My Loan Applications</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 8px 0 0; font-size: 14px;">Track and manage all your loan applications</p>
            </div>
            <a class="btn btn-light" href="?module=loan_wizard&action=start" style="background: white; color: #2563EB; font-weight: 600;">
                <i class="fas fa-plus me-2"></i>Apply for a New Loan
            </a>
        </div>
    </div>

    <?php if (empty($applications)): ?>
        <div class="card mt-4">
            <div class="text-center py-5">
                <p class="muted">You haven't submitted any loan applications yet.</p>
                <a class="btn btn-primary mt-3" href="?module=loan_wizard&action=start">Start Your First Application</a>
            </div>
        </div>
    <?php else: ?>
            <?php foreach ($applications as $app): ?>
            <?php
            $status = $app['status'];
            $statusClass = match($status) {
                'DRAFT' => 'status-warning',
                'SUBMITTED', 'IN_REVIEW' => 'status-info',
                'ELIGIBLE', 'APPROVED' => 'status-success',
                'REJECTED' => 'status-danger',
                'DISBURSED' => 'status-success',
                default => 'status-secondary'
            };
            $agreementSigned = (int)($app['agreement_signed'] ?? 0);
            $docCount = (int)($app['doc_count'] ?? 0);
            $docApprovedCount = (int)($app['doc_approved_count'] ?? 0);
            ?>
            <div class="card mt-4" id="app-<?= (int)$app['id']; ?>" style="border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border: 1px solid #e5e7eb;">
                <div class="d-flex justify-content-between align-items-start mb-3 pb-3" style="border-bottom: 1px solid #e5e7eb;">
                    <div>
                        <h3 class="mb-1" style="font-size: 20px; font-weight: 600; color: #111827;">Application #<?= (int)$app['id']; ?></h3>
                        <div style="font-size: 13px; color: #6b7280;">Created on <?= h(date('d M Y, h:i A', strtotime($app['created_at']))); ?></div>
                    </div>
                    <div>
                        <span class="badge bg-<?= $status === 'DRAFT' ? 'secondary' : ($status === 'SUBMITTED' || $status === 'IN_REVIEW' ? 'info' : ($status === 'APPROVED' || $status === 'ELIGIBLE' || $status === 'DISBURSED' ? 'success' : 'danger')); ?>" style="font-size: 12px; padding: 6px 12px;">
                            <?= h($status); ?>
                        </span>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="info-item">
                            <span class="label" style="font-size: 13px; color: #6b7280; font-weight: 500;">Requested Amount</span>
                            <span class="value" style="font-size: 18px; font-weight: 600; color: #111827;"><?= $app['requested_amount'] ? '₹' . h(number_format((float)$app['requested_amount'], 2)) : '<span class="muted">Not specified</span>'; ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-item">
                            <span class="label" style="font-size: 13px; color: #6b7280; font-weight: 500;">Requested Tenure</span>
                            <span class="value" style="font-size: 18px; font-weight: 600; color: #111827;"><?= $app['requested_tenure'] ? (int)$app['requested_tenure'] . ' months' : '<span class="muted">Not specified</span>'; ?></span>
                        </div>
                    </div>
                    <?php if (!empty($app['purpose'])): ?>
                    <div class="col-md-4">
                        <div class="info-item">
                            <span class="label" style="font-size: 13px; color: #6b7280; font-weight: 500;">Purpose</span>
                            <span class="value" style="font-size: 16px; font-weight: 500; color: #111827;"><?= h($app['purpose']); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($app['eligible_amount'] !== null): ?>
                        <div class="col-md-6">
                            <div class="info-item">
                                <span class="label">Eligible Amount</span>
                                <span class="value">₹<?= h(number_format((float)$app['eligible_amount'], 2)); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($app['default_roi'] !== null): ?>
                        <div class="col-md-6">
                            <div class="info-item">
                                <span class="label">Interest Rate (ROI)</span>
                                <span class="value"><?= h(number_format((float)$app['default_roi'], 2)); ?>%</span>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($app['default_tenure_months'] !== null): ?>
                        <div class="col-md-6">
                            <div class="info-item">
                                <span class="label">Sanctioned Tenure</span>
                                <span class="value"><?= (int)$app['default_tenure_months']; ?> months</span>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($app['admin_sanction_amount'])): ?>
                        <!-- Admin Final Offer -->
                        <div class="col-md-12 mt-3">
                            <div class="card" style="background: #e7f3ff; border: 2px solid #0d6efd;">
                                <h4 class="text-primary">✓ Final Approved Offer</h4>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-2"><strong>Requested Amount:</strong> ₹<?= number_format((float)($app['requested_amount'] ?? 0), 2); ?></div>
                                        <div class="mb-2"><strong>Approved Amount:</strong> <span class="text-success" style="font-size: 1.2em; font-weight: bold;">₹<?= number_format((float)$app['admin_sanction_amount'], 2); ?></span></div>
                                        <div class="mb-2"><strong>Final ROI:</strong> <?= number_format((float)$app['admin_final_roi'], 2); ?>%</div>
                                        <div class="mb-2"><strong>Final Tenure:</strong> <?= (int)$app['admin_final_tenure']; ?> months</div>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Charges Breakdown:</h6>
                                        <div class="mb-1"><strong>Platform Fee:</strong> ₹<?= number_format((float)($app['admin_platform_fee'] ?? 0), 2); ?></div>
                                        <div class="mb-1"><strong>Processing Fee:</strong> ₹<?= number_format((float)($app['admin_processing_fee'] ?? 0), 2); ?></div>
                                        <div class="mb-1"><strong>Other Charges:</strong> ₹<?= number_format((float)($app['admin_other_charges'] ?? 0), 2); ?></div>
                                        <hr>
                                        <?php 
                                        $totalFees = (float)($app['admin_platform_fee'] ?? 0) + (float)($app['admin_processing_fee'] ?? 0) + (float)($app['admin_other_charges'] ?? 0);
                                        $netDisbursed = (float)$app['admin_sanction_amount'] - $totalFees;
                                        ?>
                                        <div class="mb-2"><strong>Total Fees:</strong> ₹<?= number_format($totalFees, 2); ?></div>
                                        <div class="mb-2"><strong>Net Disbursed Amount:</strong> <span class="text-success" style="font-size: 1.1em; font-weight: bold;">₹<?= number_format($netDisbursed, 2); ?></span></div>
                                        <?php if (!empty($app['admin_notes'])): ?>
                                            <div class="mt-2"><small><strong>Admin Notes:</strong> <?= h($app['admin_notes']); ?></small></div>
                                        <?php endif; ?>
                                        <?php if (!empty($app['admin_approved_at'])): ?>
                                            <div class="mt-1"><small class="text-muted">Approved on: <?= date('d M Y, h:i A', strtotime($app['admin_approved_at'])); ?></small></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php elseif (!empty($app['lender_decision'])): ?>
                        <div class="col-md-12 mt-3">
                            <div class="card" style="background: #f8f9fa;">
                                <h4>Lender Decision</h4>
                                <?php if ($app['status'] === 'APPROVED_BY_ADMIN' || $app['status'] === 'REJECTED_BY_ADMIN'): ?>
                                    <div class="alert alert-info">
                                        <strong>Status:</strong> <?= h($app['status']); ?>
                                        <?php if ($app['status'] === 'REJECTED_BY_ADMIN' && !empty($app['admin_notes'])): ?>
                                            <br><strong>Reason:</strong> <?= h($app['admin_notes']); ?>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning">
                                        <strong>Awaiting Admin Approval</strong> - Your application has been approved by the lender and is pending final admin review.
                                    </div>
                                <?php endif; ?>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <strong>Status:</strong>
                                            <span class="badge bg-<?= $app['lender_decision'] === 'APPROVE' ? 'success' : ($app['lender_decision'] === 'REJECT' ? 'danger' : 'warning'); ?>">
                                                <?= $app['lender_decision'] === 'APPROVE' ? 'APPROVED' : ($app['lender_decision'] === 'REJECT' ? 'REJECTED' : 'NEED MORE DOCS'); ?>
                                            </span>
                                        </div>
                                        <?php if ($app['lender_decision'] === 'APPROVE' && $app['sanction_amount']): ?>
                                            <div class="mb-2"><strong>Sanctioned Amount:</strong> ₹<?= number_format((float)$app['sanction_amount'], 2); ?></div>
                                            <?php if ($app['sanction_roi']): ?>
                                                <div class="mb-2"><strong>Sanctioned ROI:</strong> <?= number_format((float)$app['sanction_roi'], 2); ?>%</div>
                                            <?php endif; ?>
                                            <?php if ($app['sanction_tenure']): ?>
                                                <div class="mb-2"><strong>Sanctioned Tenure:</strong> <?= (int)$app['sanction_tenure']; ?> months</div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ($app['lender_decision'] === 'NEED_MORE_DOCS'): ?>
                                            <div class="mb-2">
                                                <strong>Action Required:</strong> Please upload the requested documents.
                                                <?php
                                                // Show rejected documents
                                                $stmtRejected = DB::query(
                                                    'SELECT doc_type FROM documents WHERE loan_application_id = :app_id AND status = "REJECTED"',
                                                    ['app_id' => (int)$app['id']]
                                                );
                                                $rejected = $stmtRejected->fetchAll();
                                                if (!empty($rejected)):
                                                ?>
                                                    <br><small class="text-danger">Rejected documents: <?= implode(', ', array_column($rejected, 'doc_type')); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <?php if ($app['sanction_notes']): ?>
                                            <div class="mb-2"><strong>Lender Notes:</strong> <?= h($app['sanction_notes']); ?></div>
                                        <?php endif; ?>
                                        <?php if ($app['decision_at']): ?>
                                            <div class="mb-2"><strong>Decision Date:</strong> <?= date('d M Y, h:i A', strtotime($app['decision_at'])); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-4">
                        <div class="info-item">
                            <span class="label" style="font-size: 13px; color: #6b7280; font-weight: 500;">KYC Status</span>
                            <span class="value">
                                <?php if ($kycStatus === 'VERIFIED'): ?>
                                    <span class="badge bg-success" style="font-size: 12px;">Verified</span>
                                <?php else: ?>
                                    <span class="badge bg-warning" style="font-size: 12px;"><?= h($kycStatus); ?></span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-item">
                            <span class="label" style="font-size: 13px; color: #6b7280; font-weight: 500;">Documents</span>
                            <span class="value" style="font-size: 16px; font-weight: 500; color: #111827;">
                                <?php if ($docCount > 0): ?>
                                    <?= $docApprovedCount; ?>/<?= $docCount; ?> approved
                                <?php else: ?>
                                    <span style="color: #9ca3af;">No documents</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-item">
                            <span class="label" style="font-size: 13px; color: #6b7280; font-weight: 500;">Agreement</span>
                            <span class="value">
                                <?php if ($agreementSigned === 1): ?>
                                    <span class="badge bg-success" style="font-size: 12px;">Signed</span>
                        <?php else: ?>
                                    <span class="badge bg-warning" style="font-size: 12px;">Pending</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3 pt-3" style="border-top: 1px solid #e5e7eb;">
                    <?php if ($status === 'DRAFT'): ?>
                        <a class="btn btn-primary" href="?module=loan_wizard&action=step&step=1&application_id=<?= (int)$app['id']; ?>" style="border-radius: 8px;">
                            <i class="fas fa-edit me-2"></i>Continue Application
                        </a>
                        <a class="btn btn-secondary" href="?module=loan_wizard&action=step&step=7&application_id=<?= (int)$app['id']; ?>" style="border-radius: 8px;">
                            <i class="fas fa-eye me-2"></i>Review
                        </a>
                        <form method="post" action="?module=loan&action=delete" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this draft application? This action cannot be undone.');">
                            <?= csrf_hidden_field(); ?>
                            <input type="hidden" name="application_id" value="<?= (int)$app['id']; ?>">
                            <button type="submit" class="btn btn-outline-danger" style="border-radius: 8px;">
                                <i class="fas fa-trash me-2"></i>Delete
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if ($status === 'ELIGIBLE' && $agreementSigned !== 1): ?>
                        <a class="btn btn-primary" href="?module=loan&action=esign&application_id=<?= (int)$app['id']; ?>" style="border-radius: 8px;">
                            <i class="fas fa-signature me-2"></i>E-sign Agreement
                        </a>
                    <?php endif; ?>
                    <?php if ($agreementSigned === 1 && $status === 'APPROVED'): ?>
                        <button type="button" class="btn btn-secondary" onclick="alert('This is a simulated API. Please enter data manually in the form below.'); document.getElementById('lenderForm<?= (int)$app['id']; ?>').style.display = 'block';" style="border-radius: 8px;">
                            <i class="fas fa-paper-plane me-2"></i>Send to Lender (Sim)
                        </button>
                    <?php endif; ?>
                </div>

                <?php if ($agreementSigned === 1): ?>
                    <div id="lenderForm<?= (int)$app['id']; ?>" style="display: none;" class="card mt-3">
                        <h4>Manual Lender Decision</h4>
                        <form method="post" action="?module=loan&action=lender_manual">
                            <?= csrf_hidden_field(); ?>
                            <input type="hidden" name="application_id" value="<?= (int)$app['id']; ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="lender_ref<?= (int)$app['id']; ?>" class="form-label">Lender Reference ID</label>
                                    <input type="text" id="lender_ref<?= (int)$app['id']; ?>" name="lender_reference" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="decision<?= (int)$app['id']; ?>" class="form-label">Decision</label>
                                    <select id="decision<?= (int)$app['id']; ?>" name="decision" class="form-control" required>
                                        <option value="APPROVED">APPROVED</option>
                                        <option value="REJECTED">REJECTED</option>
                                        <option value="NEED_MORE_DOCS">NEED_MORE_DOCS</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="sanctioned<?= (int)$app['id']; ?>" class="form-label">Sanctioned Amount</label>
                                    <input type="number" step="0.01" id="sanctioned<?= (int)$app['id']; ?>" name="sanctioned_amount" class="form-control" value="<?= h((string)($app['eligible_amount'] ?? $app['requested_amount'])); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="roi_lender<?= (int)$app['id']; ?>" class="form-label">ROI (%)</label>
                                    <input type="number" step="0.01" id="roi_lender<?= (int)$app['id']; ?>" name="roi" class="form-control" value="<?= h((string)($app['default_roi'] ?? 18.0)); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="tenure_lender<?= (int)$app['id']; ?>" class="form-label">Tenure (months)</label>
                                    <input type="number" id="tenure_lender<?= (int)$app['id']; ?>" name="tenure" class="form-control" value="<?= h((string)($app['default_tenure_months'] ?? $app['requested_tenure'])); ?>" required>
                                </div>
                                <div class="col-12">
                                    <label for="remarks<?= (int)$app['id']; ?>" class="form-label">Remarks</label>
                                    <textarea id="remarks<?= (int)$app['id']; ?>" name="remarks" class="form-control"></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">Submit</button>
                                </div>
                            </div>
                        </form>
                    </div>
                        <?php endif; ?>
            </div>
            <?php endforeach; ?>
    <?php endif; ?>

    <style>
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        .info-item .label {
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        .info-item .value {
            font-weight: 500;
            font-size: 1rem;
        }
    </style>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

function loan_show_apply_form(): void
{
    $user = auth_user();
    $userId = (int) $user['id'];

    // Ensure KYC VERIFIED
    $stmtKyc = DB::query(
        'SELECT kyc_status FROM kyc_details WHERE user_id = :uid LIMIT 1',
        ['uid' => $userId]
    );
    $kyc = $stmtKyc->fetch();
    if (!$kyc || $kyc['kyc_status'] !== 'VERIFIED') {
        http_response_code(400);
        echo 'Please complete full KYC before applying for a loan.';
        return;
    }

    // Ensure AA data available
    $stmtAa = DB::query(
        'SELECT id FROM aa_derived_metrics WHERE user_id = :uid LIMIT 1',
        ['uid' => $userId]
    );
    if (!$stmtAa->fetch()) {
        http_response_code(400);
        echo 'Please link your bank via AA before applying for a loan.';
        return;
    }

    // List active products
    $stmtProducts = DB::query(
        'SELECT lp.*, per.min_cibil, per.max_foir
         FROM loan_products lp
         LEFT JOIN product_eligibility_rules per ON per.product_id = lp.id
         WHERE lp.status = "ACTIVE"
         ORDER BY lp.name ASC'
    );
    $products = $stmtProducts->fetchAll() ?: [];

    $pageTitle = 'Apply for Loan';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <main>
        <h1>Apply for a Loan</h1>
        <form method="post" action="?module=loan&action=apply_submit">
            <?= csrf_hidden_field(); ?>

            <div>
                <label for="product_id">Loan Product</label>
                <select name="product_id" id="product_id" required>
                    <option value="">Select product</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id']; ?>">
                            <?= h($p['name']); ?> (₹<?= h($p['min_amount']); ?> - ₹<?= h($p['max_amount']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="amount">Requested amount</label>
                <input type="number" step="0.01" name="amount" id="amount" required>
            </div>

            <div>
                <label for="tenure">Requested tenure (months)</label>
                <input type="number" name="tenure" id="tenure" required>
            </div>

            <button type="submit" class="btn btn-primary">Submit application</button>
        </form>
    </main>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

function loan_handle_apply_submit(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=loan&action=apply');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];

    $productId = (int) ($_POST['product_id'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);
    $tenure = (int) ($_POST['tenure'] ?? 0);

    if ($productId <= 0 || $amount <= 0 || $tenure <= 0) {
        http_response_code(400);
        echo 'All fields are required.';
        return;
    }

    // Create DRAFT application
    DB::query(
        'INSERT INTO loan_applications
         (user_id, product_id, requested_amount, requested_tenure, status)
         VALUES
         (:user_id, :product_id, :requested_amount, :requested_tenure, :status)',
        [
            'user_id' => $userId,
            'product_id' => $productId,
            'requested_amount' => $amount,
            'requested_tenure' => $tenure,
            'status' => 'DRAFT',
        ]
    );

    $applicationId = (int) DB::getConnection()->lastInsertId();

    // Run eligibility engine
    $eval = run_eligibility($applicationId);

    $evaluationStatus = $eval['status'] === 'ELIGIBLE' ? 'ELIGIBLE' : 'REJECTED';

    DB::query(
        'INSERT INTO eligibility_evaluations
         (user_id, loan_application_id, product_id, cibil_score, aa_income, aa_emi, foir, risk_band, eligible_amount, min_roi, max_roi, max_tenure, evaluation_status)
         SELECT :user_id, :loan_application_id, :product_id_insert, :cibil_score, :aa_income, :aa_emi, :foir, :risk_band,
                :eligible_amount, lp.min_roi, lp.max_roi, lp.max_tenure, :evaluation_status
         FROM loan_products lp
         WHERE lp.id = :product_id_where',
        [
            'user_id' => $userId,
            'loan_application_id' => $applicationId,
            'product_id_insert' => $productId,
            'product_id_where' => $productId,
            'cibil_score' => $eval['cibil_score'],
            'aa_income' => $eval['aa_income'],
            'aa_emi' => $eval['aa_emi'],
            'foir' => $eval['foir'],
            'risk_band' => $eval['risk_band'],
            'eligible_amount' => $eval['eligible_amount'],
            'evaluation_status' => $evaluationStatus,
        ]
    );

    // Update application with final status + defaults if eligible
    if ($eval['status'] === 'ELIGIBLE') {
        DB::query(
            'UPDATE loan_applications
             SET status = :status,
                 eligible_amount = :eligible_amount,
                 default_roi = :default_roi,
                 default_tenure_months = :default_tenure
             WHERE id = :id',
            [
                'status' => 'ELIGIBLE',
                'eligible_amount' => $eval['eligible_amount'],
                'default_roi' => $eval['default_roi'],
                'default_tenure' => $eval['default_tenure'],
                'id' => $applicationId,
            ]
        );
    } else {
        DB::query(
            'UPDATE loan_applications
             SET status = :status
             WHERE id = :id',
            [
                'status' => 'REJECTED',
                'id' => $applicationId,
            ]
        );
    }

    $pageTitle = 'Eligibility Result';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <main>
        <h1>Eligibility Result</h1>
        <p>Status: <strong><?= h($eval['status']); ?></strong></p>
        <p><?= h($eval['message']); ?></p>
        <ul>
            <li>CIBIL score: <strong><?= (int) $eval['cibil_score']; ?></strong> (<?= h($eval['risk_band']); ?>)</li>
            <li>AA income (avg monthly): <strong><?= h(number_format($eval['aa_income'], 2)); ?></strong></li>
            <li>Existing EMIs: <strong><?= h(number_format($eval['aa_emi'], 2)); ?></strong></li>
            <li>FOIR: <strong><?= h(number_format($eval['foir'] * 100, 2)); ?>%</strong></li>
            <li>Eligible amount: <strong><?= h(number_format($eval['eligible_amount'], 2)); ?></strong></li>
            <li>Default ROI: <strong><?= h(number_format($eval['default_roi'], 2)); ?>%</strong></li>
            <li>Default tenure: <strong><?= (int) $eval['default_tenure']; ?> months</strong></li>
        </ul>
        <p><a href="?module=loan&action=index">Back to my applications</a></p>
    </main>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Customer: show sanction letter + agreement and OTP form.
 */
function loan_show_esign(): void
{
    $user = auth_user();
    $userId = (int) $user['id'];
    $applicationId = isset($_GET['application_id']) ? (int) $_GET['application_id'] : 0;

    if ($applicationId <= 0) {
        http_response_code(400);
        echo 'Invalid application ID.';
        return;
    }

    $stmt = DB::query(
        'SELECT la.*
         FROM loan_applications la
         WHERE la.id = :id AND la.user_id = :uid
         LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    $app = $stmt->fetch();
    if (!$app) {
        http_response_code(404);
        echo 'Application not found.';
        return;
    }

    if ((int)$app['agreement_signed'] === 1) {
        echo 'Agreement already signed.';
        return;
    }

    $pageTitle = 'E-sign Agreement';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <main>
        <h1>E-sign Agreement for Application #<?= (int)$app['id']; ?></h1>
        <section>
            <h2>Sanction Letter</h2>
            <p>Eligible amount: <strong><?= h((string)($app['eligible_amount'] ?? $app['requested_amount'])); ?></strong></p>
            <p>Default ROI: <strong><?= h((string)($app['default_roi'] ?? 'N/A')); ?>%</strong></p>
            <p>Default Tenure: <strong><?= h((string)($app['default_tenure_months'] ?? $app['requested_tenure'])); ?> months</strong></p>
        </section>

        <section>
            <h2>Agreement</h2>
            <p>By proceeding, you agree to the terms and conditions of the loan, including repayment obligations and applicable interest rates.</p>
        </section>

        <section>
            <h2>OTP Verification</h2>
            <form method="post" action="?module=loan&action=esign_send_otp&application_id=<?= (int)$app['id']; ?>">
                <?= csrf_hidden_field(); ?>
                <button type="submit" class="btn btn-primary">Send OTP</button>
            </form>

            <form method="post" action="?module=loan&action=esign_verify&application_id=<?= (int)$app['id']; ?>" style="margin-top:12px;">
                <?= csrf_hidden_field(); ?>
                <label for="otp">Enter OTP</label>
                <input type="text" name="otp" id="otp" required>
                <button type="submit">Verify & Sign</button>
            </form>
        </section>
    </main>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Send OTP for e-sign (stores hash in otps table).
 */
function loan_esign_send_otp(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=loan&action=index');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];
    $applicationId = isset($_GET['application_id']) ? (int) $_GET['application_id'] : 0;

    $stmt = DB::query(
        'SELECT id FROM loan_applications WHERE id = :id AND user_id = :uid LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo 'Application not found.';
        return;
    }

    $otp = (string) random_int(100000, 999999);
    $otpHash = password_hash($otp, PASSWORD_DEFAULT);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    DB::query(
        'INSERT INTO otps (user_id, mobile, otp_hash, expires_at, verified, created_at)
         SELECT :user_id_insert, u.mobile, :otp_hash, :expires_at, 0, NOW()
         FROM users u
         WHERE u.id = :user_id_where',
        [
            'user_id_insert' => $userId,
            'user_id_where' => $userId,
            'otp_hash' => $otpHash,
            'expires_at' => $expiresAt,
        ]
    );

    // Mock send: display OTP for MVP (would be SMS/Email in production)
    $pageTitle = 'OTP Sent';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <main>
        <h1>OTP Sent</h1>
        <p>Your OTP (for demo): <strong><?= h($otp); ?></strong></p>
        <p><a href="?module=loan&action=esign&application_id=<?= (int)$applicationId; ?>">Back to E-sign</a></p>
    </main>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Verify OTP and mark agreement_signed = 1.
 */
function loan_esign_verify(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=loan&action=index');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];
    $applicationId = isset($_GET['application_id']) ? (int) $_GET['application_id'] : 0;
    $otpInput = trim((string)($_POST['otp'] ?? ''));

    if ($otpInput === '') {
        http_response_code(400);
        echo 'OTP is required.';
        return;
    }

    $stmtOtp = DB::query(
        'SELECT id, otp_hash, expires_at, verified
         FROM otps
         WHERE user_id = :uid
         ORDER BY id DESC
         LIMIT 1',
        ['uid' => $userId]
    );
    $otpRow = $stmtOtp->fetch();
    if (!$otpRow) {
        http_response_code(400);
        echo 'No OTP found. Please request again.';
        return;
    }

    if ((int)$otpRow['verified'] === 1) {
        http_response_code(400);
        echo 'OTP already used. Please request a new one.';
        return;
    }

    if (strtotime((string)$otpRow['expires_at']) < time()) {
        http_response_code(400);
        echo 'OTP expired. Please request a new one.';
        return;
    }

    if (!password_verify($otpInput, (string)$otpRow['otp_hash'])) {
        http_response_code(400);
        echo 'Invalid OTP.';
        return;
    }

    // Mark OTP as used
    DB::query('UPDATE otps SET verified = 1 WHERE id = :id', ['id' => (int)$otpRow['id']]);

    // Mark agreement signed
    DB::query(
        'UPDATE loan_applications
         SET agreement_signed = 1
         WHERE id = :id AND user_id = :uid',
        ['id' => $applicationId, 'uid' => $userId]
    );

    $pageTitle = 'Agreement Signed';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <main>
        <h1>Agreement Signed</h1>
        <p>Agreement has been signed successfully for application #<?= (int)$applicationId; ?>.</p>
        <p><a href="?module=loan&action=index">Back to my applications</a></p>
    </main>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Handle manual lender decision form submission.
 */
function loan_handle_lender_manual(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=loan&action=index');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $decision = strtoupper(trim($_POST['decision'] ?? 'APPROVED'));
    $lenderRef = trim($_POST['lender_reference'] ?? '');
    $sanctionedAmount = (float) ($_POST['sanctioned_amount'] ?? 0);
    $roi = (float) ($_POST['roi'] ?? 0);
    $tenure = (int) ($_POST['tenure'] ?? 0);
    $remarks = trim($_POST['remarks'] ?? '');

    if ($applicationId <= 0 || $lenderRef === '') {
        http_response_code(400);
        echo 'Application ID and lender reference are required.';
        exit;
    }

    $stmtApp = DB::query('SELECT * FROM loan_applications WHERE id = :id LIMIT 1', ['id' => $applicationId]);
    $app = $stmtApp->fetch();
    if (!$app) {
        http_response_code(404);
        echo 'Application not found.';
        exit;
    }

    if ((int)$app['user_id'] !== (int)$user['id'] && $user['role'] !== 'ADMIN' && $user['role'] !== 'LENDER') {
        http_response_code(403);
        echo 'Forbidden.';
        exit;
    }

    if ($decision === 'APPROVED') {
        DB::query(
            'UPDATE loan_applications SET status = :status, eligible_amount = :amount, default_roi = :roi, default_tenure_months = :tenure WHERE id = :id',
            [
                'status' => 'APPROVED',
                'amount' => $sanctionedAmount,
                'roi' => $roi,
                'tenure' => $tenure,
                'id' => $applicationId,
            ]
        );
    } elseif ($decision === 'REJECTED') {
        DB::query('UPDATE loan_applications SET status = :status WHERE id = :id', [
            'status' => 'REJECTED',
            'id' => $applicationId,
        ]);
    }

    header('Location: ?module=loan&action=index');
    exit;
}

/**
 * Delete a draft application.
 */
function loan_delete_application(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo 'Method not allowed.';
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];
    $applicationId = (int) ($_POST['application_id'] ?? 0);

    if ($applicationId <= 0) {
        http_response_code(400);
        echo 'Invalid application ID.';
        exit;
    }

    // Verify application belongs to user and is DRAFT
    $stmt = DB::query(
        'SELECT status FROM loan_applications WHERE id = :id AND user_id = :uid LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    $app = $stmt->fetch();

    if (!$app) {
        http_response_code(404);
        echo 'Application not found.';
        exit;
    }

    if ($app['status'] !== 'DRAFT') {
        $_SESSION['flash_error'] = 'Only draft applications can be deleted.';
        header('Location: ?module=loan&action=index');
        exit;
    }

    // Delete related data first (documents, lender cases, etc.)
    try {
        DB::query('DELETE FROM documents WHERE loan_application_id = :id', ['id' => $applicationId]);
        DB::query('DELETE FROM lender_cases WHERE loan_application_id = :id', ['id' => $applicationId]);
        DB::query('DELETE FROM eligibility_evaluations WHERE loan_application_id = :id', ['id' => $applicationId]);
        DB::query('DELETE FROM video_kyc WHERE loan_application_id = :id', ['id' => $applicationId]);
        
        // Delete the application
        DB::query('DELETE FROM loan_applications WHERE id = :id AND user_id = :uid', ['id' => $applicationId, 'uid' => $userId]);
        
        $_SESSION['flash_success'] = 'Draft application deleted successfully.';
    } catch (Exception $e) {
        $_SESSION['flash_error'] = 'Failed to delete application: ' . $e->getMessage();
    }

    header('Location: ?module=loan&action=index');
    exit;
}

