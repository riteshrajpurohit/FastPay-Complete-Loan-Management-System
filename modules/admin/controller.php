<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/db.php';
require_once BASE_PATH . '/lib/activity_log.php';

/**
 * Admin module controller.
 *
 * Loan product management:
 * - ?module=admin&action=products
 * - ?module=admin&action=product_create
 * - ?module=admin&action=product_create_submit
 * - ?module=admin&action=product_edit&id={id}
 * - ?module=admin&action=product_edit_submit&id={id}
 * - ?module=admin&action=product_toggle_status&id={id}
 */
function admin_handle(string $action): void
{
    require_role('ADMIN');

    switch ($action) {
        case 'dashboard':
        case 'index':
            admin_dashboard();
            break;

        case 'products':
            admin_products_list();
            break;

        case 'product_create':
            admin_product_form();
            break;

        case 'product_create_submit':
            admin_product_create_submit();
            break;

        case 'product_edit':
            admin_product_form(true);
            break;

        case 'product_edit_submit':
            admin_product_edit_submit();
            break;

        case 'product_toggle_status':
            admin_product_toggle_status();
            break;

        case 'reports':
            admin_reports();
            break;

        case 'customers':
            admin_customers_list();
            break;

        case 'customer_view':
            admin_customer_view();
            break;

        case 'lenders':
            admin_lenders_list();
            break;

        case 'lender_view':
            admin_lender_view();
            break;

        case 'lender_update_status':
            admin_lender_update_status();
            break;

        case 'applications':
            admin_applications_list();
            break;

        case 'application_view':
            admin_application_view();
            break;

        case 'assign_lender':
            admin_assign_lender();
            break;

        case 'admin_approve':
            admin_approve_application();
            break;

        case 'admin_reject':
            admin_reject_application();
            break;

        case 'logs':
            admin_activity_logs();
            break;

        default:
            admin_dashboard();
            break;
    }
}

