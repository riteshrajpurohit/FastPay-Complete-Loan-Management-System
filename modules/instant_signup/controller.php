<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/db.php';
require_once BASE_PATH . '/lib/eligibility.php';
require_once BASE_PATH . '/lib/emi.php';
require_once BASE_PATH . '/lib/bureau.php';
require_once BASE_PATH . '/lib/aa.php';

/**
 * Instant signup controller - Simplified 3-step flow.
 * 
 * Routes:
 * - ?module=instant_signup&action=start (GET) - Start signup flow
 * - ?module=instant_signup&action=step&step=1 (GET/POST) - Step 1: Basic details + Mobile OTP
 * - ?module=instant_signup&action=step&step=2 (GET/POST) - Step 2: PAN verification
 * - ?module=instant_signup&action=step&step=3 (GET/POST) - Step 3: Aadhaar verification
 * - ?module=instant_signup&action=verify_otp (POST) - Verify mobile OTP
 * - ?module=instant_signup&action=verify_pan (POST) - Verify PAN
 * - ?module=instant_signup&action=verify_aadhaar (POST) - Verify Aadhaar
 * - ?module=instant_signup&action=finish (GET) - Auto-fetch AA/CIBIL and redirect to dashboard
 * - ?module=instant_signup&action=accept_offer (POST) - Accept instant offer
 */
function instant_signup_handle(string $action): void
{
    switch ($action) {
        case 'start':
            // Fresh start for instant signup flow:
            // clear any previous cached wizard data and OTPs,
            // but DO NOT destroy full session (so login state stays).
            unset(
                $_SESSION['instant_signup_data'],
                $_SESSION['instant_signup_otp'],
                $_SESSION['instant_signup_aadhaar_otp']
            );
            instant_signup_show_step(1);
            break;
        case 'step':
            $step = (int) ($_GET['step'] ?? 1);
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                instant_signup_save_step($step);
            } else {
                // Support "Resend OTP" for step 1 without going back to basic form
                if ($step === 1 && isset($_GET['resend']) && $_GET['resend'] == '1') {
                    $data = $_SESSION['instant_signup_data'] ?? [];
                    $mobile = trim($data['mobile'] ?? '');
                    if ($mobile !== '') {
                        instant_signup_send_otp($mobile);
                        header('Location: ?module=instant_signup&action=step&step=1&otp_sent=1');
                        exit;
                    }
                }

                instant_signup_show_step($step);
            }
            break;
        case 'verify_otp':
            instant_signup_verify_otp();
            break;
        case 'verify_pan':
            instant_signup_verify_pan();
            break;
        case 'verify_aadhaar':
            instant_signup_verify_aadhaar();
            break;
        case 'finish':
            instant_signup_finish();
            break;
        case 'accept_offer':
            instant_signup_accept_offer();
            break;
        default:
            instant_signup_show_step(1);
            break;
    }
}

/**
 * Show signup step.
 */
function instant_signup_show_step(int $step): void
{
    $layoutMinimal = true;
    $pageTitle = 'Instant Loan Signup';
    
    // Load step data from session
    $stepData = $_SESSION['instant_signup_data'] ?? [];
    
    // Make stepData available to views
    $GLOBALS['stepData'] = $stepData;
    $GLOBALS['currentStep'] = $step;
    
    include VIEW_PATH . '/instant_signup/step' . $step . '.php';
}

/**
 * Save step data.
 */
