<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();

$pdo = get_pdo();
$admin = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid security token.');
        header('Location: ' . base_url('admin/users.php'));
        exit;
    }

    $action = $_POST['action'] ?? '';
    $targetId = (int)($_POST['user_id'] ?? 0);

    if ($targetId === $admin['user_id']) {
        set_flash('warning', 'You cannot modify your own admin account here.');
    } elseif ($action === 'toggle_status') {
        $stmt = $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE user_id = ? AND role = 'user'");
        $stmt->execute([$targetId]);
        set_flash('success', 'User status updated.');
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ? AND role = 'user'");
        $stmt->execute([$targetId]);
        set_flash('success', 'User deleted.');
    }
    header('Location: ' . base_url('admin/users.php'));
    exit;
}

$users = $pdo->query(
    "SELECT u.*, (SELECT COUNT(*) FROM documents d WHERE d.user_id = u.user_id) AS doc_count
     FROM users u
     ORDER BY u.created_at DESC"
)->fetchAll();

$pageTitle = 'Manage Users';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="mb-4">
        <h2 class="fw-bold mb-1"><i class="fa-solid fa-users me-2 text-primary"></i>User Management</h2>
        <p class="text-muted mb-0">View, activate/deactivate, or remove registered users.</p>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Documents</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>#<?= (int)$u['user_id'] ?></td>
                                <td class="fw-medium"><?= e($u['name']) ?></td>
                                <td><?= e($u['email']) ?></td>
                                <td><span class="badge <?= $u['role'] === 'admin' ? 'bg-dark' : 'bg-info-subtle text-dark' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                                <td><?= (int)$u['doc_count'] ?></td>
                                <td>
                                    <span class="badge <?= $u['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                        <?= e(ucfirst($u['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-muted small"><?= e(date('M d, Y', strtotime($u['created_at']))) ?></td>
                                <td class="text-end">
                                    <?php if ($u['role'] !== 'admin'): ?>
                                        <form method="POST" action="" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle Status">
                                                <i class="fa-solid fa-power-off"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="" class="d-inline" onsubmit="return confirmAction(this, 'Delete User?', 'All documents of this user will also be deleted.');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete User">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">Protected</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
