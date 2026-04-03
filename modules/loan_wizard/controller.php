<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/db.php';
require_once BASE_PATH . '/lib/documents.php';
require_once BASE_PATH . '/lib/eligibility.php';
require_once BASE_PATH . '/lib/aa.php';
require_once BASE_PATH . '/lib/bureau.php';

/**
 * Loan Application Wizard - Multi-step application process.
 *
 * Routes:
 * - ?module=loan_wizard&action=start - Create new application and start wizard
 * - ?module=loan_wizard&action=step&step=1&application_id=X - Show step N
 * - ?module=loan_wizard&action=save_step&step=1&application_id=X - Save step N
 * - ?module=loan_wizard&action=submit&application_id=X - Final submit
 */
function loan_wizard_handle(string $action): void
{
    require_login();
    require_role('CUSTOMER');

    switch ($action) {
        case 'start':
            loan_wizard_start();
            break;

        case 'step':
            loan_wizard_show_step();
            break;

        case 'save_step':
            loan_wizard_save_step();
            break;

        case 'submit':
            loan_wizard_submit();
            break;

        case 'success':
            loan_wizard_success();
            break;

        case 'send_mobile_otp':
            loan_wizard_send_mobile_otp();
            break;

        case 'verify_mobile_otp':
            loan_wizard_verify_mobile_otp();
            break;

        case 'send_aadhaar_otp':
            loan_wizard_send_aadhaar_otp();
            break;

        case 'verify_aadhaar_otp':
            loan_wizard_verify_aadhaar_otp();
            break;

        case 'auto_save_step':
            loan_wizard_auto_save_step();
            break;

        default:
            loan_wizard_start();
            break;
    }
}

/**
 * Start wizard: create or find existing DRAFT application.
 */
function loan_wizard_start(): void
{
    $user = auth_user();
    $userId = (int) $user['id'];

    // Check for existing DRAFT application
    $stmt = DB::query(
        'SELECT id FROM loan_applications WHERE user_id = :uid AND status = "DRAFT" ORDER BY created_at DESC LIMIT 1',
        ['uid' => $userId]
    );
    $existing = $stmt->fetch();

    if ($existing) {
        $applicationId = (int) $existing['id'];
    } else {
        // Create new DRAFT application
        DB::query(
            'INSERT INTO loan_applications (user_id, status) VALUES (:user_id, "DRAFT")',
            ['user_id' => $userId]
        );
        $applicationId = (int) DB::getConnection()->lastInsertId();
    }

    header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId);
    exit;
}

/**
 * Show a specific wizard step.
 */
function loan_wizard_show_step(): void
{
    $user = auth_user();
    $userId = (int) $user['id'];
    $applicationId = (int) ($_GET['application_id'] ?? 0);
    $step = (int) ($_GET['step'] ?? 1);

    if ($applicationId <= 0) {
        header('Location: ?module=loan_wizard&action=start');
        exit;
    }

    // Redirect old steps > 7 to step 7 (review)
    if ($step > 7) {
        $_SESSION['flash_info'] = 'Step numbering has been updated. Redirecting...';
        header('Location: ?module=loan_wizard&action=step&step=7&application_id=' . $applicationId);
        exit;
    }

    // Verify application belongs to user
    $stmt = DB::query(
        'SELECT * FROM loan_applications WHERE id = :id AND user_id = :uid LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    $application = $stmt->fetch();
    if (!$application) {
        http_response_code(404);
        echo 'Application not found.';
        exit;
    }

    // Prevent jumping ahead - check if previous steps are complete
    if ($step > 1 && !loan_wizard_validate_progress($applicationId, $step)) {
        $firstIncomplete = loan_wizard_get_first_incomplete_step($applicationId);
        header('Location: ?module=loan_wizard&action=step&step=' . $firstIncomplete . '&application_id=' . $applicationId);
        exit;
    }

    $pageTitle = 'Loan Application - Step ' . $step;
    
    // Load existing data for pre-filling
    $stepData = loan_wizard_load_step_data($applicationId, $step, $userId);

    // Set variables for step indicator (make available to views)
    $currentStep = $step;
    
    // Determine step view
    $stepView = VIEW_PATH . '/loan_wizard/step' . $step . '.php';
    
    // Customer context: render wizard inside customer layout (no sidebar)
    $contentView = file_exists($stepView) ? $stepView : null;
    include VIEW_PATH . '/layout/customer_layout.php';
}

/**
 * Save step data.
 */
function loan_wizard_save_step(): void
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
    $step = (int) ($_POST['step'] ?? 0);

    if ($applicationId <= 0 || $step < 1 || $step > 7) {
        http_response_code(400);
        echo 'Invalid parameters.';
        exit;
    }

    // Verify application
    $stmt = DB::query(
        'SELECT * FROM loan_applications WHERE id = :id AND user_id = :uid LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    $application = $stmt->fetch();
    if (!$application) {
        http_response_code(404);
        echo 'Application not found.';
        exit;
    }

    // Save step data
    $result = loan_wizard_save_step_data($applicationId, $step, $userId, $_POST);

    if ($result['ok']) {
        $nextStep = $step < 7 ? $step + 1 : 7; // Step 7 is review
        header('Location: ?module=loan_wizard&action=step&step=' . $nextStep . '&application_id=' . $applicationId);
        exit;
    } else {
        http_response_code(400);
        echo $result['message'] ?? 'Failed to save step data.';
        exit;
    }
}

/**
 * Auto-save step data (AJAX endpoint, no redirect).
 */
function loan_wizard_auto_save_step(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $step = (int) ($_POST['step'] ?? 0);

    if ($applicationId <= 0 || $step < 1 || $step > 7) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => 'Invalid parameters.']);
        exit;
    }

    // Verify application
    $stmt = DB::query(
        'SELECT * FROM loan_applications WHERE id = :id AND user_id = :uid LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    $application = $stmt->fetch();
    if (!$application) {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'message' => 'Application not found.']);
        exit;
    }

    // Save step data (without validation errors for auto-save - allow partial saves)
    try {
        // For auto-save, we want to save partial data without strict validation
        // Set a flag to indicate this is an auto-save (not final submission)
        $result = loan_wizard_save_step_data($applicationId, $step, $userId, $_POST, true);
        header('Content-Type: application/json');
        echo json_encode($result);
    } catch (Throwable $e) {
        header('Content-Type: application/json');
        // For auto-save, don't fail on errors - just log and return success
        // This ensures user's partial data is preserved
        error_log('Auto-save error for step ' . $step . ': ' . $e->getMessage());
        echo json_encode(['ok' => true, 'message' => 'Auto-saved (some fields may need attention)']);
    }
    exit;
}

/**
 * Final submit application.
 */
function loan_wizard_submit(): void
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

    // Verify application
    $stmt = DB::query(
        'SELECT * FROM loan_applications WHERE id = :id AND user_id = :uid LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    $application = $stmt->fetch();
    if (!$application) {
        http_response_code(404);
        echo 'Application not found.';
        exit;
    }

    // Validate all steps are complete
    $validation = loan_wizard_validate_all_steps($applicationId);
    if (!$validation['ok']) {
        $firstIncomplete = loan_wizard_get_first_incomplete_step($applicationId);
        header('Location: ?module=loan_wizard&action=step&step=' . $firstIncomplete . '&application_id=' . $applicationId);
        exit;
    }

    // Run eligibility evaluation before submitting (if product_id exists)
    try {
        $stmt = DB::query(
            'SELECT product_id FROM loan_applications WHERE id = :id LIMIT 1',
            ['id' => $applicationId]
        );
        $app = $stmt->fetch();
        $productId = (int) ($app['product_id'] ?? 0);
        
        // Only run eligibility if product_id is set
        if ($productId > 0) {
            $eligibility = run_eligibility($applicationId);
            
            DB::query(
                'INSERT INTO eligibility_evaluations (user_id, loan_application_id, product_id, cibil_score, aa_income, aa_emi, foir, risk_band, eligible_amount, min_roi, max_roi, max_tenure, evaluation_status) 
                 VALUES (:uid, :appid, :pid, :score, :income, :emi, :foir, :risk, :amt, :minroi, :maxroi, :tenure, :status)
                 ON DUPLICATE KEY UPDATE 
                 cibil_score = VALUES(cibil_score), aa_income = VALUES(aa_income), aa_emi = VALUES(aa_emi), 
                 foir = VALUES(foir), risk_band = VALUES(risk_band), eligible_amount = VALUES(eligible_amount),
                 min_roi = VALUES(min_roi), max_roi = VALUES(max_roi), max_tenure = VALUES(max_tenure), 
                 evaluation_status = VALUES(evaluation_status)',
                [
                    'uid' => $userId,
                    'appid' => $applicationId,
                    'pid' => $productId,
                    'score' => $eligibility['cibil_score'],
                    'income' => $eligibility['aa_income'],
                    'emi' => $eligibility['aa_emi'],
                    'foir' => $eligibility['foir'],
                    'risk' => $eligibility['risk_band'],
                    'amt' => $eligibility['eligible_amount'],
                    'minroi' => $eligibility['default_roi'],
                    'maxroi' => $eligibility['default_roi'],
                    'tenure' => $eligibility['default_tenure'],
                    'status' => $eligibility['status'] === 'ELIGIBLE' ? 'ELIGIBLE' : 'REJECTED',
                ]
            );
            
            // Update application with eligibility results
            DB::query(
                'UPDATE loan_applications SET eligible_amount = :amt, default_roi = :roi, default_tenure_months = :tenure WHERE id = :id',
                [
                    'amt' => $eligibility['eligible_amount'],
                    'roi' => $eligibility['default_roi'],
                    'tenure' => $eligibility['default_tenure'],
                    'id' => $applicationId,
                ]
            );
        }
    } catch (Throwable $e) {
        // Log error but continue with submission
        error_log('Eligibility evaluation failed: ' . $e->getMessage());
    }

    // Update application status to SUBMITTED
    DB::query(
        'UPDATE loan_applications SET status = "SUBMITTED" WHERE id = :id',
        ['id' => $applicationId]
    );

    // Create lender_case entry for underwriting
    $stmtCase = DB::query(
        'SELECT id FROM lender_cases WHERE loan_application_id = :id LIMIT 1',
        ['id' => $applicationId]
    );
    if (!$stmtCase->fetch()) {
        DB::query(
            'INSERT INTO lender_cases (loan_application_id, verification_status)
             VALUES (:app_id, "PENDING")',
            ['app_id' => $applicationId]
        );
    }

    // Redirect to success page
    header('Location: ?module=loan_wizard&action=success&application_id=' . $applicationId);
    exit;
}

