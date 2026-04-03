<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/db.php';
require_once BASE_PATH . '/lib/emi.php';
require_once BASE_PATH . '/lib/documents.php';

/**
 * Lender module controller - Underwriting & Sanction Flow.
 *
 * Routes:
 * - ?module=lender&action=index                    : Lender dashboard with filters
 * - ?module=lender&action=view&application_id={id} : Detailed underwriting view
 * - ?module=lender&action=verify_doc               : Verify/reject document
 * - ?module=lender&action=decide                   : Submit lender decision
 * - ?module=lender&action=disburse_form            : Disbursement form
 * - ?module=lender&action=disburse_submit          : Process disbursement
 */
function lender_handle(string $action): void
{
    require_role(['LENDER', 'ADMIN']);

    switch ($action) {
        case 'index':
            lender_dashboard();
            break;

        case 'view':
            lender_view_application();
            break;

        case 'verify_doc':
            lender_verify_document();
            break;

        case 'decide':
            lender_submit_decision();
            break;

        case 'disburse_form':
            lender_disburse_form();
            break;

        case 'disburse_submit':
            lender_disburse_submit();
            break;

        default:
            lender_dashboard();
            break;
    }
}

/**
 * Lender dashboard with filters/tabs.
 */
function lender_dashboard(): void
{
    $user = auth_user();
    $lenderUserId = (int) $user['id'];
    
    $filter = $_GET['filter'] ?? 'new'; // new, in_review, approved, rejected
    
    // Check if required tables exist
    try {
        DB::query('SELECT 1 FROM loan_applications LIMIT 1');
    } catch (Exception $e) {
        $pageTitle = 'Lender Dashboard - Error';
        include VIEW_PATH . '/layout/header.php';
        ?>
        <div class="card">
            <div class="alert alert-danger">
                <h3>Database Error</h3>
                <p>Unable to connect to database or tables not found.</p>
                <p><strong>Error:</strong> <?= h($e->getMessage()); ?></p>
            </div>
        </div>
        <?php
        include VIEW_PATH . '/layout/footer.php';
        return;
    }
    
    // Build query based on filter
    $statusFilter = match($filter) {
        'new' => ['SUBMITTED', 'IN_REVIEW'],
        'in_review' => ['IN_REVIEW'],
        'approved' => ['APPROVED'],
        'rejected' => ['REJECTED'],
        default => ['SUBMITTED', 'IN_REVIEW']
    };
    
    // Build placeholders and params
    $placeholders = [];
    $params = [];
    foreach ($statusFilter as $i => $status) {
        $key = 'status' . $i;
        $placeholders[] = ':' . $key;
        $params[$key] = $status;
    }
    $placeholdersStr = implode(',', $placeholders);
    
    try {
    $cases = DB::query(
            "SELECT la.id,
                la.user_id,
                la.requested_amount,
                la.requested_tenure,
                la.status,
                    la.eligible_amount,
                la.created_at,
                u.name AS user_name,
                u.email,
                u.mobile,
                kd.kyc_status,
                    kd.ckyc_id,
                    aa.avg_monthly_income,
                    aa.primary_bank,
                    cr.score AS cibil_score,
                (SELECT COUNT(*) FROM documents d WHERE d.loan_application_id = la.id) AS doc_count,
                    (SELECT COUNT(*) FROM documents d WHERE d.loan_application_id = la.id AND d.status = 'APPROVED') AS doc_approved,
                    (SELECT COUNT(*) FROM documents d WHERE d.loan_application_id = la.id AND d.status = 'REJECTED') AS doc_rejected,
                    lc.verification_status,
                    lc.decision,
                    lc.sanction_amount,
                    ee.risk_band,
                    ee.foir
         FROM loan_applications la
         JOIN users u ON u.id = la.user_id
         LEFT JOIN kyc_details kd ON kd.user_id = la.user_id
             LEFT JOIN aa_derived_metrics aa ON aa.user_id = la.user_id
             LEFT JOIN cibil_reports cr ON cr.user_id = la.user_id
             LEFT JOIN lender_cases lc ON lc.loan_application_id = la.id
             LEFT JOIN eligibility_evaluations ee ON ee.loan_application_id = la.id
             WHERE la.status IN ($placeholdersStr)
             ORDER BY la.created_at DESC",
            $params
    )->fetchAll() ?: [];
    } catch (Exception $e) {
        // If tables don't exist yet, show empty list
        $cases = [];
        error_log('Lender dashboard query error: ' . $e->getMessage());
    }

    $pageTitle = 'Lender Dashboard';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="card">
        <div class="section-header">
            <h1>Lender Dashboard</h1>
            <p class="muted">Review and underwrite loan applications</p>
        </div>

        <div class="card card-table">
        <table>
            <thead>
            <tr>
                    <th>App ID</th>
                    <th>Borrower</th>
                    <th>Requested</th>
                    <th>System Eligible</th>
                    <th>Status Badges</th>
                    <th>Submitted</th>
                    <th>Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($cases as $c): ?>
                <?php
                    $kycStatus = $c['kyc_status'] ?? 'PENDING';
                    $kycOk = $kycStatus === 'VERIFIED';
                    $aaOk = !empty($c['avg_monthly_income']);
                    $cibilOk = !empty($c['cibil_score']);
                    $docsOk = (int)$c['doc_approved'] > 0;
                    $docRejected = (int)$c['doc_rejected'] > 0;
                ?>
                <tr>
                        <td>#<?= (int)$c['id']; ?></td>
                    <td>
                            <strong><?= h($c['user_name']); ?></strong><br>
                            <small class="muted"><?= h($c['email']); ?></small>
                        </td>
                        <td>
                            ₹<?= number_format((float)$c['requested_amount'], 2); ?><br>
                            <small><?= (int)$c['requested_tenure']; ?> months</small>
                        </td>
                        <td>
                            <?php if ($c['eligible_amount']): ?>
                                ₹<?= number_format((float)$c['eligible_amount'], 2); ?>
                                <?php if ($c['risk_band']): ?>
                                    <br><span class="badge bg-<?= $c['risk_band'] === 'LOW' ? 'success' : ($c['risk_band'] === 'MEDIUM' ? 'warning' : 'danger'); ?>">
                                        <?= h($c['risk_band']); ?>
                                    </span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-1" style="flex-wrap: wrap;">
                                <span class="badge bg-<?= $kycOk ? 'success' : 'secondary'; ?>" title="KYC">KYC <?= $kycOk ? '✓' : '○'; ?></span>
                                <span class="badge bg-<?= $aaOk ? 'success' : 'secondary'; ?>" title="Bank/AA">AA <?= $aaOk ? '✓' : '○'; ?></span>
                                <span class="badge bg-<?= $cibilOk ? 'success' : 'secondary'; ?>" title="CIBIL">CIBIL <?= $cibilOk ? '✓' : '○'; ?></span>
                                <span class="badge bg-<?= $docsOk && !$docRejected ? 'success' : ($docRejected ? 'danger' : 'secondary'); ?>" title="Documents">
                                    Docs <?= $docsOk && !$docRejected ? '✓' : ($docRejected ? '✗' : '○'); ?>
                                </span>
                            </div>
                    </td>
                        <td><?= date('d M Y', strtotime($c['created_at'])); ?></td>
                        <td>
                            <a href="?module=lender&action=view&application_id=<?= (int)$c['id']; ?>" 
                               class="btn btn-primary btn-sm">View & Underwrite</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($cases)): ?>
                    <tr><td colspan="7" class="muted text-center">No applications found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Detailed underwriting view for an application.
 */
