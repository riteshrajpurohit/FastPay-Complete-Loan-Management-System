<?php
/** @var array $instantOffer */
/** @var bool $hasRealInstantOffer */
/** @var int $activeLoans */
/** @var float $outstanding */
/** @var array|null $upcomingEmi */
/** @var array $applications */
/** @var array $emis */
/** @var array $payments */
/** @var string $creditStatusLabel */
/** @var string $creditStatusClass */
?>

<!-- Hero Offer Section - Premium Design -->
<section class="dashboard-hero">
    <div class="dashboard-hero-bg">
        <div class="dashboard-hero-gradient"></div>
        <div class="dashboard-hero-pattern"></div>
    </div>
    <div class="dashboard-hero-content">
        <div class="dashboard-hero-badge">
            <i class="fas fa-star"></i>
            <span>Pre-sanctioned Limit Available</span>
        </div>
        <h1 class="dashboard-hero-title">
                ₹<?= h(number_format((float)$instantOffer['offered_amount'], 0)); ?>
            <span class="dashboard-hero-subtitle">Ready to use</span>
        </h1>
        <p class="dashboard-hero-description">
                <?= $hasRealInstantOffer
                ? 'Your personalized credit limit is ready. Start using it now!'
                : 'Complete your KYC to unlock your personalized borrowing limit.'; ?>
        </p>
        <div class="dashboard-hero-features">
            <div class="dashboard-feature-item">
                <div class="dashboard-feature-icon">
                    <i class="fas fa-percent"></i>
                </div>
                <div class="dashboard-feature-content">
                    <div class="dashboard-feature-label">Interest Rate</div>
                    <div class="dashboard-feature-value"><?= h(number_format((float)$instantOffer['offered_roi'], 2)); ?>% p.a</div>
                </div>
            </div>
            <div class="dashboard-feature-item">
                <div class="dashboard-feature-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="dashboard-feature-content">
                    <div class="dashboard-feature-label">Tenure</div>
                    <div class="dashboard-feature-value"><?= (int)$instantOffer['offered_tenure']; ?> months</div>
                </div>
            </div>
            <div class="dashboard-feature-item">
                <div class="dashboard-feature-icon">
                    <i class="fas fa-rupee-sign"></i>
                </div>
                <div class="dashboard-feature-content">
                    <div class="dashboard-feature-label">Monthly EMI</div>
                    <div class="dashboard-feature-value">₹<?= h(number_format((float)$instantOffer['monthly_emi'], 0)); ?></div>
                </div>
            </div>
        </div>
        <div class="dashboard-hero-actions">
            <?php if ($hasRealInstantOffer && (int)$instantOffer['id'] > 0): ?>
                <form method="post" action="?module=instant_signup&action=accept_offer" id="heroAcceptOfferForm" style="display: inline;">
                    <?= csrf_hidden_field(); ?>
                    <input type="hidden" name="offer_id" value="<?= (int)$instantOffer['id']; ?>">
                    <button type="submit" class="dashboard-btn-primary">
                        <i class="fas fa-bolt"></i>
                        <span>Use this limit now</span>
                    </button>
                </form>
                <a href="?module=loan_wizard&action=start" class="dashboard-btn-secondary">
                    <i class="fas fa-edit"></i>
                    <span>Apply for different amount</span>
                </a>
            <?php else: ?>
                <a href="?module=loan_wizard&action=start" class="dashboard-btn-primary">
                    <i class="fas fa-file-signature"></i>
                    <span>Apply for a loan</span>
                </a>
            <?php endif; ?>
            </div>
        <div class="dashboard-hero-note">
            <i class="fas fa-info-circle"></i>
            <span>Pre-approved; final approval & disbursal may take time.</span>
        </div>
    </div>
</section>

