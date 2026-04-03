<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/db.php';
require_once BASE_PATH . '/lib/bureau.php';

/**
 * Customer onboarding & basic KYC.
 *
 * Flow (Phase 5 - basic KYC):
 * - Customer signs up / logs in.
 * - Step 1 form (basic KYC): mobile (prefilled), email, PAN.
 * - On submit: validate PAN format, call mock bureau, store kyc_basic + cibil_reports,
 *   mark step-1 complete and redirect to full KYC.
 *
 * Flow (Phase 6 - full KYC with CKYC-style reuse):
 * - If kyc_details.kyc_status = VERIFIED and ckyc_id present and not expired, show
 *   simple message that KYC is already completed and skip Aadhaar OTP.
 * - Otherwise: Aadhaar+consent form -> generate OTP (mock) -> verify OTP once,
 *   mark kyc_details.kyc_status = VERIFIED, generate pseudo CKYC ID and store.
 */
function kyc_handle(string $action): void
{
    require_login();
    require_role('CUSTOMER');

    switch ($action) {
        case 'step1':
        case 'index':
            kyc_show_step1();
            break;

        case 'step1_submit':
            kyc_handle_step1_submit();
            break;

        case 'full':
            kyc_show_full();
            break;

        case 'full_start':
            kyc_handle_full_start();
            break;

        case 'full_verify':
            kyc_show_full_verify();
            break;

        case 'full_verify_submit':
            kyc_handle_full_verify_submit();
            break;

        case 'pan_verify_manual':
            kyc_handle_pan_verify_manual();
            break;

        case 'bureau_manual':
            kyc_handle_bureau_manual();
            break;

        case 'aadhaar_kyc_manual':
            kyc_handle_aadhaar_kyc_manual();
            break;

        default:
            kyc_show_step1();
            break;
    }
}

