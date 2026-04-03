<?php
declare(strict_types=1);

/**
 * Mock Account Aggregator (AA) service.
 *
 * Returns a synthetic bank statement JSON and derived metrics.
 */

require_once __DIR__ . '/bureau.php';

/**
 * Fetch mock AA bank data for a user.
 *
 * @return array{
 *  raw_json:string,
 *  metrics: array{
 *    avg_monthly_income:float,
 *    avg_balance:float,
 *    total_emi_debits:float,
 *    salary_detected:bool,
 *    primary_bank:string
 *  }
 * }
 */
function aa_fetch_mock_data(int $userId, string $mobile): array
{
    $seed = $userId . '|' . $mobile;

    // Generate 6 months of monthly credits (salary + others)
    $months = [];
    $totalCreditsSixMonths = 0.0;
    $primaryBank = 'Mock Bank';

    for ($i = 5; $i >= 0; $i--) {
        $monthKey = $seed . ':month:' . $i;
        $salary = bureau_rand($monthKey . ':salary', 30000, 120000);
        $otherCredits = bureau_rand($monthKey . ':others', 5000, 40000);
        $credits = $salary + $otherCredits;

        $emiDebits = bureau_rand($monthKey . ':emi', 3000, 25000);
        $avgBalance = bureau_rand($monthKey . ':bal', 10000, 150000);

        $months[] = [
            'month_offset' => $i,
            'salary_credit' => $salary,
            'other_credits' => $otherCredits,
            'total_credits' => $credits,
            'emi_debits' => $emiDebits,
            'avg_balance' => $avgBalance,
        ];

        $totalCreditsSixMonths += $credits;
    }

    $avgMonthlyIncome = $totalCreditsSixMonths / 6.0;

    $avgBalance = array_sum(array_column($months, 'avg_balance')) / max(1, count($months));
    $totalEmiDebits = array_sum(array_column($months, 'emi_debits'));

    // Simple salary detection heuristic: if average salary credit > 20k, set true
    $avgSalary = array_sum(array_column($months, 'salary_credit')) / max(1, count($months));
    $salaryDetected = $avgSalary > 20000;

    $statement = [
        'provider' => 'MOCK_AA',
        'primary_bank' => $primaryBank,
        'months' => $months,
    ];

    return [
        'raw_json' => json_encode($statement, JSON_THROW_ON_ERROR),
        'metrics' => [
            'avg_monthly_income' => (float) $avgMonthlyIncome,
            'avg_balance' => (float) $avgBalance,
            'total_emi_debits' => (float) $totalEmiDebits,
            'salary_detected' => $salaryDetected,
            'primary_bank' => $primaryBank,
        ],
    ];
}