/**
 * Validate that progress allows reaching this step.
 */
function loan_wizard_validate_progress(int $applicationId, int $step): bool
{
    // Allow step 1 always
    if ($step === 1) {
        return true;
    }
    
    // Check all previous steps are complete
    for ($i = 1; $i < $step; $i++) {
        if (!loan_wizard_is_step_complete($applicationId, $i)) {
            return false;
        }
    }
    
    return true;
}

/**
 * Get first incomplete step.
 */
function loan_wizard_get_first_incomplete_step(int $applicationId): int
{
    // Check each step in order (1-7, step 7 is review)
    for ($i = 1; $i <= 7; $i++) {
        if (!loan_wizard_is_step_complete($applicationId, $i)) {
            return $i;
        }
    }
    return 7; // All complete, show review
}

/**
 * Check if a step is complete.
 */
function loan_wizard_is_step_complete(int $applicationId, int $step): bool
{
    $userId = (int) auth_user()['id'];

    switch ($step) {
        case 1: // Mobile OTP + CKYC or Aadhaar KYC
            // Check if KYC is already verified (backward compatibility)
            $stmt = DB::query(
                'SELECT kyc_status FROM kyc_details WHERE user_id = :uid LIMIT 1',
                ['uid' => $userId]
            );
            $kycDetails = $stmt->fetch();
            if ($kycDetails && $kycDetails['kyc_status'] === 'VERIFIED') {
                return true; // KYC already complete, allow proceeding
            }

            // Check mobile verified
            $stmt = DB::query('SELECT mobile_verified FROM users WHERE id = :uid LIMIT 1', ['uid' => $userId]);
            $user = $stmt->fetch();
            $mobileVerified = (bool)($user['mobile_verified'] ?? false);

            if (!$mobileVerified) {
                return false;
            }

            // Check CKYC verified
            $stmt = DB::query(
                'SELECT status FROM ckyc_records WHERE user_id = :uid ORDER BY fetched_at DESC LIMIT 1',
                ['uid' => $userId]
            );
            $ckyc = $stmt->fetch();
            $ckycVerified = $ckyc && $ckyc['status'] === 'VERIFIED';

            // Check Aadhaar KYC verified (fallback)
            $aadhaarVerified = $kycDetails && $kycDetails['kyc_status'] === 'VERIFIED';

            // Step 1 complete if mobile verified AND (CKYC verified OR Aadhaar verified)
            return $mobileVerified && ($ckycVerified || $aadhaarVerified);

        case 2: // Personal + Guardian + Address
            $stmt = DB::query(
                'SELECT c.pan, c.dob, c.marital_status, c.guardian_type, c.father_name, c.father_mobile,
                        c.secondary_guardian_type, c.mother_name, c.mother_mobile,
                        u.name
                 FROM customers c
                 JOIN users u ON u.id = c.user_id
                 WHERE c.user_id = :uid LIMIT 1',
                ['uid' => $userId]
            );
            $data = $stmt->fetch();
            if (!$data) {
                return false;
            }
            return !empty($data['pan']) && !empty($data['dob']) && 
                   !empty($data['marital_status']) && !empty($data['guardian_type']) && 
                   !empty($data['father_name']) && !empty($data['father_mobile']) && 
                   !empty($data['secondary_guardian_type']) && !empty($data['mother_name']) && 
                   !empty($data['mother_mobile']) && !empty($data['name']);

        case 3: // Employment
            $stmt = DB::query(
                'SELECT employment_type, monthly_income FROM customers WHERE user_id = :uid LIMIT 1',
                ['uid' => $userId]
            );
            $emp = $stmt->fetch();
            return $emp && !empty($emp['employment_type']) && (float)$emp['monthly_income'] > 0;

        case 4: // Loan details
            $stmt = DB::query(
                'SELECT requested_amount, requested_tenure FROM loan_applications WHERE id = :id LIMIT 1',
                ['id' => $applicationId]
            );
            $app = $stmt->fetch();
            return $app && (float)$app['requested_amount'] > 0 && (int)$app['requested_tenure'] > 0;

        case 5: // Documents
            $stmt = DB::query(
                'SELECT COUNT(*) AS c FROM documents WHERE loan_application_id = :id',
                ['id' => $applicationId]
            );
            $count = (int) $stmt->fetchColumn();
            return $count >= 2; // At least 2 documents

        case 6: // Video KYC
            $stmt = DB::query(
                'SELECT status FROM video_kyc WHERE loan_application_id = :id AND user_id = :uid ORDER BY completed_at DESC LIMIT 1',
                ['id' => $applicationId, 'uid' => $userId]
            );
            $videoKyc = $stmt->fetch();
            return $videoKyc && $videoKyc['status'] === 'SUCCESS';

        case 7: // Review
            return true; // Always accessible if reached

        default:
            return false;
    }
}

/**
 * Load data for a step to pre-fill forms.
 */