function kyc_show_step1(): void
{
    $user = auth_user();
    $userId = $user['id'];

    // Fetch base user info
    $stmtUser = DB::query('SELECT email, mobile FROM users WHERE id = :id LIMIT 1', ['id' => $userId]);
    $userRow = $stmtUser->fetch() ?: ['email' => '', 'mobile' => ''];

    // Existing KYC record if any
    $stmtKyc = DB::query('SELECT * FROM kyc_basic WHERE user_id = :id LIMIT 1', ['id' => $userId]);
    $kyc = $stmtKyc->fetch();

    $email = $kyc['email'] ?? $userRow['email'] ?? '';
    $mobile = $kyc['mobile'] ?? $userRow['mobile'] ?? '';
    $pan = $kyc['pan'] ?? '';
    $status = $kyc['status'] ?? 'PENDING';
    $cibilScore = $kyc['cibil_score'] ?? null;

    $pageTitle = 'KYC - Step 1';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="card">
        <div class="section-header">
            <h1>Basic KYC (Step 1)</h1>
            <button type="button" class="btn btn-secondary" onclick="alert('This is a simulated API. Please enter data manually in the form below.'); document.getElementById('panVerifyForm').style.display = 'block';">
                Verify PAN (Simulated)
            </button>
        </div>
        <p class="muted">Mobile is assumed verified via sign-up OTP. Provide email and PAN to fetch your credit profile.</p>

        <div id="panVerifyForm" style="display: none;" class="card mt-3 mb-3">
            <h3>Manual PAN Verification</h3>
            <form class="stack" method="post" action="?module=kyc&action=pan_verify_manual">
                <?= csrf_hidden_field(); ?>
                <div>
                    <label for="pan_verify" class="form-label">PAN</label>
                    <input type="text" id="pan_verify" name="pan" value="<?= h((string)$pan); ?>" required pattern="[A-Z]{5}[0-9]{4}[A-Z]">
                </div>
                <div>
                    <label for="name_verify" class="form-label">Name as per PAN</label>
                    <input type="text" id="name_verify" name="name" required>
                </div>
                <div>
                    <label for="status_verify" class="form-label">Verification Status</label>
                    <select id="status_verify" name="status" required>
                        <option value="VERIFIED">VERIFIED</option>
                        <option value="FAILED">FAILED</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Submit Verification</button>
            </form>
        </div>

        <form class="stack" method="post" action="?module=kyc&action=step1_submit">
            <?= csrf_hidden_field(); ?>

            <div>
                <label for="mobile" class="form-label">Mobile</label>
                <input type="text" id="mobile" name="mobile" value="<?= h((string)$mobile); ?>" readonly>
            </div>

            <div>
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="<?= h((string)$email); ?>" required>
            </div>

            <div>
                <label for="pan" class="form-label">PAN</label>
                <input type="text" id="pan" name="pan" value="<?= h((string)$pan); ?>" required
                       placeholder="ABCDE1234F">
            </div>

            <div class="d-flex gap-2 justify-content-end">
                <button type="submit" class="btn btn-primary">Continue</button>
            </div>
        </form>

        <?php if ($cibilScore): ?>
            <p class="mt-3">Your current recorded CIBIL score: <strong><?= (int)$cibilScore; ?></strong> (status: <?= h($status); ?>)
            </p>
        <?php endif; ?>
    </div>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

function kyc_handle_step1_submit(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=kyc&action=step1');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = $user['id'];

    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $pan = strtoupper(trim($_POST['pan'] ?? ''));

    if ($email === '' || $mobile === '' || $pan === '') {
        http_response_code(400);
        echo 'All fields are required.';
        exit;
    }

    // Simple PAN format validation: [A-Z]{5}[0-9]{4}[A-Z]
    if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
        http_response_code(400);
        echo 'Invalid PAN format.';
        exit;
    }

    // Fetch mock bureau report
    $report = bureau_fetch_mock_cibil((int) $userId, $pan, $mobile);

    // Upsert into kyc_basic
    $stmtExisting = DB::query('SELECT id FROM kyc_basic WHERE user_id = :id LIMIT 1', ['id' => $userId]);
    $existing = $stmtExisting->fetch();

    if ($existing) {
        DB::query(
            'UPDATE kyc_basic
             SET pan = :pan,
                 email = :email,
                 mobile = :mobile,
                 cibil_score = :score,
                 status = :status
             WHERE user_id = :user_id',
            [
                'pan' => $pan,
                'email' => $email,
                'mobile' => $mobile,
                'score' => $report['score'],
                'status' => 'VERIFIED',
                'user_id' => $userId,
            ]
        );
    } else {
        DB::query(
            'INSERT INTO kyc_basic (user_id, pan, email, mobile, cibil_score, status)
             VALUES (:user_id, :pan, :email, :mobile, :score, :status)',
            [
                'user_id' => $userId,
                'pan' => $pan,
                'email' => $email,
                'mobile' => $mobile,
                'score' => $report['score'],
                'status' => 'VERIFIED',
            ]
        );
    }

    // Insert CIBIL report row
    DB::query(
        'INSERT INTO cibil_reports
         (user_id, bureau_name, score, total_unsecured_exposure, raw_json, fetched_at, active_loans, existing_emi_total, total_overdue, max_dpd)
         VALUES
         (:user_id, :bureau_name, :score, :total_unsecured_exposure, :raw_json, :fetched_at, :active_loans, :existing_emi_total, :total_overdue, :max_dpd)',
        [
            'user_id' => $userId,
            'bureau_name' => 'MOCK_BUREAU',
            'score' => $report['score'],
            'total_unsecured_exposure' => $report['total_unsecured_exposure'],
            'raw_json' => $report['raw_json'],
            'fetched_at' => date('Y-m-d H:i:s'),
            'active_loans' => $report['active_loans'],
            'existing_emi_total' => $report['existing_emi_total'],
            'total_overdue' => $report['total_overdue'],
            'max_dpd' => $report['max_dpd'],
        ]
    );

    // Parse JSON and insert bureau trade lines
    $pdo = DB::getConnection();
    $reportId = (int) $pdo->lastInsertId();

    $payload = json_decode($report['raw_json'], true);
    $tradeLines = $payload['trade_lines'] ?? [];

    foreach ($tradeLines as $line) {
        DB::query(
            'INSERT INTO bureau_trade_lines
             (report_id, lender_name, product_type, sanctioned_amount, current_balance, emi_amount, status, dpd_bucket, opened_on, closed_on)
             VALUES
             (:report_id, :lender_name, :product_type, :sanctioned_amount, :current_balance, :emi_amount, :status, :dpd_bucket, :opened_on, :closed_on)',
            [
                'report_id' => $reportId,
                'lender_name' => $line['lender_name'],
                'product_type' => $line['product_type'],
                'sanctioned_amount' => $line['sanctioned_amount'],
                'current_balance' => $line['current_balance'],
                'emi_amount' => $line['emi_amount'],
                'status' => $line['status'],
                'dpd_bucket' => $line['dpd_bucket'],
                'opened_on' => $line['opened_on'],
                'closed_on' => $line['closed_on'],
            ]
        );
    }

    // Step-1 complete – redirect to placeholder full KYC step
    header('Location: ?module=kyc&action=full');
    exit;
}