<!-- Quick Stats Grid -->
<section class="dashboard-stats-grid">
    <div class="dashboard-stat-card stat-card-credit">
        <div class="dashboard-stat-icon-wrapper">
            <div class="dashboard-stat-icon">
            <i class="fas fa-heartbeat"></i>
            </div>
            <div class="dashboard-stat-badge <?= h($creditStatusClass); ?>">
                <i class="fas fa-shield-alt"></i>
            </div>
        </div>
        <div class="dashboard-stat-content">
            <div class="dashboard-stat-label">Credit Health</div>
            <div class="dashboard-stat-value"><?= h($creditStatusLabel); ?></div>
            <div class="dashboard-stat-subtitle">Based on internal risk rules</div>
        </div>
    </div>
    
    <div class="dashboard-stat-card stat-card-loans">
        <div class="dashboard-stat-icon-wrapper">
            <div class="dashboard-stat-icon">
            <i class="fas fa-layer-group"></i>
            </div>
        </div>
        <div class="dashboard-stat-content">
            <div class="dashboard-stat-label">Active Loans</div>
            <div class="dashboard-stat-value"><?= (int)$activeLoans; ?></div>
            <div class="dashboard-stat-subtitle">Currently active</div>
        </div>
    </div>
    
    <div class="dashboard-stat-card stat-card-outstanding">
        <div class="dashboard-stat-icon-wrapper">
            <div class="dashboard-stat-icon">
            <i class="fas fa-wallet"></i>
            </div>
        </div>
        <div class="dashboard-stat-content">
            <div class="dashboard-stat-label">Total Outstanding</div>
            <div class="dashboard-stat-value">₹<?= h(number_format((float)$outstanding, 0)); ?></div>
            <div class="dashboard-stat-subtitle">Total amount due</div>
        </div>
    </div>
    
    <div class="dashboard-stat-card stat-card-emi">
        <div class="dashboard-stat-icon-wrapper">
            <div class="dashboard-stat-icon">
            <i class="fas fa-calendar-check"></i>
            </div>
        </div>
        <div class="dashboard-stat-content">
            <div class="dashboard-stat-label">Next EMI</div>
        <?php if ($upcomingEmi): ?>
                <div class="dashboard-stat-value">₹<?= h(number_format((float)$upcomingEmi['total_emi'], 0)); ?></div>
                <div class="dashboard-stat-subtitle">
                <i class="fas fa-calendar-day"></i>
                Due on <?= h(date('d M Y', strtotime($upcomingEmi['due_date']))); ?>
            </div>
        <?php else: ?>
                <div class="dashboard-stat-value">—</div>
                <div class="dashboard-stat-subtitle">
                <i class="fas fa-check-circle"></i>
                No EMIs due
            </div>
        <?php endif; ?>
        </div>
    </div>
</section>

<!-- Quick Actions -->
<section class="dashboard-actions-section">
    <div class="dashboard-section-header">
        <div>
            <h2 class="dashboard-section-title">Quick Actions</h2>
            <p class="dashboard-section-subtitle">Everything you need, right at your fingertips</p>
        </div>
    </div>
    <div class="dashboard-actions-grid">
        <a class="dashboard-action-card action-primary" href="?module=instant_signup&action=start">
            <div class="dashboard-action-icon">
                <i class="fas fa-bolt"></i>
            </div>
            <div class="dashboard-action-content">
                <h3 class="dashboard-action-title">Get money using my limit</h3>
                <p class="dashboard-action-desc">Use your pre-sanctioned limit for instant application</p>
            </div>
            <div class="dashboard-action-arrow">
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>
        
        <a class="dashboard-action-card action-secondary" href="?module=loan&action=index">
            <div class="dashboard-action-icon">
                <i class="fas fa-list-alt"></i>
            </div>
            <div class="dashboard-action-content">
                <h3 class="dashboard-action-title">Manage all applications</h3>
                <p class="dashboard-action-desc">View and track all your loan applications</p>
            </div>
            <div class="dashboard-action-arrow">
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>
        
        <a class="dashboard-action-card action-tertiary" href="?module=emi&action=index">
            <div class="dashboard-action-icon">
                <i class="fas fa-receipt"></i>
            </div>
            <div class="dashboard-action-content">
                <h3 class="dashboard-action-title">View EMIs & payments</h3>
                <p class="dashboard-action-desc">See upcoming EMIs and recent payments</p>
            </div>
            <div class="dashboard-action-arrow">
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>
    </div>
</section>

