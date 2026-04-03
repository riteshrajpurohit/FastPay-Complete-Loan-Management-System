<?php
declare(strict_types=1);

require_once BASE_PATH . '/lib/auth.php';
require_once BASE_PATH . '/lib/security.php';
require_once BASE_PATH . '/lib/db.php';
require_once BASE_PATH . '/lib/documents.php';

/**
 * Documents module.
 *
 * Routes:
 * - Customer:
 *   - ?module=documents&action=upload&application_id={id}      : list + upload docs for an application
 *   - ?module=documents&action=view&id={doc_id}                : view own document
 *
 * - Admin/Lender:
 *   - ?module=documents&action=review&application_id={id}      : review all docs for an application
 *   - ?module=documents&action=view&id={doc_id}                : view any document
 *   - ?module=documents&action=verify_submit&id={doc_id}       : change status to APPROVED/REJECTED with remarks
 */
function documents_handle(string $action): void
{
    require_login();

    switch ($action) {
        case 'upload':
            documents_customer_upload_page();
            break;

        case 'upload_submit':
            documents_customer_upload_submit();
            break;

        case 'view':
            documents_view();
            break;

        case 'review':
            documents_review_page();
            break;

        case 'verify_submit':
            documents_verify_submit();
            break;

        default:
            http_response_code(404);
            echo 'Unknown documents action.';
            break;
    }
}

/**
 * Customer: show required/optional docs and upload form for a specific loan application.
 */
