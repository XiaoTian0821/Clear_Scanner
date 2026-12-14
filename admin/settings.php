<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();

$pdo = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid security token.');
    } else {
        $settings = [
            'site_name'           => trim($_POST['site_name'] ?? 'Clear Scanner'),
            'max_upload_size_mb'  => (string)max(1, min(50, (int)($_POST['max_upload_size_mb'] ?? 10))),
            'allowed_extensions'  => trim($_POST['allowed_extensions'] ?? 'jpg,jpeg,png'),
            'allow_registration'  => isset($_POST['allow_registration']) ? '1' : '0',
        ];

        $stmt = $pdo->prepare(
            'INSERT INTO system_settings (setting_name, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($settings as $k => $v) {
            $stmt->execute([$k, $v]);
        }
        set_flash('success', 'System settings updated successfully.');
    }
    header('Location: ' . base_url('admin/settings.php'));
    exit;
}

$siteName    = get_setting('site_name', 'Clear Scanner');
$maxUploadMb = get_setting('max_upload_size_mb', '10');
$allowedExts = get_setting('allowed_extensions', 'jpg,jpeg,png');
$allowReg    = get_setting('allow_registration', '1');

$pageTitle = 'System Settings';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-md-5">
                    <h3 class="fw-bold mb-1"><i class="fa-solid fa-gear me-2 text-primary"></i>System Settings</h3>
                    <p class="text-muted small mb-4">Configure global Clear Scanner parameters.</p>

                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <div class="mb-3">
                            <label class="form-label fw-medium">Site Name</label>
                            <input type="text" name="site_name" class="form-control" value="<?= e($siteName) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Max Upload Size (MB)</label>
                            <input type="number" name="max_upload_size_mb" class="form-control" min="1" max="50" value="<?= e($maxUploadMb) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Allowed Image Extensions</label>
                            <input type="text" name="allowed_extensions" class="form-control" value="<?= e($allowedExts) ?>" required>
                            <div class="form-text">Comma-separated (e.g., jpg,jpeg,png)</div>
                        </div>
                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" id="allowReg" name="allow_registration" <?= $allowReg === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label fw-medium" for="allowReg">Allow New User Registration</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-2"></i>Save Settings
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