function admin_products_list(): void
{
    $pageTitle = 'Loan Products';

    $stmt = DB::query('SELECT * FROM loan_products ORDER BY name ASC');
    $products = $stmt->fetchAll() ?: [];

    include VIEW_PATH . '/layout/header.php';
    ?>
    <main>
        <h1>Loan Products</h1>
        <div class="d-flex gap-2 mb-3">
            <a class="btn btn-primary" href="?module=admin&action=product_create">Create new product</a>
            <a class="btn btn-secondary" href="?module=admin&action=reports">View reports</a>
            <a class="btn btn-secondary" href="?module=admin&action=dashboard">Dashboard</a>
        </div>
        <table border="1" cellpadding="4" cellspacing="0">
            <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Type</th>
                <th>Amount Range</th>
                <th>Tenure Range</th>
                <th>ROI Range</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= (int) $p['id']; ?></td>
                    <td><?= h($p['name']); ?></td>
                    <td><?= h($p['type']); ?></td>
                    <td><?= h($p['min_amount']); ?> - <?= h($p['max_amount']); ?></td>
                    <td><?= (int) $p['min_tenure']; ?> - <?= (int) $p['max_tenure']; ?> months</td>
                    <td><?= h($p['min_roi']); ?> - <?= h($p['max_roi']); ?> %</td>
                    <td><?= h($p['status']); ?></td>
                    <td>
                        <a href="?module=admin&action=product_edit&id=<?= (int) $p['id']; ?>">Edit</a>
                        |
                        <a href="?module=admin&action=product_toggle_status&id=<?= (int) $p['id']; ?>">
                            <?= $p['status'] === 'ACTIVE' ? 'Deactivate' : 'Activate'; ?>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </main>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Render product create/edit form.
 *
 * @param bool $isEdit
 */
function admin_product_form(bool $isEdit = false): void
{
    $pageTitle = $isEdit ? 'Edit Product' : 'Create Product';

    $product = [
        'id' => null,
        'name' => '',
        'type' => '',
        'min_amount' => '',
        'max_amount' => '',
        'min_tenure' => '',
        'max_tenure' => '',
        'min_roi' => '',
        'max_roi' => '',
        'processing_fee_type' => 'FLAT',
        'processing_fee_value' => '',
        'overdue_penalty_type' => 'FLAT_PER_DAY',
        'overdue_penalty_value' => '',
        'default_overdue_days' => 60,
        'status' => 'ACTIVE',
    ];

    if ($isEdit) {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0) {
            echo 'Invalid product ID.';
            return;
        }

        $stmt = DB::query('SELECT * FROM loan_products WHERE id = :id LIMIT 1', ['id' => $id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            echo 'Product not found.';
            return;
        }
        $product = $existing;
    }

    include VIEW_PATH . '/layout/header.php';
    ?>
    <main>
        <h1><?= h($pageTitle); ?></h1>
        <form method="post"
              action="?module=admin&action=<?= $isEdit ? 'product_edit_submit&id=' . (int) $product['id'] : 'product_create_submit'; ?>">
            <?= csrf_hidden_field(); ?>
            <div>
                <label for="name">Name</label>
                <input type="text" name="name" id="name" value="<?= h((string)$product['name']); ?>" required>
            </div>
            <div>
                <label for="type">Type</label>
                <input type="text" name="type" id="type" value="<?= h((string)$product['type']); ?>" required>
            </div>
            <div>
                <label for="min_amount">Min amount</label>
                <input type="number" step="0.01" name="min_amount" id="min_amount"
                       value="<?= h((string)$product['min_amount']); ?>" required>
            </div>
            <div>
                <label for="max_amount">Max amount</label>
                <input type="number" step="0.01" name="max_amount" id="max_amount"
                       value="<?= h((string)$product['max_amount']); ?>" required>
            </div>
            <div>
                <label for="min_tenure">Min tenure (months)</label>
                <input type="number" name="min_tenure" id="min_tenure"
                       value="<?= h((string)$product['min_tenure']); ?>" required>
            </div>
            <div>
                <label for="max_tenure">Max tenure (months)</label>
                <input type="number" name="max_tenure" id="max_tenure"
                       value="<?= h((string)$product['max_tenure']); ?>" required>
            </div>
            <div>
                <label for="min_roi">Min ROI (%)</label>
                <input type="number" step="0.01" name="min_roi" id="min_roi"
                       value="<?= h((string)$product['min_roi']); ?>" required>
            </div>
            <div>
                <label for="max_roi">Max ROI (%)</label>
                <input type="number" step="0.01" name="max_roi" id="max_roi"
                       value="<?= h((string)$product['max_roi']); ?>" required>
            </div>
            <div>
                <label for="processing_fee_type">Processing fee type</label>
                <select name="processing_fee_type" id="processing_fee_type">
                    <option value="FLAT" <?= $product['processing_fee_type'] === 'FLAT' ? 'selected' : ''; ?>>Flat
                    </option>
                    <option value="PERCENT" <?= $product['processing_fee_type'] === 'PERCENT' ? 'selected' : ''; ?>>
                        Percent
                    </option>
                </select>
            </div>
            <div>
                <label for="processing_fee_value">Processing fee value</label>
                <input type="number" step="0.01" name="processing_fee_value" id="processing_fee_value"
                       value="<?= h((string)$product['processing_fee_value']); ?>" required>
            </div>
            <div>
                <label for="overdue_penalty_type">Overdue penalty type</label>
                <select name="overdue_penalty_type" id="overdue_penalty_type">
                    <option value="FLAT_PER_DAY" <?= $product['overdue_penalty_type'] === 'FLAT_PER_DAY' ? 'selected' : ''; ?>>
                        Flat per day
                    </option>
                    <option value="PERCENT_PER_DAY" <?= $product['overdue_penalty_type'] === 'PERCENT_PER_DAY' ? 'selected' : ''; ?>>
                        Percent of EMI per day
                    </option>
                </select>
            </div>
            <div>
                <label for="overdue_penalty_value">Overdue penalty value</label>
                <input type="number" step="0.01" name="overdue_penalty_value" id="overdue_penalty_value"
                       value="<?= h((string)$product['overdue_penalty_value']); ?>" required>
            </div>
            <div>
                <label for="default_overdue_days">Default trigger days</label>
                <input type="number" name="default_overdue_days" id="default_overdue_days"
                       value="<?= h((string)$product['default_overdue_days']); ?>" required>
                <small class="muted">If any EMI is overdue beyond this, mark loan as DEFAULT</small>
            </div>
            <?php if ($isEdit): ?>
                <div>
                    <label for="status">Status</label>
                    <select name="status" id="status">
                        <option value="ACTIVE" <?= $product['status'] === 'ACTIVE' ? 'selected' : ''; ?>>Active</option>
                        <option value="INACTIVE" <?= $product['status'] === 'INACTIVE' ? 'selected' : ''; ?>>Inactive
                        </option>
                    </select>
                </div>
            <?php endif; ?>
            <button type="submit"><?= $isEdit ? 'Update' : 'Create'; ?></button>
        </form>
    </main>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

function admin_product_create_submit(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=admin&action=product_create');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $data = admin_product_collect_and_validate();
    if (isset($data['error'])) {
        http_response_code(400);
        echo h($data['error']);
        exit;
    }

    DB::query(
        'INSERT INTO loan_products 
         (name, type, min_amount, max_amount, min_tenure, max_tenure, min_roi, max_roi, processing_fee_type, processing_fee_value, overdue_penalty_type, overdue_penalty_value, default_overdue_days, status)
         VALUES
         (:name, :type, :min_amount, :max_amount, :min_tenure, :max_tenure, :min_roi, :max_roi, :processing_fee_type, :processing_fee_value, :overdue_penalty_type, :overdue_penalty_value, :default_overdue_days, :status)',
        $data
    );

    header('Location: ?module=admin&action=products');
    exit;
}

function admin_product_edit_submit(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=admin&action=products');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($id <= 0) {
        echo 'Invalid product ID.';
        return;
    }

    $data = admin_product_collect_and_validate();
    if (isset($data['error'])) {
        http_response_code(400);
        echo h($data['error']);
        exit;
    }

    $data['status'] = $_POST['status'] === 'INACTIVE' ? 'INACTIVE' : 'ACTIVE';
    $data['id'] = $id;

    DB::query(
        'UPDATE loan_products
         SET name = :name,
             type = :type,
             min_amount = :min_amount,
             max_amount = :max_amount,
             min_tenure = :min_tenure,
             max_tenure = :max_tenure,
             min_roi = :min_roi,
             max_roi = :max_roi,
             processing_fee_type = :processing_fee_type,
             processing_fee_value = :processing_fee_value,
             overdue_penalty_type = :overdue_penalty_type,
             overdue_penalty_value = :overdue_penalty_value,
             default_overdue_days = :default_overdue_days,
             status = :status
         WHERE id = :id',
        $data
    );

    header('Location: ?module=admin&action=products');
    exit;
}

function admin_product_toggle_status(): void
{
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($id <= 0) {
        echo 'Invalid product ID.';
        return;
    }

    $stmt = DB::query('SELECT status FROM loan_products WHERE id = :id LIMIT 1', ['id' => $id]);
    $product = $stmt->fetch();
    if (!$product) {
        echo 'Product not found.';
        return;
    }

    $newStatus = $product['status'] === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
    DB::query('UPDATE loan_products SET status = :status WHERE id = :id', [
        'status' => $newStatus,
        'id' => $id,
    ]);

    header('Location: ?module=admin&action=products');
    exit;
}

/**
 * Collect POST data and apply basic business rule validations.
 *
 * @return array<string,mixed>
 */
function admin_product_collect_and_validate(): array
{
    $name = trim($_POST['name'] ?? '');
    $type = trim($_POST['type'] ?? '');

    $minAmount = (float) ($_POST['min_amount'] ?? 0);
    $maxAmount = (float) ($_POST['max_amount'] ?? 0);
    $minTenure = (int) ($_POST['min_tenure'] ?? 0);
    $maxTenure = (int) ($_POST['max_tenure'] ?? 0);
    $minRoi = (float) ($_POST['min_roi'] ?? 0);
    $maxRoi = (float) ($_POST['max_roi'] ?? 0);

    $processingFeeType = $_POST['processing_fee_type'] === 'PERCENT' ? 'PERCENT' : 'FLAT';
    $processingFeeValue = (float) ($_POST['processing_fee_value'] ?? 0);
    $overduePenaltyType = $_POST['overdue_penalty_type'] === 'PERCENT_PER_DAY' ? 'PERCENT_PER_DAY' : 'FLAT_PER_DAY';
    $overduePenaltyValue = (float) ($_POST['overdue_penalty_value'] ?? 0);
    $defaultOverdueDays = (int) ($_POST['default_overdue_days'] ?? 0);

    if ($name === '' || $type === '') {
        return ['error' => 'Name and type are required.'];
    }
    if ($minAmount <= 0 || $maxAmount <= 0 || $minAmount >= $maxAmount) {
        return ['error' => 'Min amount must be greater than 0 and less than max amount.'];
    }
    if ($minTenure <= 0 || $maxTenure <= 0 || $minTenure > $maxTenure) {
        return ['error' => 'Tenure range is invalid. Min tenure must be <= max tenure.'];
    }
    if ($minRoi <= 0 || $maxRoi <= 0 || $minRoi > $maxRoi) {
        return ['error' => 'ROI range is invalid. Min ROI must be <= max ROI and > 0.'];
    }
    if ($processingFeeValue < 0) {
        return ['error' => 'Processing fee value cannot be negative.'];
    }
    if ($overduePenaltyValue < 0) {
        return ['error' => 'Overdue penalty value cannot be negative.'];
    }
    if ($defaultOverdueDays <= 0) {
        return ['error' => 'Default trigger days must be greater than 0.'];
    }

    return [
        'name' => $name,
        'type' => $type,
        'min_amount' => $minAmount,
        'max_amount' => $maxAmount,
        'min_tenure' => $minTenure,
        'max_tenure' => $maxTenure,
        'min_roi' => $minRoi,
        'max_roi' => $maxRoi,
        'processing_fee_type' => $processingFeeType,
        'processing_fee_value' => $processingFeeValue,
        'overdue_penalty_type' => $overduePenaltyType,
        'overdue_penalty_value' => $overduePenaltyValue,
        'default_overdue_days' => $defaultOverdueDays,
        'status' => 'ACTIVE',
    ];
}

// Old admin_dashboard function removed - now using admin_dashboard_enhanced

function admin_reports(): void
{
    $pageTitle = 'Loan Reports';

    $metrics = [
        'active_loans' => (int) DB::query('SELECT COUNT(*) FROM loan_accounts WHERE status = "ACTIVE"')->fetchColumn(),
        'closed_loans' => (int) DB::query('SELECT COUNT(*) FROM loan_accounts WHERE status = "CLOSED"')->fetchColumn(),
        'defaulted_loans' => (int) DB::query('SELECT COUNT(*) FROM loan_accounts WHERE status = "DEFAULT"')->fetchColumn(),
        'disbursed_amount' => (float) DB::query('SELECT COALESCE(SUM(amount), 0) FROM disbursements WHERE status = "SUCCESS"')->fetchColumn(),
        'collected_amount' => (float) DB::query('SELECT COALESCE(SUM(amount_paid), 0) FROM payments WHERE status = "SUCCESS"')->fetchColumn(),
        'npa_count' => (int) DB::query('SELECT COUNT(*) FROM loan_accounts WHERE status = "DEFAULT"')->fetchColumn(),
    ];

    $activeLoans = DB::query(
        'SELECT la.id,
                la.user_id,
                la.principal,
                la.status,
                la.start_date,
                la.end_date,
                lp.name AS product_name
         FROM loan_accounts la
         JOIN loan_applications app ON app.id = la.loan_application_id
         JOIN loan_products lp ON lp.id = app.product_id
         WHERE la.status = "ACTIVE"
         ORDER BY la.id DESC'
    )->fetchAll() ?: [];

    $closedLoans = DB::query(
        'SELECT la.id,
                la.user_id,
                la.principal,
                la.status,
                la.start_date,
                la.end_date,
                lp.name AS product_name
         FROM loan_accounts la
         JOIN loan_applications app ON app.id = la.loan_application_id
         JOIN loan_products lp ON lp.id = app.product_id
         WHERE la.status = "CLOSED"
         ORDER BY la.id DESC'
    )->fetchAll() ?: [];

    $defaultedLoans = DB::query(
        'SELECT la.id,
                la.user_id,
                la.principal,
                la.status,
                la.start_date,
                la.end_date,
                lp.name AS product_name
         FROM loan_accounts la
         JOIN loan_applications app ON app.id = la.loan_application_id
         JOIN loan_products lp ON lp.id = app.product_id
         WHERE la.status = "DEFAULT"
         ORDER BY la.id DESC'
    )->fetchAll() ?: [];

    include VIEW_PATH . '/layout/header.php';
    ?>
    <main>
        <h1>Loan Reports</h1>
        <div class="d-flex flex-wrap gap-3 mb-4">
            <div class="card p-3">
                <div class="muted">Active Loans</div>
                <div class="h4 mb-0"><?= (int) $metrics['active_loans']; ?></div>
            </div>
            <div class="card p-3">
                <div class="muted">Closed Loans</div>
                <div class="h4 mb-0"><?= (int) $metrics['closed_loans']; ?></div>
            </div>
            <div class="card p-3">
                <div class="muted">Defaulted Loans (NPA)</div>
                <div class="h4 mb-0"><?= (int) $metrics['npa_count']; ?></div>
            </div>
            <div class="card p-3">
                <div class="muted">Total Disbursed</div>
                <div class="h4 mb-0">₹<?= h(number_format($metrics['disbursed_amount'], 2)); ?></div>
            </div>
            <div class="card p-3">
                <div class="muted">Total Collected</div>
                <div class="h4 mb-0">₹<?= h(number_format($metrics['collected_amount'], 2)); ?></div>
            </div>
        </div>

        <h2>Active Loans</h2>
        <?php admin_render_loan_table($activeLoans); ?>

        <h2 class="mt-4">Closed Loans</h2>
        <?php admin_render_loan_table($closedLoans); ?>

        <h2 class="mt-4">Defaulted Loans</h2>
        <?php admin_render_loan_table($defaultedLoans); ?>

        <div class="mt-4">
            <a class="btn btn-secondary" href="?module=admin&action=products">Back to products</a>
        </div>
    </main>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Render a simple loan table for reports.
 *
 * @param array<int,array<string,mixed>> $rows
 */
function admin_render_loan_table(array $rows): void
{
    if (empty($rows)) {
        echo '<p class="muted">No records.</p>';
        return;
    }
    ?>
    <table border="1" cellpadding="4" cellspacing="0" class="mb-3">
        <thead>
        <tr>
            <th>ID</th>
            <th>User ID</th>
            <th>Product</th>
            <th>Principal</th>
            <th>Status</th>
            <th>Start Date</th>
            <th>End Date</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= (int) $row['id']; ?></td>
                <td><?= (int) $row['user_id']; ?></td>
                <td><?= h($row['product_name']); ?></td>
                <td>₹<?= h(number_format((float)$row['principal'], 2)); ?></td>
                <td><?= h($row['status']); ?></td>
                <td><?= h((string)$row['start_date']); ?></td>
                <td><?= h((string)$row['end_date']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}

// ============================================================================
// ENHANCED ADMIN FUNCTIONS - Customers, Lenders, Applications Management
// ============================================================================

/**
 * Admin Dashboard - main entry point
 */
function admin_dashboard(): void
{
    admin_dashboard_enhanced();
}

/**
 * Enhanced Admin Dashboard with comprehensive KPIs
 */
function admin_dashboard_enhanced(): void
{
    $pageTitle = 'Admin Dashboard';

    // Total customers (users with CUSTOMER role)
    $totalCustomers = (int) DB::query('SELECT COUNT(*) FROM users WHERE role = "CUSTOMER"')->fetchColumn();
    
    // Total lenders (users with LENDER role)
    $totalLenders = (int) DB::query('SELECT COUNT(*) FROM users WHERE role = "LENDER"')->fetchColumn();
    
    // Applications by status
    $applicationsByStatus = DB::query(
        'SELECT status, COUNT(*) as count 
         FROM loan_applications 
         WHERE status IN ("SUBMITTED", "IN_REVIEW", "APPROVED", "APPROVED_BY_ADMIN", "DISBURSED", "REJECTED", "REJECTED_BY_ADMIN")
         GROUP BY status'
    )->fetchAll() ?: [];
    
    $submitted = 0;
    $inReview = 0;
    $approved = 0;
    $disbursed = 0;
    $rejected = 0;
    
    foreach ($applicationsByStatus as $row) {
        $status = $row['status'];
        $count = (int)$row['count'];
        if ($status === 'SUBMITTED') $submitted = $count;
        elseif ($status === 'IN_REVIEW') $inReview = $count;
        elseif (in_array($status, ['APPROVED', 'APPROVED_BY_ADMIN'])) $approved += $count;
        elseif ($status === 'DISBURSED') $disbursed = $count;
        elseif (in_array($status, ['REJECTED', 'REJECTED_BY_ADMIN'])) $rejected += $count;
    }
    
    // Total active loans
    $activeLoans = (int) DB::query('SELECT COUNT(*) FROM loan_accounts WHERE status = "ACTIVE"')->fetchColumn();
    
    // Applications per lender (top 5)
    $topLenders = DB::query(
        'SELECT u.id, u.name, COUNT(lc.id) as case_count
         FROM users u
         LEFT JOIN lender_cases lc ON lc.lender_user_id = u.id
         WHERE u.role = "LENDER"
         GROUP BY u.id, u.name
         ORDER BY case_count DESC
         LIMIT 5'
    )->fetchAll() ?: [];
    
    // Recent activity (last 10 applications)
    $recentApplications = DB::query(
        'SELECT la.id, la.status, la.created_at, la.updated_at,
                u.name as customer_name, u.email as customer_email,
                lc.decision as lender_decision,
                lender.name as lender_name
         FROM loan_applications la
         JOIN users u ON u.id = la.user_id
         LEFT JOIN lender_cases lc ON lc.loan_application_id = la.id
         LEFT JOIN users lender ON lender.id = lc.lender_user_id
         ORDER BY la.updated_at DESC, la.created_at DESC
         LIMIT 10'
    )->fetchAll() ?: [];

    include VIEW_PATH . '/admin/layout.php';
    ?>
    <div class="admin-content">
        <div class="admin-dashboard-header">
            <div>
                <h1 class="admin-dashboard-title">Admin Dashboard</h1>
                <p class="admin-dashboard-subtitle">Overview of your loan management system</p>
            </div>
        </div>
        
        <?php include VIEW_PATH . '/partials/flash.php'; ?>
        
        <!-- KPI Cards -->
        <div class="admin-kpi-grid">
            <div class="admin-kpi-card kpi-customers">
                <div class="admin-kpi-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="admin-kpi-content">
                    <div class="admin-kpi-label">Total Customers</div>
                    <div class="admin-kpi-value"><?= $totalCustomers; ?></div>
                </div>
            </div>
            <div class="admin-kpi-card kpi-lenders">
                <div class="admin-kpi-icon">
                    <i class="fas fa-handshake"></i>
                </div>
                <div class="admin-kpi-content">
                    <div class="admin-kpi-label">Total Lenders</div>
                    <div class="admin-kpi-value"><?= $totalLenders; ?></div>
                </div>
            </div>
            <div class="admin-kpi-card kpi-applications">
                <div class="admin-kpi-icon">
                    <i class="fas fa-file-invoice"></i>
                </div>
                <div class="admin-kpi-content">
                    <div class="admin-kpi-label">Total Applications</div>
                    <div class="admin-kpi-value"><?= $submitted + $inReview + $approved + $disbursed + $rejected; ?></div>
                </div>
            </div>
            <div class="admin-kpi-card kpi-loans">
                <div class="admin-kpi-icon">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="admin-kpi-content">
                    <div class="admin-kpi-label">Active Loans</div>
                    <div class="admin-kpi-value"><?= $activeLoans; ?></div>
                </div>
            </div>
        </div>
        
        <!-- Applications by Status & Top Lenders -->
        <div class="admin-dashboard-grid">
            <div class="admin-dashboard-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">
                        <i class="fas fa-chart-pie me-2"></i>Applications by Status
                    </h3>
                </div>
                <div class="admin-card-body">
                    <div class="admin-stat-row">
                        <div class="admin-stat-item">
                            <span class="admin-stat-label">Submitted</span>
                            <span class="admin-stat-value"><?= $submitted; ?></span>
                        </div>
                        <div class="admin-stat-item">
                            <span class="admin-stat-label">In Review</span>
                            <span class="admin-stat-value"><?= $inReview; ?></span>
                        </div>
                        <div class="admin-stat-item">
                            <span class="admin-stat-label">Approved</span>
                            <span class="admin-stat-value text-success"><?= $approved; ?></span>
                        </div>
                        <div class="admin-stat-item">
                            <span class="admin-stat-label">Disbursed</span>
                            <span class="admin-stat-value text-success"><?= $disbursed; ?></span>
                        </div>
                        <div class="admin-stat-item">
                            <span class="admin-stat-label">Rejected</span>
                            <span class="admin-stat-value text-danger"><?= $rejected; ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="admin-dashboard-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">
                        <i class="fas fa-trophy me-2"></i>Top 5 Lenders by Cases
                    </h3>
                </div>
                <div class="admin-card-body">
                    <?php if (empty($topLenders)): ?>
                        <div class="admin-empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No lenders with cases yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="admin-lender-list">
                            <?php foreach ($topLenders as $lender): ?>
                                <div class="admin-lender-item">
                                    <div class="admin-lender-name">
                                        <i class="fas fa-user-circle me-2"></i>
                                        <?= h($lender['name']); ?>
                                    </div>
                                    <div class="admin-lender-count">
                                        <span class="badge bg-primary"><?= (int)$lender['case_count']; ?> cases</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="admin-dashboard-card">
            <div class="admin-card-header">
                <h3 class="admin-card-title">
                    <i class="fas fa-clock me-2"></i>Recent Applications
                </h3>
                <a href="?module=admin&action=applications" class="admin-card-link">View all</a>
            </div>
            <div class="admin-card-body">
                <?php if (empty($recentApplications)): ?>
                    <div class="admin-empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No applications yet.</p>
                    </div>
                <?php else: ?>
                    <div class="admin-table-wrapper">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Customer</th>
                                    <th>Status</th>
                                    <th>Lender</th>
                                    <th>Lender Decision</th>
                                    <th>Last Updated</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentApplications as $app): ?>
                                    <tr>
                                        <td><strong>#<?= (int)$app['id']; ?></strong></td>
                                        <td>
                                            <div class="admin-customer-info">
                                                <strong><?= h($app['customer_name']); ?></strong>
                                                <small><?= h($app['customer_email']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="admin-badge admin-badge-<?= $app['status'] === 'APPROVED_BY_ADMIN' ? 'success' : ($app['status'] === 'REJECTED_BY_ADMIN' ? 'danger' : 'warning'); ?>">
                                                <?= h($app['status']); ?>
                                            </span>
                                        </td>
                                        <td><?= h($app['lender_name'] ?? 'Not assigned'); ?></td>
                                        <td>
                                            <?php if (!empty($app['lender_decision'])): ?>
                                                <span class="admin-badge admin-badge-<?= $app['lender_decision'] === 'APPROVE' ? 'success' : 'danger'; ?>">
                                                    <?= h($app['lender_decision']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= h(date('d M Y, H:i', strtotime($app['updated_at'] ?? $app['created_at']))); ?></td>
                                        <td>
                                            <a href="?module=admin&action=application_view&id=<?= (int)$app['id']; ?>" class="admin-btn-sm">View</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
    include VIEW_PATH . '/admin/footer.php';
}

// The admin_dashboard function is now replaced by admin_dashboard_enhanced
// The switch case calls admin_dashboard() which should call admin_dashboard_enhanced()

/**
 * Customers List
 */
function admin_customers_list(): void
{
    $pageTitle = 'Customers Management';
    
    $search = trim($_GET['search'] ?? '');
    $filter = $_GET['filter'] ?? 'all';
    
    $where = ['u.role = "CUSTOMER"'];
    $params = [];
    
    if ($search !== '') {
        $where[] = '(u.name LIKE :search OR u.email LIKE :search OR u.mobile LIKE :search)';
        $params['search'] = '%' . $search . '%';
    }
    
    if ($filter === 'has_applications') {
        $where[] = 'EXISTS (SELECT 1 FROM loan_applications la WHERE la.user_id = u.id)';
    } elseif ($filter === 'no_applications') {
        $where[] = 'NOT EXISTS (SELECT 1 FROM loan_applications la WHERE la.user_id = u.id)';
    }
    
    $whereClause = implode(' AND ', $where);
    
    $customers = DB::query(
        "SELECT u.id, u.name, u.email, u.mobile, u.created_at,
                (SELECT COUNT(*) FROM loan_applications la WHERE la.user_id = u.id) as application_count,
                (SELECT la.status FROM loan_applications la WHERE la.user_id = u.id ORDER BY la.created_at DESC LIMIT 1) as latest_status
         FROM users u
         WHERE $whereClause
         ORDER BY u.created_at DESC
         LIMIT 100",
        $params
    )->fetchAll() ?: [];
    
    include VIEW_PATH . '/admin/layout.php';
    ?>
    <div class="admin-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Customers</h1>
        </div>
        
        <?php include VIEW_PATH . '/partials/flash.php'; ?>
        
        <!-- Search and Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" action="?module=admin&action=customers" class="row g-3">
                    <div class="col-md-6">
                        <input type="text" name="search" class="form-control" placeholder="Search by name, email, mobile..." value="<?= h($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="filter" class="form-select">
                            <option value="all" <?= $filter === 'all' ? 'selected' : ''; ?>>All Customers</option>
                            <option value="has_applications" <?= $filter === 'has_applications' ? 'selected' : ''; ?>>Has Applications</option>
                            <option value="no_applications" <?= $filter === 'no_applications' ? 'selected' : ''; ?>>No Applications</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="?module=admin&action=customers" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Customers Table -->
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Mobile</th>
                            <th>Email</th>
                            <th>Applications</th>
                            <th>Latest Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td>#<?= (int)$customer['id']; ?></td>
                                <td><strong><?= h($customer['name']); ?></strong></td>
                                <td><?= h($customer['mobile']); ?></td>
                                <td><?= h($customer['email']); ?></td>
                                <td><?= (int)$customer['application_count']; ?></td>
                                <td>
                                    <?php if ($customer['latest_status']): ?>
                                        <span class="badge bg-warning"><?= h($customer['latest_status']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('Y-m-d', strtotime($customer['created_at'])); ?></td>
                                <td>
                                    <a href="?module=admin&action=customer_view&id=<?= (int)$customer['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($customers)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">No customers found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
    include VIEW_PATH . '/admin/footer.php';
}

/**
 * Customer Detail View
 */
function admin_customer_view(): void
{
    $pageTitle = 'Customer Details';
    
    $customerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($customerId <= 0) {
        $_SESSION['flash_error'] = 'Invalid customer ID.';
        header('Location: ?module=admin&action=customers');
        exit;
    }
    
    // Get user and customer data
    $user = DB::query('SELECT * FROM users WHERE id = :id AND role = "CUSTOMER" LIMIT 1', ['id' => $customerId])->fetch();
    if (!$user) {
        $_SESSION['flash_error'] = 'Customer not found.';
        header('Location: ?module=admin&action=customers');
        exit;
    }
    
    $customer = DB::query('SELECT * FROM customers WHERE user_id = :id LIMIT 1', ['id' => $customerId])->fetch() ?: [];
    
    // Get KYC data
    $kycBasic = DB::query('SELECT * FROM kyc_basic WHERE user_id = :id LIMIT 1', ['id' => $customerId])->fetch() ?: [];
    $kycDetails = DB::query('SELECT * FROM kyc_details WHERE user_id = :id LIMIT 1', ['id' => $customerId])->fetch() ?: [];
    
    // Get AA data
    $aaMetrics = DB::query('SELECT * FROM aa_derived_metrics WHERE user_id = :id LIMIT 1', ['id' => $customerId])->fetch() ?: [];
    
    // Get CIBIL data
    $cibil = DB::query('SELECT * FROM cibil_reports WHERE user_id = :id ORDER BY fetched_at DESC LIMIT 1', ['id' => $customerId])->fetch() ?: [];
    
    // Get applications
    $applications = DB::query(
        'SELECT la.*, lc.decision as lender_decision, lc.sanction_amount as lender_sanction,
                lender.name as lender_name
         FROM loan_applications la
         LEFT JOIN lender_cases lc ON lc.loan_application_id = la.id
         LEFT JOIN users lender ON lender.id = lc.lender_user_id
         WHERE la.user_id = :id
         ORDER BY la.created_at DESC',
        ['id' => $customerId]
    )->fetchAll() ?: [];
    
    // Get documents
    $documents = DB::query(
        'SELECT * FROM documents WHERE user_id = :id ORDER BY uploaded_at DESC',
        ['id' => $customerId]
    )->fetchAll() ?: [];
    
    include VIEW_PATH . '/admin/layout.php';
    ?>
    <div class="admin-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Customer Details: <?= h($user['name']); ?></h1>
            <a href="?module=admin&action=customers" class="btn btn-secondary">Back to Customers</a>
        </div>
        
        <?php include VIEW_PATH . '/partials/flash.php'; ?>
        
        <!-- Profile Section -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>Profile</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <strong>Name:</strong> <?= h($user['name']); ?><br>
                            <strong>Email:</strong> <?= h($user['email']); ?><br>
                            <strong>Mobile:</strong> <?= h($user['mobile']); ?><br>
                            <strong>DOB:</strong> <?= h($customer['dob'] ?? $kycBasic['dob'] ?? 'N/A'); ?><br>
                            <strong>PAN:</strong> <?= h($customer['pan'] ?? $kycBasic['pan'] ?? 'N/A'); ?><br>
                            <strong>Gender:</strong> <?= h($customer['gender'] ?? 'N/A'); ?><br>
                            <strong>Marital Status:</strong> <?= h($customer['marital_status'] ?? 'N/A'); ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <strong>Current Address:</strong><br>
                            <?= h($customer['current_address'] ?? 'N/A'); ?><br>
                            <?= h($customer['current_city'] ?? ''); ?>, <?= h($customer['current_state'] ?? ''); ?> - <?= h($customer['current_pin'] ?? ''); ?>
                        </div>
                        <?php if (!empty($customer['permanent_address'])): ?>
                            <div class="mb-3">
                                <strong>Permanent Address:</strong><br>
                                <?= h($customer['permanent_address']); ?><br>
                                <?= h($customer['permanent_city'] ?? ''); ?>, <?= h($customer['permanent_state'] ?? ''); ?> - <?= h($customer['permanent_pin'] ?? ''); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Employment Section -->
        <?php if (!empty($customer['employment_type'])): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Employment</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Type:</strong> <?= h($customer['employment_type']); ?><br>
                            <strong>Company:</strong> <?= h($customer['company_name'] ?? 'N/A'); ?><br>
                            <strong>Monthly Income:</strong> ₹<?= number_format((float)($customer['monthly_income'] ?? 0), 2); ?><br>
                            <strong>Other Income:</strong> ₹<?= number_format((float)($customer['other_income'] ?? 0), 2); ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Years in Job:</strong> <?= h($customer['years_in_job'] ?? 'N/A'); ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- KYC Section -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>KYC Status</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <strong>PAN Status:</strong>
                        <?php if (!empty($kycBasic['pan'])): ?>
                            <span class="badge bg-success">Verified</span>
                        <?php else: ?>
                            <span class="badge bg-warning">Pending</span>
                        <?php endif; ?>
                        <br>
                        <strong>Aadhaar / CKYC:</strong>
                        <?php if (!empty($kycDetails['ckyc_id'])): ?>
                            <span class="badge bg-success">Verified</span> (CKYC: <?= h($kycDetails['ckyc_id']); ?>)
                        <?php else: ?>
                            <span class="badge bg-warning">Pending</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- AA & CIBIL Section -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>AA & Credit Summary</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>AA (Account Aggregator)</h6>
                        <?php if (!empty($aaMetrics)): ?>
                            <strong>Avg Monthly Income:</strong> ₹<?= number_format((float)($aaMetrics['avg_monthly_income'] ?? 0), 2); ?><br>
                            <strong>Primary Bank:</strong> <?= h($aaMetrics['primary_bank'] ?? 'N/A'); ?>
                        <?php else: ?>
                            <span class="text-muted">No AA data available</span>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <h6>CIBIL</h6>
                        <?php if (!empty($cibil)): ?>
                            <strong>Score:</strong> <?= (int)($cibil['score'] ?? 0); ?><br>
                            <strong>Risk Band:</strong> <?= h($cibil['risk_band'] ?? 'N/A'); ?>
                        <?php else: ?>
                            <span class="text-muted">No CIBIL data available</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Applications Section -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>Loan Applications</h5>
            </div>
            <div class="card-body">
                <?php if (empty($applications)): ?>
                    <p class="text-muted">No applications yet.</p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Amount</th>
                                <th>Tenure</th>
                                <th>Status</th>
                                <th>Lender</th>
                                <th>Lender Decision</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $app): ?>
                                <tr>
                                    <td>#<?= (int)$app['id']; ?></td>
                                    <td>₹<?= number_format((float)($app['requested_amount'] ?? 0), 2); ?></td>
                                    <td><?= (int)($app['requested_tenure'] ?? 0); ?> months</td>
                                    <td>
                                        <span class="badge bg-<?= $app['status'] === 'APPROVED_BY_ADMIN' ? 'success' : ($app['status'] === 'REJECTED_BY_ADMIN' ? 'danger' : 'warning'); ?>">
                                            <?= h($app['status']); ?>
                                        </span>
                                    </td>
                                    <td><?= h($app['lender_name'] ?? 'Not assigned'); ?></td>
                                    <td>
                                        <?php if (!empty($app['lender_decision'])): ?>
                                            <span class="badge bg-<?= $app['lender_decision'] === 'APPROVE' ? 'success' : 'danger'; ?>">
                                                <?= h($app['lender_decision']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('Y-m-d', strtotime($app['created_at'])); ?></td>
                                    <td>
                                        <a href="?module=admin&action=application_view&id=<?= (int)$app['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Documents Section -->
        <div class="card">
            <div class="card-header">
                <h5>Documents</h5>
            </div>
            <div class="card-body">
                <?php if (empty($documents)): ?>
                    <p class="text-muted">No documents uploaded.</p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>File</th>
                                <th>Status</th>
                                <th>Uploaded</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $doc): ?>
                                <tr>
                                    <td><?= h($doc['doc_type']); ?></td>
                                    <td><?= h($doc['file_name'] ?? basename($doc['file_path'])); ?></td>
                                    <td>
                                        <span class="badge bg-<?= $doc['status'] === 'APPROVED' ? 'success' : ($doc['status'] === 'REJECTED' ? 'danger' : 'warning'); ?>">
                                            <?= h($doc['status']); ?>
                                        </span>
                                    </td>
                                    <td><?= date('Y-m-d', strtotime($doc['uploaded_at'])); ?></td>
                                    <td>
                                        <a href="?module=documents&action=view&id=<?= (int)$doc['id']; ?>" target="_blank" class="btn btn-sm btn-secondary">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
    include VIEW_PATH . '/admin/footer.php';
}


/**
 * Lenders List
 */
function admin_lenders_list(): void
{
    $pageTitle = 'Lenders Management';
    
    $search = trim($_GET['search'] ?? '');
    $statusFilter = $_GET['status'] ?? 'all';
    
    $where = ['u.role = "LENDER"'];
    $params = [];
    
    if ($search !== '') {
        $where[] = '(u.name LIKE :search OR u.email LIKE :search OR u.mobile LIKE :search)';
        $params['search'] = '%' . $search . '%';
    }
    
    if ($statusFilter !== 'all') {
        $where[] = 'u.status = :status';
        $params['status'] = $statusFilter;
    }
    
    $whereClause = implode(' AND ', $where);
    
    $lenders = DB::query(
        "SELECT u.id, u.name, u.email, u.mobile, u.status, u.created_at,
                (SELECT COUNT(*) FROM lender_cases lc WHERE lc.lender_user_id = u.id) as case_count,
                (SELECT MAX(lc.updated_at) FROM lender_cases lc WHERE lc.lender_user_id = u.id) as last_activity
         FROM users u
         WHERE $whereClause
         ORDER BY u.created_at DESC
         LIMIT 100",
        $params
    )->fetchAll() ?: [];
    
    include VIEW_PATH . '/admin/layout.php';
    ?>
    <div class="admin-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Lenders</h1>
        </div>
        
        <?php include VIEW_PATH . '/partials/flash.php'; ?>
        
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" action="?module=admin&action=lenders" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= h($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="all" <?= $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="ACTIVE" <?= $statusFilter === 'ACTIVE' ? 'selected' : ''; ?>>Active</option>
                            <option value="INACTIVE" <?= $statusFilter === 'INACTIVE' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="?module=admin&action=lenders" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Mobile</th>
                            <th>Status</th>
                            <th>Cases</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lenders as $lender): ?>
                            <tr>
                                <td>#<?= (int)$lender['id']; ?></td>
                                <td><strong><?= h($lender['name']); ?></strong></td>
                                <td><?= h($lender['email']); ?></td>
                                <td><?= h($lender['mobile']); ?></td>
                                <td><span class="badge bg-<?= $lender['status'] === 'ACTIVE' ? 'success' : 'secondary'; ?>"><?= h($lender['status']); ?></span></td>
                                <td><?= (int)$lender['case_count']; ?></td>
                                <td><a href="?module=admin&action=lender_view&id=<?= (int)$lender['id']; ?>" class="btn btn-sm btn-primary">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($lenders)): ?>
                            <tr><td colspan="7" class="text-center text-muted">No lenders found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
    include VIEW_PATH . '/admin/footer.php';
}

/**
 * Lender Detail View
 */
function admin_lender_view(): void
{
    $pageTitle = 'Lender Details';
    
    $lenderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($lenderId <= 0) {
        $_SESSION['flash_error'] = 'Invalid lender ID.';
        header('Location: ?module=admin&action=lenders');
        exit;
    }
    
    $lender = DB::query('SELECT * FROM users WHERE id = :id AND role = "LENDER" LIMIT 1', ['id' => $lenderId])->fetch();
    if (!$lender) {
        $_SESSION['flash_error'] = 'Lender not found.';
        header('Location: ?module=admin&action=lenders');
        exit;
    }
    
    $cases = DB::query(
        'SELECT lc.*, la.id as application_id, la.requested_amount, la.status as application_status,
                u.name as customer_name
         FROM lender_cases lc
         JOIN loan_applications la ON la.id = lc.loan_application_id
         JOIN users u ON u.id = la.user_id
         WHERE lc.lender_user_id = :id
         ORDER BY lc.created_at DESC',
        ['id' => $lenderId]
    )->fetchAll() ?: [];
    
    include VIEW_PATH . '/admin/layout.php';
    ?>
    <div class="admin-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Lender: <?= h($lender['name']); ?></h1>
            <a href="?module=admin&action=lenders" class="btn btn-secondary">Back</a>
        </div>
        
        <?php include VIEW_PATH . '/partials/flash.php'; ?>
        
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between">
                <h5>Profile</h5>
                <?php if ($lender['status'] === 'ACTIVE'): ?>
                    <a href="?module=admin&action=lender_update_status&id=<?= (int)$lenderId; ?>&status=INACTIVE" class="btn btn-sm btn-warning" onclick="return confirm('Suspend?');">Suspend</a>
                <?php else: ?>
                    <a href="?module=admin&action=lender_update_status&id=<?= (int)$lenderId; ?>&status=ACTIVE" class="btn btn-sm btn-success" onclick="return confirm('Activate?');">Activate</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <strong>Name:</strong> <?= h($lender['name']); ?><br>
                <strong>Email:</strong> <?= h($lender['email']); ?><br>
                <strong>Mobile:</strong> <?= h($lender['mobile']); ?><br>
                <strong>Status:</strong> <span class="badge bg-<?= $lender['status'] === 'ACTIVE' ? 'success' : 'secondary'; ?>"><?= h($lender['status']); ?></span>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header"><h5>Applications Handled (<?= count($cases); ?>)</h5></div>
            <div class="card-body">
                <?php if (empty($cases)): ?>
                    <p class="text-muted">No applications assigned.</p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>App ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Decision</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cases as $case): ?>
                                <tr>
                                    <td>#<?= (int)$case['application_id']; ?></td>
                                    <td><?= h($case['customer_name']); ?></td>
                                    <td>₹<?= number_format((float)($case['requested_amount'] ?? 0), 2); ?></td>
                                    <td>
                                        <?php if (!empty($case['decision'])): ?>
                                            <span class="badge bg-<?= $case['decision'] === 'APPROVE' ? 'success' : 'danger'; ?>"><?= h($case['decision']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><a href="?module=admin&action=application_view&id=<?= (int)$case['application_id']; ?>" class="btn btn-sm btn-primary">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
    include VIEW_PATH . '/admin/footer.php';
}

/**
 * Update Lender Status
 */
function admin_lender_update_status(): void
{
    $lenderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $newStatus = $_GET['status'] ?? '';
    
    if ($lenderId <= 0 || !in_array($newStatus, ['ACTIVE', 'INACTIVE'], true)) {
        $_SESSION['flash_error'] = 'Invalid parameters.';
        header('Location: ?module=admin&action=lenders');
        exit;
    }
    
    DB::query('UPDATE users SET status = :status WHERE id = :id AND role = "LENDER"', [
        'status' => $newStatus,
        'id' => $lenderId
    ]);
    
    log_activity('admin.lender.status_updated', 'user', $lenderId, ['status' => $newStatus]);
    
    $_SESSION['flash_success'] = 'Lender status updated.';
    header('Location: ?module=admin&action=lender_view&id=' . $lenderId);
    exit;
}

/**
 * Applications List
 */
function admin_applications_list(): void
{
    $pageTitle = 'Applications Management';
    
    $statusFilter = $_GET['status'] ?? 'all';
    $lenderFilter = isset($_GET['lender_id']) ? (int)$_GET['lender_id'] : 0;
    $search = trim($_GET['search'] ?? '');
    
    $where = [];
    $params = [];
    
    if ($statusFilter !== 'all') {
        if ($statusFilter === 'submitted') {
            $where[] = 'la.status = "SUBMITTED"';
        } elseif ($statusFilter === 'under_review') {
            $where[] = 'la.status = "IN_REVIEW"';
        } elseif ($statusFilter === 'approved_lender') {
            $where[] = 'lc.decision = "APPROVE" AND la.status NOT IN ("APPROVED_BY_ADMIN", "REJECTED_BY_ADMIN", "DISBURSED")';
        } elseif ($statusFilter === 'disbursed') {
            $where[] = 'la.status = "DISBURSED"';
        } elseif ($statusFilter === 'rejected') {
            $where[] = 'la.status IN ("REJECTED", "REJECTED_BY_ADMIN")';
        }
    }
    
    if ($lenderFilter > 0) {
        $where[] = 'lc.lender_user_id = :lender_id';
        $params['lender_id'] = $lenderFilter;
    }
    
    if ($search !== '') {
        $where[] = '(u.name LIKE :search OR u.email LIKE :search OR la.id = :search_id)';
        $params['search'] = '%' . $search . '%';
        $params['search_id'] = is_numeric($search) ? (int)$search : 0;
    }
    
    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $applications = DB::query(
        "SELECT la.id, la.requested_amount, la.requested_tenure, la.status, la.eligible_amount,
                la.created_at, la.updated_at,
                u.name as customer_name, u.email as customer_email,
                lc.decision as lender_decision, lc.sanction_amount as lender_sanction,
                lender.name as lender_name, lender.id as lender_id,
                la.admin_sanction_amount, la.admin_final_roi, la.admin_final_tenure
         FROM loan_applications la
         JOIN users u ON u.id = la.user_id
         LEFT JOIN lender_cases lc ON lc.loan_application_id = la.id
         LEFT JOIN users lender ON lender.id = lc.lender_user_id
         $whereClause
         ORDER BY la.updated_at DESC, la.created_at DESC
         LIMIT 100",
        $params
    )->fetchAll() ?: [];
    
    // Get active lenders for filter
    $lenders = DB::query('SELECT id, name FROM users WHERE role = "LENDER" AND status = "ACTIVE" ORDER BY name')->fetchAll() ?: [];
    
    include VIEW_PATH . '/admin/layout.php';
    ?>
    <div class="admin-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Applications</h1>
        </div>
        
        <?php include VIEW_PATH . '/partials/flash.php'; ?>
        
        <div class="card mb-4">
            <div class="card-body">
                <form method="get" action="?module=admin&action=applications" class="row g-3">
                    <div class="col-md-3">
                        <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= h($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="all" <?= $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="submitted" <?= $statusFilter === 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                            <option value="under_review" <?= $statusFilter === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                            <option value="approved_lender" <?= $statusFilter === 'approved_lender' ? 'selected' : ''; ?>>Approved by Lender</option>
                            <option value="disbursed" <?= $statusFilter === 'disbursed' ? 'selected' : ''; ?>>Disbursed</option>
                            <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="lender_id" class="form-select">
                            <option value="0">All Lenders</option>
                            <?php foreach ($lenders as $l): ?>
                                <option value="<?= (int)$l['id']; ?>" <?= $lenderFilter === (int)$l['id'] ? 'selected' : ''; ?>>
                                    <?= h($l['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="?module=admin&action=applications" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Tenure</th>
                            <th>Status</th>
                            <th>Lender</th>
                            <th>Lender Decision</th>
                            <th>Admin Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td>#<?= (int)$app['id']; ?></td>
                                <td>
                                    <strong><?= h($app['customer_name']); ?></strong><br>
                                    <small class="text-muted"><?= h($app['customer_email']); ?></small>
                                </td>
                                <td>₹<?= number_format((float)($app['requested_amount'] ?? 0), 2); ?></td>
                                <td><?= (int)($app['requested_tenure'] ?? 0); ?> mo</td>
                                <td>
                                    <span class="badge bg-<?= $app['status'] === 'APPROVED_BY_ADMIN' ? 'success' : ($app['status'] === 'REJECTED_BY_ADMIN' ? 'danger' : 'warning'); ?>">
                                        <?= h($app['status']); ?>
                                    </span>
                                </td>
                                <td><?= h($app['lender_name'] ?? 'Not assigned'); ?></td>
                                <td>
                                    <?php if (!empty($app['lender_decision'])): ?>
                                        <span class="badge bg-<?= $app['lender_decision'] === 'APPROVE' ? 'success' : 'danger'; ?>">
                                            <?= h($app['lender_decision']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($app['admin_sanction_amount'])): ?>
                                        <span class="badge bg-success">Finalized</span>
                                    <?php else: ?>
                                        <span class="text-muted">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('Y-m-d', strtotime($app['created_at'])); ?></td>
                                <td>
                                    <a href="?module=admin&action=application_view&id=<?= (int)$app['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($applications)): ?>
                            <tr><td colspan="10" class="text-center text-muted">No applications found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
    include VIEW_PATH . '/admin/footer.php';
}

/**
 * Application Detail View - Admin
 */
function admin_application_view(): void
{
    $pageTitle = 'Application Details';
    
    $applicationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($applicationId <= 0) {
        $_SESSION['flash_error'] = 'Invalid application ID.';
        header('Location: ?module=admin&action=applications');
        exit;
    }
    
    // Load application with all related data
    $application = DB::query(
        'SELECT la.*, u.name as customer_name, u.email as customer_email, u.mobile as customer_mobile
         FROM loan_applications la
         JOIN users u ON u.id = la.user_id
         WHERE la.id = :id',
        ['id' => $applicationId]
    )->fetch();
    
    if (!$application) {
        $_SESSION['flash_error'] = 'Application not found.';
        header('Location: ?module=admin&action=applications');
        exit;
    }
    
    $userId = (int)$application['user_id'];
    
    // Get customer data
    $customer = DB::query('SELECT * FROM customers WHERE user_id = :id LIMIT 1', ['id' => $userId])->fetch() ?: [];
    
    // Get KYC
    $kycBasic = DB::query('SELECT * FROM kyc_basic WHERE user_id = :id LIMIT 1', ['id' => $userId])->fetch() ?: [];
    $kycDetails = DB::query('SELECT * FROM kyc_details WHERE user_id = :id LIMIT 1', ['id' => $userId])->fetch() ?: [];
    
    // Get AA
    $aaMetrics = DB::query('SELECT * FROM aa_derived_metrics WHERE user_id = :id LIMIT 1', ['id' => $userId])->fetch() ?: [];
    
    // Get CIBIL
    $cibil = DB::query('SELECT * FROM cibil_reports WHERE user_id = :id ORDER BY fetched_at DESC LIMIT 1', ['id' => $userId])->fetch() ?: [];
    
    // Get eligibility
    $eligibility = DB::query(
        'SELECT * FROM eligibility_evaluations WHERE loan_application_id = :id ORDER BY created_at DESC LIMIT 1',
        ['id' => $applicationId]
    )->fetch() ?: [];
    
    // Get lender case
    $lenderCase = DB::query(
        'SELECT lc.*, lender.name as lender_name, lender.email as lender_email
         FROM lender_cases lc
         LEFT JOIN users lender ON lender.id = lc.lender_user_id
         WHERE lc.loan_application_id = :id LIMIT 1',
        ['id' => $applicationId]
    )->fetch() ?: [];
    
    // Get documents
    $documents = DB::query(
        'SELECT * FROM documents WHERE loan_application_id = :id ORDER BY uploaded_at',
        ['id' => $applicationId]
    )->fetchAll() ?: [];
    
    // Get active lenders for assignment
    $activeLenders = DB::query(
        'SELECT id, name FROM users WHERE role = "LENDER" AND status = "ACTIVE" ORDER BY name'
    )->fetchAll() ?: [];
    
    include VIEW_PATH . '/admin/layout.php';
    ?>
    <div class="admin-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Application #<?= (int)$applicationId; ?></h1>
            <a href="?module=admin&action=applications" class="btn btn-secondary">Back to Applications</a>
        </div>
        
        <?php include VIEW_PATH . '/partials/flash.php'; ?>
        
        <!-- Borrower Overview -->
        <div class="card mb-4">
            <div class="card-header"><h5>Borrower Overview</h5></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Name:</strong> <?= h($application['customer_name']); ?><br>
                        <strong>Email:</strong> <?= h($application['customer_email']); ?><br>
                        <strong>Mobile:</strong> <?= h($application['customer_mobile']); ?><br>
                        <strong>DOB:</strong> <?= h($customer['dob'] ?? $kycBasic['dob'] ?? 'N/A'); ?><br>
                        <strong>PAN:</strong> <?= h($customer['pan'] ?? $kycBasic['pan'] ?? 'N/A'); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Employment:</strong> <?= h($customer['employment_type'] ?? 'N/A'); ?><br>
                        <strong>Monthly Income:</strong> ₹<?= number_format((float)($customer['monthly_income'] ?? 0), 2); ?><br>
                        <strong>Company:</strong> <?= h($customer['company_name'] ?? 'N/A'); ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- KYC, AA, CIBIL Snapshot -->
        <div class="card mb-4">
            <div class="card-header"><h5>KYC, AA & CIBIL Summary</h5></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <h6>KYC</h6>
                        <div>PAN: <span class="badge bg-<?= !empty($kycBasic['pan']) ? 'success' : 'warning'; ?>"><?= !empty($kycBasic['pan']) ? 'Verified' : 'Pending'; ?></span></div>
                        <div>Aadhaar/CKYC: <span class="badge bg-<?= !empty($kycDetails['ckyc_id']) ? 'success' : 'warning'; ?>"><?= !empty($kycDetails['ckyc_id']) ? 'Verified' : 'Pending'; ?></span></div>
                        <?php if (!empty($kycDetails['ckyc_id'])): ?>
                            <div><small>CKYC ID: <?= h($kycDetails['ckyc_id']); ?></small></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <h6>AA (Account Aggregator)</h6>
                        <?php if (!empty($aaMetrics)): ?>
                            <div>Avg Income: ₹<?= number_format((float)($aaMetrics['avg_monthly_income'] ?? 0), 2); ?></div>
                            <div>Primary Bank: <?= h($aaMetrics['primary_bank'] ?? 'N/A'); ?></div>
                        <?php else: ?>
                            <span class="text-muted">No AA data</span>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <h6>CIBIL</h6>
                        <?php if (!empty($cibil)): ?>
                            <div>Score: <strong><?= (int)($cibil['score'] ?? 0); ?></strong></div>
                            <div>Risk: <span class="badge bg-<?= ($cibil['risk_band'] ?? '') === 'LOW' ? 'success' : (($cibil['risk_band'] ?? '') === 'MEDIUM' ? 'warning' : 'danger'); ?>"><?= h($cibil['risk_band'] ?? 'N/A'); ?></span></div>
                        <?php else: ?>
                            <span class="text-muted">No CIBIL data</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Application & System Eligibility -->
        <div class="card mb-4">
            <div class="card-header"><h5>Application & System Eligibility</h5></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Requested Amount:</strong> ₹<?= number_format((float)($application['requested_amount'] ?? 0), 2); ?><br>
                        <strong>Requested Tenure:</strong> <?= (int)($application['requested_tenure'] ?? 0); ?> months<br>
                        <strong>Purpose:</strong> <?= h($application['purpose'] ?? 'N/A'); ?>
                    </div>
                    <div class="col-md-6">
                        <?php if (!empty($eligibility)): ?>
                            <strong>System Eligible Amount:</strong> ₹<?= number_format((float)($eligibility['eligible_amount'] ?? 0), 2); ?><br>
                            <strong>FOIR:</strong> <?= number_format((float)($eligibility['foir'] ?? 0) * 100, 2); ?>%<br>
                            <strong>Risk Band:</strong> <span class="badge bg-<?= ($eligibility['risk_band'] ?? '') === 'LOW' ? 'success' : (($eligibility['risk_band'] ?? '') === 'MEDIUM' ? 'warning' : 'danger'); ?>"><?= h($eligibility['risk_band'] ?? 'N/A'); ?></span><br>
                            <strong>ROI Range:</strong> <?= number_format((float)($eligibility['min_roi'] ?? 0), 2); ?>% - <?= number_format((float)($eligibility['max_roi'] ?? 0), 2); ?>%
                        <?php else: ?>
                            <span class="text-muted">Eligibility not evaluated yet.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Lender Decision Block -->
        <div class="card mb-4">
            <div class="card-header"><h5>Lender Decision</h5></div>
            <div class="card-body">
                <?php if (empty($lenderCase) || empty($lenderCase['lender_user_id'])): ?>
                    <div class="alert alert-warning">
                        <strong>No lender assigned yet.</strong>
                        <?php if (!empty($activeLenders) && in_array($application['status'], ['SUBMITTED', 'ELIGIBLE'])): ?>
                            <form method="post" action="?module=admin&action=assign_lender" class="mt-3">
                                <?= csrf_hidden_field(); ?>
                                <input type="hidden" name="application_id" value="<?= $applicationId; ?>">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <select name="lender_id" class="form-select" required>
                                            <option value="">Select Lender</option>
                                            <?php foreach ($activeLenders as $lender): ?>
                                                <option value="<?= (int)$lender['id']; ?>"><?= h($lender['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <button type="submit" class="btn btn-primary">Assign Lender</button>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Lender:</strong> <?= h($lenderCase['lender_name']); ?> (<?= h($lenderCase['lender_email']); ?>)<br>
                            <strong>Verification Status:</strong> 
                            <span class="badge bg-<?= $lenderCase['verification_status'] === 'VERIFIED' ? 'success' : 'warning'; ?>">
                                <?= h($lenderCase['verification_status']); ?>
                            </span>
                        </div>
                        <div class="col-md-6">
                            <?php if (!empty($lenderCase['decision'])): ?>
                                <strong>Decision:</strong> 
                                <span class="badge bg-<?= $lenderCase['decision'] === 'APPROVE' ? 'success' : 'danger'; ?>">
                                    <?= h($lenderCase['decision']); ?>
                                </span><br>
                                <?php if ($lenderCase['decision'] === 'APPROVE'): ?>
                                    <strong>Sanctioned Amount:</strong> ₹<?= number_format((float)($lenderCase['sanction_amount'] ?? 0), 2); ?><br>
                                    <strong>Sanctioned ROI:</strong> <?= number_format((float)($lenderCase['sanction_roi'] ?? 0), 2); ?>%<br>
                                    <strong>Sanctioned Tenure:</strong> <?= (int)($lenderCase['sanction_tenure'] ?? 0); ?> months<br>
                                    <?php if (!empty($lenderCase['sanction_notes'])): ?>
                                        <strong>Notes:</strong> <?= h($lenderCase['sanction_notes']); ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">Awaiting lender decision.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Documents Overview -->
        <div class="card mb-4">
            <div class="card-header"><h5>Documents</h5></div>
            <div class="card-body">
                <?php if (empty($documents)): ?>
                    <p class="text-muted">No documents uploaded.</p>
                <?php else: ?>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>File</th>
                                <th>Status</th>
                                <th>Remarks</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $doc): ?>
                                <tr>
                                    <td><?= h($doc['doc_type']); ?></td>
                                    <td><?= h($doc['file_name'] ?? basename($doc['file_path'])); ?></td>
                                    <td>
                                        <span class="badge bg-<?= $doc['status'] === 'APPROVED' ? 'success' : ($doc['status'] === 'REJECTED' ? 'danger' : 'warning'); ?>">
                                            <?= h($doc['status']); ?>
                                        </span>
                                    </td>
                                    <td><?= h($doc['remarks'] ?? '-'); ?></td>
                                    <td>
                                        <a href="?module=documents&action=view&id=<?= (int)$doc['id']; ?>" target="_blank" class="btn btn-sm btn-secondary">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Admin Finalization Section -->
        <?php if (!empty($lenderCase['decision']) && $lenderCase['decision'] === 'APPROVE'): ?>
            <div class="card mb-4">
                <div class="card-header bg-primary text-white"><h5>Admin Finalization & Charges</h5></div>
                <div class="card-body">
                    <?php if (empty($application['admin_sanction_amount'])): ?>
                        <form method="post" action="?module=admin&action=admin_approve" onsubmit="return confirm('Confirm final approval with these charges?');">
                            <?= csrf_hidden_field(); ?>
                            <input type="hidden" name="application_id" value="<?= $applicationId; ?>">
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Final Sanctioned Amount (₹) *</label>
                                    <input type="number" step="0.01" name="admin_sanction_amount" class="form-control" 
                                           value="<?= h($lenderCase['sanction_amount'] ?? $application['requested_amount'] ?? ''); ?>" required>
                                    <small class="text-muted">Can be equal to or less than lender's sanctioned amount</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Final ROI (%) *</label>
                                    <input type="number" step="0.01" name="admin_final_roi" class="form-control" 
                                           value="<?= h($lenderCase['sanction_roi'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Final Tenure (Months) *</label>
                                    <input type="number" name="admin_final_tenure" class="form-control" 
                                           value="<?= h($lenderCase['sanction_tenure'] ?? $application['requested_tenure'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <h6 class="mt-4">Charges & Fees</h6>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Platform Fee (₹)</label>
                                    <input type="number" step="0.01" name="admin_platform_fee" class="form-control" value="0" min="0">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Processing Fee (₹)</label>
                                    <input type="number" step="0.01" name="admin_processing_fee" class="form-control" value="0" min="0">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Other Charges (₹)</label>
                                    <input type="number" step="0.01" name="admin_other_charges" class="form-control" value="0" min="0">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Admin Notes</label>
                                <textarea name="admin_notes" class="form-control" rows="3"></textarea>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success">Confirm Admin Approval</button>
                                <a href="?module=admin&action=admin_reject&id=<?= $applicationId; ?>" 
                                   class="btn btn-danger" onclick="return confirm('Reject this application?');">Reject Application</a>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <strong>Application Finalized</strong><br>
                            <div class="mt-3">
                                <strong>Final Sanctioned Amount:</strong> ₹<?= number_format((float)$application['admin_sanction_amount'], 2); ?><br>
                                <strong>Final ROI:</strong> <?= number_format((float)$application['admin_final_roi'], 2); ?>%<br>
                                <strong>Final Tenure:</strong> <?= (int)$application['admin_final_tenure']; ?> months<br>
                                <strong>Platform Fee:</strong> ₹<?= number_format((float)($application['admin_platform_fee'] ?? 0), 2); ?><br>
                                <strong>Processing Fee:</strong> ₹<?= number_format((float)($application['admin_processing_fee'] ?? 0), 2); ?><br>
                                <strong>Other Charges:</strong> ₹<?= number_format((float)($application['admin_other_charges'] ?? 0), 2); ?><br>
                                <?php 
                                $totalFees = (float)($application['admin_platform_fee'] ?? 0) + (float)($application['admin_processing_fee'] ?? 0) + (float)($application['admin_other_charges'] ?? 0);
                                $netDisbursed = (float)$application['admin_sanction_amount'] - $totalFees;
                                ?>
                                <strong>Net Disbursed Amount:</strong> ₹<?= number_format($netDisbursed, 2); ?><br>
                                <?php if (!empty($application['admin_notes'])): ?>
                                    <strong>Notes:</strong> <?= h($application['admin_notes']); ?>
                                <?php endif; ?>
                                <br><small class="text-muted">Finalized on: <?= date('Y-m-d H:i', strtotime($application['admin_approved_at'] ?? 'now')); ?></small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif (!empty($lenderCase['decision']) && $lenderCase['decision'] === 'REJECT'): ?>
            <div class="card mb-4">
                <div class="card-header bg-danger text-white"><h5>Lender Rejected</h5></div>
                <div class="card-body">
                    <p>Lender has rejected this application.</p>
                    <?php if (!empty($lenderCase['sanction_notes'])): ?>
                        <strong>Lender Notes:</strong> <?= h($lenderCase['sanction_notes']); ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php
    include VIEW_PATH . '/admin/footer.php';
}

/**
 * Assign Lender to Application
 */
function admin_assign_lender(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=admin&action=applications');
        exit;
    }
    
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash_error'] = 'Invalid CSRF token.';
        header('Location: ?module=admin&action=applications');
        exit;
    }
    
    $applicationId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;
    $lenderId = isset($_POST['lender_id']) ? (int)$_POST['lender_id'] : 0;
    
    if ($applicationId <= 0 || $lenderId <= 0) {
        $_SESSION['flash_error'] = 'Invalid application or lender ID.';
        header('Location: ?module=admin&action=applications');
        exit;
    }
    
    // Check if lender exists and is active
    $lender = DB::query('SELECT id FROM users WHERE id = :id AND role = "LENDER" AND status = "ACTIVE" LIMIT 1', ['id' => $lenderId])->fetch();
    if (!$lender) {
        $_SESSION['flash_error'] = 'Invalid or inactive lender.';
        header('Location: ?module=admin&action=application_view&id=' . $applicationId);
        exit;
    }
    
    // Check if lender_case already exists
    $existing = DB::query('SELECT id FROM lender_cases WHERE loan_application_id = :id LIMIT 1', ['id' => $applicationId])->fetch();
    
    if ($existing) {
        // Update existing case
        DB::query(
            'UPDATE lender_cases SET lender_user_id = :lender_id, verification_status = "PENDING", updated_at = NOW() WHERE loan_application_id = :app_id',
            ['lender_id' => $lenderId, 'app_id' => $applicationId]
        );
    } else {
        // Create new case
        DB::query(
            'INSERT INTO lender_cases (loan_application_id, lender_user_id, verification_status) VALUES (:app_id, :lender_id, "PENDING")',
            ['app_id' => $applicationId, 'lender_id' => $lenderId]
        );
    }
    
    // Update application status
    DB::query('UPDATE loan_applications SET status = "IN_REVIEW" WHERE id = :id', ['id' => $applicationId]);
    
    log_activity('admin.application.lender_assigned', 'loan_application', $applicationId, ['lender_id' => $lenderId]);
    
    $_SESSION['flash_success'] = 'Lender assigned successfully.';
    header('Location: ?module=admin&action=application_view&id=' . $applicationId);
    exit;
}

/**
 * Admin Approve Application
 */
function admin_approve_application(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=admin&action=applications');
        exit;
    }
    
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash_error'] = 'Invalid CSRF token.';
        header('Location: ?module=admin&action=applications');
        exit;
    }
    
    $applicationId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;
    
    if ($applicationId <= 0) {
        $_SESSION['flash_error'] = 'Invalid application ID.';
        header('Location: ?module=admin&action=applications');
        exit;
    }
    
    // Validate required fields
    $adminSanctionAmount = (float)($_POST['admin_sanction_amount'] ?? 0);
    $adminFinalRoi = (float)($_POST['admin_final_roi'] ?? 0);
    $adminFinalTenure = (int)($_POST['admin_final_tenure'] ?? 0);
    
    if ($adminSanctionAmount <= 0 || $adminFinalRoi <= 0 || $adminFinalTenure <= 0) {
        $_SESSION['flash_error'] = 'All fields are required and must be greater than 0.';
        header('Location: ?module=admin&action=application_view&id=' . $applicationId);
        exit;
    }
    
    // Check lender decision
    $lenderCase = DB::query(
        'SELECT decision FROM lender_cases WHERE loan_application_id = :id LIMIT 1',
        ['id' => $applicationId]
    )->fetch();
    
    if (!$lenderCase || $lenderCase['decision'] !== 'APPROVE') {
        $_SESSION['flash_error'] = 'Lender must approve before admin finalization.';
        header('Location: ?module=admin&action=application_view&id=' . $applicationId);
        exit;
    }
    
    // Check mandatory documents are approved
    $pendingDocs = DB::query(
        'SELECT COUNT(*) FROM documents WHERE loan_application_id = :id AND status = "PENDING"',
        ['id' => $applicationId]
    )->fetchColumn();
    
    if ($pendingDocs > 0) {
        $_SESSION['flash_error'] = 'All mandatory documents must be approved or rejected before finalization.';
        header('Location: ?module=admin&action=application_view&id=' . $applicationId);
        exit;
    }
    
    $adminUserId = (int)$_SESSION['user']['id'];
    $adminPlatformFee = (float)($_POST['admin_platform_fee'] ?? 0);
    $adminProcessingFee = (float)($_POST['admin_processing_fee'] ?? 0);
    $adminOtherCharges = (float)($_POST['admin_other_charges'] ?? 0);
    $adminNotes = trim($_POST['admin_notes'] ?? '');
    
    // Update application with admin decision
    DB::query(
        'UPDATE loan_applications SET 
         admin_sanction_amount = :sanction_amount,
         admin_platform_fee = :platform_fee,
         admin_processing_fee = :processing_fee,
         admin_other_charges = :other_charges,
         admin_final_roi = :final_roi,
         admin_final_tenure = :final_tenure,
         admin_notes = :notes,
         admin_approved_at = NOW(),
         admin_approved_by = :admin_user_id,
         status = "APPROVED_BY_ADMIN"
         WHERE id = :id',
        [
            'sanction_amount' => $adminSanctionAmount,
            'platform_fee' => $adminPlatformFee,
            'processing_fee' => $adminProcessingFee,
            'other_charges' => $adminOtherCharges,
            'final_roi' => $adminFinalRoi,
            'final_tenure' => $adminFinalTenure,
            'notes' => $adminNotes ?: null,
            'admin_user_id' => $adminUserId,
            'id' => $applicationId
        ]
    );
    
    log_activity('admin.application.approved', 'loan_application', $applicationId, [
        'sanction_amount' => $adminSanctionAmount,
        'final_roi' => $adminFinalRoi,
        'final_tenure' => $adminFinalTenure,
        'platform_fee' => $adminPlatformFee,
        'processing_fee' => $adminProcessingFee,
        'other_charges' => $adminOtherCharges
    ]);
    
    $_SESSION['flash_success'] = 'Application approved and finalized successfully.';
    header('Location: ?module=admin&action=application_view&id=' . $applicationId);
    exit;
}

/**
 * Admin Reject Application
 */
function admin_reject_application(): void
{
    $applicationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if ($applicationId <= 0) {
        $_SESSION['flash_error'] = 'Invalid application ID.';
        header('Location: ?module=admin&action=applications');
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            $_SESSION['flash_error'] = 'Invalid CSRF token.';
            header('Location: ?module=admin&action=application_view&id=' . $applicationId);
            exit;
        }
        
        $rejectionReason = trim($_POST['rejection_reason'] ?? '');
        
        $adminUserId = (int)$_SESSION['user']['id'];
        
        DB::query(
            'UPDATE loan_applications SET 
             admin_notes = :notes,
             admin_approved_at = NOW(),
             admin_approved_by = :admin_user_id,
             status = "REJECTED_BY_ADMIN"
             WHERE id = :id',
            [
                'notes' => $rejectionReason ?: 'Rejected by admin',
                'admin_user_id' => $adminUserId,
                'id' => $applicationId
            ]
        );
        
        log_activity('admin.application.rejected', 'loan_application', $applicationId, ['reason' => $rejectionReason]);
        
        $_SESSION['flash_success'] = 'Application rejected.';
        header('Location: ?module=admin&action=application_view&id=' . $applicationId);
        exit;
    }
    
    // Show rejection form
    $pageTitle = 'Reject Application';
    include VIEW_PATH . '/admin/layout.php';
    ?>
    <div class="admin-content">
        <h1>Reject Application #<?= (int)$applicationId; ?></h1>
        <form method="post" action="?module=admin&action=admin_reject&id=<?= $applicationId; ?>" onsubmit="return confirm('Are you sure you want to reject this application?');">
            <?= csrf_hidden_field(); ?>
            <div class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Rejection Reason *</label>
                        <textarea name="rejection_reason" class="form-control" rows="5" required></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-danger">Confirm Rejection</button>
                        <a href="?module=admin&action=application_view&id=<?= $applicationId; ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <?php
    include VIEW_PATH . '/admin/footer.php';
}

/**
 * Activity Logs
 */
function admin_activity_logs(): void
{
    $pageTitle = 'Activity Logs';
    
    $limit = 50;
    $offset = isset($_GET['page']) ? max(0, ((int)$_GET['page'] - 1) * $limit) : 0;
    
    $logs = DB::query(
        'SELECT al.*, u.name as user_name, u.role as user_role
         FROM activity_logs al
         LEFT JOIN users u ON u.id = al.user_id
         ORDER BY al.created_at DESC
         LIMIT :limit OFFSET :offset',
        ['limit' => $limit, 'offset' => $offset]
    )->fetchAll() ?: [];
    
    $totalLogs = (int)DB::query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();
    
    include VIEW_PATH . '/admin/layout.php';
    ?>
    <div class="admin-content">
        <h1>Activity Logs</h1>
        
        <div class="card">
            <div class="card-body">
                <p class="text-muted">Showing last <?= count($logs); ?> of <?= $totalLogs; ?> activities</p>
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>Action</th>
                            <th>Entity</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= date('Y-m-d H:i:s', strtotime($log['created_at'])); ?></td>
                                <td><?= h($log['user_name'] ?? 'System'); ?></td>
                                <td><span class="badge bg-secondary"><?= h($log['role'] ?? $log['user_role'] ?? 'N/A'); ?></span></td>
                                <td><code><?= h($log['action']); ?></code></td>
                                <td>
                                    <?php if ($log['entity_type'] && $log['entity_id']): ?>
                                        <?= h($log['entity_type']); ?> #<?= (int)$log['entity_id']; ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($log['metadata_json'])): ?>
                                        <small class="text-muted"><?= h(substr($log['metadata_json'], 0, 100)); ?><?= strlen($log['metadata_json']) > 100 ? '...' : ''; ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($logs)): ?>
                            <tr><td colspan="6" class="text-center text-muted">No activity logs yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
    include VIEW_PATH . '/admin/footer.php';
}