function documents_customer_upload_page(): void
{
    require_role('CUSTOMER');

    $user = auth_user();
    $userId = (int) $user['id'];
    $applicationId = isset($_GET['application_id']) ? (int) $_GET['application_id'] : 0;

    if ($applicationId <= 0) {
        http_response_code(400);
        echo 'Invalid application ID.';
        return;
    }

    $stmt = DB::query(
        'SELECT la.*
         FROM loan_applications la
         WHERE la.id = :id AND la.user_id = :uid
         LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    $application = $stmt->fetch();
    if (!$application) {
        http_response_code(404);
        echo 'Application not found.';
        return;
    }

    $requirements = documents_get_requirements_for_application($applicationId);

    $stmtDocs = DB::query(
        'SELECT *
         FROM documents
         WHERE loan_application_id = :appid
         ORDER BY uploaded_at DESC',
        ['appid' => $applicationId]
    );
    $documents = $stmtDocs->fetchAll() ?: [];

    $allTypes = array_unique(array_merge($requirements['required'], $requirements['optional']));

    $pageTitle = 'Upload Documents';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <main>
        <h1>Upload Documents for Application #<?= (int) $application['id']; ?></h1>

        <section>
            <h2>Required Documents</h2>
            <?php if ($requirements['required']): ?>
                <ul>
                    <?php foreach ($requirements['required'] as $type): ?>
                        <li><?= h($type); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No mandatory documents required for this product.</p>
            <?php endif; ?>

            <?php if ($requirements['optional']): ?>
                <h2>Optional Documents</h2>
                <ul>
                    <?php foreach ($requirements['optional'] as $type): ?>
                        <li><?= h($type); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section>
            <h2>Existing Uploads</h2>
            <?php if ($documents): ?>
                <table border="1" cellpadding="4" cellspacing="0">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th>Uploaded At</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($documents as $doc): ?>
                        <tr>
                            <td><?= (int) $doc['id']; ?></td>
                            <td><?= h($doc['doc_type']); ?></td>
                            <td><?= h($doc['status']); ?></td>
                            <td><?= h((string)($doc['remarks'] ?? '')); ?></td>
                            <td><?= h((string)$doc['uploaded_at']); ?></td>
                            <td>
                                <a href="?module=documents&action=view&id=<?= (int) $doc['id']; ?>" target="_blank">
                                    View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No documents uploaded yet.</p>
            <?php endif; ?>
        </section>

        <section>
            <h2>Upload New Document</h2>
            <form method="post"
                  action="?module=documents&action=upload_submit&application_id=<?= (int) $applicationId; ?>"
                  enctype="multipart/form-data">
                <?= csrf_hidden_field(); ?>
                <input type="hidden" name="application_id" value="<?= (int) $applicationId; ?>">
                <div>
                    <label for="doc_type">Document type</label>
                    <select name="doc_type" id="doc_type" required>
                        <option value="">Select type</option>
                        <?php foreach ($allTypes as $type): ?>
                            <option value="<?= h($type); ?>"><?= h($type); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="doc_file">File</label>
                    <input type="file" name="doc_file" id="doc_file" accept=".pdf,.jpg,.jpeg,.png" required>
                    <small>Allowed: PDF, JPG, JPEG, PNG. Max size: <?= (int) (DOC_MAX_FILE_SIZE / (1024 * 1024)); ?> MB.</small>
                </div>
                <button type="submit" class="btn btn-primary">Upload</button>
            </form>
        </section>
    </main>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Process a single file upload and save to database.
 * Returns ['ok' => bool, 'message' => string]
 */
function documents_process_upload(array $file, string $docType, int $userId, int $applicationId): array
{
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'File upload failed with error code: ' . (int) $file['error']];
    }

    if ((int) $file['size'] <= 0 || (int) $file['size'] > (int) DOC_MAX_FILE_SIZE) {
        return ['ok' => false, 'message' => 'File size exceeds allowed limit.'];
    }

    $originalName = (string) $file['name'];
    $ext = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = array_map('trim', explode(',', DOC_ALLOWED_EXTENSIONS));

    if ($ext === '' || !in_array($ext, $allowedExtensions, true)) {
        return ['ok' => false, 'message' => 'Invalid file type. Allowed types: ' . DOC_ALLOWED_EXTENSIONS];
    }

    // Validate MIME type server-side
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimeTypes = DOC_ALLOWED_MIME_TYPES;
    if (!in_array($mimeType, $allowedMimeTypes, true)) {
        return ['ok' => false, 'message' => 'Invalid file MIME type. Detected: ' . $mimeType];
    }

    // Ensure base upload directory exists
    if (!is_dir(DOC_UPLOAD_PATH) && !mkdir(DOC_UPLOAD_PATH, 0700, true) && !is_dir(DOC_UPLOAD_PATH)) {
        return ['ok' => false, 'message' => 'Failed to create document storage directory.'];
    }

    $targetDir = DOC_UPLOAD_PATH . '/' . $userId . '/' . $applicationId;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0700, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'message' => 'Failed to create application document directory.'];
    }

    $filename = generate_uuid_v4() . '.' . $ext;
    $targetPath = $targetDir . '/' . $filename;

    if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
        return ['ok' => false, 'message' => 'Failed to move uploaded file.'];
    }

    $relativePath = $userId . '/' . $applicationId . '/' . $filename;

    // Check if document of same type already exists for this application
    $stmtExisting = DB::query(
        'SELECT id, file_path FROM documents WHERE loan_application_id = :appid AND doc_type = :type LIMIT 1',
        ['appid' => $applicationId, 'type' => $docType]
    );
    $existing = $stmtExisting->fetch();

    if ($existing) {
        // Delete old file
        $oldPath = DOC_UPLOAD_PATH . '/' . $existing['file_path'];
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
        
        // Update existing document (overwrite strategy)
    DB::query(
            'UPDATE documents SET file_path = :file_path, file_name = :file_name, mime_type = :mime_type, uploaded_at = NOW(), status = "PENDING" WHERE id = :id',
            [
                'file_path' => $relativePath,
                'file_name' => $originalName,
                'mime_type' => $mimeType,
                'id' => (int) $existing['id'],
            ]
        );
    } else {
        // Insert new document
        $insertFields = 'user_id, loan_application_id, doc_type, file_path, status';
        $insertValues = ':user_id, :loan_application_id, :doc_type, :file_path, :status';
        $insertParams = [
            'user_id' => $userId,
            'loan_application_id' => $applicationId,
            'doc_type' => $docType,
            'file_path' => $relativePath,
            'status' => 'PENDING',
        ];

        // Add optional fields if columns exist
        $stmtCheck = DB::query('SHOW COLUMNS FROM documents LIKE "file_name"');
        if ($stmtCheck->fetch()) {
            $insertFields .= ', file_name, mime_type';
            $insertValues .= ', :file_name, :mime_type';
            $insertParams['file_name'] = $originalName;
            $insertParams['mime_type'] = $mimeType;
        }

        DB::query(
            "INSERT INTO documents ($insertFields) VALUES ($insertValues)",
            $insertParams
        );
    }

    return ['ok' => true, 'message' => 'Document uploaded successfully.'];
}

