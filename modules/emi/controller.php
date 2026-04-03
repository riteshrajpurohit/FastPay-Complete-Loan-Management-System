<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/db.php';
require_once BASE_PATH . '/lib/emi.php';

/**
 * EMI module controller.
 */
function emi_handle(string $action): void
{
    require_login();
    require_role('CUSTOMER');

    switch ($action) {
        case 'pay':
            emi_pay();
            break;
        case 'pay_manual':
            emi_pay_manual();
            break;
        case 'index':
        default:
            emi_list();
            break;
    }
}

/**
 * Customer EMI calendar: list all EMIs for active loans.
 */
function emi_list(): void
{
    $user = auth_user();
    $userId = (int) $user['id'];

    $stmt = DB::query(
        'SELECT e.*, la.id AS loan_account_id, la.status AS loan_status
         FROM emi_schedule e
         JOIN loan_accounts la ON la.id = e.loan_account_id
         WHERE la.user_id = :uid AND la.status IN ("ACTIVE", "DEFAULT")
         ORDER BY e.due_date ASC',
        ['uid' => $userId]
    );
    $emis = $stmt->fetchAll() ?: [];

    $pageTitle = 'EMI Calendar';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="card" style="background: linear-gradient(135deg, #2563EB, #0EA5E9); color: white; border: none; border-radius: 12px;">
        <div class="section-header" style="color: white;">
            <div>
                <h1 style="color: white; margin: 0;">EMI Calendar</h1>
                <p style="color: rgba(255,255,255,0.9); margin: 8px 0 0; font-size: 14px;">Track and manage all your loan installments</p>
            </div>
        </div>
    </div>

    <?php if (empty($emis)): ?>
        <div class="card mt-4" style="border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border: 1px solid #e5e7eb;">
            <div class="text-center py-5">
                <i class="fas fa-calendar-check" style="font-size: 48px; color: #9ca3af; margin-bottom: 16px;"></i>
                <p style="color: #6b7280; font-size: 16px; margin: 0;">No EMIs to display.</p>
                <p style="color: #9ca3af; font-size: 14px; margin: 8px 0 0;">Your upcoming installments will appear here once you have active loans.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="card mt-4" style="border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border: 1px solid #e5e7eb; overflow: hidden;">
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
            <thead>
                        <tr style="background: #f9fafb; border-bottom: 2px solid #e5e7eb;">
                            <th style="padding: 16px; text-align: left; font-weight: 600; color: #374151; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">Loan #</th>
                            <th style="padding: 16px; text-align: left; font-weight: 600; color: #374151; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">Installment</th>
                            <th style="padding: 16px; text-align: left; font-weight: 600; color: #374151; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">Due Date</th>
                            <th style="padding: 16px; text-align: right; font-weight: 600; color: #374151; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">Amount</th>
                            <th style="padding: 16px; text-align: right; font-weight: 600; color: #374151; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">Penalty</th>
                            <th style="padding: 16px; text-align: center; font-weight: 600; color: #374151; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">Status</th>
                            <th style="padding: 16px; text-align: center; font-weight: 600; color: #374151; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($emis as $emi): ?>
                        <tr style="border-bottom: 1px solid #e5e7eb; transition: background 0.2s;" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                            <td style="padding: 16px; color: #111827; font-weight: 600;">#<?= (int)$emi['loan_account_id']; ?></td>
                            <td style="padding: 16px; color: #374151;"><?= (int)$emi['installment_no']; ?></td>
                            <td style="padding: 16px; color: #374151;">
                                <?php
                                $dueDate = strtotime($emi['due_date']);
                                $today = strtotime('today');
                                $isOverdue = $dueDate < $today && $emi['status'] !== 'PAID';
                                ?>
                                <span style="color: <?= $isOverdue ? '#dc2626' : '#374151'; ?>; font-weight: <?= $isOverdue ? '600' : '400'; ?>;">
                                    <?= h(date('d M Y', $dueDate)); ?>
                                </span>
                            </td>
                            <td style="padding: 16px; text-align: right; color: #111827; font-weight: 600; font-size: 16px;">₹<?= h(number_format((float)$emi['total_emi'], 2)); ?></td>
                            <td style="padding: 16px; text-align: right; color: <?= (float)$emi['penalty_amount'] > 0 ? '#dc2626' : '#6b7280'; ?>; font-weight: <?= (float)$emi['penalty_amount'] > 0 ? '600' : '400'; ?>;">
                                ₹<?= h(number_format((float)$emi['penalty_amount'], 2)); ?>
                            </td>
                            <td style="padding: 16px; text-align: center;">
                        <?php if ($emi['status'] === 'PAID'): ?>
                                    <span class="badge bg-success" style="font-size: 12px; padding: 6px 12px; border-radius: 6px;">
                                        <i class="fas fa-check-circle me-1"></i>PAID
                                    </span>
                        <?php elseif ($emi['status'] === 'OVERDUE'): ?>
                                    <span class="badge bg-danger" style="font-size: 12px; padding: 6px 12px; border-radius: 6px;">
                                        <i class="fas fa-exclamation-circle me-1"></i>OVERDUE
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning" style="font-size: 12px; padding: 6px 12px; border-radius: 6px; color: #78350f;">
                                        <i class="fas fa-clock me-1"></i>PENDING
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 16px; text-align: center;">
                                <?php if ($emi['status'] !== 'PAID' && $emi['loan_status'] !== 'DEFAULT'): ?>
                                    <button type="button" class="btn btn-primary btn-sm" onclick="togglePaymentForm(<?= (int)$emi['id']; ?>);" style="border-radius: 8px; font-size: 13px; padding: 8px 16px;">
                                        <i class="fas fa-credit-card me-2"></i>Pay Now
                                    </button>
                        <?php else: ?>
                                    <span style="color: #9ca3af;">—</span>
                        <?php endif; ?>
                    </td>
                        </tr>
                        <?php if ($emi['status'] !== 'PAID' && $emi['loan_status'] !== 'DEFAULT'): ?>
                        <tr id="paymentFormRow<?= (int)$emi['id']; ?>" style="display: none; background: #f9fafb;">
                            <td colspan="7" style="padding: 24px;">
                                <div style="background: white; border-radius: 12px; padding: 24px; border: 1px solid #e5e7eb; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #e5e7eb;">
                                        <h4 style="margin: 0; color: #111827; font-size: 18px; font-weight: 600;">
                                            <i class="fas fa-money-bill-wave me-2" style="color: #2563EB;"></i>Payment Details
                                        </h4>
                                        <button type="button" onclick="togglePaymentForm(<?= (int)$emi['id']; ?>);" style="background: none; border: none; color: #6b7280; font-size: 20px; cursor: pointer; padding: 0; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-times"></i>
                            </button>
                                    </div>
                                    <form method="post" action="?module=emi&action=pay_manual" id="paymentForm<?= (int)$emi['id']; ?>">
                                        <?= csrf_hidden_field(); ?>
                                        <input type="hidden" name="emi_id" value="<?= (int)$emi['id']; ?>">
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label for="amount_paid<?= (int)$emi['id']; ?>" class="form-label" style="font-weight: 600; color: #374151; margin-bottom: 8px; display: block;">Amount Paid (₹)</label>
                                                <input type="number" step="0.01" id="amount_paid<?= (int)$emi['id']; ?>" name="amount_paid" value="<?= h((string)((float)$emi['total_emi'] + (float)$emi['penalty_amount'])); ?>" required 
                                                       style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 16px; font-weight: 600; color: #111827;"
                                                       onfocus="this.style.borderColor='#2563EB'; this.style.outline='none';" 
                                                       onblur="this.style.borderColor='#d1d5db';">
                                                <small style="color: #6b7280; font-size: 12px; margin-top: 4px; display: block;">
                                                    EMI: ₹<?= h(number_format((float)$emi['total_emi'], 2)); ?> 
                                                    <?php if ((float)$emi['penalty_amount'] > 0): ?>
                                                        + Penalty: ₹<?= h(number_format((float)$emi['penalty_amount'], 2)); ?>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                            <div class="col-md-4">
                                                <label for="channel<?= (int)$emi['id']; ?>" class="form-label" style="font-weight: 600; color: #374151; margin-bottom: 8px; display: block;">Payment Channel</label>
                                                <select id="channel<?= (int)$emi['id']; ?>" name="channel" required 
                                                        style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 15px; color: #111827; background: white;"
                                                        onfocus="this.style.borderColor='#2563EB'; this.style.outline='none';" 
                                                        onblur="this.style.borderColor='#d1d5db';">
                                            <option value="UPI">UPI</option>
                                            <option value="CARD">CARD</option>
                                            <option value="NETBANKING">NETBANKING</option>
                                        </select>
                                    </div>
                                            <div class="col-md-4">
                                                <label for="reference<?= (int)$emi['id']; ?>" class="form-label" style="font-weight: 600; color: #374151; margin-bottom: 8px; display: block;">Reference Number</label>
                                                <input type="text" id="reference<?= (int)$emi['id']; ?>" name="reference_no" required 
                                                       placeholder="Enter transaction reference"
                                                       style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 15px; color: #111827;"
                                                       onfocus="this.style.borderColor='#2563EB'; this.style.outline='none';" 
                                                       onblur="this.style.borderColor='#d1d5db';">
                                            </div>
                                        </div>
                                        <div style="margin-top: 24px; display: flex; gap: 12px; justify-content: flex-end;">
                                            <button type="button" onclick="togglePaymentForm(<?= (int)$emi['id']; ?>);" class="btn btn-outline-secondary" style="border-radius: 8px; padding: 10px 20px;">
                                                Cancel
                                            </button>
                                            <button type="submit" class="btn btn-primary" style="border-radius: 8px; padding: 10px 24px; font-weight: 600;">
                                                <i class="fas fa-check me-2"></i>Submit Payment
                                            </button>
                                    </div>
                            </form>
                            </div>
                            </td>
                        </tr>
                        <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
            </div>
        </div>
        <?php endif; ?>

    <script>
    function togglePaymentForm(emiId) {
        const row = document.getElementById('paymentFormRow' + emiId);
        if (row) {
            row.style.display = row.style.display === 'none' ? '' : 'none';
        }
    }
    </script>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Handle mock payment for an EMI.
 */
function emi_pay(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=emi&action=index');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];
    $emiId = (int) ($_POST['emi_id'] ?? 0);

    if ($emiId <= 0) {
        http_response_code(400);
        echo 'Invalid EMI ID.';
        return;
    }

    $result = emi_mark_paid($emiId, $userId);

    $pageTitle = $result['ok'] ? 'Payment Success' : 'Payment Failed';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <div class="card">
        <h1><?= h($pageTitle); ?></h1>
        <p><?= h($result['message']); ?></p>
        <p><a class="btn btn-secondary" href="?module=emi&action=index">Back to EMIs</a></p>
    </div>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Handle manual payment form submission.
 */
function emi_pay_manual(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=emi&action=index');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];
    $emiId = (int) ($_POST['emi_id'] ?? 0);
    $amountPaid = (float) ($_POST['amount_paid'] ?? 0);
    $channel = trim($_POST['channel'] ?? 'UPI');
    $referenceNo = trim($_POST['reference_no'] ?? '');

    if ($emiId <= 0 || $amountPaid <= 0 || $referenceNo === '') {
        http_response_code(400);
        echo 'All fields are required.';
        return;
    }

    $pdo = DB::getConnection();
    $pdo->beginTransaction();

    try {
        $emi = DB::query(
            'SELECT e.*, la.user_id, la.id AS loan_account_id
             FROM emi_schedule e
             JOIN loan_accounts la ON la.id = e.loan_account_id
             WHERE e.id = :id
             FOR UPDATE',
            ['id' => $emiId]
        )->fetch();

        if (!$emi) {
            $pdo->rollBack();
            http_response_code(404);
            echo 'EMI not found.';
            return;
        }
        if ((int)$emi['user_id'] !== $userId) {
            $pdo->rollBack();
            http_response_code(403);
            echo 'Unauthorized EMI.';
            return;
        }
        if ($emi['status'] === 'PAID') {
            $pdo->rollBack();
            http_response_code(400);
            echo 'EMI already paid.';
            return;
        }

        $today = date('Y-m-d');
        DB::query(
            'UPDATE emi_schedule SET status = "PAID", paid_date = :paid_date WHERE id = :id',
            ['paid_date' => $today, 'id' => $emiId]
        );

        DB::query(
            'INSERT INTO payments (loan_account_id, emi_id, amount_paid, channel, reference_no, paid_at, status)
             VALUES (:loan_account_id, :emi_id, :amount_paid, :channel, :reference_no, NOW(), :status)',
            [
                'loan_account_id' => (int)$emi['loan_account_id'],
                'emi_id' => $emiId,
                'amount_paid' => $amountPaid,
                'channel' => $channel,
                'reference_no' => $referenceNo,
                'status' => 'SUCCESS',
            ]
        );

        loan_refresh_status((int)$emi['loan_account_id']);
        $pdo->commit();

        header('Location: ?module=emi&action=index');
        exit;
    } catch (Throwable $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo 'Payment failed: ' . $e->getMessage();
    }
}