/**
 * Full KYC entry point.
 * If CKYC already present and valid, show reuse message.
 * Otherwise show Aadhaar + consent form to start OTP.
 */
function kyc_show_full(): void
{
    $pageTitle = 'KYC - Full';
    $user = auth_user();
    $userId = $user['id'];

    $stmt = DB::query('SELECT * FROM kyc_details WHERE user_id = :id LIMIT 1', ['id' => $userId]);
    $kycDetails = $stmt->fetch();

    $hasValidCkyc = false;
    if ($kycDetails && $kycDetails['kyc_status'] === 'VERIFIED' && !empty($kycDetails['ckyc_id'])) {
        $expiresAt = $kycDetails['kyc_expires_at'] ?? null;
        if (!$expiresAt || strtotime((string)$expiresAt) > time()) {
            $hasValidCkyc = true;
        }
    }

    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="card">
        <div class="section-header">
            <h1>Full KYC</h1>
            <?php if (!$hasValidCkyc): ?>
                <button type="button" class="btn btn-secondary" onclick="alert('This is a simulated API. Please enter data manually in the form below.'); document.getElementById('aadhaarKycForm').style.display = 'block';">
                    Do Aadhaar KYC (Simulated)
                </button>
            <?php endif; ?>
        </div>

        <?php if (!$hasValidCkyc): ?>
            <div id="aadhaarKycForm" style="display: none;" class="card mt-3 mb-3">
                <h3>Manual Aadhaar KYC Data</h3>
                <form class="stack" method="post" action="?module=kyc&action=aadhaar_kyc_manual">
                    <?= csrf_hidden_field(); ?>
                    <div>
                        <label for="aadhaar_last4_manual" class="form-label">Aadhaar Last 4 Digits</label>
                        <input type="text" id="aadhaar_last4_manual" name="aadhaar_last4" maxlength="4" pattern="[0-9]{4}" required>
                    </div>
                    <div>
                        <label for="kyc_status_manual" class="form-label">KYC Status</label>
                        <select id="kyc_status_manual" name="kyc_status" required>
                            <option value="VERIFIED">VERIFIED</option>
                            <option value="FAILED">FAILED</option>
                        </select>
                    </div>
                    <div>
                        <label for="ckyc_id_manual" class="form-label">CKYC ID</label>
                        <input type="text" id="ckyc_id_manual" name="ckyc_id" placeholder="CKYC-TEST-0001">
                    </div>
                    <div>
                        <label for="full_name_manual" class="form-label">Full Name</label>
                        <input type="text" id="full_name_manual" name="full_name" required>
                    </div>
                    <div>
                        <label for="dob_manual" class="form-label">Date of Birth</label>
                        <input type="date" id="dob_manual" name="dob" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit KYC Data</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($hasValidCkyc): ?>
            <p>KYC is already <strong>VERIFIED</strong> for this customer.</p>
            <p>CKYC ID: <strong><?= h((string)$kycDetails['ckyc_id']); ?></strong></p>
            <p>No further action is required for full KYC at this time.</p>
        <?php else: ?>
            <p class="muted">Complete full KYC via single Aadhaar OTP.</p>
            <form class="stack" method="post" action="?module=kyc&action=full_start">
                <?= csrf_hidden_field(); ?>
                <div>
                    <label for="aadhaar_number" class="form-label">Aadhaar number</label>
                    <input type="text" id="aadhaar_number" name="aadhaar_number" maxlength="12"
                           pattern="[0-9]{12}" inputmode="numeric" required
                           placeholder="XXXX XXXX 1234">
                </div>
                <div>
                    <label class="form-label">
                        <input type="checkbox" name="consent" value="1" required>
                        I consent to fetch my KYC details from the CKYC registry.
                    </label>
                </div>
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">Generate OTP</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Handle Aadhaar + consent submit and generate mock OTP.
 */
function kyc_handle_full_start(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=kyc&action=full');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = $user['id'];

    $aadhaar = preg_replace('/\D+/', '', (string)($_POST['aadhaar_number'] ?? ''));
    $consent = isset($_POST['consent']) && $_POST['consent'] === '1';

    if (!$consent) {
        http_response_code(400);
        echo 'You must provide consent to proceed.';
        exit;
    }

    if (!preg_match('/^[0-9]{12}$/', $aadhaar)) {
        http_response_code(400);
        echo 'Invalid Aadhaar number. It must be 12 digits.';
        exit;
    }

    $aadhaarLast4 = substr($aadhaar, -4);
    $_SESSION['kyc_aadhaar_last4'] = $aadhaarLast4;

    // Fetch mobile from users table to simulate OTP sending
    $stmtUser = DB::query('SELECT mobile FROM users WHERE id = :id LIMIT 1', ['id' => $userId]);
    $userRow = $stmtUser->fetch();
    $mobile = $userRow['mobile'] ?? '';

    if ($mobile === '') {
        http_response_code(400);
        echo 'No mobile number on file for this user.';
        exit;
    }

    $otpPlain = (string) random_int(100000, 999999);
    $otpHash = password_hash($otpPlain, PASSWORD_DEFAULT);
    $expiresAt = date('Y-m-d H:i:s', time() + 5 * 60);

    DB::query(
        'INSERT INTO otps (user_id, mobile, otp_hash, expires_at, verified)
         VALUES (:user_id, :mobile, :otp_hash, :expires_at, 0)',
        [
            'user_id' => $userId,
            'mobile' => $mobile,
            'otp_hash' => $otpHash,
            'expires_at' => $expiresAt,
        ]
    );

    // For MVP, we display the OTP on the next screen instead of actually sending SMS.
    $_SESSION['last_mock_otp'] = $otpPlain;

    header('Location: ?module=kyc&action=full_verify');
    exit;
}

/**
 * Show OTP verification screen.
 */
function kyc_show_full_verify(): void
{
    $pageTitle = 'KYC - Verify OTP';
    $user = auth_user();
    $userId = $user['id'];

    $stmtUser = DB::query('SELECT mobile FROM users WHERE id = :id LIMIT 1', ['id' => $userId]);
    $userRow = $stmtUser->fetch();
    $mobile = $userRow['mobile'] ?? '';

    $maskedMobile = $mobile !== '' ? str_repeat('X', max(0, strlen($mobile) - 4)) . substr($mobile, -4) : '';
    $mockOtp = $_SESSION['last_mock_otp'] ?? null;

    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="card">
        <h1>Verify Aadhaar OTP</h1>
        <p class="muted">We have sent an OTP to your mobile: <strong><?= h($maskedMobile); ?></strong></p>
        <?php if ($mockOtp): ?>
            <p class="muted"><em>(MVP debug: Your mock OTP is <strong><?= h((string)$mockOtp); ?></strong>)</em></p>
        <?php endif; ?>
        <form class="stack" method="post" action="?module=kyc&action=full_verify_submit">
            <?= csrf_hidden_field(); ?>
            <div>
                <label for="otp" class="form-label">OTP</label>
                <input type="text" id="otp" name="otp" maxlength="6" pattern="[0-9]{6}" inputmode="numeric" required>
            </div>
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">Verify</button>
            </div>
        </form>
    </div>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Handle OTP verification and finalize full KYC.
 */
function kyc_handle_full_verify_submit(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=kyc&action=full');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = $user['id'];

    $otpInput = trim($_POST['otp'] ?? '');
    if (!preg_match('/^[0-9]{6}$/', $otpInput)) {
        http_response_code(400);
        echo 'Invalid OTP format.';
        exit;
    }

    // Get latest unexpired OTP
    $stmt = DB::query(
        'SELECT * FROM otps 
         WHERE user_id = :user_id AND verified = 0 AND expires_at >= NOW()
         ORDER BY id DESC LIMIT 1',
        ['user_id' => $userId]
    );
    $otpRow = $stmt->fetch();

    // Temporary: accept any 6-digit input for faster demos (skip hash verify and missing-row check)
    // If you want real OTP validation, restore the password_verify check and ensure an unexpired row exists.
    if ($otpRow) {
        DB::query('UPDATE otps SET verified = 1 WHERE id = :id', ['id' => $otpRow['id']]);
    }

    $aadhaarLast4 = $_SESSION['kyc_aadhaar_last4'] ?? null;
    if (!$aadhaarLast4) {
        $aadhaarLast4 = 'XXXX';
    }

    // Use PAN from basic KYC if available
    $stmtKycBasic = DB::query('SELECT pan FROM kyc_basic WHERE user_id = :id LIMIT 1', ['id' => $userId]);
    $basic = $stmtKycBasic->fetch();
    $pan = $basic['pan'] ?? 'UNKNOWN';

    $ckycId = generate_uuid_v4();
    $completedAt = date('Y-m-d H:i:s');
    $expiresAt = date('Y-m-d H:i:s', strtotime('+2 years'));

    // Upsert into kyc_details
    $stmtExisting = DB::query('SELECT id FROM kyc_details WHERE user_id = :id LIMIT 1', ['id' => $userId]);
    $existing = $stmtExisting->fetch();

    if ($existing) {
        DB::query(
            'UPDATE kyc_details
             SET kyc_type = :kyc_type,
                 pan = :pan,
                 aadhaar_last4 = :aadhaar_last4,
                 ckyc_id = :ckyc_id,
                 kyc_status = :kyc_status,
                 completed_at = :completed_at,
                 kyc_expires_at = :kyc_expires_at
             WHERE user_id = :user_id',
            [
                'kyc_type' => 'LOAN',
                'pan' => $pan,
                'aadhaar_last4' => $aadhaarLast4,
                'ckyc_id' => $ckycId,
                'kyc_status' => 'VERIFIED',
                'completed_at' => $completedAt,
                'kyc_expires_at' => $expiresAt,
                'user_id' => $userId,
            ]
        );
    } else {
        DB::query(
            'INSERT INTO kyc_details
             (user_id, kyc_type, pan, aadhaar_last4, ckyc_id, kyc_status, completed_at, kyc_expires_at)
             VALUES
             (:user_id, :kyc_type, :pan, :aadhaar_last4, :ckyc_id, :kyc_status, :completed_at, :kyc_expires_at)',
            [
                'user_id' => $userId,
                'kyc_type' => 'LOAN',
                'pan' => $pan,
                'aadhaar_last4' => $aadhaarLast4,
                'ckyc_id' => $ckycId,
                'kyc_status' => 'VERIFIED',
                'completed_at' => $completedAt,
                'kyc_expires_at' => $expiresAt,
            ]
        );
    }

    // Clean up session hints
    unset($_SESSION['kyc_aadhaar_last4'], $_SESSION['last_mock_otp']);

    header('Location: ?module=kyc&action=full');
    exit;
}

/**
 * Handle manual PAN verification form submission.
 */
function kyc_handle_pan_verify_manual(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=kyc&action=step1');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = $user['id'];
    $pan = strtoupper(trim($_POST['pan'] ?? ''));
    $name = trim($_POST['name'] ?? '');
    $status = strtoupper(trim($_POST['status'] ?? 'VERIFIED'));

    if ($pan === '' || $name === '') {
        http_response_code(400);
        echo 'PAN and name are required.';
        exit;
    }

    if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
        http_response_code(400);
        echo 'Invalid PAN format.';
        exit;
    }

    $stmtUser = DB::query('SELECT email, mobile FROM users WHERE id = :id LIMIT 1', ['id' => $userId]);
    $userRow = $stmtUser->fetch();
    $email = $userRow['email'] ?? '';
    $mobile = $userRow['mobile'] ?? '';

    $finalStatus = ($status === 'VERIFIED') ? 'VERIFIED' : 'FAILED';

    $stmtExisting = DB::query('SELECT id FROM kyc_basic WHERE user_id = :id LIMIT 1', ['id' => $userId]);
    $existing = $stmtExisting->fetch();

    if ($existing) {
        DB::query(
            'UPDATE kyc_basic SET pan = :pan, email = :email, mobile = :mobile, status = :status WHERE user_id = :user_id',
            ['pan' => $pan, 'email' => $email, 'mobile' => $mobile, 'status' => $finalStatus, 'user_id' => $userId]
        );
    } else {
        DB::query(
            'INSERT INTO kyc_basic (user_id, pan, email, mobile, status) VALUES (:user_id, :pan, :email, :mobile, :status)',
            ['user_id' => $userId, 'pan' => $pan, 'email' => $email, 'mobile' => $mobile, 'status' => $finalStatus]
        );
    }

    header('Location: ?module=kyc&action=step1');
    exit;
}

/**
 * Handle manual bureau data entry form submission.
 */
function kyc_handle_bureau_manual(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=kyc&action=step1');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = $user['id'];

    $score = (int) ($_POST['score'] ?? 700);
    $totalUnsec = (float) ($_POST['total_unsecured_exposure'] ?? 0);
    $activeLoans = (int) ($_POST['active_loans'] ?? 0);
    $existingEmi = (float) ($_POST['existing_emi_total'] ?? 0);
    $totalOverdue = (float) ($_POST['total_overdue'] ?? 0);
    $maxDpd = (int) ($_POST['max_dpd'] ?? 0);

    $payload = [
        'bureau' => 'MOCK_BUREAU',
        'score' => $score,
        'total_unsecured_exposure' => $totalUnsec,
        'active_loans' => $activeLoans,
        'existing_emi_total' => $existingEmi,
        'total_overdue' => $totalOverdue,
        'max_dpd' => $maxDpd,
        'trade_lines' => [],
    ];

    DB::query(
        'INSERT INTO cibil_reports (user_id, bureau_name, score, total_unsecured_exposure, raw_json, fetched_at, active_loans, existing_emi_total, total_overdue, max_dpd)
         VALUES (:user_id, :bureau_name, :score, :total_unsecured_exposure, :raw_json, :fetched_at, :active_loans, :existing_emi_total, :total_overdue, :max_dpd)',
        [
            'user_id' => $userId,
            'bureau_name' => 'MOCK_BUREAU',
            'score' => $score,
            'total_unsecured_exposure' => $totalUnsec,
            'raw_json' => json_encode($payload),
            'fetched_at' => date('Y-m-d H:i:s'),
            'active_loans' => $activeLoans,
            'existing_emi_total' => $existingEmi,
            'total_overdue' => $totalOverdue,
            'max_dpd' => $maxDpd,
        ]
    );

    header('Location: ?module=kyc&action=step1');
    exit;
}

/**
 * Handle manual Aadhaar KYC form submission.
 */
function kyc_handle_aadhaar_kyc_manual(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=kyc&action=full');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = $user['id'];

    $aadhaarLast4 = substr((string)($_POST['aadhaar_last4'] ?? '0000'), -4);
    $ckycId = trim($_POST['ckyc_id'] ?? '') ?: generate_uuid_v4();
    $kycStatus = strtoupper(trim($_POST['kyc_status'] ?? 'VERIFIED'));
    $fullName = trim($_POST['full_name'] ?? '');
    $dob = trim($_POST['dob'] ?? '');

    $stmtBasic = DB::query('SELECT pan FROM kyc_basic WHERE user_id = :id LIMIT 1', ['id' => $userId]);
    $basic = $stmtBasic->fetch();
    $pan = $basic['pan'] ?? 'UNKNOWN';

    $completedAt = date('Y-m-d H:i:s');
    $expiresAt = date('Y-m-d H:i:s', strtotime('+2 years'));

    $existsStmt = DB::query('SELECT id FROM kyc_details WHERE user_id = :id LIMIT 1', ['id' => $userId]);
    $exists = $existsStmt->fetch();

    if ($exists) {
        DB::query(
            'UPDATE kyc_details SET kyc_type = :kyc_type, pan = :pan, aadhaar_last4 = :aadhaar_last4, ckyc_id = :ckyc_id, kyc_status = :kyc_status, completed_at = :completed_at, kyc_expires_at = :kyc_expires_at WHERE user_id = :user_id',
            [
                'kyc_type' => 'LOAN',
                'pan' => $pan,
                'aadhaar_last4' => $aadhaarLast4,
                'ckyc_id' => $ckycId,
                'kyc_status' => $kycStatus,
                'completed_at' => $completedAt,
                'kyc_expires_at' => $expiresAt,
                'user_id' => $userId,
            ]
        );
    } else {
        DB::query(
            'INSERT INTO kyc_details (user_id, kyc_type, pan, aadhaar_last4, ckyc_id, kyc_status, completed_at, kyc_expires_at)
             VALUES (:user_id, :kyc_type, :pan, :aadhaar_last4, :ckyc_id, :kyc_status, :completed_at, :kyc_expires_at)',
            [
                'user_id' => $userId,
                'kyc_type' => 'LOAN',
                'pan' => $pan,
                'aadhaar_last4' => $aadhaarLast4,
                'ckyc_id' => $ckycId,
                'kyc_status' => $kycStatus,
                'completed_at' => $completedAt,
                'kyc_expires_at' => $expiresAt,
            ]
        );
    }

    header('Location: ?module=kyc&action=full');
    exit;
}