/**
 * Handle customer document upload POST.
 */
function documents_customer_upload_submit(): void
{
    require_role('CUSTOMER');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=loan&action=index');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $userId = (int) $user['id'];
    // Check both POST and GET for application_id (form might have it in URL or as hidden field)
    $applicationId = isset($_POST['application_id']) ? (int) $_POST['application_id'] : (isset($_GET['application_id']) ? (int) $_GET['application_id'] : 0);

    if ($applicationId <= 0) {
        http_response_code(400);
        echo 'Invalid application ID.';
        return;
    }

    // Ensure application belongs to user
    $stmt = DB::query(
        'SELECT id
         FROM loan_applications
         WHERE id = :id AND user_id = :uid
         LIMIT 1',
        ['id' => $applicationId, 'uid' => $userId]
    );
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo 'Application not found.';
        return;
    }

    $allowedTypes = ['BANK_STATEMENT', 'ADDRESS', 'INCOME'];
    $uploadedCount = 0;
    $errors = [];

    // Check if this is a wizard form (multiple files) or regular form (single file)
    $isWizardForm = false;
    foreach ($allowedTypes as $type) {
        if (isset($_FILES['file_' . $type]) && $_FILES['file_' . $type]['error'] === UPLOAD_ERR_OK) {
            $isWizardForm = true;
            break;
        }
    }

    if ($isWizardForm) {
        // Handle multiple files from wizard (step 8)
        foreach ($allowedTypes as $type) {
            if (!isset($_FILES['file_' . $type]) || $_FILES['file_' . $type]['error'] !== UPLOAD_ERR_OK) {
                continue; // Skip if no file uploaded for this type
            }

            $file = $_FILES['file_' . $type];
            $docType = $type;

            $result = documents_process_upload($file, $docType, $userId, $applicationId);
            if ($result['ok']) {
                $uploadedCount++;
            } else {
                $errors[] = $type . ': ' . $result['message'];
            }
        }

        if ($uploadedCount > 0) {
            $_SESSION['flash_success'] = $uploadedCount . ' document(s) uploaded successfully.';
            if (!empty($errors)) {
                $_SESSION['flash_error'] = implode('; ', $errors);
            }
            header('Location: ?module=loan_wizard&action=step&step=5&application_id=' . $applicationId . '&uploaded=1');
            exit;
        } else {
            $_SESSION['flash_error'] = !empty($errors) ? implode('; ', $errors) : 'No files were uploaded.';
            header('Location: ?module=loan_wizard&action=step&step=5&application_id=' . $applicationId);
            exit;
        }
    }

    // Handle single file upload (regular form)
    $docType = strtoupper(trim((string)($_POST['doc_type'] ?? '')));

    if (!in_array($docType, $allowedTypes, true)) {
        http_response_code(400);
        echo 'Invalid document type.';
        return;
    }

    if (!isset($_FILES['doc_file']) || !is_array($_FILES['doc_file'])) {
        http_response_code(400);
        echo 'No file uploaded.';
        return;
    }

    $file = $_FILES['doc_file'];

    // Use the helper function for single file upload
    $result = documents_process_upload($file, $docType, $userId, $applicationId);
    
    if (!$result['ok']) {
        http_response_code(400);
        echo $result['message'];
        return;
    }

    // Redirect back to wizard if coming from wizard, otherwise to upload page
    $fromWizard = isset($_GET['from_wizard']) || isset($_POST['from_wizard']);
    if ($fromWizard) {
        header('Location: ?module=loan_wizard&action=step&step=8&application_id=' . $applicationId);
    } else {
    header('Location: ?module=documents&action=upload&application_id=' . $applicationId);
    }
    exit;
}

/**
 * Serve a document file after permission checks.
 */
