<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/functions/document_manager.php';
require_admin();

$pdo = get_pdo();
$admin = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid security token.');
    } else {
        $docId = (int)($_POST['document_id'] ?? 0);
        if (delete_document_by_id($docId, $admin['user_id'], true)) {
            set_flash('success', 'Document deleted by administrator.');
        } else {
            set_flash('error', 'Document not found.');
        }
    }
    header('Location: ' . base_url('admin/documents.php'));
    exit;
}

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT d.*, u.name AS owner_name, u.email AS owner_email
        FROM documents d
        JOIN users u ON d.user_id = u.user_id';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE d.document_name LIKE ? OR u.name LIKE ? OR u.email LIKE ?';
    $params = ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%'];
}
$sql .= ' ORDER BY d.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll();

$pageTitle = 'Manage Documents';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-1"><i class="fa-solid fa-folder-open me-2 text-primary"></i>Document Management</h2>
            <p class="text-muted mb-0">View, download, or remove uploaded documents across all users.</p>
        </div>
        <form method="GET" action="" class="d-flex gap-2">
            <input type="text" name="q" class="form-control" placeholder="Search doc or user..." value="<?= e($search) ?>">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <?php if (empty($documents)): ?>
                <div class="text-center py-5 text-muted">No documents found.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Document Name</th>
                                <th>Owner</th>
                                <th>Pages</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $doc): ?>
                                <tr>
                                    <td>#<?= (int)$doc['document_id'] ?></td>
                                    <td class="fw-medium"><?= e($doc['document_name']) ?></td>
                                    <td>
                                        <div><?= e($doc['owner_name']) ?></div>
                                        <small class="text-muted"><?= e($doc['owner_email']) ?></small>
                                    </td>
                                    <td><?= (int)$doc['total_pages'] ?></td>
                                    <td>
                                        <span class="badge <?= $doc['status'] === 'converted' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?>">
                                            <?= e(ucfirst($doc['status'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-muted small"><?= e(date('M d, Y H:i', strtotime($doc['created_at']))) ?></td>
                                    <td class="text-end">
                                        <?php if (!empty($doc['pdf_filename'])): ?>
                                            <a href="<?= e(base_url('uploads/pdf/' . $doc['pdf_filename'])) ?>" target="_blank" class="btn btn-sm btn-outline-success" title="View PDF">
                                                <i class="fa-solid fa-file-pdf"></i>
                                            </a>
                                        <?php endif; ?>
                                        <form method="POST" action="" class="d-inline" onsubmit="return confirmAction(this, 'Delete Document?', 'This will permanently delete the document.');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="document_id" value="<?= (int)$doc['document_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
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
