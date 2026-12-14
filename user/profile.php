<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_login();

$user = current_user();
$pdo = get_pdo();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';

        if (strlen($name) < 2) {
            $errors[] = 'Name must be at least 2 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email address.';
        }

        if (empty($errors)) {
            $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ? AND user_id != ? LIMIT 1');
            $check->execute([$email, $user['user_id']]);
            if ($check->fetch()) {
                $errors[] = 'That email is already in use by another account.';
            } else {
                if ($newPassword !== '') {
                    if (strlen($newPassword) < 6) {
                        $errors[] = 'New password must be at least 6 characters.';
                    } else {
                        $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, password = ? WHERE user_id = ?');
                        $stmt->execute([$name, $email, password_hash($newPassword, PASSWORD_DEFAULT), $user['user_id']]);
                    }
                } else {
                    $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE user_id = ?');
                    $stmt->execute([$name, $email, $user['user_id']]);
                }

                if (empty($errors)) {
                    $_SESSION['name'] = $name;
                    $_SESSION['email'] = $email;
                    log_activity($user['user_id'], null, 'PROFILE_UPDATED', 'Updated profile details');
                    set_flash('success', 'Profile updated successfully.');
                    header('Location: ' . base_url('user/profile.php'));
                    exit;
                }
            }
        }
    }
}

$pageTitle = 'My Profile';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-md-5">
                    <h3 class="fw-bold mb-1"><i class="fa-solid fa-user-pen me-2 text-primary"></i>Profile Settings</h3>
                    <p class="text-muted small mb-4">Update your account information or change your password.</p>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <div class="mb-3">
                            <label class="form-label fw-medium">Full Name</label>
                            <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?= e($user['email']) ?>" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-medium">New Password <span class="text-muted small">(leave blank to keep current)</span></label>
                            <input type="password" name="new_password" class="form-control" minlength="6">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-2"></i>Save Changes
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
