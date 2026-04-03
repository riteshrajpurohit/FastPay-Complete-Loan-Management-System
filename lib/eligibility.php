<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Calculate EMI using standard annuity formula.
 */
function calculate_emi(float $principal, float $annualRoiPercent, int $tenureMonths): float
{
    if ($principal <= 0 || $annualRoiPercent <= 0 || $tenureMonths <= 0) {
        return 0.0;
    }
    $r = $annualRoiPercent / 12.0 / 100.0;
    $n = $tenureMonths;

    $factor = pow(1 + $r, $n);
    return $principal * $r * $factor / ($factor - 1);
}

/**
 * Determine risk band from CIBIL score.
 */
function determine_risk_band(int $cibilScore): string
{
    if ($cibilScore >= 750) {
        return 'LOW';
    }
    if ($cibilScore >= 650) {
        return 'MEDIUM';
    }
    return 'HIGH';
}

/**
 * Choose default ROI within product range based on risk band.
 */
function select_default_roi(string $riskBand, float $minRoi, float $maxRoi): float
{
    if ($riskBand === 'LOW') {
        return round($minRoi + 0.1 * ($maxRoi - $minRoi), 2);
    }
    if ($riskBand === 'MEDIUM') {
        return round($minRoi + 0.5 * ($maxRoi - $minRoi), 2);
    }
    // HIGH
    return round($minRoi + 0.9 * ($maxRoi - $minRoi), 2);
}

/**
 * Run eligibility evaluation for a given application (MVP).
 *
 * Returns array with evaluation details.
 *
 * @return array{
 *   status:string,
 *   message:string,
 *   cibil_score:int,
 *   aa_income:float,
 *   aa_emi:float,
 *   foir:float,
 *   risk_band:string,
 *   eligible_amount:float,
 *   default_roi:float,
 *   default_tenure:int
 * }
 */