function lender_view_application(): void
{
    $applicationId = (int) ($_GET['application_id'] ?? 0);
    if ($applicationId <= 0) {
        http_response_code(400);
        echo 'Invalid application ID.';
        return;
    }

    $user = auth_user();
    $lenderUserId = (int) $user['id'];

    // Load application
    $stmt = DB::query(
        'SELECT la.*, u.name AS user_name, u.email, u.mobile
         FROM loan_applications la
         JOIN users u ON u.id = la.user_id
         WHERE la.id = :id LIMIT 1',
        ['id' => $applicationId]
    );
    $app = $stmt->fetch();
    if (!$app) {
        http_response_code(404);
        echo 'Application not found.';
        return;
    }

    $userId = (int) $app['user_id'];

    // Ensure lender_case exists
    $stmtCase = DB::query(
        'SELECT * FROM lender_cases WHERE loan_application_id = :id LIMIT 1',
        ['id' => $applicationId]
    );
    $lenderCase = $stmtCase->fetch();
    if (!$lenderCase) {
        DB::query(
            'INSERT INTO lender_cases (loan_application_id, lender_user_id, verification_status)
             VALUES (:app_id, :lender_id, "PENDING")',
            ['app_id' => $applicationId, 'lender_id' => $lenderUserId]
        );
        $lenderCase = [
            'id' => (int) DB::getConnection()->lastInsertId(),
            'verification_status' => 'PENDING',
            'kyc_remarks' => null,
            'credit_remarks' => null,
            'sanction_amount' => null,
            'sanction_roi' => null,
            'sanction_tenure' => null,
            'sanction_notes' => null,
            'decision' => null,
        ];
    }

    // Load customer data
    $stmtCustomer = DB::query('SELECT * FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $customer = $stmtCustomer->fetch() ?: [];

    // Load KYC
    $stmtKyc = DB::query('SELECT * FROM kyc_details WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $kyc = $stmtKyc->fetch() ?: [];
    $stmtKycBasic = DB::query('SELECT * FROM kyc_basic WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $kycBasic = $stmtKycBasic->fetch() ?: [];

    // Load AA
    $stmtAa = DB::query('SELECT * FROM aa_derived_metrics WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $aa = $stmtAa->fetch() ?: [];

    // Load CIBIL
    $stmtCibil = DB::query(
        'SELECT * FROM cibil_reports WHERE user_id = :uid ORDER BY fetched_at DESC LIMIT 1',
        ['uid' => $userId]
    );
    $cibil = $stmtCibil->fetch() ?: [];

    // Load documents
    $stmtDocs = DB::query(
        'SELECT * FROM documents WHERE loan_application_id = :app_id ORDER BY uploaded_at DESC',
        ['app_id' => $applicationId]
    );
    $documents = $stmtDocs->fetchAll() ?: [];

    // Load eligibility
    $stmtElig = DB::query(
        'SELECT * FROM eligibility_evaluations WHERE loan_application_id = :app_id ORDER BY created_at DESC LIMIT 1',
        ['app_id' => $applicationId]
    );
    $eligibility = $stmtElig->fetch() ?: [];

    $pageTitle = 'Underwriting - Application #' . $applicationId;
    include VIEW_PATH . '/layout/header.php';
    include VIEW_PATH . '/lender/view_application.php';
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Verify/reject a document.
 */
function lender_verify_document(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=lender&action=index');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $docId = (int) ($_POST['doc_id'] ?? 0);
    $status = strtoupper(trim($_POST['status'] ?? ''));
    $remarks = trim($_POST['remarks'] ?? '');
    $applicationId = (int) ($_POST['application_id'] ?? 0);

    if ($docId <= 0 || !in_array($status, ['APPROVED', 'REJECTED', 'PENDING'], true)) {
        $_SESSION['flash_error'] = 'Invalid document ID or status.';
        header('Location: ?module=lender&action=view&application_id=' . $applicationId);
        exit;
    }

    DB::query(
        'UPDATE documents SET status = :status, remarks = :remarks WHERE id = :id',
        ['status' => $status, 'remarks' => $remarks ?: null, 'id' => $docId]
    );

    // Log audit
    $stmtCase = DB::query(
        'SELECT id FROM lender_cases WHERE loan_application_id = :app_id LIMIT 1',
        ['app_id' => $applicationId]
    );
    $case = $stmtCase->fetch();
    if ($case) {
        $user = auth_user();
        DB::query(
            'INSERT INTO lender_audit_logs (lender_case_id, lender_user_id, action, field_name, new_value, notes)
             VALUES (:case_id, :lender_id, "DOCUMENT_VERIFIED", "status", :status, :notes)',
            [
                'case_id' => (int)$case['id'],
                'lender_id' => (int)$user['id'],
                'status' => $status,
                'notes' => 'Document ID: ' . $docId . ($remarks ? ' - ' . $remarks : '')
            ]
        );
    }

    $_SESSION['flash_success'] = 'Document status updated.';
    header('Location: ?module=lender&action=view&application_id=' . $applicationId . '#docs-section');
    exit;
}

/**
 * Submit lender decision and sanction.
 */
function lender_submit_decision(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=lender&action=index');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $lenderUserId = (int) $user['id'];
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $decision = strtoupper(trim($_POST['decision'] ?? ''));
    $verificationConfirmed = isset($_POST['verification_confirmed']) && $_POST['verification_confirmed'] === '1';

    if ($applicationId <= 0 || !in_array($decision, ['APPROVE', 'REJECT', 'NEED_MORE_DOCS'], true)) {
        $_SESSION['flash_error'] = 'Invalid application ID or decision.';
        header('Location: ?module=lender&action=view&application_id=' . $applicationId);
        exit;
    }

    if (!$verificationConfirmed) {
        $_SESSION['flash_error'] = 'Please confirm that all verifications are complete.';
        header('Location: ?module=lender&action=view&application_id=' . $applicationId);
        exit;
    }

    // Get or create lender_case
    $stmtCase = DB::query(
        'SELECT * FROM lender_cases WHERE loan_application_id = :id LIMIT 1',
        ['id' => $applicationId]
    );
    $lenderCase = $stmtCase->fetch();
    
    $sanctionAmount = null;
    $sanctionRoi = null;
    $sanctionTenure = null;
    $firstEmiDate = null;
    
    if ($decision === 'APPROVE') {
        $sanctionAmount = (float) ($_POST['sanction_amount'] ?? 0);
        $sanctionRoi = (float) ($_POST['sanction_roi'] ?? 0);
        $sanctionTenure = (int) ($_POST['sanction_tenure'] ?? 0);
        $firstEmiDate = trim($_POST['first_emi_date'] ?? '');

        if ($sanctionAmount <= 0 || $sanctionRoi <= 0 || $sanctionTenure <= 0 || $firstEmiDate === '') {
            $_SESSION['flash_error'] = 'All sanction fields are required for approval.';
            header('Location: ?module=lender&action=view&application_id=' . $applicationId);
            exit;
        }

        // Check if sanction amount exceeds eligible amount
        $stmtApp = DB::query('SELECT eligible_amount FROM loan_applications WHERE id = :id LIMIT 1', ['id' => $applicationId]);
        $app = $stmtApp->fetch();
        if ($app && $app['eligible_amount'] && $sanctionAmount > (float)$app['eligible_amount']) {
            // Warning but allow (lender override)
        }
    }

    $internalScore = trim($_POST['internal_score'] ?? '');
    $sanctionNotes = trim($_POST['sanction_notes'] ?? '');
    $kycRemarks = trim($_POST['kyc_remarks'] ?? '');
    $creditRemarks = trim($_POST['credit_remarks'] ?? '');

    $verificationStatus = $decision === 'APPROVE' ? 'VERIFIED' : ($decision === 'REJECT' ? 'REJECTED' : 'IN_PROGRESS');
    $appStatus = $decision === 'APPROVE' ? 'APPROVED' : ($decision === 'REJECT' ? 'REJECTED' : 'IN_REVIEW');

    if ($lenderCase) {
        DB::query(
            'UPDATE lender_cases SET
                lender_user_id = :lender_id,
                internal_score = :score,
                verification_status = :vstatus,
                sanction_amount = :samount,
                sanction_roi = :sroi,
                sanction_tenure = :stenure,
                sanction_notes = :snotes,
                kyc_remarks = :kyc_remarks,
                credit_remarks = :credit_remarks,
                decision = :decision,
                decision_at = NOW(),
                updated_at = NOW()
             WHERE id = :id',
            [
                'lender_id' => $lenderUserId,
                'score' => $internalScore ?: null,
                'vstatus' => $verificationStatus,
                'samount' => $sanctionAmount,
                'sroi' => $sanctionRoi,
                'stenure' => $sanctionTenure,
                'snotes' => $sanctionNotes ?: null,
                'kyc_remarks' => $kycRemarks ?: null,
                'credit_remarks' => $creditRemarks ?: null,
                'decision' => $decision,
                'id' => (int)$lenderCase['id']
            ]
        );
        $caseId = (int)$lenderCase['id'];
    } else {
        DB::query(
            'INSERT INTO lender_cases (
                loan_application_id, lender_user_id, internal_score, verification_status,
                sanction_amount, sanction_roi, sanction_tenure, sanction_notes,
                kyc_remarks, credit_remarks, decision, decision_at
            ) VALUES (
                :app_id, :lender_id, :score, :vstatus,
                :samount, :sroi, :stenure, :snotes,
                :kyc_remarks, :credit_remarks, :decision, NOW()
            )',
            [
                'app_id' => $applicationId,
                'lender_id' => $lenderUserId,
                'score' => $internalScore ?: null,
                'vstatus' => $verificationStatus,
                'samount' => $sanctionAmount,
                'sroi' => $sanctionRoi,
                'stenure' => $sanctionTenure,
                'snotes' => $sanctionNotes ?: null,
                'kyc_remarks' => $kycRemarks ?: null,
                'credit_remarks' => $creditRemarks ?: null,
                'decision' => $decision
            ]
        );
        $caseId = (int) DB::getConnection()->lastInsertId();
    }

    // Update loan_application
    if ($decision === 'APPROVE') {
        DB::query(
            'UPDATE loan_applications SET
                status = :status,
                eligible_amount = :amount,
                default_roi = :roi,
                default_tenure_months = :tenure
             WHERE id = :id',
            [
                'status' => $appStatus,
                'amount' => $sanctionAmount,
                'roi' => $sanctionRoi,
                'tenure' => $sanctionTenure,
                'id' => $applicationId
            ]
        );
    } else {
        DB::query(
            'UPDATE loan_applications SET status = :status WHERE id = :id',
            ['status' => $appStatus, 'id' => $applicationId]
        );
    }

    // Audit log
    DB::query(
        'INSERT INTO lender_audit_logs (lender_case_id, lender_user_id, action, field_name, new_value, notes)
         VALUES (:case_id, :lender_id, "DECISION_SUBMITTED", "decision", :decision, :notes)',
        [
            'case_id' => $caseId,
            'lender_id' => $lenderUserId,
            'decision' => $decision,
            'notes' => $sanctionNotes ?: 'Decision: ' . $decision
        ]
    );

    $_SESSION['flash_success'] = 'Decision submitted successfully for Application #' . $applicationId . '.';
    header('Location: ?module=lender&action=index');
    exit;
}

/**
 * Show disbursement form for an application (requires agreement_signed).
 */
function lender_disburse_form(): void
{
    $applicationId = isset($_GET['application_id']) ? (int) $_GET['application_id'] : 0;
    if ($applicationId <= 0) {
        http_response_code(400);
        echo 'Invalid application ID.';
        return;
    }

    $stmt = DB::query(
        'SELECT la.*, u.name AS user_name, u.email AS user_email, u.mobile AS user_mobile,
                lc.sanction_amount, lc.sanction_roi, lc.sanction_tenure
         FROM loan_applications la
         JOIN users u ON la.user_id = u.id
         LEFT JOIN lender_cases lc ON lc.loan_application_id = la.id
         WHERE la.id = :id
         LIMIT 1',
        ['id' => $applicationId]
    );
    $app = $stmt->fetch();
    if (!$app) {
        http_response_code(404);
        echo 'Application not found.';
        return;
    }

    if ((int)$app['agreement_signed'] !== 1) {
        http_response_code(400);
        echo 'Agreement not signed. Cannot disburse.';
        return;
    }

    // Use sanction values or defaults
    $principal = $app['sanction_amount'] ?? $app['eligible_amount'] ?? $app['requested_amount'];
    $roi = $app['sanction_roi'] ?? $app['default_roi'] ?? 18.0;
    $tenure = $app['sanction_tenure'] ?? $app['default_tenure_months'] ?? $app['requested_tenure'];

    $pageTitle = 'Disburse Loan';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="card">
        <div class="section-header">
            <h1>Disburse Application #<?= (int)$app['id']; ?></h1>
        </div>
        <p class="muted">Customer: <?= h($app['user_name']); ?> (<?= h($app['user_email']); ?>, <?= h($app['user_mobile']); ?>)</p>
        <form class="stack" method="post" action="?module=lender&action=disburse_submit&application_id=<?= (int)$app['id']; ?>">
            <?= csrf_hidden_field(); ?>
            <div class="form-grid">
                <div>
                    <label for="principal" class="form-label">Principal</label>
                    <input type="number" step="0.01" id="principal" name="principal" value="<?= h((string)$principal); ?>" required>
                </div>
                <div>
                    <label for="roi" class="form-label">ROI (% annual)</label>
                    <input type="number" step="0.01" id="roi" name="roi" value="<?= h((string)$roi); ?>" required>
                </div>
                <div>
                    <label for="tenure" class="form-label">Tenure (months)</label>
                    <input type="number" id="tenure" name="tenure" value="<?= h((string)$tenure); ?>" required>
                </div>
                <div>
                    <label for="start_date" class="form-label">Start date</label>
                    <input type="date" id="start_date" name="start_date" value="<?= h(date('Y-m-d')); ?>" required>
                </div>
                <div>
                    <label for="to_account" class="form-label">Payout account</label>
                    <input type="text" id="to_account" name="to_account" required>
                </div>
                <div>
                    <label for="to_ifsc" class="form-label">IFSC</label>
                    <input type="text" id="to_ifsc" name="to_ifsc" required>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-primary">Disburse</button>
            </div>
        </form>
    </div>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Perform disbursement: create loan_account, disbursement record, EMI schedule.
 */
function lender_disburse_submit(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=lender&action=index');
        exit;
    }
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $applicationId = isset($_GET['application_id']) ? (int) $_GET['application_id'] : 0;
    if ($applicationId <= 0) {
        http_response_code(400);
        echo 'Invalid application ID.';
        return;
    }

    $stmt = DB::query(
        'SELECT * FROM loan_applications WHERE id = :id LIMIT 1',
        ['id' => $applicationId]
    );
    $app = $stmt->fetch();
    if (!$app) {
        http_response_code(404);
        echo 'Application not found.';
        return;
    }

    if ((int)$app['agreement_signed'] !== 1) {
        http_response_code(400);
        echo 'Agreement not signed. Cannot disburse.';
        return;
    }

    documents_require_mandatory_approved($applicationId);

    $principal = (float) ($_POST['principal'] ?? 0);
    $roi = (float) ($_POST['roi'] ?? 0);
    $tenure = (int) ($_POST['tenure'] ?? 0);
    $startDate = trim((string)($_POST['start_date'] ?? ''));
    $toAccount = trim((string)($_POST['to_account'] ?? ''));
    $toIfsc = trim((string)($_POST['to_ifsc'] ?? ''));

    if ($principal <= 0 || $roi <= 0 || $tenure <= 0 || $startDate === '' || $toAccount === '' || $toIfsc === '') {
        http_response_code(400);
        echo 'All fields are required and must be valid.';
        return;
    }

    // Create loan_account
    DB::query(
        'INSERT INTO loan_accounts (loan_application_id, user_id, principal, roi, tenure_months, start_date, end_date, status)
         VALUES (:loan_application_id, :user_id, :principal, :roi, :tenure_months, :start_date, :end_date, :status)',
        [
            'loan_application_id' => $applicationId,
            'user_id' => $app['user_id'],
            'principal' => $principal,
            'roi' => $roi,
            'tenure_months' => $tenure,
            'start_date' => $startDate,
            'end_date' => date('Y-m-d', strtotime($startDate . ' +' . $tenure . ' months')),
            'status' => 'ACTIVE',
        ]
    );

    $loanAccountId = (int) DB::getConnection()->lastInsertId();

    // Create disbursement with mocked UTR
    $utr = 'UTR' . strtoupper(bin2hex(random_bytes(4)));
    DB::query(
        'INSERT INTO disbursements (loan_account_id, amount, to_account, to_ifsc, utr, disbursed_at, status)
         VALUES (:loan_account_id, :amount, :to_account, :to_ifsc, :utr, NOW(), :status)',
        [
            'loan_account_id' => $loanAccountId,
            'amount' => $principal,
            'to_account' => $toAccount,
            'to_ifsc' => $toIfsc,
            'utr' => $utr,
            'status' => 'SUCCESS',
        ]
    );

    // Generate EMI schedule
    emi_generate_schedule($loanAccountId, $principal, $roi, $tenure, $startDate);

    // Update application status
    DB::query(
        'UPDATE loan_applications SET status = :status WHERE id = :id',
        ['status' => 'DISBURSED', 'id' => $applicationId]
    );

    $pageTitle = 'Disbursed';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="card">
        <h1>Disbursement Successful</h1>
        <p>Loan account #<?= (int)$loanAccountId; ?> created with UTR <?= h($utr); ?>.</p>
        <p><a class="btn btn-secondary" href="?module=lender&action=index">Back</a></p>
    </div>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}
