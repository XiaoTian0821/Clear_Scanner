<?php
$user = current_user();
$currentPath = $_SERVER['SCRIPT_NAME'] ?? '';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= e(base_url('index.php')) ?>">
            <i class="fa-solid fa-file-shield"></i>
            <span><?= e(get_setting('site_name', 'Clear Scanner')) ?></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if ($user): ?>
                    <?php if ($user['role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentPath, '/admin/dashboard.php') ? 'active' : '' ?>" href="<?= e(base_url('admin/dashboard.php')) ?>">
                                <i class="fa-solid fa-gauge-high me-1"></i>Admin Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentPath, '/admin/users.php') ? 'active' : '' ?>" href="<?= e(base_url('admin/users.php')) ?>">
                                <i class="fa-solid fa-users me-1"></i>Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentPath, '/admin/documents.php') ? 'active' : '' ?>" href="<?= e(base_url('admin/documents.php')) ?>">
                                <i class="fa-solid fa-folder-open me-1"></i>Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentPath, '/admin/settings.php') ? 'active' : '' ?>" href="<?= e(base_url('admin/settings.php')) ?>">
                                <i class="fa-solid fa-gear me-1"></i>Settings
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentPath, '/user/dashboard.php') ? 'active' : '' ?>" href="<?= e(base_url('user/dashboard.php')) ?>">
                                <i class="fa-solid fa-house me-1"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentPath, '/user/scanner.php') ? 'active' : '' ?>" href="<?= e(base_url('user/scanner.php')) ?>">
                                <i class="fa-solid fa-camera me-1"></i>Scanner
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentPath, '/user/my_documents.php') ? 'active' : '' ?>" href="<?= e(base_url('user/my_documents.php')) ?>">
                                <i class="fa-solid fa-file-pdf me-1"></i>My Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= str_contains($currentPath, '/user/history.php') ? 'active' : '' ?>" href="<?= e(base_url('user/history.php')) ?>">
                                <i class="fa-solid fa-clock-rotate-left me-1"></i>History
                            </a>
                        </li>
                    <?php endif; ?>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?= str_ends_with($currentPath, '/index.php') ? 'active' : '' ?>" href="<?= e(base_url('index.php')) ?>">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(base_url('index.php#features')) ?>">Features</a>
                    </li>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav ms-auto">
                <?php if ($user): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-circle-user fs-5"></i>
                            <span><?= e($user['name']) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userDropdown">
                            <?php if ($user['role'] === 'user'): ?>
                                <li><a class="dropdown-item" href="<?= e(base_url('user/profile.php')) ?>"><i class="fa-solid fa-user-pen me-2"></i>Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item text-danger" href="<?= e(base_url('logout.php')) ?>"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= e(base_url('login.php')) ?>"><i class="fa-solid fa-right-to-bracket me-1"></i>Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm ms-lg-2 mt-1 mt-lg-0 fw-semibold text-primary" href="<?= e(base_url('register.php')) ?>">Get Started</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