function run_eligibility(int $applicationId): array
{
    // Load application and product
    $stmt = DB::query(
        'SELECT la.*, lp.min_amount, lp.max_amount, lp.min_tenure, lp.max_tenure, lp.min_roi, lp.max_roi,
                per.min_cibil, per.max_foir
         FROM loan_applications la
         JOIN loan_products lp ON la.product_id = lp.id
         LEFT JOIN product_eligibility_rules per ON per.product_id = lp.id
         WHERE la.id = :id',
        ['id' => $applicationId]
    );
    $app = $stmt->fetch();
    if (!$app) {
        throw new RuntimeException('Application not found for eligibility.');
    }

    $userId = (int) $app['user_id'];

    // Latest CIBIL report
    $stmtCibil = DB::query(
        'SELECT score, existing_emi_total, total_overdue, max_dpd
         FROM cibil_reports
         WHERE user_id = :uid
         ORDER BY fetched_at DESC
         LIMIT 1',
        ['uid' => $userId]
    );
    $cibil = $stmtCibil->fetch();
    if (!$cibil) {
        return [
            'status' => 'REJECTED',
            'message' => 'No bureau report available.',
            'cibil_score' => 0,
            'aa_income' => 0.0,
            'aa_emi' => 0.0,
            'foir' => 0.0,
            'risk_band' => 'HIGH',
            'eligible_amount' => 0.0,
            'default_roi' => 0.0,
            'default_tenure' => 0,
        ];
    }

    // AA metrics
    $stmtAa = DB::query(
        'SELECT avg_monthly_income, total_emi_debits
         FROM aa_derived_metrics
         WHERE user_id = :uid
         ORDER BY updated_at DESC
         LIMIT 1',
        ['uid' => $userId]
    );
    $aa = $stmtAa->fetch();
    if (!$aa) {
        return [
            'status' => 'REJECTED',
            'message' => 'No Account Aggregator data available.',
            'cibil_score' => (int) $cibil['score'],
            'aa_income' => 0.0,
            'aa_emi' => 0.0,
            'foir' => 0.0,
            'risk_band' => 'HIGH',
            'eligible_amount' => 0.0,
            'default_roi' => 0.0,
            'default_tenure' => 0,
        ];
    }

    $cibilScore = (int) $cibil['score'];
    $aaIncome = (float) $aa['avg_monthly_income'];
    $existingEmi = (float) $aa['total_emi_debits'];

    // Product eligibility rules
    $minCibil = isset($app['min_cibil']) ? (int) $app['min_cibil'] : 0;
    $maxFoir = isset($app['max_foir']) ? (float) $app['max_foir'] : 0.65; // default 65% if not set

    if ($minCibil > 0 && $cibilScore < $minCibil) {
        $riskBand = determine_risk_band($cibilScore);
        return [
            'status' => 'REJECTED',
            'message' => 'CIBIL score below product minimum.',
            'cibil_score' => $cibilScore,
            'aa_income' => $aaIncome,
            'aa_emi' => $existingEmi,
            'foir' => 0.0,
            'risk_band' => $riskBand,
            'eligible_amount' => 0.0,
            'default_roi' => 0.0,
            'default_tenure' => 0,
        ];
    }

    if ($aaIncome <= 0) {
        return [
            'status' => 'REJECTED',
            'message' => 'Invalid or zero AA income.',
            'cibil_score' => $cibilScore,
            'aa_income' => $aaIncome,
            'aa_emi' => $existingEmi,
            'foir' => 0.0,
            'risk_band' => determine_risk_band($cibilScore),
            'eligible_amount' => 0.0,
            'default_roi' => 0.0,
            'default_tenure' => 0,
        ];
    }

    $requestedAmount = (float) $app['requested_amount'];
    $requestedTenure = (int) $app['requested_tenure'];

    $minAmount = (float) $app['min_amount'];
    $maxAmount = (float) $app['max_amount'];
    $minTenure = (int) $app['min_tenure'];
    $maxTenure = (int) $app['max_tenure'];
    $minRoi = (float) $app['min_roi'];
    $maxRoi = (float) $app['max_roi'];

    $riskBand = determine_risk_band($cibilScore);
    $defaultRoi = select_default_roi($riskBand, $minRoi, $maxRoi);

    // Clamp requested tenure within product range
    $tenure = max($minTenure, min($requestedTenure, $maxTenure));

    // Start from requested amount and reduce if FOIR > maxFoir
    $amount = max($minAmount, min($requestedAmount, $maxAmount));
    $proposedEmi = calculate_emi($amount, $defaultRoi, $tenure);
    $foir = ($existingEmi + $proposedEmi) / $aaIncome;

    if ($foir > $maxFoir) {
        // Scale down amount proportionally to meet FOIR cap (rough approximation)
        $scale = $maxFoir / $foir;
        $amount = $amount * $scale;

        // Ensure within product min amount
        if ($amount < $minAmount) {
            return [
                'status' => 'REJECTED',
                'message' => 'FOIR too high for requested amount; eligible amount below product minimum.',
                'cibil_score' => $cibilScore,
                'aa_income' => $aaIncome,
                'aa_emi' => $existingEmi,
                'foir' => $foir,
                'risk_band' => $riskBand,
                'eligible_amount' => 0.0,
                'default_roi' => $defaultRoi,
                'default_tenure' => $tenure,
            ];
        }

        $proposedEmi = calculate_emi($amount, $defaultRoi, $tenure);
        $foir = ($existingEmi + $proposedEmi) / $aaIncome;
    }

    $amount = min($amount, $maxAmount);

    return [
        'status' => 'ELIGIBLE',
        'message' => 'Eligible based on current rules.',
        'cibil_score' => $cibilScore,
        'aa_income' => $aaIncome,
        'aa_emi' => $existingEmi,
        'foir' => $foir,
        'risk_band' => $riskBand,
        'eligible_amount' => $amount,
        'default_roi' => $defaultRoi,
        'default_tenure' => $tenure,
    ];
}


