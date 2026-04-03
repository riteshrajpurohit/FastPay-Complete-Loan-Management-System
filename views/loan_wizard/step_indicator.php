<?php
/**
 * Step indicator component for loan wizard.
 */
if (!isset($currentStep)) {
    $currentStep = (int) ($_GET['step'] ?? 1);
}
if (!isset($applicationId)) {
    $applicationId = (int) ($_GET['application_id'] ?? 0);
}

// Check completion status for each step
$stepCompleted = [];
if ($applicationId > 0 && function_exists('loan_wizard_is_step_complete')) {
    for ($i = 1; $i <= 7; $i++) {
        $stepCompleted[$i] = loan_wizard_is_step_complete($applicationId, $i);
    }
}

$steps = [
    1 => 'KYC (PAN & Aadhaar)',
    2 => 'Personal & Guardian',
    3 => 'Employment & Income',
    4 => 'Loan Details',
    5 => 'Documents',
    6 => 'Video KYC',
    7 => 'Review',
];
?>
<div class="wizard-steps">
    <div class="wizard-steps-inner">
        <?php foreach ($steps as $num => $label): ?>
            <?php
            $isActive = $num === $currentStep;
            $isCompleted = ($stepCompleted[$num] ?? false) || ($num < $currentStep && ($stepCompleted[$num] ?? false));
            $isClickable = $isCompleted && $applicationId > 0;
            $stateClass = $isActive ? 'active' : ($isCompleted ? 'completed' : '');
            ?>
            <div class="wizard-step <?= $stateClass; ?>">
                <?php if ($isClickable): ?>
                    <a href="?module=loan_wizard&action=step&step=<?= $num; ?>&application_id=<?= $applicationId; ?>" class="step-link">
                        <div class="step-number"><?= $isCompleted ? '' : $num; ?></div>
                        <div class="step-label"><?= h($label); ?></div>
                    </a>
                <?php else: ?>
                    <div class="step-number"><?= $isCompleted ? '' : $num; ?></div>
                    <div class="step-label"><?= h($label); ?></div>
                <?php endif; ?>
            </div>
            <?php if ($num < 7): ?>
                <div class="step-connector <?= $isCompleted ? 'completed' : ''; ?>"></div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>
