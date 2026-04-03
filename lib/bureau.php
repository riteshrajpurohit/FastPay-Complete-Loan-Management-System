<?php
declare(strict_types=1);

/**
 * Mock credit bureau service.
 *
 * For MVP we return a random but deterministic score and metrics
 * based on user PAN/mobile so results stay consistent per user.
 */

/**
 * Generate a deterministic pseudo-random number between $min and $max using a seed string.
 */
function bureau_rand(string $seed, int $min, int $max): int
{
    $hash = crc32($seed);
    return $min + (int) ($hash % max(1, ($max - $min + 1)));
}

/**
 * Fetch a mock CIBIL report.
 *
 * @return array{
 *   score:int,
 *   total_unsecured_exposure:float,
 *   active_loans:int,
 *   existing_emi_total:float,
 *   total_overdue:float,
 *   max_dpd:int,
 *   raw_json:string,
 *   trade_lines:array<int,array<string,mixed>>
 * }
 */
function bureau_fetch_mock_cibil(int $userId, string $pan, string $mobile): array
{
    $seed = $pan . '|' . $mobile . '|' . $userId;

    $score = bureau_rand($seed, 650, 830);
    $activeLoans = bureau_rand($seed . ':loans', 0, 5);
    $maxDpd = bureau_rand($seed . ':dpd', 0, 90);

    $totalExposure = bureau_rand($seed . ':exp', 0, 500000);

    // Generate mock trade lines
    $tradeLines = [];
    $existingEmiTotal = 0.0;
    $totalOverdue = 0.0;

    for ($i = 0; $i < $activeLoans; $i++) {
        $lineSeed = $seed . ':tl:' . $i;
        $emi = bureau_rand($lineSeed . ':emi', 1500, 15000);
        $sanctioned = bureau_rand($lineSeed . ':san', 20000, 500000);
        $balance = bureau_rand($lineSeed . ':bal', 5000, $sanctioned);
        $dpd = bureau_rand($lineSeed . ':dpd', 0, 90);

        $status = $dpd > 0 ? 'OVERDUE' : 'ACTIVE';
        $dpdBucket = $dpd === 0 ? '0' : ($dpd <= 30 ? '1-30' : ($dpd <= 60 ? '31-60' : '60+'));

        $overdueForLine = $dpd > 0 ? $emi * min(3, (int)ceil($dpd / 30)) : 0;
        $totalOverdue += $overdueForLine;
        $existingEmiTotal += $emi;

        $tradeLines[] = [
            'lender_name' => 'Lender ' . chr(65 + $i),
            'product_type' => $i % 2 === 0 ? 'PL' : 'CC',
            'sanctioned_amount' => $sanctioned,
            'current_balance' => $balance,
            'emi_amount' => $emi,
            'status' => $status,
            'dpd_bucket' => $dpdBucket,
            'opened_on' => date('Y-m-d', strtotime('-' . bureau_rand($lineSeed . ':open', 3, 60) . ' months')),
            'closed_on' => null,
        ];
    }

    $maxDpd = 0;
    foreach ($tradeLines as $line) {
        $bucket = $line['dpd_bucket'];
        if ($bucket === '1-30') {
            $maxDpd = max($maxDpd, 30);
        } elseif ($bucket === '31-60') {
            $maxDpd = max($maxDpd, 60);
        } elseif ($bucket === '60+') {
            $maxDpd = max($maxDpd, 90);
        }
    }

    $payload = [
        'bureau' => 'MOCK_BUREAU',
        'score' => $score,
        'active_loans' => $activeLoans,
        'max_dpd' => $maxDpd,
        'total_unsecured_exposure' => $totalExposure,
        'total_overdue' => $totalOverdue,
        'existing_emi_total' => $existingEmiTotal,
        'trade_lines' => $tradeLines,
        'reference' => substr(sha1($seed), 0, 12),
    ];

    return [
        'score' => $score,
        'total_unsecured_exposure' => (float) $totalExposure,
        'active_loans' => $activeLoans,
        'total_overdue' => (float) $totalOverdue,
        'max_dpd' => $maxDpd,
        'existing_emi_total' => (float) $existingEmiTotal,
        'raw_json' => json_encode($payload, JSON_THROW_ON_ERROR),
        'trade_lines' => $tradeLines,
    ];
}


