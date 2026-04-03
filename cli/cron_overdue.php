<?php
declare(strict_types=1);

/**
 * Daily cron entrypoint to mark overdue EMIs and compute penalties.
 *
 * Usage (from project root):
 *   php cli/cron_overdue.php
 */

require_once __DIR__ . '/../config/constants.php';
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/lib/db.php';
require_once BASE_PATH . '/lib/emi.php';

$result = emi_run_overdue_job();

if ($result['ok'] ?? false) {
    echo sprintf(
        "Overdue job completed. EMIs updated: %d, loans refreshed: %d\n",
        $result['updated_emis'] ?? 0,
        $result['updated_loans'] ?? 0
    );
    exit(0);
}

fwrite(STDERR, 'Overdue job failed: ' . ($result['message'] ?? 'unknown error') . PHP_EOL);
exit(1);


