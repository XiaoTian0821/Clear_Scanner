<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/functions/document_manager.php';
require_login();

$user = current_user();
$pdo = get_pdo();

// Handle Rename or Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid security token.');
        header('Location: ' . base_url('user/my_documents.php'));
        exit;
    }

    $action = $_POST['action'] ?? '';
    $docId  = (int)($_POST['document_id'] ?? 0);

    if ($action === 'rename') {
        $newName = trim($_POST['new_name'] ?? '');
        if ($newName !== '') {
            $stmt = $pdo->prepare('UPDATE documents SET document_name = ? WHERE document_id = ? AND user_id = ?');
            $stmt->execute([$newName, $docId, $user['user_id']]);
            log_activity($user['user_id'], $docId, 'DOCUMENT_RENAMED', 'Renamed to ' . $newName);
            set_flash('success', 'Document renamed successfully.');
        }
    } elseif ($action === 'delete') {
        if (delete_document_by_id($docId, $user['user_id'], false)) {
            set_flash('success', 'Document deleted.');
        } else {
            set_flash('error', 'Document not found or access denied.');
        }
    }
    header('Location: ' . base_url('user/my_documents.php'));
    exit;
}

// Search & Filter
$search = trim($_GET['q'] ?? '');
$dateFilter = trim($_GET['date'] ?? '');

$sql = 'SELECT d.*, (SELECT image_filename FROM document_pages WHERE document_id = d.document_id ORDER BY page_number ASC LIMIT 1) AS thumb
        FROM documents d WHERE d.user_id = ?';
$params = [$user['user_id']];

if ($search !== '') {
    $sql .= ' AND (d.document_name LIKE ? OR d.original_filename LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($dateFilter !== '') {
    $sql .= ' AND DATE(d.created_at) = ?';
    $params[] = $dateFilter;
}
$sql .= ' ORDER BY d.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll();

$pageTitle = 'My Documents';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-1"><i class="fa-solid fa-folder-open me-2 text-primary"></i>My Documents</h2>
            <p class="text-muted mb-0">Search, rename, download, or manage your scanned documents.</p>
        </div>
        <a href="<?= e(base_url('user/scanner.php')) ?>" class="btn btn-primary">
            <i class="fa-solid fa-camera me-2"></i>New Scan
        </a>
    </div>

    <form method="GET" action="" class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Search by Filename</label>
                <input type="text" name="q" class="form-control" placeholder="Search documents..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Filter by Date</label>
                <input type="date" name="date" class="form-control" value="<?= e($dateFilter) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill"><i class="fa-solid fa-magnifying-glass me-1"></i>Filter</button>
                <a href="<?= e(base_url('user/my_documents.php')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <?php if (empty($documents)): ?>
        <div class="card border-0 shadow-sm rounded-4 text-center py-5">
            <div class="card-body text-muted">
                <i class="fa-solid fa-file-circle-xmark fa-3x mb-3 opacity-50"></i>
                <p class="mb-2">No documents found matching your criteria.</p>
                <a href="<?= e(base_url('user/scanner.php')) ?>" class="btn btn-primary btn-sm">Scan a Document</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($documents as $doc): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="p-3 pb-0">
                            <?php if (!empty($doc['thumb'])): ?>
                                <img src="<?= e(base_url('uploads/documents/' . $doc['thumb'])) ?>" class="doc-thumb" alt="Preview">
                            <?php else: ?>
                                <div class="doc-thumb d-flex align-items-center justify-content-center text-muted">
                                    <i class="fa-solid fa-image fa-2x"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <h6 class="fw-bold text-truncate mb-0" title="<?= e($doc['document_name']) ?>"><?= e($doc['document_name']) ?></h6>
                                <?php if ($doc['status'] === 'converted'): ?>
                                    <span class="badge bg-success-subtle text-success">PDF</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning">Draft</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted mb-3">
                                <?= (int)$doc['total_pages'] ?> page(s) &bull; <?= e(date('M d, Y', strtotime($doc['created_at']))) ?>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <a href="<?= e(base_url('user/editor.php?id=' . (int)$doc['document_id'])) ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="fa-solid fa-sliders"></i>
                                </a>
                                <a href="<?= e(base_url('user/preview.php?id=' . (int)$doc['document_id'])) ?>" class="btn btn-sm btn-outline-success" title="PDF Preview">
                                    <i class="fa-solid fa-file-pdf"></i>
                                </a>
                                <?php if (!empty($doc['pdf_filename'])): ?>
                                    <a href="<?= e(base_url('uploads/pdf/' . $doc['pdf_filename'])) ?>" download="<?= e($doc['document_name']) ?>.pdf" class="btn btn-sm btn-outline-danger" title="Download PDF">
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                <?php endif; ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary rename-btn"
                                        data-id="<?= (int)$doc['document_id'] ?>"
                                        data-name="<?= e($doc['document_name']) ?>"
                                        data-bs-toggle="modal" data-bs-target="#renameModal" title="Rename">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form method="POST" action="" class="d-inline ms-auto" onsubmit="return confirmAction(this, 'Delete Document?', 'This will permanently delete the document and its PDF.');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="document_id" value="<?= (int)$doc['document_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Rename Modal -->
<div class="modal fade" id="renameModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="rename">
                <input type="hidden" name="document_id" id="renameDocId">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Rename Document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">New Document Name</label>
                    <input type="text" name="new_name" id="renameDocName" class="form-control" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Name</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraJs = <<<'HTML'
<script>
document.querySelectorAll('.rename-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        document.getElementById('renameDocId').value = this.dataset.id;
        document.getElementById('renameDocName').value = this.dataset.name;
    });
});
</script>
HTML;
include dirname(__DIR__) . '/includes/footer.php';
?>
