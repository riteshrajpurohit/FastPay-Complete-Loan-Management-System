<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/db.php';
require_once BASE_PATH . '/lib/aa.php';

/**
 * Account Aggregator (AA) module - mocked but structured.
 *
 * Routes:
 * - ?module=aa&action=link           (GET consent form)
 * - ?module=aa&action=link_submit    (POST -> mock AA, store data)
 */
function aa_handle(string $action): void
{
    require_login();
    require_role('CUSTOMER');

    switch ($action) {
        case 'link':
        case 'index':
            aa_show_link_form();
            break;

        case 'link_submit':
            aa_handle_link_submit();
            break;

        case 'aa_manual':
            aa_handle_aa_manual();
            break;

        default:
            aa_show_link_form();
            break;
    }
}

function aa_show_link_form(): void
{
    $pageTitle = 'Link Bank (AA)';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="card">
        <div class="section-header">
            <h1>Link Bank via Account Aggregator</h1>
            <button type="button" class="btn btn-secondary" onclick="alert('This is a simulated API. Please enter data manually in the form below.'); document.getElementById('aaForm').style.display = 'block';">
                Fetch Bank Data (AA) (Simulated)
            </button>
        </div>
        <p class="muted">
            By proceeding, you consent to fetch your bank statements for the last 6 months
            via a licensed Account Aggregator (mocked in this environment). This data will
            be used solely for assessing your loan eligibility.
        </p>

        <div id="aaForm" style="display: none;" class="card mt-3 mb-3">
            <h3>Manual AA Data Entry</h3>
            <form class="stack" method="post" action="?module=aa&action=aa_manual">
                <?= csrf_hidden_field(); ?>
                <div>
                    <label for="avg_monthly_income" class="form-label">Average Monthly Income</label>
                    <input type="number" step="0.01" id="avg_monthly_income" name="avg_monthly_income" required>
                </div>
                <div>
                    <label for="avg_balance" class="form-label">Average Balance</label>
                    <input type="number" step="0.01" id="avg_balance" name="avg_balance" required>
                </div>
                <div>
                    <label for="total_emi_debits" class="form-label">Total EMI Debits</label>
                    <input type="number" step="0.01" id="total_emi_debits" name="total_emi_debits" required>
                </div>
                <div>
                    <label for="primary_bank" class="form-label">Primary Bank Name</label>
                    <input type="text" id="primary_bank" name="primary_bank" required>
                </div>
                <div>
                    <label class="form-label">
                        <input type="checkbox" name="salary_detected" value="1">
                        Salary Detected
                    </label>
                </div>
                <button type="submit" class="btn btn-primary">Submit AA Data</button>
            </form>
        </div>

        <form class="stack" method="post" action="?module=aa&action=link_submit">
            <?= csrf_hidden_field(); ?>
            <label class="form-label">
                <input type="checkbox" name="consent" value="1" required>
                I have read and understood the consent and authorize fetching my bank data.
            </label>
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">Continue</button>
            </div>
        </form>
    </div>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

function aa_handle_link_submit(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=aa&action=link');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    if (empty($_POST['consent']) || $_POST['consent'] !== '1') {
        http_response_code(400);
        echo 'Consent is required to proceed.';
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];

    // Fetch mobile from users table to seed mock AA
    $stmtUser = DB::query('SELECT mobile FROM users WHERE id = :id LIMIT 1', ['id' => $userId]);
    $userRow = $stmtUser->fetch();
    $mobile = (string) ($userRow['mobile'] ?? '');

    $aaSessionId = generate_uuid_v4();
    $consentId = 'CONSENT-' . substr(sha1((string)$userId . microtime()), 0, 10);

    // Call mocked AA service
    $result = aa_fetch_mock_data($userId, $mobile);
    $rawJson = $result['raw_json'];
    $metrics = $result['metrics'];

    // Encrypt raw JSON for storage
    $encrypted = encrypt_for_storage($rawJson);

    DB::query(
        'INSERT INTO bank_aa_data
         (user_id, aa_session_id, consent_id, status, raw_json_encrypted, fetched_at)
         VALUES
         (:user_id, :aa_session_id, :consent_id, :status, :raw_json_encrypted, :fetched_at)',
        [
            'user_id' => $userId,
            'aa_session_id' => $aaSessionId,
            'consent_id' => $consentId,
            'status' => 'SUCCESS',
            'raw_json_encrypted' => $encrypted,
            'fetched_at' => date('Y-m-d H:i:s'),
        ]
    );

    // Upsert derived metrics
    $stmtExisting = DB::query('SELECT id FROM aa_derived_metrics WHERE user_id = :id LIMIT 1', ['id' => $userId]);
    $existing = $stmtExisting->fetch();

    if ($existing) {
        DB::query(
            'UPDATE aa_derived_metrics
             SET avg_monthly_income = :avg_monthly_income,
                 avg_balance = :avg_balance,
                 total_emi_debits = :total_emi_debits,
                 salary_detected = :salary_detected,
                 primary_bank = :primary_bank
             WHERE user_id = :user_id',
            [
                'avg_monthly_income' => $metrics['avg_monthly_income'],
                'avg_balance' => $metrics['avg_balance'],
                'total_emi_debits' => $metrics['total_emi_debits'],
                'salary_detected' => $metrics['salary_detected'] ? 1 : 0,
                'primary_bank' => $metrics['primary_bank'],
                'user_id' => $userId,
            ]
        );
    } else {
        DB::query(
            'INSERT INTO aa_derived_metrics
             (user_id, avg_monthly_income, avg_balance, total_emi_debits, salary_detected, primary_bank)
             VALUES
             (:user_id, :avg_monthly_income, :avg_balance, :total_emi_debits, :salary_detected, :primary_bank)',
            [
                'user_id' => $userId,
                'avg_monthly_income' => $metrics['avg_monthly_income'],
                'avg_balance' => $metrics['avg_balance'],
                'total_emi_debits' => $metrics['total_emi_debits'],
                'salary_detected' => $metrics['salary_detected'] ? 1 : 0,
                'primary_bank' => $metrics['primary_bank'],
            ]
        );
    }

    $pageTitle = 'Link Bank (AA)';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <main>
        <h1>Bank Linked Successfully</h1>
        <p>Your bank statements have been fetched via the mock AA service and analysed.</p>
        <ul>
            <li>Average monthly income (last 6 months): <strong><?= h(number_format($metrics['avg_monthly_income'], 2)); ?></strong></li>
            <li>Average balance: <strong><?= h(number_format($metrics['avg_balance'], 2)); ?></strong></li>
            <li>Total EMI debits: <strong><?= h(number_format($metrics['total_emi_debits'], 2)); ?></strong></li>
            <li>Salary detected: <strong><?= $metrics['salary_detected'] ? 'Yes' : 'No'; ?></strong></li>
            <li>Primary bank: <strong><?= h($metrics['primary_bank']); ?></strong></li>
        </ul>
    </main>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Handle manual AA data entry form submission.
 */
function aa_handle_aa_manual(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=aa&action=link');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];

    $avgIncome = (float) ($_POST['avg_monthly_income'] ?? 0);
    $avgBalance = (float) ($_POST['avg_balance'] ?? 0);
    $totalEmi = (float) ($_POST['total_emi_debits'] ?? 0);
    $primaryBank = trim($_POST['primary_bank'] ?? '');
    $salaryDetected = isset($_POST['salary_detected']) && $_POST['salary_detected'] === '1' ? 1 : 0;

    if ($avgIncome <= 0 || $primaryBank === '') {
        http_response_code(400);
        echo 'Average monthly income and primary bank are required.';
        exit;
    }

    $aaSessionId = generate_uuid_v4();
    $consentId = 'CONSENT-' . substr(sha1((string)$userId . microtime()), 0, 10);

    $payload = [
        'session_id' => $aaSessionId,
        'consent_id' => $consentId,
        'bank' => $primaryBank,
        'avg_monthly_income' => $avgIncome,
        'avg_balance' => $avgBalance,
        'total_emi_debits' => $totalEmi,
        'salary_detected' => $salaryDetected,
    ];
    $rawJson = json_encode($payload);
    $encrypted = encrypt_for_storage($rawJson);

    DB::query(
        'INSERT INTO bank_aa_data (user_id, aa_session_id, consent_id, status, raw_json_encrypted, fetched_at)
         VALUES (:user_id, :aa_session_id, :consent_id, :status, :raw_json_encrypted, :fetched_at)',
        [
            'user_id' => $userId,
            'aa_session_id' => $aaSessionId,
            'consent_id' => $consentId,
            'status' => 'SUCCESS',
            'raw_json_encrypted' => $encrypted,
            'fetched_at' => date('Y-m-d H:i:s'),
        ]
    );

    $stmtExisting = DB::query('SELECT id FROM aa_derived_metrics WHERE user_id = :id LIMIT 1', ['id' => $userId]);
    $existing = $stmtExisting->fetch();

    if ($existing) {
        DB::query(
            'UPDATE aa_derived_metrics SET avg_monthly_income = :avg_monthly_income, avg_balance = :avg_balance, total_emi_debits = :total_emi_debits, salary_detected = :salary_detected, primary_bank = :primary_bank WHERE user_id = :user_id',
            [
                'avg_monthly_income' => $avgIncome,
                'avg_balance' => $avgBalance,
                'total_emi_debits' => $totalEmi,
                'salary_detected' => $salaryDetected,
                'primary_bank' => $primaryBank,
                'user_id' => $userId,
            ]
        );
    } else {
        DB::query(
            'INSERT INTO aa_derived_metrics (user_id, avg_monthly_income, avg_balance, total_emi_debits, salary_detected, primary_bank)
             VALUES (:user_id, :avg_monthly_income, :avg_balance, :total_emi_debits, :salary_detected, :primary_bank)',
            [
                'user_id' => $userId,
                'avg_monthly_income' => $avgIncome,
                'avg_balance' => $avgBalance,
                'total_emi_debits' => $totalEmi,
                'salary_detected' => $salaryDetected,
                'primary_bank' => $primaryBank,
            ]
        );
    }

    header('Location: ?module=aa&action=link');
    exit;
}


