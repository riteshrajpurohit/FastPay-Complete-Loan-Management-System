<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * EMI generator utility using reducing balance formula.
 */
function emi_generate_schedule(
    int $loanAccountId,
    float $principal,
    float $roiAnnual,
    int $tenureMonths,
    string $startDate // YYYY-MM-DD
): void {
    if ($principal <= 0 || $roiAnnual <= 0 || $tenureMonths <= 0) {
        throw new InvalidArgumentException('Invalid EMI inputs.');
    }

    $pdo = DB::getConnection();

    // Clear existing schedule for idempotency
    DB::query('DELETE FROM emi_schedule WHERE loan_account_id = :id', ['id' => $loanAccountId]);

    $monthlyRate = ($roiAnnual / 12.0) / 100.0;
    $n = $tenureMonths;
    // Standard EMI formula
    $emi = ($principal * $monthlyRate * pow(1 + $monthlyRate, $n)) / (pow(1 + $monthlyRate, $n) - 1);
    $emi = round($emi, 2);

    $balance = $principal;
    $currentDate = $startDate;

    for ($i = 1; $i <= $tenureMonths; $i++) {
        $interest = round($balance * $monthlyRate, 2);
        $principalComponent = round($emi - $interest, 2);

        // Adjust last installment for rounding differences
        if ($i === $tenureMonths) {
            $principalComponent = round($balance, 2);
            $emiFinal = round($principalComponent + $interest, 2);
        } else {
            $emiFinal = $emi;
        }

        DB::query(
            'INSERT INTO emi_schedule
             (loan_account_id, installment_no, due_date, principal_component, interest_component, total_emi, status)
             VALUES
             (:loan_account_id, :installment_no, :due_date, :principal_component, :interest_component, :total_emi, :status)',
            [
                'loan_account_id' => $loanAccountId,
                'installment_no' => $i,
                'due_date' => $currentDate,
                'principal_component' => $principalComponent,
                'interest_component' => $interest,
                'total_emi' => $emiFinal,
                'status' => 'PENDING',
            ]
        );

        $balance = round($balance - $principalComponent, 2);

        // Next month date
        $currentDate = date('Y-m-d', strtotime($currentDate . ' +1 month'));
    }
}

/**
 * Calculate penalty for an EMI given product rule.
 */
function emi_calculate_penalty(string $penaltyType, float $penaltyValue, float $emiAmount, int $daysOverdue): float
{
    if ($daysOverdue <= 0) {
        return 0.0;
    }

    if ($penaltyType === 'PERCENT_PER_DAY') {
        return round($emiAmount * ($penaltyValue / 100.0) * $daysOverdue, 2);
    }

    // Default: flat per day
    return round($penaltyValue * $daysOverdue, 2);
}

/**
 * Re-evaluate a loan account status based on EMI states.
 *
 * - If all EMIs are PAID -> CLOSED
 * - If any EMI OVERDUE beyond product.default_overdue_days -> DEFAULT
 * - Otherwise remain ACTIVE
 */
function loan_refresh_status(int $loanAccountId): void
{
    $row = DB::query(
        'SELECT la.id,
                la.status,
                lp.default_overdue_days
         FROM loan_accounts la
         JOIN loan_applications app ON app.id = la.loan_application_id
         JOIN loan_products lp ON lp.id = app.product_id
         WHERE la.id = :id
         LIMIT 1',
        ['id' => $loanAccountId]
    )->fetch();

    if (!$row) {
        return;
    }

    // All EMIs paid?
    $pendingCount = (int) DB::query(
        'SELECT COUNT(*) FROM emi_schedule WHERE loan_account_id = :id AND status != "PAID"',
        ['id' => $loanAccountId]
    )->fetchColumn();

    if ($pendingCount === 0) {
        DB::query('UPDATE loan_accounts SET status = "CLOSED" WHERE id = :id', ['id' => $loanAccountId]);
        return;
    }

    // Check overdue ageing
    $defaultTriggerDays = (int) ($row['default_overdue_days'] ?? 60);
    $maxOverdueDays = (int) DB::query(
        'SELECT COALESCE(MAX(DATEDIFF(CURDATE(), due_date)), 0)
         FROM emi_schedule
         WHERE loan_account_id = :id AND status = "OVERDUE"',
        ['id' => $loanAccountId]
    )->fetchColumn();

    if ($maxOverdueDays > $defaultTriggerDays) {
        DB::query('UPDATE loan_accounts SET status = "DEFAULT" WHERE id = :id', ['id' => $loanAccountId]);
    } else {
        DB::query('UPDATE loan_accounts SET status = "ACTIVE" WHERE id = :id', ['id' => $loanAccountId]);
    }
}