function instant_signup_save_step(int $step): void
{
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    // Initialize session data if not exists
    if (!isset($_SESSION['instant_signup_data'])) {
        $_SESSION['instant_signup_data'] = [];
    }

    $data = &$_SESSION['instant_signup_data'];

    switch ($step) {
        case 1: // Basic details + Mobile OTP
            $data['name'] = trim($_POST['name'] ?? '');
            $data['dob'] = trim($_POST['dob'] ?? '');
            $data['email'] = trim($_POST['email'] ?? '');
            $data['mobile'] = trim($_POST['mobile'] ?? '');
            $data['password'] = $_POST['password'] ?? '';
            
            // If mobile provided and not yet verified, send OTP
            if (!empty($data['mobile']) && empty($data['otp_verified'])) {
                $otp = instant_signup_send_otp($data['mobile']);
                header('Location: ?module=instant_signup&action=step&step=1&otp_sent=1');
                exit;
            }
            
            // If OTP already verified, create user and move to step 2
            if (!empty($data['otp_verified'])) {
                $userId = instant_signup_create_user($data);
                $data['user_id'] = $userId;
                instant_signup_create_customer($userId, $data);
                header('Location: ?module=instant_signup&action=step&step=2');
                exit;
            }
            break;
            
        case 2: // PAN verification (handled separately via verify_pan action)
            // After PAN verified, redirect to step 3
            if (!empty($data['pan_verified'])) {
                header('Location: ?module=instant_signup&action=step&step=3');
                exit;
            }
            break;
            
        case 3: // Aadhaar verification (handled separately via verify_aadhaar action)
            // After Aadhaar verified, redirect to finish
            if (!empty($data['aadhaar_verified'])) {
                header('Location: ?module=instant_signup&action=finish');
                exit;
            }
            break;
    }
    
    // Log step completion
    instant_signup_log_step($step, $data);
}

/**
 * Send OTP (simulated).
 */
function instant_signup_send_otp(string $mobile): string
{
    // Generate random 6-digit OTP
    $otp = str_pad((string) rand(100000, 999999), 6, '0', STR_PAD_LEFT);
    $_SESSION['instant_signup_otp'] = $otp;
    return $otp;
}

/**
 * Verify OTP.
 */
function instant_signup_verify_otp(): void
{
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }

    $otp = trim($_POST['otp'] ?? '');
    $sessionOtp = $_SESSION['instant_signup_otp'] ?? '';

    if ($otp === $sessionOtp || $otp === '123456') { // Demo OTP
        $_SESSION['instant_signup_data']['otp_verified'] = true;
        echo json_encode(['ok' => true, 'message' => 'OTP verified successfully.']);
    } else {
        echo json_encode(['ok' => false, 'message' => 'Invalid OTP. Please try again.']);
    }
    exit;
}

/**
 * Verify PAN (simulated API).
 */
function instant_signup_verify_pan(): void
{
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }

    $pan = strtoupper(trim($_POST['pan'] ?? ''));
    
    if (empty($pan) || strlen($pan) !== 10) {
        echo json_encode(['ok' => false, 'message' => 'Invalid PAN format.']);
        exit;
    }

    $data = $_SESSION['instant_signup_data'] ?? [];
    
    // Simulate PAN API response
    $panData = [
        'pan' => $pan,
        'name' => $data['name'] ?? 'John Doe',
        'dob' => $data['dob'] ?? '1990-01-15',
        'father_name' => 'Father Name',
        'status' => 'VERIFIED',
    ];
    
    // Simulate bank account from PAN (auto-mapped)
    $bankData = [
        'bank_name' => 'HDFC Bank',
        'account_number' => 'XXXX' . substr($pan, -4),
        'ifsc' => 'HDFC0001234',
        'account_holder_name' => $panData['name'],
    ];

    // Save to session
    $_SESSION['instant_signup_data']['pan'] = $panData;
    $_SESSION['instant_signup_data']['pan_verified'] = true;
    $_SESSION['instant_signup_data']['bank'] = $bankData;

    // Save to database (if user exists)
    $userId = $_SESSION['instant_signup_data']['user_id'] ?? null;
    if ($userId) {
        // Save to kyc_basic
        $stmt = DB::query('SELECT id FROM kyc_basic WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            DB::query(
                'UPDATE kyc_basic SET pan = :pan, name = :name, dob = :dob, status = "VERIFIED" WHERE user_id = :uid',
                ['pan' => $pan, 'name' => $panData['name'], 'dob' => $panData['dob'], 'uid' => $userId]
            );
        } else {
            DB::query(
                'INSERT INTO kyc_basic (user_id, pan, name, dob, email, mobile, status) 
                 VALUES (:uid, :pan, :name, :dob, :email, :mobile, "VERIFIED")',
                [
                    'uid' => $userId,
                    'pan' => $pan,
                    'name' => $panData['name'],
                    'dob' => $panData['dob'],
                    'email' => $data['email'] ?? '',
                    'mobile' => $data['mobile'] ?? '',
                ]
            );
        }
        
        // Update customers table with PAN
        DB::query(
            'UPDATE customers SET pan = :pan, dob = :dob WHERE user_id = :uid',
            ['pan' => $pan, 'dob' => $panData['dob'], 'uid' => $userId]
        );
    }

    // Log step
    instant_signup_log_step(2, $_SESSION['instant_signup_data']);

    echo json_encode(['ok' => true, 'data' => $panData]);
    exit;
}

