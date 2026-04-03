<?php
$data = $stepData ?? [];
$applicationId = (int) ($_GET['application_id'] ?? 0);
$documents = $data['documents'] ?? [];

// Group documents by type
$docsByType = [];
foreach ($documents as $doc) {
    $type = $doc['doc_type'] ?? 'OTHER';
    if (!isset($docsByType[$type])) {
        $docsByType[$type] = [];
    }
    $docsByType[$type][] = $doc;
}

$docTypes = [
    'BANK_STATEMENT' => 'Bank Statement',
    'ADDRESS' => 'Address Proof',
    'INCOME' => 'Income Proof',
];
?>
<div class="wizard-shell">
    <div class="wizard-card">
        <div class="wizard-card-header">
            <h1 class="wizard-title">Loan application – Step 5</h1>
            <p class="wizard-subtitle">
                Upload identity, address, and income proofs, if required for this loan.
            </p>
            <?php include VIEW_PATH . '/loan_wizard/step_indicator.php'; ?>
    </div>

        <div class="wizard-card__body">
        <div class="wizard-alert" style="border-color:#FACC15;background:#FEF9C3;color:#92400E;">
            <div class="wizard-alert-icon" style="background:#FEF3C7;">
                <i class="fas fa-file-upload"></i>
            </div>
            <div>
                <div class="wizard-alert-title">Document guidelines</div>
                <div>Ensure all uploads are clear, readable, and show all four corners of the document.</div>
            </div>
        </div>

        <div class="wizard-section">
            <h3 class="wizard-section-title">Upload Documents</h3>
            <p class="muted">Upload documents in JPEG, PNG, or PDF format (max 5MB each).</p>

            <form
                method="post"
                action="?module=documents&action=upload_submit"
                enctype="multipart/form-data"
                class="stack"
                id="documentsForm"
            >
            <?= csrf_hidden_field(); ?>
            <input type="hidden" name="application_id" value="<?= $applicationId; ?>">
            <input type="hidden" name="from_wizard" value="1">

            <?php foreach ($docTypes as $type => $label): ?>
                    <div class="mb-3 p-3 border rounded-3 bg-light">
                        <h4 class="mb-2"><?= h($label); ?></h4>
                    
                    <?php if (isset($docsByType[$type]) && !empty($docsByType[$type])): ?>
                        <div class="mb-3">
                            <strong class="text-success">✓ Uploaded:</strong>
                            <?php foreach ($docsByType[$type] as $doc): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-white rounded border">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-<?= $doc['status'] === 'APPROVED' ? 'success' : ($doc['status'] === 'REJECTED' ? 'danger' : 'warning'); ?>">
                                            <?= h($doc['status']); ?>
                                        </span>
                                        <span><?= h($doc['file_name'] ?? basename($doc['file_path'])); ?></span>
                                    </div>
                                        <a
                                            href="?module=documents&action=view&id=<?= (int)$doc['id']; ?>"
                                            class="btn btn-sm btn-outline-secondary"
                                            target="_blank"
                                        >View</a>
                                </div>
                            <?php endforeach; ?>
                </div>
                    <?php endif; ?>

                        <div class="wizard-grid-2">
                            <div class="wizard-field" style="grid-column: span 2;">
                        <label for="file_<?= $type; ?>" class="form-label">
                                    <?= isset($docsByType[$type]) && !empty($docsByType[$type]) ? 'Replace ' : 'Upload '; ?>
                                    <?= h($label); ?>
                            <?php if (!isset($docsByType[$type]) || empty($docsByType[$type])): ?>
                                <span class="text-danger">*</span>
                            <?php endif; ?>
                        </label>
                                <input
                                    type="file"
                                    id="file_<?= $type; ?>"
                                    name="file_<?= $type; ?>"
                               class="form-control"
                               accept=".pdf,.jpg,.jpeg,.png" 
                                    onchange="handleFileSelect(this, '<?= $type; ?>')"
                                >
                        <input type="hidden" name="doc_type_<?= $type; ?>" value="<?= $type; ?>">
                        <small class="muted">Max file size: 5MB | Formats: PDF, JPEG, PNG</small>
                            </div>
                    </div>
                </div>
            <?php endforeach; ?>

        </form>
            </div>

    <div class="alert alert-success mt-4" id="uploadSuccess" style="display: none;">
        <strong>✓ Documents uploaded successfully!</strong> You can proceed to review your application.
            </div>
            </div>

        <div class="wizard-card__footer">
            <a href="?module=loan_wizard&action=step&step=4&application_id=<?= $applicationId; ?>" class="btn btn-outline-secondary">
                Back
            </a>
        <?php 
        $docCount = count($documents);
        $hasAllDocs = $docCount >= 2;
        ?>
        <?php if ($hasAllDocs): ?>
                <a href="?module=loan_wizard&action=step&step=6&application_id=<?= $applicationId; ?>" class="btn btn-primary">
                    Next: Video KYC
                </a>
        <?php else: ?>
            <div class="d-flex flex-column align-items-end">
                    <button type="button" class="btn btn-primary" disabled>Next: Review &amp; Submit</button>
                <small class="muted mt-1">Please upload at least 2 documents to continue</small>
            </div>
        <?php endif; ?>
        </div>
            </div>
