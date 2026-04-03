<?php
declare(strict_types=1);

/**
 * Generic helper functions shared across modules and views.
 *
 * Keep only pure presentation / formatting helpers here to avoid
 * coupling business logic into views.
 */

if (!function_exists('formatLoanPurpose')) {
    /**
     * Human-friendly label for loan purpose codes.
     *
     * Used by loan wizard review and lender underwriting views.
     */
    function formatLoanPurpose(string $purpose): string
    {
        $purposes = [
            'HOME_RENOVATION'   => 'Home Renovation',
            'EDUCATION'         => 'Education',
            'MEDICAL'           => 'Medical Expenses',
            'WEDDING'           => 'Wedding',
            'BUSINESS_EXPANSION'=> 'Business Expansion',
            'DEBT_CONSOLIDATION'=> 'Debt Consolidation',
            'VEHICLE_PURCHASE'  => 'Vehicle Purchase',
            'TRAVEL'            => 'Travel',
            'PERSONAL'          => 'Personal Use',
            'OTHER'             => 'Other',
        ];

        return $purposes[$purpose] ?? $purpose;
    }
}