function documents_view(): void
{
    $user = auth_user();
    $currentUserId = $user ? (int) $user['id'] : 0;
    $role = $user['role'] ?? null;

    $docId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($docId <= 0) {
        http_response_code(400);
        echo 'Invalid document ID.';
        return;
    }

    $stmt = DB::query(
        'SELECT *
         FROM documents
         WHERE id = :id
         LIMIT 1',
        ['id' => $docId]
    );
    $doc = $stmt->fetch();
    if (!$doc) {
        http_response_code(404);
        echo 'Document not found.';
        return;
    }

    $ownerId = (int) $doc['user_id'];

    $isOwner = $currentUserId > 0 && $currentUserId === $ownerId;
    $isAdminOrLender = in_array($role, ['ADMIN', 'LENDER'], true);

    if (!$isOwner && !$isAdminOrLender) {
        http_response_code(403);
        echo 'You do not have permission to view this document.';
        return;
    }

    // Build file path - handle both relative and absolute paths
    $filePath = $doc['file_path'];
    if (strpos($filePath, DOC_UPLOAD_PATH) !== 0) {
        // If file_path is relative (e.g., "1/2/filename.pdf"), prepend upload path
        $filePath = DOC_UPLOAD_PATH . '/' . $filePath;
    }
    
    // Normalize path separators
    $filePath = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $filePath);
    $filePath = realpath($filePath);
    
    if (!$filePath || !is_file($filePath)) {
        http_response_code(404);
        echo 'File not found on server.';
        error_log('Document view failed - File path: ' . ($doc['file_path'] ?? 'N/A') . ', Resolved: ' . ($filePath ?: 'NOT FOUND'));
        return;
    }

    // Security check: ensure file is within upload directory
    $uploadPath = realpath(DOC_UPLOAD_PATH);
    if (!$uploadPath || strpos($filePath, $uploadPath) !== 0) {
        http_response_code(403);
        echo 'Access denied.';
        return;
    }

    // Get file extension
    $ext = strtolower((string) pathinfo($filePath, PATHINFO_EXTENSION));
    
    // Use stored mime_type if available, otherwise detect from extension
    $contentType = $doc['mime_type'] ?? 'application/octet-stream';
    if (empty($contentType) || $contentType === 'application/octet-stream') {
    if ($ext === 'pdf') {
        $contentType = 'application/pdf';
    } elseif (in_array($ext, ['jpg', 'jpeg'], true)) {
        $contentType = 'image/jpeg';
        } elseif ($ext === 'png') {
            $contentType = 'image/png';
        } else {
            $contentType = 'application/octet-stream';
        }
    }

    // Get original filename or generate one
    $fileName = $doc['file_name'] ?? ('document-' . (int) $doc['id'] . '.' . $ext);

    header('Content-Type: ' . $contentType);
    header('Content-Disposition: inline; filename="' . h($fileName) . '"');
    header('Content-Length: ' . (string) filesize($filePath));
    header('Cache-Control: private, max-age=3600');

    readfile($filePath);
    exit;
}

/**
 * Admin/Lender: list documents for an application and allow status updates.
 */
