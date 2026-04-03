<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/db.php';

/**
 * Log an activity/action in the system.
 *
 * @param string $action Action name (e.g., 'customer.registered', 'lender.decision.submitted')
 * @param string|null $entityType Entity type (e.g., 'loan_application', 'customer', 'lender')
 * @param int|null $entityId Entity ID
 * @param array|null $metadata Additional metadata as array (will be JSON encoded)
 * @param int|null $userId User ID (defaults to current logged-in user)
 * @param string|null $role User role (defaults to current user's role)
 * @return bool Success status
 */
function log_activity(
    string $action,
    ?string $entityType = null,
    ?int $entityId = null,
    ?array $metadata = null,
    ?int $userId = null,
    ?string $role = null
): bool {
    try {
        // Get current user if not provided
        if ($userId === null && isset($_SESSION['user_id'])) {
            $userId = (int) $_SESSION['user_id'];
        }
        if ($role === null && isset($_SESSION['user_role'])) {
            $role = $_SESSION['user_role'];
        }

        // Get IP and user agent
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        // Encode metadata to JSON
        $metadataJson = $metadata !== null ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null;

        DB::query(
            'INSERT INTO activity_logs (user_id, role, action, entity_type, entity_id, metadata_json, ip_address, user_agent)
             VALUES (:user_id, :role, :action, :entity_type, :entity_id, :metadata_json, :ip_address, :user_agent)',
            [
                'user_id' => $userId,
                'role' => $role,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'metadata_json' => $metadataJson,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]
        );

        return true;
    } catch (Exception $e) {
        error_log('Failed to log activity: ' . $e->getMessage());
        return false;
    }
}