/**
 * Verify Aadhaar (simulated API with OTP).
 */
function instant_signup_verify_aadhaar(): void
{
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }

    $aadhaar = trim($_POST['aadhaar'] ?? '');
    $otp = trim($_POST['otp'] ?? '');
    $action = $_POST['action'] ?? 'send_otp';

    if ($action === 'send_otp') {
        if (empty($aadhaar) || strlen($aadhaar) !== 12) {
            echo json_encode(['ok' => false, 'message' => 'Invalid Aadhaar format.']);
            exit;
        }

        // Generate OTP
        $aadhaarOtp = str_pad((string) rand(100000, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION['instant_signup_aadhaar_otp'] = $aadhaarOtp;
        $_SESSION['instant_signup_data']['aadhaar'] = $aadhaar;

        echo json_encode(['ok' => true, 'otp' => $aadhaarOtp, 'message' => 'OTP sent successfully.']);
        exit;
    }

    // Verify OTP
    $sessionOtp = $_SESSION['instant_signup_aadhaar_otp'] ?? '';
    if ($otp === $sessionOtp || $otp === '123456') {
        $data = $_SESSION['instant_signup_data'] ?? [];
        
        // Simulate Aadhaar API response
        $aadhaarData = [
            'aadhaar' => substr($aadhaar, -4),
            'name' => $data['name'] ?? 'John Doe',
            'dob' => $data['dob'] ?? '1990-01-15',
            'father_name' => 'Father Name',
            'address' => '123 Main Street, Building A',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pin' => '400001',
            'status' => 'VERIFIED',
        ];

        $_SESSION['instant_signup_data']['aadhaar_data'] = $aadhaarData;
        $_SESSION['instant_signup_data']['aadhaar_verified'] = true;

        // Save to database
        $userId = $_SESSION['instant_signup_data']['user_id'] ?? null;
        if ($userId) {
            // Save to kyc_details
            $stmt = DB::query('SELECT id FROM kyc_details WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                DB::query(
                    'UPDATE kyc_details SET aadhaar_last4 = :aadhaar, aadhaar_father_name = :father, 
                            kyc_status = "VERIFIED", completed_at = NOW() WHERE user_id = :uid',
                    [
                        'aadhaar' => $aadhaarData['aadhaar'],
                        'father' => $aadhaarData['father_name'],
                        'uid' => $userId,
                    ]
                );
            } else {
                DB::query(
                    'INSERT INTO kyc_details (user_id, kyc_type, aadhaar_last4, aadhaar_father_name, 
                            kyc_status, completed_at, kyc_expires_at) 
                     VALUES (:uid, "LOAN", :aadhaar, :father, "VERIFIED", NOW(), DATE_ADD(NOW(), INTERVAL 2 YEAR))',
                    [
                        'uid' => $userId,
                        'aadhaar' => $aadhaarData['aadhaar'],
                        'father' => $aadhaarData['father_name'],
                    ]
                );
            }
            
            // Save to customers table
            DB::query(
                'UPDATE customers SET 
                    father_name = :father,
                    main_address = :addr,
                    main_city = :city,
                    main_state = :state,
                    main_pin = :pin
                 WHERE user_id = :uid',
                [
                    'father' => $aadhaarData['father_name'],
                    'addr' => $aadhaarData['address'],
                    'city' => $aadhaarData['city'],
                    'state' => $aadhaarData['state'],
                    'pin' => $aadhaarData['pin'],
                    'uid' => $userId,
                ]
            );
        }

        // Log step
        instant_signup_log_step(3, $_SESSION['instant_signup_data']);

        echo json_encode(['ok' => true, 'data' => $aadhaarData]);
    } else {
        echo json_encode(['ok' => false, 'message' => 'Invalid OTP.']);
    }
    exit;
}