/**
 * Mark an EMI as paid (mock payment) and insert a payments row.
 *
 * @return array{ok:bool,message:string}
 */
function emi_mark_paid(int $emiId, int $userId): array
{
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
            return ['ok' => false, 'message' => 'EMI not found.'];
        }
        if ((int)$emi['user_id'] !== $userId) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Unauthorized EMI.'];
        }
        if ($emi['status'] === 'PAID') {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'EMI already paid.'];
        }

        $today = date('Y-m-d');
        DB::query(
            'UPDATE emi_schedule
             SET status = "PAID",
                 paid_date = :paid_date
             WHERE id = :id',
            [
                'paid_date' => $today,
                'id' => $emiId,
            ]
        );

        $reference = 'MOCKPAY-' . strtoupper(bin2hex(random_bytes(3)));
        $amount = (float) $emi['total_emi'] + (float) $emi['penalty_amount'];

        DB::query(
            'INSERT INTO payments (loan_account_id, emi_id, amount_paid, channel, reference_no, paid_at, status)
             VALUES (:loan_account_id, :emi_id, :amount_paid, :channel, :reference_no, NOW(), :status)',
            [
                'loan_account_id' => (int)$emi['loan_account_id'],
                'emi_id' => $emiId,
                'amount_paid' => $amount,
                'channel' => 'MOCK',
                'reference_no' => $reference,
                'status' => 'SUCCESS',
            ]
        );

        loan_refresh_status((int)$emi['loan_account_id']);
        $pdo->commit();
        return ['ok' => true, 'message' => 'Payment successful.'];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'message' => 'Payment failed: ' . $e->getMessage()];
    }
}

/**
 * Daily cron helper: mark overdue EMIs and compute penalties.
 *
 * @return array{ok:bool,updated_emis?:int,updated_loans?:int,message?:string}
 */
function emi_run_overdue_job(): array
{
    $pdo = DB::getConnection();
    $pdo->beginTransaction();

    try {
        $today = date('Y-m-d');
        $emisStmt = DB::query(
            'SELECT e.id,
                    e.loan_account_id,
                    e.total_emi,
                    e.due_date,
                    e.status,
                    lp.overdue_penalty_type,
                    lp.overdue_penalty_value
             FROM emi_schedule e
             JOIN loan_accounts la ON la.id = e.loan_account_id
             JOIN loan_applications app ON app.id = la.loan_application_id
             JOIN loan_products lp ON lp.id = app.product_id
             WHERE e.due_date < CURDATE()
               AND e.status IN ("PENDING", "OVERDUE")
             FOR UPDATE'
        );

        $rows = $emisStmt->fetchAll() ?: [];
        $loanIds = [];
        $updated = 0;

        foreach ($rows as $row) {
            $daysOverdue = max(0, (int) floor((strtotime($today) - strtotime((string)$row['due_date'])) / 86400));
            $penalty = emi_calculate_penalty(
                (string) $row['overdue_penalty_type'],
                (float) $row['overdue_penalty_value'],
                (float) $row['total_emi'],
                $daysOverdue
            );

            DB::query(
                'UPDATE emi_schedule
                 SET status = "OVERDUE",
                     penalty_amount = :penalty_amount
                 WHERE id = :id',
                [
                    'penalty_amount' => $penalty,
                    'id' => (int) $row['id'],
                ]
            );

            $loanIds[(int) $row['loan_account_id']] = true;
            $updated++;
        }

        foreach (array_keys($loanIds) as $loanId) {
            loan_refresh_status((int) $loanId);
        }

        $pdo->commit();
        return [
            'ok' => true,
            'updated_emis' => $updated,
            'updated_loans' => count($loanIds),
        ];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}


