<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . base_url(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit;
}

$errors = [];
$email  = '';

// Handle Forgot Password request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'forgot_password') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $resetEmail = trim($_POST['reset_email'] ?? '');
        $newPass    = $_POST['new_password'] ?? '';
        if (!filter_var($resetEmail, FILTER_VALIDATE_EMAIL) || strlen($newPass) < 6) {
            $errors[] = 'Provide a valid email and a new password (min 6 characters).';
        } else {
            $pdo = get_pdo();
            $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$resetEmail]);
            $u = $stmt->fetch();
            if ($u) {
                $upd = $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?');
                $upd->execute([password_hash($newPass, PASSWORD_DEFAULT), $u['user_id']]);
                log_activity((int)$u['user_id'], null, 'PASSWORD_RESET', 'Password reset via login page');
            }
            set_flash('success', 'If the email exists in our system, the password has been updated.');
            header('Location: ' . base_url('login.php'));
            exit;
        }
    }
}

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? 'login') === 'login') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $errors[] = 'Please enter both email and password.';
        } else {
            $pdo = get_pdo();
            $stmt = $pdo->prepare('SELECT user_id, name, email, password, role, status FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] !== 'active') {
                    $errors[] = 'Your account is currently inactive. Please contact the administrator.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['user_id'];
                    $_SESSION['name']    = $user['name'];
                    $_SESSION['email']   = $user['email'];
                    $_SESSION['role']    = $user['role'];

                    log_activity((int)$user['user_id'], null, 'USER_LOGIN', 'Logged in as ' . $user['role']);
                    set_flash('success', 'Welcome back, ' . $user['name'] . '!');

                    $target = $user['role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php';
                    header('Location: ' . base_url($target));
                    exit;
                }
            } else {
                $errors[] = 'Invalid email or password.';
            }
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <i class="fa-solid fa-right-to-bracket fa-2x text-primary mb-2"></i>
                        <h3 class="fw-bold">Sign In</h3>
                        <p class="text-muted small">Access your Clear Scanner workspace</p>
                    </div>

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
                        <input type="hidden" name="action" value="login">
                        <div class="mb-3">
                            <label for="email" class="form-label fw-medium">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label fw-medium">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="d-flex justify-content-end mb-4">
                            <a href="#" class="small text-decoration-none" data-bs-toggle="modal" data-bs-target="#forgotModal">Forgot Password?</a>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="fa-solid fa-lock-open me-2"></i>Login
                        </button>
                    </form>

                    <div class="text-center mt-4 small text-muted">
                        Don't have an account? <a href="<?= e(base_url('register.php')) ?>" class="text-decoration-none fw-semibold">Register now</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Forgot Password Modal -->
<div class="modal fade" id="forgotModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="forgot_password">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Registered Email</label>
                        <input type="email" name="reset_email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password (min 6 chars)</label>
                        <input type="password" name="new_password" class="form-control" minlength="6" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