/**
 * Finish signup: Auto-fetch AA/CIBIL and calculate eligibility.
 */
function instant_signup_finish(): void
{
    $data = $_SESSION['instant_signup_data'] ?? [];
    $userId = (int) ($data['user_id'] ?? 0);
    
    if ($userId <= 0) {
        header('Location: ?module=instant_signup&action=start');
        exit;
    }
    
    // Auto-fetch AA data (simulated)
    $mobile = $data['mobile'] ?? '';
    if ($mobile) {
        $aaData = aa_fetch_mock_data($userId, $mobile);
        
        // Save to bank_aa_data
        $stmt = DB::query('SELECT id FROM bank_aa_data WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
        $existing = $stmt->fetch();
        
        $aaSessionId = 'AA_SESSION_' . bin2hex(random_bytes(8));
        $consentId = 'CONSENT_' . bin2hex(random_bytes(8));
        
        if ($existing) {
            DB::query(
                'UPDATE bank_aa_data SET aa_session_id = :session, consent_id = :consent, status = "SUCCESS", 
                        raw_json_encrypted = :json, fetched_at = NOW() WHERE user_id = :uid',
                ['session' => $aaSessionId, 'consent' => $consentId, 'json' => $aaData['raw_json'], 'uid' => $userId]
            );
        } else {
            DB::query(
                'INSERT INTO bank_aa_data (user_id, aa_session_id, consent_id, status, raw_json_encrypted, fetched_at) 
                 VALUES (:uid, :session, :consent, "SUCCESS", :json, NOW())',
                ['uid' => $userId, 'session' => $aaSessionId, 'consent' => $consentId, 'json' => $aaData['raw_json']]
            );
        }
        
        // Save derived metrics
        $metrics = $aaData['metrics'];
        $stmt = DB::query('SELECT id FROM aa_derived_metrics WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
        $existingMetrics = $stmt->fetch();
        
        if ($existingMetrics) {
            DB::query(
                'UPDATE aa_derived_metrics SET primary_bank = :bank, avg_monthly_income = :income, 
                        avg_balance = :balance, total_emi_debits = :emi, salary_detected = :salary, updated_at = NOW() 
                 WHERE user_id = :uid',
                [
                    'bank' => $metrics['primary_bank'] ?? 'Unknown Bank',
                    'income' => $metrics['avg_monthly_income'],
                    'balance' => $metrics['avg_balance'],
                    'emi' => $metrics['total_emi_debits'],
                    'salary' => $metrics['salary_detected'] ? 1 : 0,
                    'uid' => $userId
                ]
            );
        } else {
            DB::query(
                'INSERT INTO aa_derived_metrics (user_id, primary_bank, avg_monthly_income, avg_balance, 
                        total_emi_debits, salary_detected) 
                 VALUES (:uid, :bank, :income, :balance, :emi, :salary)',
                [
                    'uid' => $userId,
                    'bank' => $metrics['primary_bank'] ?? 'Unknown Bank',
                    'income' => $metrics['avg_monthly_income'],
                    'balance' => $metrics['avg_balance'],
                    'emi' => $metrics['total_emi_debits'],
                    'salary' => $metrics['salary_detected'] ? 1 : 0
                ]
            );
        }
        
        // Update customer monthly_income from AA
        DB::query(
            'UPDATE customers SET monthly_income = :income WHERE user_id = :uid',
            ['income' => $metrics['avg_monthly_income'], 'uid' => $userId]
        );
    }
    
    // Auto-fetch CIBIL data (simulated)
    $pan = $data['pan']['pan'] ?? '';
    if ($pan && $mobile) {
        $bureauData = bureau_fetch_mock_cibil($userId, $pan, $mobile);
        
        $rawJson = json_encode([
            'bureau' => 'MOCK_BUREAU',
            'score' => $bureauData['score'],
            'active_loans' => $bureauData['active_loans'],
            'max_dpd' => $bureauData['max_dpd'],
            'total_unsecured_exposure' => $bureauData['total_unsecured_exposure'],
            'total_overdue' => $bureauData['total_overdue'],
            'existing_emi_total' => $bureauData['existing_emi_total'],
            'trade_lines' => $bureauData['trade_lines'],
            'reference' => substr(sha1($pan . '|' . $mobile), 0, 12),
        ], JSON_THROW_ON_ERROR);
        
        // Save to cibil_reports
        $stmt = DB::query('SELECT id FROM cibil_reports WHERE user_id = :uid ORDER BY fetched_at DESC LIMIT 1', ['uid' => $userId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            DB::query(
                'UPDATE cibil_reports SET score = :score, active_loans = :loans, total_overdue = :overdue, 
                        max_dpd = :dpd, total_unsecured_exposure = :exposure, existing_emi_total = :emi, 
                        raw_json = :json, fetched_at = NOW() WHERE id = :id',
                [
                    'score' => $bureauData['score'],
                    'loans' => $bureauData['active_loans'],
                    'overdue' => $bureauData['total_overdue'],
                    'dpd' => $bureauData['max_dpd'],
                    'exposure' => $bureauData['total_unsecured_exposure'],
                    'emi' => $bureauData['existing_emi_total'],
                    'json' => $rawJson,
                    'id' => (int)$existing['id']
                ]
            );
            $reportId = (int)$existing['id'];
        } else {
            DB::query(
                'INSERT INTO cibil_reports (user_id, bureau_name, score, active_loans, total_overdue, max_dpd, 
                        total_unsecured_exposure, existing_emi_total, raw_json, fetched_at) 
                 VALUES (:uid, "MOCK_BUREAU", :score, :loans, :overdue, :dpd, :exposure, :emi, :json, NOW())',
                [
                    'uid' => $userId,
                    'score' => $bureauData['score'],
                    'loans' => $bureauData['active_loans'],
                    'overdue' => $bureauData['total_overdue'],
                    'dpd' => $bureauData['max_dpd'],
                    'exposure' => $bureauData['total_unsecured_exposure'],
                    'emi' => $bureauData['existing_emi_total'],
                    'json' => $rawJson
                ]
            );
            $reportId = (int) DB::getConnection()->lastInsertId();
        }
        
        // Save trade lines
        DB::query('DELETE FROM bureau_trade_lines WHERE report_id = :rid', ['rid' => $reportId]);
        foreach ($bureauData['trade_lines'] as $line) {
            DB::query(
                'INSERT INTO bureau_trade_lines (report_id, lender_name, product_type, sanctioned_amount, 
                        current_balance, emi_amount, status, dpd_bucket, opened_on, closed_on) 
                 VALUES (:rid, :lender, :product, :sanctioned, :balance, :emi, :status, :dpd, :opened, :closed)',
                [
                    'rid' => $reportId,
                    'lender' => $line['lender_name'],
                    'product' => $line['product_type'],
                    'sanctioned' => $line['sanctioned_amount'],
                    'balance' => $line['current_balance'],
                    'emi' => $line['emi_amount'],
                    'status' => $line['status'],
                    'dpd' => $line['dpd_bucket'],
                    'opened' => $line['opened_on'] ?? null,
                    'closed' => $line['closed_on'] ?? null
                ]
            );
        }
    }
    
    // Calculate eligibility
    $stmt = DB::query('SELECT * FROM loan_products WHERE status = "ACTIVE" ORDER BY id LIMIT 1');
    $product = $stmt->fetch();
    
    // If no active loan product is configured, fall back to generic limits
    if (!$product) {
        $product = [
            'min_amount' => 10000,
            'max_amount' => 500000,
        ];
    }
    
    // Get AA income and CIBIL score
    $stmt = DB::query(
        'SELECT avg_monthly_income, total_emi_debits FROM aa_derived_metrics WHERE user_id = :uid LIMIT 1',
        ['uid' => $userId]
    );
    $aa = $stmt->fetch() ?: [];
    
    $stmt = DB::query(
        'SELECT score, existing_emi_total FROM cibil_reports WHERE user_id = :uid ORDER BY fetched_at DESC LIMIT 1',
        ['uid' => $userId]
    );
    $cibil = $stmt->fetch() ?: [];
    
    $monthlyIncome = (float) ($aa['avg_monthly_income'] ?? 50000);
    $cibilScore = (int) ($cibil['score'] ?? 650);
    $existingEmi = (float) ($aa['total_emi_debits'] ?? 0);
    
    // FOIR calculation (50% of income)
    $maxEmi = ($monthlyIncome * 0.50) - $existingEmi;
    if ($maxEmi < 0) {
        $maxEmi = 0;
    }
    
    // Calculate eligible amount based on EMI
    $roi = $cibilScore >= 750 ? 12.0 : ($cibilScore >= 650 ? 15.0 : 18.0);
    $tenure = 24; // Default 24 months
    
    if ($maxEmi > 0) {
        // Reverse calculate principal from EMI
        $r = $roi / 12 / 100;
        $n = $tenure;
        $factor = pow(1 + $r, $n);
        $eligibleAmount = $maxEmi * ($factor - 1) / ($r * $factor);
    } else {
        $eligibleAmount = 0;
    }
    
    // Cap at product max/min
    $eligibleAmount = min($eligibleAmount, (float) $product['max_amount']);
    $eligibleAmount = max($eligibleAmount, (float) $product['min_amount']);
    
    // Calculate EMI
    $emi = calculate_emi($eligibleAmount, $roi, $tenure);
    
    // Fees
    $processingFee = min($eligibleAmount * 0.02, 5000); // 2% or max 5000
    $platformFee = $eligibleAmount * 0.01; // 1%
    $netDisbursal = $eligibleAmount - $processingFee - $platformFee;
    
    // Create offer
    $offerId = instant_signup_create_offer($userId, [
        'offered_amount' => $eligibleAmount,
        'offered_roi' => $roi,
        'offered_tenure' => $tenure,
        'monthly_emi' => $emi,
        'processing_fee' => $processingFee,
        'platform_fee' => $platformFee,
        'net_disbursal' => $netDisbursal,
    ]);
    
    $_SESSION['instant_signup_data']['offer_id'] = $offerId;
    
    // Redirect to dashboard
    header('Location: ?module=dashboard&action=home');
    exit;
}