function loan_wizard_load_step_data(int $applicationId, int $step, int $userId): array
{
    $data = [];

    switch ($step) {
        case 1: // Mobile OTP + CKYC + Aadhaar KYC
            // Load PAN and mobile from signup (kyc_basic or users)
            $stmt = DB::query('SELECT * FROM kyc_basic WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
            $kyc = $stmt->fetch();
            $stmtUser = DB::query('SELECT name, mobile, mobile_verified FROM users WHERE id = :uid LIMIT 1', ['uid' => $userId]);
            $user = $stmtUser->fetch();
            $stmtCustomer = DB::query('SELECT pan FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
            $customer = $stmtCustomer->fetch();
            
            // Get PAN from kyc_basic (signup) or customer table
            $pan = $kyc['pan'] ?? $customer['pan'] ?? '';
            $mobile = $user['mobile'] ?? $kyc['mobile'] ?? '';
            $mobileVerified = (bool)($user['mobile_verified'] ?? false);
            
            // Load CKYC record
            $stmtCkyc = DB::query(
                'SELECT * FROM ckyc_records WHERE user_id = :uid ORDER BY fetched_at DESC LIMIT 1',
                ['uid' => $userId]
            );
            $ckycRecord = $stmtCkyc->fetch();
            $ckycVerified = $ckycRecord && $ckycRecord['status'] === 'VERIFIED';
            
            // Get PAN details from kyc_basic (signup verification)
            $panDob = $kyc['dob'] ?? '';
            $panName = $kyc['name'] ?? '';
            
            // Load KYC details (Aadhaar fallback)
            $stmtKycDetails = DB::query('SELECT * FROM kyc_details WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
            $kycDetails = $stmtKycDetails->fetch();
            $aadhaarVerified = $kycDetails && $kycDetails['kyc_status'] === 'VERIFIED';
            
            // Check if KYC already complete (backward compatibility)
            // Also check if kyc_details has VERIFIED status
            $kycComplete = $ckycVerified || $aadhaarVerified || ($kycDetails && $kycDetails['kyc_status'] === 'VERIFIED');
            
            $data = [
                'name' => $user['name'] ?? '',
                'mobile' => $mobile,
                'mobile_verified' => $mobileVerified,
                'pan' => $pan,
                'pan_status' => $kyc['status'] ?? 'VERIFIED', // Assume verified from signup
                'pan_dob' => $panDob,
                'pan_name' => $panName,
                'ckyc_status' => $ckycRecord['status'] ?? null,
                'ckyc_id' => $ckycRecord['ckyc_id'] ?? $kycDetails['ckyc_id'] ?? '',
                'ckyc_verified' => $ckycVerified,
                'ckyc_name' => $ckycRecord['name'] ?? '',
                'ckyc_dob' => $ckycRecord['dob'] ?? '',
                'ckyc_address' => $ckycRecord['address'] ?? '',
                'ckyc_father_name' => $ckycRecord['father_name'] ?? '',
                'aadhaar_status' => $kycDetails['kyc_status'] ?? 'PENDING',
                'aadhaar_last4' => $kycDetails['aadhaar_last4'] ?? '',
                'kyc_complete' => $kycComplete,
            ];
            break;

        case 2: // Personal + Guardian + Address
            // First get PAN verification data (Step 1 API result) - this is the source of truth
            $stmtKyc = DB::query('SELECT pan, dob, name, mobile FROM kyc_basic WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
            $kyc = $stmtKyc->fetch();
            
            // Get Aadhaar data for main address only (not for guardian name)
            $stmtKycDetails = DB::query('SELECT aadhaar_father_name FROM kyc_details WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
            $kycDetails = $stmtKycDetails->fetch();
            
            $stmt = DB::query('SELECT * FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
            $customer = $stmt->fetch();
            $stmtUser = DB::query('SELECT name, email, mobile FROM users WHERE id = :uid LIMIT 1', ['uid' => $userId]);
            $user = $stmtUser->fetch();
            
            // Priority: PAN DOB from Step 1 (kyc_basic) > Customer DOB
            // This ensures DOB from PAN verification API is used
            $dob = $kyc['dob'] ?? $customer['dob'] ?? '';
            // PAN from kyc_basic (Step 1 API result) or customer table
            $pan = $kyc['pan'] ?? $customer['pan'] ?? '';
            
            // Father name should only come from customer table (user manually filled), not from Aadhaar
            // Clear any mock/dummy father name values
            $fatherName = $customer['father_name'] ?? '';
            if ($fatherName === 'Mock Father Name' || $fatherName === 'Father Name') {
                $fatherName = '';
            }
            
            $data = [
                'name' => $user['name'] ?? $kyc['name'] ?? '',
                'dob' => $dob,
                'pan' => $pan,
                'gender' => $customer['gender'] ?? '',
                'marital_status' => $customer['marital_status'] ?? '',
                'guardian_type' => $customer['guardian_type'] ?? '',
                'father_name' => $fatherName,
                'father_mobile' => $customer['father_mobile'] ?? '',
                'secondary_guardian_type' => $customer['secondary_guardian_type'] ?? '',
                'mother_name' => $customer['mother_name'] ?? '',
                'mother_mobile' => $customer['mother_mobile'] ?? '',
                'alternate_email' => $customer['alternate_email'] ?? '',
                'current_address' => $customer['current_address'] ?? '',
                'current_city' => $customer['current_city'] ?? '',
                'current_state' => $customer['current_state'] ?? '',
                'current_pin' => $customer['current_pin'] ?? '',
                'address_type' => $customer['address_type'] ?? '',
                'main_address' => $customer['main_address'] ?? '',
                'main_city' => $customer['main_city'] ?? '',
                'main_state' => $customer['main_state'] ?? '',
                'main_pin' => $customer['main_pin'] ?? '',
            ];
            break;

        case 3: // Employment
            $stmt = DB::query('SELECT * FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
            $customer = $stmt->fetch();
            
            // Monthly income should NOT be pre-filled from AA data in customer wizard
            // AA data is for admin/lender reference only, customer must fill manually
            // Clear monthly_income if it matches AA data (auto-filled from AA)
            $monthlyIncome = $customer['monthly_income'] ?? '';
            if (!empty($monthlyIncome)) {
                $stmtAA = DB::query('SELECT avg_monthly_income FROM aa_derived_metrics WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
                $aa = $stmtAA->fetch();
                if ($aa && abs((float)$monthlyIncome - (float)$aa['avg_monthly_income']) < 0.01) {
                    // Monthly income matches AA data - clear it (AA data is for admin/lender, not customer wizard)
                    $monthlyIncome = '';
                }
            }
            
            $data = [
                'employment_type' => $customer['employment_type'] ?? '',
                'company_name' => $customer['company_name'] ?? '',
                'monthly_income' => $monthlyIncome, // Empty if from AA, only show user-entered values
                'other_income' => $customer['other_income'] ?? '',
                'years_in_job' => $customer['years_in_job'] ?? '',
                'income_mode' => $customer['income_mode'] ?? '',
                'salary_bank_name' => $customer['salary_bank_name'] ?? '',
                'salary_account_type' => $customer['salary_account_type'] ?? '',
                'salary_avg_credit' => $customer['salary_avg_credit'] ?? '',
                'salary_credit_day' => $customer['salary_credit_day'] ?? '',
            ];
            break;

        case 4: // Loan
            $stmt = DB::query('SELECT * FROM loan_applications WHERE id = :id LIMIT 1', ['id' => $applicationId]);
            $app = $stmt->fetch();
            $data = [
                'requested_amount' => $app['requested_amount'] ?? '',
                'requested_tenure' => $app['requested_tenure'] ?? '',
                'purpose' => $app['purpose'] ?? '',
                'preferred_emi_date' => $app['preferred_emi_date'] ?? '',
            ];
            break;

        case 5: // Documents
            $stmt = DB::query(
                'SELECT * FROM documents WHERE loan_application_id = :id ORDER BY doc_type',
                ['id' => $applicationId]
            );
            $data['documents'] = $stmt->fetchAll() ?: [];
            break;

        case 6: // Video KYC
            $stmt = DB::query(
                'SELECT * FROM video_kyc WHERE loan_application_id = :id AND user_id = :uid ORDER BY completed_at DESC LIMIT 1',
                ['id' => $applicationId, 'uid' => $userId]
            );
            $videoKyc = $stmt->fetch();
            if ($videoKyc) {
                $data = [
                    'video_kyc_status' => $videoKyc['status'] ?? '',
                    'liveliness' => $videoKyc['liveliness'] ?? '',
                    'id_match' => $videoKyc['id_match'] ?? '',
                    'remarks' => $videoKyc['remarks'] ?? '',
                ];
            }
            break;

        case 7: // Review
            $data = loan_wizard_load_all_data($applicationId, $userId);
            break;
    }

    return $data;
}

/**
 * Load all data for review step.
 */
function loan_wizard_load_all_data(int $applicationId, int $userId): array
{
    $data = [];

    // PAN verification
    $stmt = DB::query('SELECT * FROM kyc_basic WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $data['pan_verification'] = $stmt->fetch() ?: [];

    // Personal + Contact (includes guardian and main address)
    $stmt = DB::query('SELECT c.*, u.name, u.email, u.mobile FROM customers c JOIN users u ON u.id = c.user_id WHERE c.user_id = :uid LIMIT 1', ['uid' => $userId]);
    $data['personal_contact'] = $stmt->fetch() ?: [];
    
    // Get repayment mode from loan application
    $stmtApp = DB::query('SELECT repayment_mode FROM loan_applications WHERE id = :id LIMIT 1', ['id' => $applicationId]);
    $app = $stmtApp->fetch();
    if ($app) {
        $data['loan']['repayment_mode'] = $app['repayment_mode'] ?? '';
    }

    // Employment
    $stmt = DB::query('SELECT * FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $data['employment'] = $stmt->fetch() ?: [];

    // Loan
    $stmt = DB::query('SELECT la.*, lp.name AS product_name FROM loan_applications la LEFT JOIN loan_products lp ON lp.id = la.product_id WHERE la.id = :id LIMIT 1', ['id' => $applicationId]);
    $loanData = $stmt->fetch() ?: [];
    // Remove product_name if product_id is null
    if (empty($loanData['product_id'])) {
        unset($loanData['product_name']);
    }
    $data['loan'] = $loanData;

    // Aadhaar KYC
    $stmt = DB::query('SELECT * FROM kyc_details WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $data['kyc'] = $stmt->fetch() ?: [];

    // AA
    $stmt = DB::query('SELECT * FROM aa_derived_metrics WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $data['aa'] = $stmt->fetch() ?: [];

    // CIBIL
    $stmt = DB::query('SELECT * FROM cibil_reports WHERE user_id = :uid ORDER BY fetched_at DESC LIMIT 1', ['uid' => $userId]);
    $data['cibil'] = $stmt->fetch() ?: [];

    // Documents
    $stmt = DB::query('SELECT * FROM documents WHERE loan_application_id = :id ORDER BY doc_type', ['id' => $applicationId]);
    $data['documents'] = $stmt->fetchAll() ?: [];

    // Eligibility (if exists)
    $stmt = DB::query('SELECT * FROM eligibility_evaluations WHERE loan_application_id = :id ORDER BY created_at DESC LIMIT 1', ['id' => $applicationId]);
    $data['eligibility'] = $stmt->fetch() ?: [];

    // Video KYC
    $stmt = DB::query('SELECT * FROM video_kyc WHERE loan_application_id = :id AND user_id = :uid ORDER BY completed_at DESC LIMIT 1', ['id' => $applicationId, 'uid' => $userId]);
    $data['video_kyc'] = $stmt->fetch() ?: [];

    // CKYC records
    $stmt = DB::query('SELECT * FROM ckyc_records WHERE user_id = :uid ORDER BY fetched_at DESC LIMIT 1', ['uid' => $userId]);
    $data['ckyc'] = $stmt->fetch() ?: [];

    return $data;
}

/**
 * Save step data to database.
 */
function loan_wizard_save_step_data(int $applicationId, int $step, int $userId, array $post): array
{
    try {
        switch ($step) {
            case 1:
                // Step 1 no longer saves PAN/mobile (they're prefilled from signup)
                // OTP and CKYC are handled via separate actions
                return ['ok' => true];
            case 2:
                return loan_wizard_save_personal_contact($userId, $post);
            case 3:
                return loan_wizard_save_employment($userId, $post);
            case 4:
                return loan_wizard_save_loan($applicationId, $post);
            case 5:
                return loan_wizard_save_documents($applicationId, $userId, $post);
            case 6:
                return loan_wizard_save_video_kyc($applicationId, $userId, $post);
            case 7:
                return ['ok' => true]; // Review step - no save needed
            default:
                return ['ok' => false, 'message' => 'Invalid step'];
        }
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Save PAN verification (Step 1).
 */
function loan_wizard_save_pan_verification(int $userId, array $post): array
{
    $pan = strtoupper(trim($post['pan'] ?? ''));
    $panStatus = strtoupper(trim($post['pan_status'] ?? 'VERIFIED'));
    $panDob = trim($post['pan_dob'] ?? '');
    $panName = trim($post['pan_name'] ?? '');
    $panMobile = preg_replace('/\D+/', '', trim($post['pan_mobile'] ?? ''));

    if ($pan === '' || !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
        return ['ok' => false, 'message' => 'Invalid PAN format.'];
    }

    if ($panStatus === 'VERIFIED' && $panDob === '') {
        return ['ok' => false, 'message' => 'DOB as per PAN is required when verified.'];
    }

    // Save to kyc_basic (Step 1 PAN verification API result)
    $stmt = DB::query('SELECT id FROM kyc_basic WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $existing = $stmt->fetch();

    if ($existing) {
        DB::query(
            'UPDATE kyc_basic SET pan = :pan, dob = :dob, name = :name, mobile = :mobile, status = :status WHERE user_id = :uid',
            [
                'pan' => $pan,
                'dob' => $panDob ?: null,
                'name' => $panName ?: null,
                'mobile' => $panMobile ?: null,
                'status' => $panStatus,
                'uid' => $userId
            ]
        );
    } else {
        $stmtUser = DB::query('SELECT email, mobile FROM users WHERE id = :uid LIMIT 1', ['uid' => $userId]);
        $user = $stmtUser->fetch();
        DB::query(
            'INSERT INTO kyc_basic (user_id, pan, dob, name, email, mobile, status) VALUES (:uid, :pan, :dob, :name, :email, :mobile, :status)',
            [
                'uid' => $userId,
                'pan' => $pan,
                'dob' => $panDob ?: null,
                'name' => $panName ?: null,
                'email' => $user['email'] ?? '',
                'mobile' => $panMobile ?: ($user['mobile'] ?? ''),
                'status' => $panStatus,
            ]
        );
    }

    // If verified, update customer DOB and name if provided
    if ($panStatus === 'VERIFIED') {
        if ($panDob) {
            DB::query(
                'UPDATE customers SET dob = :dob WHERE user_id = :uid',
                ['dob' => $panDob, 'uid' => $userId]
            );
        }
        if ($panName) {
            DB::query(
                'UPDATE users SET name = :name WHERE id = :uid',
                ['name' => $panName, 'uid' => $userId]
            );
        }
        if ($panMobile && preg_match('/^[0-9]{10}$/', $panMobile)) {
            DB::query(
                'UPDATE users SET mobile = :mobile WHERE id = :uid',
                ['mobile' => $panMobile, 'uid' => $userId]
            );
        }
    }

    return ['ok' => true];
}

/**
 * Save personal + contact information (Step 2).
 * @param bool $isAutoSave If true, allows partial saves without strict validation
 */
function loan_wizard_save_personal_contact(int $userId, array $post, bool $isAutoSave = false): array
{
    $name = trim($post['name'] ?? '');
    $dob = trim($post['dob'] ?? '');
    $pan = strtoupper(trim($post['pan'] ?? ''));
    $gender = trim($post['gender'] ?? '');
    $maritalStatus = trim($post['marital_status'] ?? '');
    $guardianType = trim($post['guardian_type'] ?? '');
    $fatherName = trim($post['father_name'] ?? '');
    $fatherMobile = preg_replace('/\D+/', '', trim($post['father_mobile'] ?? ''));
    $secondaryGuardianType = trim($post['secondary_guardian_type'] ?? '');
    $motherName = trim($post['mother_name'] ?? '');
    $motherMobile = preg_replace('/\D+/', '', trim($post['mother_mobile'] ?? ''));
    $alternateEmail = trim($post['alternate_email'] ?? '');
    $currentAddress = trim($post['current_address'] ?? '');
    $currentCity = trim($post['current_city'] ?? '');
    $currentState = trim($post['current_state'] ?? '');
    $currentPin = trim($post['current_pin'] ?? '');
    $addressType = trim($post['address_type'] ?? '');

    // For auto-save, skip strict validation and save whatever is available
    if (!$isAutoSave) {
    if ($name === '' || $dob === '' || $pan === '' || $maritalStatus === '' || 
            $guardianType === '' || $fatherName === '' || $fatherMobile === '' ||
            $secondaryGuardianType === '' || $motherName === '' || $motherMobile === '' ||
            $currentAddress === '' || $currentCity === '' ||
        $currentState === '' || $currentPin === '') {
        return ['ok' => false, 'message' => 'All required fields must be filled.'];
        }
    }

    // For auto-save, skip format validation - just save what's there
    if (!$isAutoSave) {
        if ($pan !== '' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
        return ['ok' => false, 'message' => 'Invalid PAN format.'];
    }

        if ($fatherMobile !== '' && !preg_match('/^[0-9]{10}$/', $fatherMobile)) {
            return ['ok' => false, 'message' => 'Primary guardian mobile must be 10 digits.'];
        }

        if ($motherMobile !== '' && !preg_match('/^[0-9]{10}$/', $motherMobile)) {
            return ['ok' => false, 'message' => 'Secondary guardian mobile must be 10 digits.'];
    }

        if ($guardianType !== '' && !in_array($guardianType, ['FATHER', 'MOTHER', 'SPOUSE'], true)) {
            return ['ok' => false, 'message' => 'Invalid primary guardian type.'];
        }

        if ($secondaryGuardianType !== '' && !in_array($secondaryGuardianType, ['FATHER', 'MOTHER', 'SPOUSE'], true)) {
            return ['ok' => false, 'message' => 'Invalid secondary guardian type.'];
        }

        // Ensure primary and secondary guardians are different
        if ($guardianType !== '' && $secondaryGuardianType !== '' && $guardianType === $secondaryGuardianType) {
            return ['ok' => false, 'message' => 'Primary and secondary guardians must be different.'];
        }
    }

    // Update user name only (email and mobile are from signup)
    DB::query(
        'UPDATE users SET name = :name WHERE id = :id',
        ['name' => $name, 'id' => $userId]
    );

    // Upsert customer
    $stmt = DB::query('SELECT id FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Don't overwrite main address (from Aadhaar) - only update current address
        DB::query(
            'UPDATE customers SET pan = :pan, dob = :dob, gender = :gender, marital_status = :marital, 
                    guardian_type = :gtype, father_name = :fname, father_mobile = :fmobile, 
                    secondary_guardian_type = :sgtype, mother_name = :mname, mother_mobile = :mmobile,
                    alternate_email = :altemail, current_address = :caddr, current_city = :ccity, current_state = :cstate, 
                    current_pin = :cpin, address_type = :atype WHERE user_id = :uid',
            [
                'pan' => $pan, 'dob' => $dob, 'gender' => $gender ?: null, 'marital' => $maritalStatus,
                'gtype' => $guardianType, 'fname' => $fatherName, 'fmobile' => $fatherMobile,
                'sgtype' => $secondaryGuardianType, 'mname' => $motherName, 'mmobile' => $motherMobile,
                'altemail' => $alternateEmail ?: null, 'caddr' => $currentAddress, 'ccity' => $currentCity,
                'cstate' => $currentState, 'cpin' => $currentPin, 'atype' => $addressType ?: null,
                'uid' => $userId,
            ]
        );
    } else {
        DB::query(
            'INSERT INTO customers (user_id, pan, dob, gender, marital_status, guardian_type, father_name, father_mobile, 
                    secondary_guardian_type, mother_name, mother_mobile, alternate_email, current_address, current_city, current_state, 
                    current_pin, address_type) 
             VALUES (:uid, :pan, :dob, :gender, :marital, :gtype, :fname, :fmobile, :sgtype, :mname, :mmobile, :altemail, 
                    :caddr, :ccity, :cstate, :cpin, :atype)',
            [
                'uid' => $userId, 'pan' => $pan, 'dob' => $dob, 'gender' => $gender ?: null, 'marital' => $maritalStatus,
                'gtype' => $guardianType, 'fname' => $fatherName, 'fmobile' => $fatherMobile,
                'sgtype' => $secondaryGuardianType, 'mname' => $motherName, 'mmobile' => $motherMobile,
                'altemail' => $alternateEmail ?: null, 'caddr' => $currentAddress, 'ccity' => $currentCity,
                'cstate' => $currentState, 'cpin' => $currentPin, 'atype' => $addressType ?: null,
            ]
        );
    }

    return ['ok' => true];
}

/**
 * Save personal information (Step 1) - OLD FUNCTION, REPLACED.
 */
function loan_wizard_save_personal(int $userId, array $post): array
{
    $name = trim($post['name'] ?? '');
    $dob = trim($post['dob'] ?? '');
    $pan = strtoupper(trim($post['pan'] ?? ''));
    $maritalStatus = trim($post['marital_status'] ?? '');
    $fatherName = trim($post['father_name'] ?? '');
    $fatherMobile = preg_replace('/\D+/', '', trim($post['father_mobile'] ?? ''));
    $motherName = trim($post['mother_name'] ?? '');
    $motherMobile = preg_replace('/\D+/', '', trim($post['mother_mobile'] ?? ''));
    $alternateEmail = trim($post['alternate_email'] ?? '');

    if ($name === '' || $dob === '' || $pan === '' || $maritalStatus === '' || $fatherName === '' || $fatherMobile === '' || $motherName === '' || $motherMobile === '') {
        return ['ok' => false, 'message' => 'All required fields must be filled.'];
    }

    if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan)) {
        return ['ok' => false, 'message' => 'Invalid PAN format.'];
    }

    if (!preg_match('/^[0-9]{10}$/', $fatherMobile)) {
        return ['ok' => false, 'message' => 'Father\'s mobile must be 10 digits.'];
    }

    if (!preg_match('/^[0-9]{10}$/', $motherMobile)) {
        return ['ok' => false, 'message' => 'Mother\'s mobile must be 10 digits.'];
    }

    if ($alternateEmail !== '' && !filter_var($alternateEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Invalid alternate email format.'];
    }

    // Update user name
    DB::query('UPDATE users SET name = :name WHERE id = :id', ['name' => $name, 'id' => $userId]);

    // Upsert customer
    $stmt = DB::query('SELECT id FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $existing = $stmt->fetch();

    if ($existing) {
        DB::query(
            'UPDATE customers SET pan = :pan, dob = :dob, marital_status = :marital, father_name = :fname, father_mobile = :fmobile, mother_name = :mname, mother_mobile = :mmobile, alternate_email = :altemail WHERE user_id = :uid',
            [
                'pan' => $pan,
                'dob' => $dob,
                'marital' => $maritalStatus,
                'fname' => $fatherName,
                'fmobile' => $fatherMobile,
                'mname' => $motherName,
                'mmobile' => $motherMobile,
                'altemail' => $alternateEmail ?: null,
                'uid' => $userId,
            ]
        );
    } else {
        DB::query(
            'INSERT INTO customers (user_id, pan, dob, employment_type, monthly_income, marital_status, father_name, father_mobile, mother_name, mother_mobile, alternate_email) VALUES (:uid, :pan, :dob, "", 0, :marital, :fname, :fmobile, :mname, :mmobile, :altemail)',
            [
                'uid' => $userId,
                'pan' => $pan,
                'dob' => $dob,
                'marital' => $maritalStatus,
                'fname' => $fatherName,
                'fmobile' => $fatherMobile,
                'mname' => $motherName,
                'mmobile' => $motherMobile,
                'altemail' => $alternateEmail ?: null,
            ]
        );
    }

    return ['ok' => true];
}


/**
 * Save employment details (Step 3).
 */
function loan_wizard_save_employment(int $userId, array $post): array
{
    $employmentType = trim($post['employment_type'] ?? '');
    $companyName = trim($post['company_name'] ?? '');
    $monthlyIncome = (float) ($post['monthly_income'] ?? 0);
    $otherIncome = (float) ($post['other_income'] ?? 0);
    $yearsInJob = (int) ($post['years_in_job'] ?? 0);
    $incomeMode = trim($post['income_mode'] ?? '');
    $salaryBankName = trim($post['salary_bank_name'] ?? '');
    $salaryAccountType = trim($post['salary_account_type'] ?? '');
    $salaryAvgCredit = (float) ($post['salary_avg_credit'] ?? 0);
    $salaryCreditDay = (int) ($post['salary_credit_day'] ?? 0);
    
    // Note: repayment_mode removed from Step 3 - it's handled elsewhere if needed

    if ($employmentType === '' || $monthlyIncome <= 0) {
        return ['ok' => false, 'message' => 'Employment type and monthly income are required.'];
    }

    if ($incomeMode === '') {
        return ['ok' => false, 'message' => 'Income mode is required.'];
    }

    if ($incomeMode === 'ACCOUNT') {
        if ($salaryBankName === '' || $salaryAccountType === '' || $salaryAvgCredit <= 0 || $salaryCreditDay <= 0) {
            return ['ok' => false, 'message' => 'All bank salary fields are required for ACCOUNT income mode.'];
        }
    }

    $stmt = DB::query('SELECT id FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $existing = $stmt->fetch();

    if ($existing) {
        DB::query(
            'UPDATE customers SET employment_type = :type, company_name = :company, monthly_income = :income, 
                    other_income = :other, years_in_job = :years, income_mode = :imode, 
                    salary_bank_name = :bank, salary_account_type = :acctype, salary_avg_credit = :avgcredit, 
                    salary_credit_day = :creditday WHERE user_id = :uid',
            [
                'type' => $employmentType, 'company' => $companyName ?: null, 'income' => $monthlyIncome,
                'other' => $otherIncome, 'years' => $yearsInJob, 'imode' => $incomeMode,
                'bank' => $salaryBankName ?: null, 'acctype' => $salaryAccountType ?: null,
                'avgcredit' => $salaryAvgCredit > 0 ? $salaryAvgCredit : null,
                'creditday' => $salaryCreditDay > 0 ? $salaryCreditDay : null, 'uid' => $userId
            ]
        );
    } else {
        DB::query(
            'INSERT INTO customers (user_id, pan, dob, employment_type, company_name, monthly_income, other_income, years_in_job, income_mode, salary_bank_name, salary_account_type, salary_avg_credit, salary_credit_day) 
             VALUES (:uid, "", CURDATE(), :type, :company, :income, :other, :years, :imode, :bank, :acctype, :avgcredit, :creditday)',
            [
                'uid' => $userId, 'type' => $employmentType, 'company' => $companyName ?: null,
                'income' => $monthlyIncome, 'other' => $otherIncome, 'years' => $yearsInJob,
                'imode' => $incomeMode, 'bank' => $salaryBankName ?: null, 'acctype' => $salaryAccountType ?: null,
                'avgcredit' => $salaryAvgCredit > 0 ? $salaryAvgCredit : null,
                'creditday' => $salaryCreditDay > 0 ? $salaryCreditDay : null
            ]
        );
    }

    return ['ok' => true];
}

/**
 * Save loan details (Step 4).
 */
function loan_wizard_save_loan(int $applicationId, array $post): array
{
    $amount = (float) ($post['requested_amount'] ?? 0);
    $tenure = (int) ($post['requested_tenure'] ?? 0);
    $purpose = trim($post['purpose'] ?? '');
    $preferredEmiDate = trim($post['preferred_emi_date'] ?? '');

    if ($amount <= 0 || $tenure <= 0) {
        return ['ok' => false, 'message' => 'Amount and tenure are required.'];
    }

    // Pre-select EMI date near salary credit date if available
    $userId = (int) auth_user()['id'];
    if (empty($preferredEmiDate)) {
        $stmt = DB::query('SELECT salary_credit_day FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
        $customer = $stmt->fetch();
        if ($customer && !empty($customer['salary_credit_day'])) {
            $preferredEmiDate = (int) $customer['salary_credit_day'];
        }
    }

    DB::query(
        'UPDATE loan_applications SET requested_amount = :amt, requested_tenure = :ten, 
                purpose = :purpose, preferred_emi_date = :emi_date, status = "IN_PROGRESS" WHERE id = :id',
        [
            'amt' => $amount, 'ten' => $tenure, 'purpose' => $purpose ?: null,
            'emi_date' => $preferredEmiDate ?: null, 'id' => $applicationId
        ]
    );

    // Auto-fetch AA and CIBIL in background after loan details are saved
    loan_wizard_auto_fetch_aa_and_cibil($userId, $applicationId);

    return ['ok' => true];
}

/**
 * Auto-fetch AA and CIBIL data in background (not shown to customer).
 */
function loan_wizard_auto_fetch_aa_and_cibil(int $userId, int $applicationId): void
{
    try {
        // Fetch AA data
        $stmtUser = DB::query('SELECT mobile FROM users WHERE id = :uid LIMIT 1', ['uid' => $userId]);
        $user = $stmtUser->fetch();
        $mobile = $user['mobile'] ?? '';
        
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
        }
        
        // Fetch CIBIL data
        $stmtCustomer = DB::query('SELECT pan FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
        $customer = $stmtCustomer->fetch();
        $pan = $customer['pan'] ?? '';
        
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
    } catch (Throwable $e) {
        // Log error but don't fail the step
        error_log('Auto-fetch AA/CIBIL failed: ' . $e->getMessage());
    }
}

/**
 * Save Aadhaar KYC (Step 5).
 */
function loan_wizard_save_aadhaar_kyc(int $userId, array $post): array
{
    $kycStatus = strtoupper(trim($post['kyc_status'] ?? 'VERIFIED'));
    $pan = strtoupper(trim($post['pan'] ?? ''));
    $aadhaarLast4 = substr(trim($post['aadhaar_last4'] ?? ''), -4);
    $ckycId = trim($post['ckyc_id'] ?? '');

    if ($pan === '' || $aadhaarLast4 === '' || strlen($aadhaarLast4) !== 4) {
        return ['ok' => false, 'message' => 'PAN and Aadhaar last 4 digits are required.'];
    }

    if ($kycStatus === 'VERIFIED' && $ckycId === '') {
        // Generate CKYC ID if not provided
        $ckycId = bin2hex(random_bytes(16));
    }

    $stmt = DB::query('SELECT id FROM kyc_details WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $existing = $stmt->fetch();

    if ($existing) {
        DB::query(
            'UPDATE kyc_details SET pan = :pan, aadhaar_last4 = :aadhaar, ckyc_id = :ckyc, kyc_status = :status, completed_at = NOW() WHERE user_id = :uid',
            ['pan' => $pan, 'aadhaar' => $aadhaarLast4, 'ckyc' => $ckycId, 'status' => $kycStatus, 'uid' => $userId]
        );
    } else {
        DB::query(
            'INSERT INTO kyc_details (user_id, kyc_type, pan, aadhaar_last4, ckyc_id, kyc_status, completed_at, kyc_expires_at) 
             VALUES (:uid, "LOAN", :pan, :aadhaar, :ckyc, :status, NOW(), DATE_ADD(NOW(), INTERVAL 2 YEAR))',
            ['uid' => $userId, 'pan' => $pan, 'aadhaar' => $aadhaarLast4, 'ckyc' => $ckycId, 'status' => $kycStatus]
        );
    }

    return ['ok' => true];
}

/**
 * Send mobile OTP for Step 1 verification.
 */
function loan_wizard_send_mobile_otp(): void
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

    // Get user's mobile
    $stmt = DB::query('SELECT mobile FROM users WHERE id = :uid LIMIT 1', ['uid' => $userId]);
    $userData = $stmt->fetch();
    $mobile = $userData['mobile'] ?? '';

    if (empty($mobile) || strlen($mobile) !== 10) {
        http_response_code(400);
        echo 'Invalid mobile number.';
        exit;
    }

    // Generate 6-digit OTP
    $otp = str_pad((string)rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $otpHash = password_hash($otp, PASSWORD_DEFAULT);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    // Save OTP to database
    DB::query(
        'INSERT INTO otps (user_id, mobile, otp_hash, purpose, expires_at) VALUES (:uid, :mobile, :hash, :purpose, :expires)',
        [
            'uid' => $userId,
            'mobile' => $mobile,
            'hash' => $otpHash,
            'purpose' => 'MOBILE_VERIFY',
            'expires' => $expiresAt
        ]
    );

    // Store OTP in session for development mode (show on screen)
    $_SESSION['mobile_otp_' . $applicationId] = $otp;

    header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId . '&mobile_otp_sent=1');
    exit;
}

/**
 * Verify mobile OTP and trigger CKYC fetch.
 */
function loan_wizard_verify_mobile_otp(): void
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
    $otp = trim($_POST['otp'] ?? '');

    if (empty($otp) || strlen($otp) !== 6) {
        $_SESSION['flash_error'] = 'Invalid OTP format.';
        header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId);
        exit;
    }

    // Get user's mobile
    $stmt = DB::query('SELECT mobile FROM users WHERE id = :uid LIMIT 1', ['uid' => $userId]);
    $userData = $stmt->fetch();
    $mobile = $userData['mobile'] ?? '';

    // Find valid OTP
    $stmt = DB::query(
        'SELECT * FROM otps WHERE user_id = :uid AND mobile = :mobile AND purpose = :purpose AND expires_at > NOW() AND verified_at IS NULL ORDER BY created_at DESC LIMIT 1',
        ['uid' => $userId, 'mobile' => $mobile, 'purpose' => 'MOBILE_VERIFY']
    );
    $otpRecord = $stmt->fetch();

    if (!$otpRecord || !password_verify($otp, $otpRecord['otp_hash'])) {
        $_SESSION['flash_error'] = 'Invalid or expired OTP.';
        header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId);
        exit;
    }

    // Mark OTP as verified
    DB::query(
        'UPDATE otps SET verified_at = NOW() WHERE id = :id',
        ['id' => (int)$otpRecord['id']]
    );

    // Mark mobile as verified
    DB::query(
        'UPDATE users SET mobile_verified = 1 WHERE id = :uid',
        ['uid' => $userId]
    );

    // Get PAN from kyc_basic or customer
    $stmt = DB::query('SELECT pan FROM kyc_basic WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $kyc = $stmt->fetch();
    if (!$kyc || empty($kyc['pan'])) {
        $stmt = DB::query('SELECT pan FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
        $customer = $stmt->fetch();
        $pan = $customer['pan'] ?? '';
    } else {
        $pan = $kyc['pan'];
    }

    // Trigger CKYC fetch automatically
    $ckycResult = loan_wizard_fetch_ckyc($userId, $pan, $mobile);

    $_SESSION['flash_success'] = 'Mobile verified successfully!';
    header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId);
    exit;
}

/**
 * Fetch CKYC data (simulated API).
 */
function loan_wizard_fetch_ckyc(int $userId, string $pan, string $mobile): array
{
    // Simulate CKYC API call - 70% chance of VERIFIED, 30% NOT_FOUND
    $random = rand(1, 100);
    $status = $random <= 70 ? 'VERIFIED' : 'NOT_FOUND';

    if ($status === 'VERIFIED') {
        // Mock CKYC data
        $ckycId = 'CKYC' . strtoupper(bin2hex(random_bytes(8)));
        $name = 'John Doe'; // Would come from API
        $dob = '1990-01-15';
        $address = '123 Main Street, City, State 123456';
        $fatherName = 'Father Name';

        // Save to ckyc_records
        DB::query(
            'INSERT INTO ckyc_records (user_id, pan, mobile, ckyc_id, status, name, dob, address, father_name, fetched_at) 
             VALUES (:uid, :pan, :mobile, :ckyc_id, :status, :name, :dob, :addr, :father, NOW())',
            [
                'uid' => $userId,
                'pan' => $pan,
                'mobile' => $mobile,
                'ckyc_id' => $ckycId,
                'status' => $status,
                'name' => $name,
                'dob' => $dob,
                'addr' => $address,
                'father' => $fatherName
            ]
        );

        // Update kyc_details with CKYC verification
        $stmt = DB::query('SELECT id FROM kyc_details WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
        $existing = $stmt->fetch();

        if ($existing) {
            DB::query(
                'UPDATE kyc_details SET ckyc_id = :ckyc_id, kyc_status = "VERIFIED", completed_at = NOW() WHERE user_id = :uid',
                ['ckyc_id' => $ckycId, 'uid' => $userId]
            );
        } else {
            DB::query(
                'INSERT INTO kyc_details (user_id, kyc_type, pan, ckyc_id, kyc_status, completed_at, kyc_expires_at) 
                 VALUES (:uid, "LOAN", :pan, :ckyc_id, "VERIFIED", NOW(), DATE_ADD(NOW(), INTERVAL 2 YEAR))',
                ['uid' => $userId, 'pan' => $pan, 'ckyc_id' => $ckycId]
            );
        }

        return ['ok' => true, 'status' => 'VERIFIED', 'ckyc_id' => $ckycId];
    } else {
        // Save NOT_FOUND status
        DB::query(
            'INSERT INTO ckyc_records (user_id, pan, mobile, status, fetched_at) 
             VALUES (:uid, :pan, :mobile, :status, NOW())',
            [
                'uid' => $userId,
                'pan' => $pan,
                'mobile' => $mobile,
                'status' => $status
            ]
        );

        return ['ok' => true, 'status' => 'NOT_FOUND'];
    }
}

/**
 * Send Aadhaar OTP to linked phone number (Step 5).
 */
function loan_wizard_send_aadhaar_otp(): void
{
    require_login();
    require_role('CUSTOMER');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=loan_wizard&action=start');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash_error'] = 'Invalid CSRF token.';
        header('Location: ?module=loan_wizard&action=start');
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $aadhaarNumber = trim($_POST['aadhaar_number'] ?? '');

    if ($applicationId <= 0) {
        $_SESSION['flash_error'] = 'Invalid application ID.';
        header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId);
        exit;
    }

    // Verify application belongs to user
    $stmt = DB::query(
        'SELECT * FROM loan_applications WHERE id = :id AND user_id = :uid LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    $app = $stmt->fetch();
    if (!$app) {
        $_SESSION['flash_error'] = 'Application not found.';
        header('Location: ?module=loan_wizard&action=start');
        exit;
    }

    // Validate Aadhaar number
    if (!preg_match('/^[0-9]{12}$/', $aadhaarNumber)) {
        $_SESSION['flash_error'] = 'Invalid Aadhaar number. Must be 12 digits.';
        header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId);
        exit;
    }

    // Get user's mobile number
    $stmtUser = DB::query('SELECT mobile FROM users WHERE id = :id LIMIT 1', ['id' => $userId]);
    $userRow = $stmtUser->fetch();
    $mobile = $userRow['mobile'] ?? '';

    if ($mobile === '') {
        $_SESSION['flash_error'] = 'No mobile number on file. Please update your profile.';
        header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId);
        exit;
    }

    // Generate OTP
    $otpPlain = (string) random_int(100000, 999999);
    $otpHash = password_hash($otpPlain, PASSWORD_DEFAULT);
    $expiresAt = date('Y-m-d H:i:s', time() + 5 * 60); // 5 minutes

    // Store OTP in database
    DB::query(
        'INSERT INTO otps (user_id, mobile, otp_hash, expires_at, verified, created_at)
         VALUES (:user_id, :mobile, :otp_hash, :expires_at, 0, NOW())',
        [
            'user_id' => $userId,
            'mobile' => $mobile,
            'otp_hash' => $otpHash,
            'expires_at' => $expiresAt,
        ]
    );

    // Store Aadhaar number and OTP in session for verification
    $_SESSION['aadhaar_otp_' . $applicationId] = $otpPlain;
    $_SESSION['aadhaar_number_' . $applicationId] = $aadhaarNumber;

    $_SESSION['flash_success'] = 'OTP sent to your registered mobile number ending in ' . substr($mobile, -4);
    header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId . '&otp_sent=1');
    exit;
}

/**
 * Verify Aadhaar OTP and generate CKYC ID (Step 5).
 */
function loan_wizard_verify_aadhaar_otp(): void
{
    require_login();
    require_role('CUSTOMER');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=loan_wizard&action=start');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash_error'] = 'Invalid CSRF token.';
        header('Location: ?module=loan_wizard&action=start');
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $otpInput = trim($_POST['otp'] ?? '');

    if ($applicationId <= 0) {
        $_SESSION['flash_error'] = 'Invalid application ID.';
        header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId);
        exit;
    }

    // Verify application belongs to user
    $stmt = DB::query(
        'SELECT * FROM loan_applications WHERE id = :id AND user_id = :uid LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    $app = $stmt->fetch();
    if (!$app) {
        $_SESSION['flash_error'] = 'Application not found.';
        header('Location: ?module=loan_wizard&action=start');
        exit;
    }

    // Validate OTP format
    if (!preg_match('/^[0-9]{6}$/', $otpInput)) {
        $_SESSION['flash_error'] = 'Invalid OTP format. Must be 6 digits.';
        header('Location: ?module=loan_wizard&action=step&step=5&application_id=' . $applicationId . '&otp_sent=1');
        exit;
    }

    // Get stored OTP from session
    $storedOtp = $_SESSION['aadhaar_otp_' . $applicationId] ?? '';
    $aadhaarNumber = $_SESSION['aadhaar_number_' . $applicationId] ?? '';

    if ($storedOtp === '' || $aadhaarNumber === '') {
        $_SESSION['flash_error'] = 'OTP session expired. Please request a new OTP.';
        header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId);
        exit;
    }

    // Verify OTP (for MVP, compare with session; in production, verify from database)
    if ($otpInput !== $storedOtp) {
        $_SESSION['flash_error'] = 'Invalid OTP. Please try again.';
        header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId . '&otp_sent=1');
        exit;
    }

    // Get PAN from kyc_basic
    $stmtKyc = DB::query('SELECT pan FROM kyc_basic WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $kycBasic = $stmtKyc->fetch();
    $pan = $kycBasic['pan'] ?? '';

    if ($pan === '') {
        $_SESSION['flash_error'] = 'PAN not found. Please complete PAN verification first.';
        header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId);
        exit;
    }

    // Generate CKYC ID
    $ckycId = 'CKYC' . strtoupper(bin2hex(random_bytes(8)));

    // Simulate Aadhaar API response (mock data)
    $aadhaarName = 'Mock Aadhaar Name';
    $aadhaarDob = date('Y-m-d', strtotime('-25 years'));
    $aadhaarFatherName = 'Mock Father Name';
    $aadhaarAddress = '123 Mock Street, Mock Area';
    $aadhaarCity = 'Mumbai';
    $aadhaarState = 'Maharashtra';
    $aadhaarPin = '400001';

    // Save KYC details with Aadhaar father name
    $aadhaarLast4 = substr($aadhaarNumber, -4);
    $stmt = DB::query('SELECT id FROM kyc_details WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $existing = $stmt->fetch();

    if ($existing) {
        DB::query(
            'UPDATE kyc_details SET pan = :pan, aadhaar_last4 = :aadhaar, aadhaar_father_name = :father, ckyc_id = :ckyc, kyc_status = "VERIFIED", completed_at = NOW() WHERE user_id = :uid',
            ['pan' => $pan, 'aadhaar' => $aadhaarLast4, 'father' => $aadhaarFatherName, 'ckyc' => $ckycId, 'uid' => $userId]
        );
    } else {
        DB::query(
            'INSERT INTO kyc_details (user_id, kyc_type, pan, aadhaar_last4, aadhaar_father_name, ckyc_id, kyc_status, completed_at, kyc_expires_at) 
             VALUES (:uid, "LOAN", :pan, :aadhaar, :father, :ckyc, "VERIFIED", NOW(), DATE_ADD(NOW(), INTERVAL 2 YEAR))',
            ['uid' => $userId, 'pan' => $pan, 'aadhaar' => $aadhaarLast4, 'father' => $aadhaarFatherName, 'ckyc' => $ckycId]
        );
    }

    // Save Aadhaar address as main address
    DB::query(
        'UPDATE customers SET main_address = :addr, main_city = :city, main_state = :state, main_pin = :pin WHERE user_id = :uid',
        ['addr' => $aadhaarAddress, 'city' => $aadhaarCity, 'state' => $aadhaarState, 'pin' => $aadhaarPin, 'uid' => $userId]
    );

    // Don't pre-fill father name from Aadhaar - user will fill manually

    // Clear session data
    unset($_SESSION['aadhaar_otp_' . $applicationId], $_SESSION['aadhaar_number_' . $applicationId]);

    // Mark OTP as verified in database
    $stmtOtp = DB::query(
        'SELECT id FROM otps WHERE user_id = :uid AND verified = 0 ORDER BY created_at DESC LIMIT 1',
        ['uid' => $userId]
    );
    $otpRow = $stmtOtp->fetch();
    if ($otpRow) {
        DB::query('UPDATE otps SET verified = 1 WHERE id = :id', ['id' => (int)$otpRow['id']]);
    }

    $_SESSION['flash_success'] = 'Aadhaar KYC verified successfully! CKYC ID: ' . $ckycId;
    header('Location: ?module=loan_wizard&action=step&step=1&application_id=' . $applicationId);
    exit;
}

/**
 * Save Account Aggregator data (Step 6).
 */
function loan_wizard_save_aa(int $userId, array $post): array
{
    $primaryBank = trim($post['primary_bank'] ?? '');
    $avgMonthlyIncome = (float) ($post['avg_monthly_income'] ?? 0);
    $avgBalance = (float) ($post['avg_balance'] ?? 0);
    $totalEmiDebits = (float) ($post['total_emi_debits'] ?? 0);

    if ($primaryBank === '' || $avgMonthlyIncome <= 0) {
        return ['ok' => false, 'message' => 'Primary bank and average monthly income are required.'];
    }

    // Get user mobile for mock data generation
    $stmtUser = DB::query('SELECT mobile FROM users WHERE id = :uid LIMIT 1', ['uid' => $userId]);
    $user = $stmtUser->fetch();
    $mobile = $user['mobile'] ?? '';

    // Generate mock AA data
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
            [
                'session' => $aaSessionId, 'consent' => $consentId, 'json' => $aaData['raw_json'],
                'uid' => $userId
            ]
        );
    } else {
        DB::query(
            'INSERT INTO bank_aa_data (user_id, aa_session_id, consent_id, status, raw_json_encrypted, fetched_at) 
             VALUES (:uid, :session, :consent, "SUCCESS", :json, NOW())',
            [
                'uid' => $userId, 'session' => $aaSessionId, 'consent' => $consentId,
                'json' => $aaData['raw_json']
            ]
        );
    }

    // Save derived metrics (use provided values or fallback to mock)
    $metrics = $aaData['metrics'];
    $stmt = DB::query('SELECT id FROM aa_derived_metrics WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $existingMetrics = $stmt->fetch();

    if ($existingMetrics) {
        DB::query(
            'UPDATE aa_derived_metrics SET primary_bank = :bank, avg_monthly_income = :income, 
                    avg_balance = :balance, total_emi_debits = :emi, salary_detected = :salary, updated_at = NOW() 
             WHERE user_id = :uid',
            [
                'bank' => $primaryBank, 'income' => $avgMonthlyIncome > 0 ? $avgMonthlyIncome : $metrics['avg_monthly_income'],
                'balance' => $avgBalance > 0 ? $avgBalance : $metrics['avg_balance'],
                'emi' => $totalEmiDebits > 0 ? $totalEmiDebits : $metrics['total_emi_debits'],
                'salary' => $metrics['salary_detected'] ? 1 : 0, 'uid' => $userId
            ]
        );
    } else {
        DB::query(
            'INSERT INTO aa_derived_metrics (user_id, primary_bank, avg_monthly_income, avg_balance, 
                    total_emi_debits, salary_detected) 
             VALUES (:uid, :bank, :income, :balance, :emi, :salary)',
            [
                'uid' => $userId, 'bank' => $primaryBank,
                'income' => $avgMonthlyIncome > 0 ? $avgMonthlyIncome : $metrics['avg_monthly_income'],
                'balance' => $avgBalance > 0 ? $avgBalance : $metrics['avg_balance'],
                'emi' => $totalEmiDebits > 0 ? $totalEmiDebits : $metrics['total_emi_debits'],
                'salary' => $metrics['salary_detected'] ? 1 : 0
            ]
        );
    }

    return ['ok' => true];
}

/**
 * Save CIBIL/Bureau data (Step 7).
 */
function loan_wizard_save_cibil(int $userId, array $post): array
{
    $score = (int) ($post['score'] ?? 0);
    $activeLoans = (int) ($post['active_loans'] ?? 0);
    $totalOverdue = (float) ($post['total_overdue'] ?? 0);
    $maxDpd = (int) ($post['max_dpd'] ?? 0);
    $unsecuredExposure = (float) ($post['unsecured_exposure'] ?? 0);

    if ($score <= 0 || $score > 900) {
        return ['ok' => false, 'message' => 'Valid CIBIL score (1-900) is required.'];
    }

    // Get user PAN and mobile for mock data generation
    $stmtCustomer = DB::query('SELECT pan FROM customers WHERE user_id = :uid LIMIT 1', ['uid' => $userId]);
    $customer = $stmtCustomer->fetch();
    $stmtUser = DB::query('SELECT mobile FROM users WHERE id = :uid LIMIT 1', ['uid' => $userId]);
    $user = $stmtUser->fetch();
    
    $pan = $customer['pan'] ?? '';
    $mobile = $user['mobile'] ?? '';

    // Generate mock bureau data
    $bureauData = bureau_fetch_mock_cibil($userId, $pan, $mobile);
    
    // Use provided values or fallback to mock
    $finalScore = $score > 0 ? $score : $bureauData['score'];
    $finalActiveLoans = $activeLoans > 0 ? $activeLoans : $bureauData['active_loans'];
    $finalOverdue = $totalOverdue > 0 ? $totalOverdue : $bureauData['total_overdue'];
    $finalMaxDpd = $maxDpd > 0 ? $maxDpd : $bureauData['max_dpd'];
    $finalExposure = $unsecuredExposure > 0 ? $unsecuredExposure : $bureauData['total_unsecured_exposure'];
    $finalEmiTotal = $bureauData['existing_emi_total'];

    // Build raw JSON
    $rawJson = json_encode([
        'bureau' => 'MOCK_BUREAU',
        'score' => $finalScore,
        'active_loans' => $finalActiveLoans,
        'max_dpd' => $finalMaxDpd,
        'total_unsecured_exposure' => $finalExposure,
        'total_overdue' => $finalOverdue,
        'existing_emi_total' => $finalEmiTotal,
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
                'score' => $finalScore, 'loans' => $finalActiveLoans, 'overdue' => $finalOverdue,
                'dpd' => $finalMaxDpd, 'exposure' => $finalExposure, 'emi' => $finalEmiTotal,
                'json' => $rawJson, 'id' => (int)$existing['id']
            ]
        );
        $reportId = (int)$existing['id'];
    } else {
        DB::query(
            'INSERT INTO cibil_reports (user_id, bureau_name, score, active_loans, total_overdue, max_dpd, 
                    total_unsecured_exposure, existing_emi_total, raw_json, fetched_at) 
             VALUES (:uid, "MOCK_BUREAU", :score, :loans, :overdue, :dpd, :exposure, :emi, :json, NOW())',
            [
                'uid' => $userId, 'score' => $finalScore, 'loans' => $finalActiveLoans, 'overdue' => $finalOverdue,
                'dpd' => $finalMaxDpd, 'exposure' => $finalExposure, 'emi' => $finalEmiTotal, 'json' => $rawJson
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
                'rid' => $reportId, 'lender' => $line['lender_name'], 'product' => $line['product_type'],
                'sanctioned' => $line['sanctioned_amount'], 'balance' => $line['current_balance'],
                'emi' => $line['emi_amount'], 'status' => $line['status'], 'dpd' => $line['dpd_bucket'],
                'opened' => $line['opened_on'] ?? null, 'closed' => $line['closed_on'] ?? null
            ]
        );
    }

    return ['ok' => true];
}

/**
 * Save documents (Step 5).
 */
function loan_wizard_save_documents(int $applicationId, int $userId, array $post): array
{
    // Document upload is handled separately via documents module
    // This step just validates that documents exist
    return ['ok' => true];
}

/**
 * Save Video KYC (Step 6).
 */
function loan_wizard_save_video_kyc(int $applicationId, int $userId, array $post): array
{
    $status = strtoupper(trim($post['video_kyc_status'] ?? ''));
    $liveliness = strtoupper(trim($post['liveliness'] ?? ''));
    $idMatch = strtoupper(trim($post['id_match'] ?? ''));
    $remarks = trim($post['remarks'] ?? '');

    if ($status === '' || !in_array($status, ['SUCCESS', 'FAILED', 'PENDING'], true)) {
        return ['ok' => false, 'message' => 'Valid video KYC status is required.'];
    }

    if ($liveliness === '' || !in_array($liveliness, ['PASS', 'FAIL'], true)) {
        return ['ok' => false, 'message' => 'Liveliness check result is required.'];
    }

    if ($idMatch === '' || !in_array($idMatch, ['PASS', 'FAIL'], true)) {
        return ['ok' => false, 'message' => 'ID match result is required.'];
    }

    // Business rule: SUCCESS only if both liveliness and id_match are PASS
    if ($status === 'SUCCESS' && ($liveliness !== 'PASS' || $idMatch !== 'PASS')) {
        return ['ok' => false, 'message' => 'Video KYC cannot be SUCCESS if liveliness or ID match failed.'];
    }

    // Check if video_kyc record exists
    $stmt = DB::query(
        'SELECT id FROM video_kyc WHERE loan_application_id = :id AND user_id = :uid ORDER BY completed_at DESC LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    $existing = $stmt->fetch();

    if ($existing) {
        DB::query(
            'UPDATE video_kyc SET status = :status, liveliness = :liveliness, id_match = :id_match, remarks = :remarks, completed_at = NOW() WHERE id = :id',
            [
                'status' => $status,
                'liveliness' => $liveliness,
                'id_match' => $idMatch,
                'remarks' => $remarks ?: null,
                'id' => (int)$existing['id']
            ]
        );
    } else {
        DB::query(
            'INSERT INTO video_kyc (user_id, loan_application_id, status, liveliness, id_match, remarks, completed_at) VALUES (:uid, :appid, :status, :liveliness, :id_match, :remarks, NOW())',
            [
                'uid' => $userId,
                'appid' => $applicationId,
                'status' => $status,
                'liveliness' => $liveliness,
                'id_match' => $idMatch,
                'remarks' => $remarks ?: null
            ]
        );
    }

    // Update loan application with video KYC status
    DB::query(
        'UPDATE loan_applications SET video_kyc_status = :status WHERE id = :id',
        ['status' => $status, 'id' => $applicationId]
    );

    return ['ok' => true];
}

/**
 * Validate all steps before final submit.
 */
function loan_wizard_validate_all_steps(int $applicationId): array
{
    $userId = (int) auth_user()['id'];

    for ($i = 1; $i <= 6; $i++) {
        if (!loan_wizard_is_step_complete($applicationId, $i)) {
            return ['ok' => false, 'message' => 'Step ' . $i . ' is incomplete.'];
        }
    }

    return ['ok' => true];
}

/**
 * Show success page after submission.
 */
function loan_wizard_success(): void
{
    $user = auth_user();
    $userId = (int) $user['id'];
    $applicationId = (int) ($_GET['application_id'] ?? 0);

    if ($applicationId <= 0) {
        header('Location: ?module=customer&action=index');
        exit;
    }

    // Verify application belongs to user
    $stmt = DB::query(
        'SELECT * FROM loan_applications WHERE id = :id AND user_id = :uid LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    $application = $stmt->fetch();
    if (!$application) {
        http_response_code(404);
        echo 'Application not found.';
        exit;
    }

    // Load all data for display
    $data = loan_wizard_load_all_data($applicationId, $userId);
    
    // Check completion status for each step
    $stepStatus = [];
    for ($i = 1; $i <= 7; $i++) {
        $stepStatus[$i] = loan_wizard_is_step_complete($applicationId, $i);
    }

    // Redirect to customer dashboard after successful submission
    header('Location: ?module=customer&action=index');
    exit;
}

