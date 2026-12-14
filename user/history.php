<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$user = current_user();
$pdo = get_pdo();

$stmt = $pdo->prepare(
    'SELECT h.*, d.document_name, d.original_filename, d.pdf_filename, d.total_pages, d.status AS doc_status
     FROM scanning_history h
     LEFT JOIN documents d ON h.document_id = d.document_id
     WHERE h.user_id = ?
     ORDER BY h.activity_date DESC
     LIMIT 100'
);
$stmt->execute([$user['user_id']]);
$history = $stmt->fetchAll();

$pageTitle = 'Scanning History';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="mb-4">
        <h2 class="fw-bold mb-1"><i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>Scanning History</h2>
        <p class="text-muted mb-0">Detailed log of your scanning, editing, and PDF conversion activities.</p>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <?php if (empty($history)): ?>
                <div class="text-center py-5 text-muted">No scanning history recorded yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Doc ID</th>
                                <th>Document Name</th>
                                <th>Original Image</th>
                                <th>PDF Filename</th>
                                <th>Pages</th>
                                <th>Action</th>
                                <th>Date &amp; Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $row): ?>
                                <tr>
                                    <td><?= $row['document_id'] ? '#' . (int)$row['document_id'] : '-' ?></td>
                                    <td class="fw-medium"><?= e($row['document_name'] ?? '-') ?></td>
                                    <td class="text-muted"><?= e($row['original_filename'] ?? '-') ?></td>
                                    <td class="text-muted"><?= e($row['pdf_filename'] ?? '-') ?></td>
                                    <td><?= $row['total_pages'] ? (int)$row['total_pages'] : '-' ?></td>
                                    <td><span class="badge bg-primary-subtle text-primary"><?= e($row['action']) ?></span></td>
                                    <td class="text-muted"><?= e(date('M d, Y H:i:s', strtotime($row['activity_date']))) ?></td>
                                    <td>
                                        <?php if (($row['doc_status'] ?? '') === 'converted'): ?>
                                            <span class="badge bg-success-subtle text-success">Converted</span>
                                        <?php elseif (!empty($row['doc_status'])): ?>
                                            <span class="badge bg-warning-subtle text-warning"><?= e(ucfirst($row['doc_status'])) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