/**
 * Create user account.
 */
function instant_signup_create_user(array $data): int
{
    // Check if user exists
    $stmt = DB::query(
        'SELECT id FROM users WHERE email = :email OR mobile = :mobile LIMIT 1',
        ['email' => $data['email'], 'mobile' => $data['mobile']]
    );
    $existing = $stmt->fetch();
    
    if ($existing) {
        $userId = (int) $existing['id'];
        // Update user data
        DB::query(
            'UPDATE users SET name = :name WHERE id = :uid',
            ['name' => $data['name'], 'uid' => $userId]
        );
        // Auto-login
        auth_login([
            'id' => $userId,
            'role' => 'CUSTOMER',
            'name' => $data['name'],
        ]);
        return $userId;
    }
    
    $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
    
    DB::query(
        'INSERT INTO users (name, email, mobile, password_hash, role, status) 
         VALUES (:name, :email, :mobile, :password_hash, :role, :status)',
        [
            'name' => $data['name'],
            'email' => $data['email'],
            'mobile' => $data['mobile'],
            'password_hash' => $passwordHash,
            'role' => 'CUSTOMER',
            'status' => 'ACTIVE',
        ]
    );
    
    $userId = (int) DB::getConnection()->lastInsertId();
    
    // Auto-login
    auth_login([
        'id' => $userId,
        'role' => 'CUSTOMER',
        'name' => $data['name'],
    ]);
    
    return $userId;
}

