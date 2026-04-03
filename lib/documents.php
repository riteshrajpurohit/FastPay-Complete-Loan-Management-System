<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/**
 * Document helpers: required docs calculation and approval checks.
 */

/**
 * Get list of required and optional document types for a given loan application.
 *
 * @return array{required: string[], optional: string[]}
 */
function documents_get_requirements_for_application(int $loanApplicationId): array
{
    // Load application + product + user
    $stmt = DB::query(
        'SELECT la.id, la.user_id, la.product_id
         FROM loan_applications la
         WHERE la.id = :id
         LIMIT 1',
        ['id' => $loanApplicationId]
    );
    $app = $stmt->fetch();
    if (!$app) {
        return ['required' => [], 'optional' => []];
    }

    $userId = (int) $app['user_id'];
    $productId = (int) $app['product_id'];

    // Base on product risk requirements
    $stmtRisk = DB::query(
        'SELECT requires_docs
         FROM product_risk_requirements
         WHERE product_id = :pid
         LIMIT 1',
        ['pid' => $productId]
    );
    $risk = $stmtRisk->fetch();

    // If product does not require docs, everything optional
    if (!$risk || (int) $risk['requires_docs'] !== 1) {
        return [
            'required' => [],
            'optional' => ['BANK_STATEMENT', 'ADDRESS', 'INCOME'],
        ];
    }

    // ADDRESS and INCOME are always mandatory when docs are required
    $required = ['ADDRESS', 'INCOME'];
    $optional = [];

    // Decide BANK_STATEMENT requirement based on AA status/quality.
    // Simple rule: if AA derived metrics exist and salary_detected = 1, treat as "good" -> optional.
    $stmtAa = DB::query(
        'SELECT salary_detected
         FROM aa_derived_metrics
         WHERE user_id = :uid
         LIMIT 1',
        ['uid' => $userId]
    );
    $aa = $stmtAa->fetch();
    if ($aa && (int) $aa['salary_detected'] === 1) {
        $optional[] = 'BANK_STATEMENT';
    } else {
        $required[] = 'BANK_STATEMENT';
    }

    return [
        'required' => $required,
        'optional' => $optional,
    ];
}

/**
 * Check whether all mandatory documents for an application are APPROVED.
 */
function documents_mandatory_approved(int $loanApplicationId): bool
{
    $requirements = documents_get_requirements_for_application($loanApplicationId);
    $required = $requirements['required'];

    if (empty($required)) {
        return true;
    }

    // Build named placeholders for IN clause
    $placeholders = [];
    $params = ['appid' => $loanApplicationId];
    foreach ($required as $idx => $type) {
        $key = 't' . $idx;
        $placeholders[] = ':' . $key;
        $params[$key] = $type;
    }

    // Count how many required doc types have at least one APPROVED record
    $inClause = implode(',', $placeholders);
    $stmt = DB::query(
        "SELECT doc_type
         FROM documents
         WHERE loan_application_id = :appid
           AND status = 'APPROVED'
           AND doc_type IN ($inClause)
         GROUP BY doc_type",
        $params
    );

    $approvedTypes = $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: [];

    // All required types must be present in approvedTypes
    foreach ($required as $type) {
        if (!in_array($type, $approvedTypes, true)) {
            return false;
        }
    }

    return true;
}

/**
 * Convenience: enforce mandatory document approval, sending HTTP 400 if not satisfied.
 * Intended to be called from flows that send an application to a lender.
 */
function documents_require_mandatory_approved(int $loanApplicationId): void
{
    if (!documents_mandatory_approved($loanApplicationId)) {
        http_response_code(400);
        echo 'All mandatory documents must be APPROVED before this application can be sent to a lender.';
        exit;
    }
}



