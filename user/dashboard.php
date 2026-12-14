<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_login();
if (is_admin()) {
    header('Location: ' . base_url('admin/dashboard.php'));
    exit;
}

$user = current_user();
$pdo = get_pdo();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM documents WHERE user_id = ?');
$stmt->execute([$user['user_id']]);
$totalDocs = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE user_id = ? AND status = 'converted'");
$stmt->execute([$user['user_id']]);
$totalPdfs = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(total_pages), 0) FROM documents WHERE user_id = ?');
$stmt->execute([$user['user_id']]);
$totalPages = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT * FROM documents WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$stmt->execute([$user['user_id']]);
$recentDocs = $stmt->fetchAll();

$pageTitle = 'User Dashboard';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-1">Welcome, <?= e($user['name']) ?></h2>
            <p class="text-muted mb-0">Manage your scanned documents and convert them to PDF.</p>
        </div>
        <a href="<?= e(base_url('user/scanner.php')) ?>" class="btn btn-primary btn-lg">
            <i class="fa-solid fa-camera me-2"></i>New Scan
        </a>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card stat-card shadow-sm p-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="feature-icon bg-primary-subtle text-primary">
                        <i class="fa-solid fa-folder-open"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Documents</div>
                        <div class="fs-3 fw-bold"><?= $totalDocs ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card shadow-sm p-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="feature-icon bg-danger-subtle text-danger">
                        <i class="fa-solid fa-file-pdf"></i>
                    </div>
                    <div>
                        <div class="text-muted small">PDFs Generated</div>
                        <div class="fs-3 fw-bold"><?= $totalPdfs ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card shadow-sm p-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="feature-icon bg-success-subtle text-success">
                        <i class="fa-solid fa-copy"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Pages Scanned</div>
                        <div class="fs-3 fw-bold"><?= $totalPages ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="fa-solid fa-clock me-2 text-primary"></i>Recent Documents</h5>
            <a href="<?= e(base_url('user/my_documents.php')) ?>" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <div class="card-body p-0">
            <?php if (empty($recentDocs)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-file-circle-plus fa-3x mb-3 opacity-50"></i>
                    <p class="mb-2">You haven't scanned any documents yet.</p>
                    <a href="<?= e(base_url('user/scanner.php')) ?>" class="btn btn-primary btn-sm">Start Scanning</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Document Name</th>
                                <th>Pages</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentDocs as $doc): ?>
                                <tr>
                                    <td class="fw-medium"><?= e($doc['document_name']) ?></td>
                                    <td><span class="badge bg-secondary-subtle text-dark"><?= (int)$doc['total_pages'] ?></span></td>
                                    <td>
                                        <?php if ($doc['status'] === 'converted'): ?>
                                            <span class="badge bg-success-subtle text-success">PDF Ready</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted small"><?= e(date('M d, Y H:i', strtotime($doc['created_at']))) ?></td>
                                    <td class="text-end">
                                        <a href="<?= e(base_url('user/editor.php?id=' . (int)$doc['document_id'])) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="fa-solid fa-sliders"></i>
                                        </a>
                                        <a href="<?= e(base_url('user/preview.php?id=' . (int)$doc['document_id'])) ?>" class="btn btn-sm btn-outline-success" title="PDF Preview">
                                            <i class="fa-solid fa-file-pdf"></i>
                                        </a>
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