/**
 * Create customer record.
 */
function instant_signup_create_customer(int $userId, array $data): void
{
    $stmt = DB::query('SELECT id FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    if ($stmt->fetch()) {
        // Update existing
        DB::query(
            'UPDATE customers SET dob = :dob WHERE user_id = :uid',
            ['dob' => $data['dob'] ?? null, 'uid' => $userId]
        );
        return;
    }
    
    DB::query(
        'INSERT INTO customers (user_id, dob) VALUES (:uid, :dob)',
        [
            'uid' => $userId,
            'dob' => $data['dob'] ?? null,
        ]
    );
}

/**
 * Create instant loan offer.
 */
function instant_signup_create_offer(int $userId, array $offerData): int
{
    DB::query(
        'INSERT INTO instant_loan_offers (user_id, offered_amount, offered_roi, offered_tenure, 
                monthly_emi, processing_fee, platform_fee, net_disbursal, status, expires_at)
         VALUES (:uid, :amount, :roi, :tenure, :emi, :proc_fee, :plat_fee, :net, :status, 
                DATE_ADD(NOW(), INTERVAL 24 HOUR))',
        [
            'uid' => $userId,
            'amount' => $offerData['offered_amount'],
            'roi' => $offerData['offered_roi'],
            'tenure' => $offerData['offered_tenure'],
            'emi' => $offerData['monthly_emi'],
            'proc_fee' => $offerData['processing_fee'],
            'plat_fee' => $offerData['platform_fee'],
            'net' => $offerData['net_disbursal'],
            // Use PENDING as internal code for \"offered\" to match ENUM in schema
            'status' => 'PENDING',
        ]
    );
    
    return (int) DB::getConnection()->lastInsertId();
}