function documents_review_page(): void
{
    require_role(['ADMIN', 'LENDER']);

    $applicationId = isset($_GET['application_id']) ? (int) $_GET['application_id'] : 0;
    if ($applicationId <= 0) {
        http_response_code(400);
        echo 'Invalid application ID.';
        return;
    }

    $stmt = DB::query(
        'SELECT la.*, u.name AS user_name, u.email AS user_email
         FROM loan_applications la
         JOIN users u ON la.user_id = u.id
         WHERE la.id = :id
         LIMIT 1',
        ['id' => $applicationId]
    );
    $application = $stmt->fetch();
    if (!$application) {
        http_response_code(404);
        echo 'Application not found.';
        return;
    }

    $requirements = documents_get_requirements_for_application($applicationId);

    $stmtDocs = DB::query(
        'SELECT d.*, v.name AS verifier_name
         FROM documents d
         LEFT JOIN users v ON d.verified_by = v.id
         WHERE d.loan_application_id = :appid
         ORDER BY d.uploaded_at DESC',
        ['appid' => $applicationId]
    );
    $documents = $stmtDocs->fetchAll() ?: [];

    $pageTitle = 'Review Documents';
    include VIEW_PATH . '/layout/header.php';
    ?>
    <main>
        <h1>Documents for Application #<?= (int) $application['id']; ?></h1>
        <p>Customer: <strong><?= h($application['user_name']); ?></strong> (<?= h($application['user_email']); ?>)</p>

        <section>
            <h2>Required Documents</h2>
            <?php if ($requirements['required']): ?>
                <ul>
                    <?php foreach ($requirements['required'] as $type): ?>
                        <li><?= h($type); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No mandatory documents required.</p>
            <?php endif; ?>
        </section>

        <section>
            <h2>Uploaded Documents</h2>
            <?php if ($documents): ?>
                <table border="1" cellpadding="4" cellspacing="0">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Verifier</th>
                        <th>Remarks</th>
                        <th>Uploaded At</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($documents as $doc): ?>
                        <tr>
                            <td><?= (int) $doc['id']; ?></td>
                            <td><?= h($doc['doc_type']); ?></td>
                            <td><?= h($doc['status']); ?></td>
                            <td><?= h((string)($doc['verifier_name'] ?? '')); ?></td>
                            <td><?= h((string)($doc['remarks'] ?? '')); ?></td>
                            <td><?= h((string)$doc['uploaded_at']); ?></td>
                            <td>
                                <a href="?module=documents&action=view&id=<?= (int) $doc['id']; ?>" target="_blank">View</a>
                                <form method="post"
                                      action="?module=documents&action=verify_submit&id=<?= (int) $doc['id']; ?>&application_id=<?= (int) $applicationId; ?>"
                                      style="display:inline-block; margin-left: 8px;">
                                    <?= csrf_hidden_field(); ?>
                                    <select name="status">
                                        <option value="APPROVED" <?= $doc['status'] === 'APPROVED' ? 'selected' : ''; ?>>
                                            APPROVED
                                        </option>
                                        <option value="REJECTED" <?= $doc['status'] === 'REJECTED' ? 'selected' : ''; ?>>
                                            REJECTED
                                        </option>
                                        <option value="PENDING" <?= $doc['status'] === 'PENDING' ? 'selected' : ''; ?>>
                                            PENDING
                                        </option>
                                    </select>
                                    <input type="text" name="remarks"
                                           value="<?= h((string)($doc['remarks'] ?? '')); ?>"
                                           placeholder="Remarks" size="20">
                                    <button type="submit">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No documents uploaded yet.</p>
            <?php endif; ?>
        </section>
    </main>
    <?php
    include VIEW_PATH . '/layout/footer.php';
}

/**
 * Admin/Lender: handle status change for a document.
 */
function documents_verify_submit(): void
{
    require_role(['ADMIN', 'LENDER']);

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?module=admin&action=index');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }

    $user = auth_user();
    $verifierId = (int) $user['id'];

    $docId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    $applicationId = isset($_GET['application_id']) ? (int) $_GET['application_id'] : 0;

    if ($docId <= 0) {
        http_response_code(400);
        echo 'Invalid document ID.';
        return;
    }

    $stmt = DB::query(
        'SELECT *
         FROM documents
         WHERE id = :id
         LIMIT 1',
        ['id' => $docId]
    );
    $doc = $stmt->fetch();
    if (!$doc) {
        http_response_code(404);
        echo 'Document not found.';
        return;
    }

    $status = strtoupper(trim((string)($_POST['status'] ?? '')));
    $allowedStatus = ['PENDING', 'APPROVED', 'REJECTED'];
    if (!in_array($status, $allowedStatus, true)) {
        http_response_code(400);
        echo 'Invalid status.';
        return;
    }

    $remarks = trim((string)($_POST['remarks'] ?? ''));

    DB::query(
        'UPDATE documents
         SET status = :status,
             remarks = :remarks,
             verified_by = :verified_by
         WHERE id = :id',
        [
            'status' => $status,
            'remarks' => $remarks,
            'verified_by' => $verifierId,
            'id' => $docId,
        ]
    );

    if ($applicationId > 0) {
        header('Location: ?module=documents&action=review&application_id=' . $applicationId);
    } else {
        header('Location: ?module=admin&action=index');
    }
    exit;
}