<!-- Applications Section -->
<section class="dashboard-applications-section">
    <div class="dashboard-section-header">
        <div>
            <h2 class="dashboard-section-title">Your Loan Applications</h2>
            <p class="dashboard-section-subtitle">Track all your loan journeys in one place</p>
        </div>
        <a href="?module=loan&action=index" class="dashboard-link-view-all">
            View all
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>

    <?php if (empty($applications)): ?>
        <div class="dashboard-empty-state">
            <div class="dashboard-empty-icon">
                <i class="fas fa-file-invoice"></i>
            </div>
            <h3 class="dashboard-empty-title">No applications yet</h3>
            <p class="dashboard-empty-desc">Start by using your pre-sanctioned limit or applying for a new loan.</p>
            <a href="?module=loan_wizard&action=start" class="dashboard-btn-primary">
                <i class="fas fa-plus"></i>
                <span>Start New Application</span>
            </a>
        </div>
    <?php else: ?>
        <div class="dashboard-applications-grid">
            <?php foreach ($applications as $app): ?>
                <?php
                $status = (string)$app['status'];
                $statusClass = match ($status) {
                    'DRAFT' => 'status-warning',
                    'SUBMITTED', 'IN_REVIEW' => 'status-info',
                    'ELIGIBLE', 'APPROVED', 'DISBURSED' => 'status-success',
                    'REJECTED' => 'status-danger',
                    default => 'status-secondary',
                };
                $progress = match ($status) {
                    'DRAFT' => 25,
                    'SUBMITTED', 'IN_REVIEW' => 50,
                    'ELIGIBLE', 'APPROVED' => 75,
                    'DISBURSED' => 100,
                    default => 25,
                };
                $statusIcon = match ($status) {
                    'DRAFT' => 'fa-edit',
                    'SUBMITTED', 'IN_REVIEW' => 'fa-clock',
                    'ELIGIBLE', 'APPROVED' => 'fa-check-circle',
                    'DISBURSED' => 'fa-check-double',
                    'REJECTED' => 'fa-times-circle',
                    default => 'fa-file',
                };
                ?>
                <div class="dashboard-application-card">
                    <div class="dashboard-app-header">
                        <div class="dashboard-app-id">
                            <i class="fas fa-hashtag"></i>
                            <span>#<?= (int)$app['id']; ?></span>
                        </div>
                        <span class="dashboard-status-badge <?= $statusClass; ?>">
                            <i class="fas <?= $statusIcon; ?>"></i>
                            <?= h($status); ?>
                        </span>
                    </div>
                    <div class="dashboard-app-date">
                        <i class="fas fa-calendar"></i>
                        <?= h(date('d M Y', strtotime($app['created_at']))); ?>
                    </div>
                    <div class="dashboard-app-body">
                        <div class="dashboard-app-row">
                            <span class="dashboard-app-label">Requested Amount</span>
                            <strong class="dashboard-app-value">₹<?= h(number_format((float)($app['requested_amount'] ?? 0), 0)); ?></strong>
                        </div>
                        <?php if ($app['eligible_amount'] !== null): ?>
                            <div class="dashboard-app-row">
                                <span class="dashboard-app-label">Eligible Amount</span>
                                <strong class="dashboard-app-value text-success">₹<?= h(number_format((float)$app['eligible_amount'], 0)); ?></strong>
                            </div>
                        <?php endif; ?>
                        <?php if ($app['default_roi'] !== null): ?>
                            <div class="dashboard-app-row">
                                <span class="dashboard-app-label">ROI</span>
                                <strong class="dashboard-app-value"><?= h(number_format((float)$app['default_roi'], 2)); ?>%</strong>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="dashboard-app-progress">
                        <div class="dashboard-progress-header">
                            <span class="dashboard-progress-label">Progress</span>
                            <span class="dashboard-progress-percent"><?= $progress; ?>%</span>
                        </div>
                        <div class="dashboard-progress-bar">
                            <div class="dashboard-progress-fill" style="width: <?= $progress; ?>%"></div>
                        </div>
                    </div>
                    <div class="dashboard-app-footer">
                        <a class="dashboard-btn-link" href="?module=loan&action=index#app-<?= (int)$app['id']; ?>">
                            View details
                            <i class="fas fa-arrow-right"></i>
                        </a>
                        <?php if ($status === 'DRAFT'): ?>
                            <a class="dashboard-btn-small" href="?module=loan_wizard&action=step&step=1&application_id=<?= (int)$app['id']; ?>">
                                Continue
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- EMIs & Payments -->
<section class="dashboard-transactions-section">
    <div class="dashboard-transactions-grid">
        <div class="dashboard-transaction-card">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="dashboard-section-title">Upcoming EMIs</h2>
                </div>
                <a href="?module=emi&action=index" class="dashboard-link-view-all">
                    View all
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <?php
            $upcomingList = array_slice($emis, 0, 5);
            ?>
            <?php if (empty($upcomingList)): ?>
                <div class="dashboard-empty-state-small">
                    <i class="fas fa-calendar-check"></i>
                    <p>No upcoming EMIs</p>
                </div>
            <?php else: ?>
                <div class="dashboard-transaction-list">
                <?php foreach ($upcomingList as $emi): ?>
                        <div class="dashboard-transaction-item">
                            <div class="dashboard-transaction-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="dashboard-transaction-content">
                                <div class="dashboard-transaction-title">Loan #<?= (int)$emi['loan_account_id']; ?></div>
                                <div class="dashboard-transaction-meta">
                                Inst #<?= (int)$emi['installment_no']; ?> ·
                                    Due <?= h(date('d M Y', strtotime($emi['due_date']))); ?>
                                </div>
                        </div>
                            <div class="dashboard-transaction-amount">
                            ₹<?= h(number_format((float)$emi['total_emi'], 0)); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="dashboard-transaction-card">
            <div class="dashboard-section-header">
                <div>
                    <h2 class="dashboard-section-title">Recent Payments</h2>
                </div>
                <a href="?module=emi&action=index" class="dashboard-link-view-all">
                    View all
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <?php
            $recentPays = array_slice($payments, 0, 5);
            ?>
            <?php if (empty($recentPays)): ?>
                <div class="dashboard-empty-state-small">
                    <i class="fas fa-receipt"></i>
                    <p>No payments recorded yet</p>
                </div>
            <?php else: ?>
                <div class="dashboard-transaction-list">
                <?php foreach ($recentPays as $pay): ?>
                        <div class="dashboard-transaction-item">
                            <div class="dashboard-transaction-icon success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="dashboard-transaction-content">
                                <div class="dashboard-transaction-title">Loan #<?= (int)$pay['loan_account_id']; ?></div>
                                <div class="dashboard-transaction-meta">
                                Ref <?= h($pay['reference_no']); ?> ·
                                <?= h(date('d M Y, H:i', strtotime($pay['paid_at']))); ?>
                                </div>
                        </div>
                            <div class="dashboard-transaction-amount success">
                            ₹<?= h(number_format((float)$pay['amount_paid'], 0)); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