/**
 * Accept instant offer.
 */
function instant_signup_accept_offer(): void
{
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];
    $offerId = (int) ($_POST['offer_id'] ?? 0);

    if ($offerId <= 0) {
        echo json_encode(['ok' => false, 'message' => 'Invalid offer.']);
        exit;
    }

    // Get offer
    $stmt = DB::query('SELECT * FROM instant_loan_offers WHERE id = :id AND user_id = :uid', 
        ['id' => $offerId, 'uid' => $userId]);
    $offer = $stmt->fetch();
    
    if (!$offer || $offer['status'] !== 'PENDING') {
        echo json_encode(['ok' => false, 'message' => 'Offer not available.']);
        exit;
    }

    // Get product (optional – if none configured we still create application without a product mapping)
    $stmt = DB::query('SELECT * FROM loan_products WHERE status = "ACTIVE" ORDER BY id LIMIT 1');
    $product = $stmt->fetch() ?: null;
    $productId = $product ? (int) $product['id'] : null;

    // Create loan application
    DB::query(
        'INSERT INTO loan_applications (user_id, product_id, requested_amount, requested_tenure, 
                status, origin)
         VALUES (:uid, :pid, :amount, :tenure, "PRE_APPROVED", "INSTANT")',
        [
            'uid' => $userId,
            'pid' => $productId,
            'amount' => $offer['offered_amount'],
            'tenure' => $offer['offered_tenure'],
        ]
    );
    
    $applicationId = (int) DB::getConnection()->lastInsertId();

    // Update offer status
    DB::query(
        'UPDATE instant_loan_offers SET status = "ACCEPTED", accepted_at = NOW() WHERE id = :id',
        ['id' => $offerId]
    );

    echo json_encode(['ok' => true, 'application_id' => $applicationId]);
    exit;
}

/**
 * Log registration step.
 */
function instant_signup_log_step(int $step, array $data): void
{
    $sessionId = session_id();
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $userId = $_SESSION['instant_signup_data']['user_id'] ?? null;
    
    try {
        DB::query(
            'INSERT INTO registration_audit_logs (user_id, session_id, step_name, step_data, ip_address, user_agent)
             VALUES (:uid, :session, :step, :data, :ip, :ua)',
            [
                'uid' => $userId,
                'session' => $sessionId,
                'step' => 'step_' . $step,
                'data' => json_encode($data, JSON_THROW_ON_ERROR),
                'ip' => $ipAddress,
                'ua' => $userAgent,
            ]
        );
    } catch (Throwable $e) {
        // Log error but don't fail
        error_log('Failed to log registration step: ' . $e->getMessage());
    }
}