</div>

<script>
const applicationId = <?= $applicationId; ?>;
const csrfToken = document.querySelector('input[name="csrf_token"]')?.value || '';

function handleFileSelect(input, docType) {
    const file = input.files[0];
    if (!file) return;
    
    const maxSize = 5 * 1024 * 1024; // 5MB
    const allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
    
    // Validate file
    if (file.size > maxSize) {
        alert('File size must be less than 5MB. Your file is ' + (file.size / 1024 / 1024).toFixed(2) + 'MB');
        input.value = '';
        return;
    }
    
    if (!allowedTypes.includes(file.type)) {
        alert('Only PDF, JPEG, and PNG files are allowed. Your file type is: ' + file.type);
        input.value = '';
        return;
    }
    
    // Show uploading status
    const container = input.closest('.wizard-field');
    const label = container ? container.querySelector('label') : null;
    if (label) {
        const existingInfo = label.parentElement.querySelector('.file-info');
        if (existingInfo) {
            existingInfo.remove();
        }
        const info = document.createElement('small');
        info.className = 'file-info d-block mt-1';
        info.id = 'upload-status-' + docType;
        info.textContent = 'Uploading...';
        info.style.color = '#0ea5e9';
        label.parentElement.appendChild(info);
    }
    
    // Auto-upload the file
    const formData = new FormData();
    formData.append('file_' + docType, file);
    formData.append('doc_type_' + docType, docType);
    formData.append('application_id', applicationId);
    formData.append('from_wizard', '1');
    formData.append('csrf_token', csrfToken);
    
    fetch('?module=documents&action=upload_submit', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.redirected) {
            // Success - reload page to show uploaded document
            window.location.href = '?module=loan_wizard&action=step&step=5&application_id=' + applicationId + '&uploaded=1';
        } else {
            return response.text();
        }
    })
    .then(data => {
        if (data) {
            const statusEl = document.getElementById('upload-status-' + docType);
            if (statusEl) {
                statusEl.textContent = '✓ Uploaded successfully';
                statusEl.style.color = '#28a745';
                setTimeout(() => {
                    // Reload to show the uploaded document
                    window.location.href = '?module=loan_wizard&action=step&step=5&application_id=' + applicationId + '&uploaded=1';
                }, 1000);
            }
        }
    })
    .catch(err => {
        console.error('Upload failed:', err);
        const statusEl = document.getElementById('upload-status-' + docType);
        if (statusEl) {
            statusEl.textContent = '✗ Upload failed. Please try again.';
            statusEl.style.color = '#dc3545';
        }
        input.value = '';
    });
}

// Show success message if redirected after upload
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('uploaded') === '1') {
        document.getElementById('uploadSuccess').style.display = 'block';
        setTimeout(function() {
            document.getElementById('uploadSuccess').style.display = 'none';
        }, 5000);
    }
});
</script>
