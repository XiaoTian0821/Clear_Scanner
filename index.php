<?php
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge bg-light text-primary fw-semibold px-3 py-2 mb-3 rounded-pill">
                    <i class="fa-solid fa-sparkles me-1"></i>Online Document Scanner &amp; PDF Converter
                </span>
                <h1 class="display-5 fw-bold mb-3">Scan, Enhance &amp; Convert Documents to PDF in Seconds</h1>
                <p class="lead opacity-90 mb-4">
                    Use your webcam, mobile camera, or upload existing images. Automatically enhance readability,
                    crop backgrounds, adjust brightness &amp; contrast, and export multi-page PDFs.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <?php if (is_logged_in()): ?>
                        <a href="<?= e(base_url(is_admin() ? 'admin/dashboard.php' : 'user/scanner.php')) ?>" class="btn btn-light btn-lg fw-semibold text-primary px-4">
                            <i class="fa-solid fa-camera me-2"></i>Go to <?= is_admin() ? 'Admin Dashboard' : 'Scanner' ?>
                        </a>
                    <?php else: ?>
                        <a href="<?= e(base_url('register.php')) ?>" class="btn btn-light btn-lg fw-semibold text-primary px-4">
                            <i class="fa-solid fa-user-plus me-2"></i>Create Free Account
                        </a>
                        <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline-light btn-lg px-4">
                            <i class="fa-solid fa-right-to-bracket me-2"></i>Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5 text-center">
                <div class="bg-white text-dark rounded-4 shadow-lg p-4">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                        <span class="fw-semibold"><i class="fa-solid fa-file-pdf text-danger me-2"></i>Clear Scanner Preview</span>
                        <span class="badge bg-success-subtle text-success">Ready</span>
                    </div>
                    <div class="p-4 bg-light rounded-3 border border-dashed mb-3">
                        <i class="fa-solid fa-scanner-image fa-4x text-primary mb-3"></i>
                        <p class="mb-0 text-muted small">Camera Capture &bull; Auto-Enhance &bull; Multi-Page PDF</p>
                    </div>
                    <div class="row g-2 text-start small">
                        <div class="col-6"><i class="fa-solid fa-check text-success me-1"></i>Brightness &amp; Contrast</div>
                        <div class="col-6"><i class="fa-solid fa-check text-success me-1"></i>B&amp;W / Grayscale</div>
                        <div class="col-6"><i class="fa-solid fa-check text-success me-1"></i>Crop &amp; Rotate</div>
                        <div class="col-6"><i class="fa-solid fa-check text-success me-1"></i>Instant PDF Export</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="features" class="py-5">
    <div class="container py-3">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Everything You Need for Document Scanning</h2>
            <p class="text-muted">Simple, fast, and secure document digitization right in your browser.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card shadow-sm h-100 p-3">
                    <div class="card-body">
                        <div class="feature-icon bg-primary-subtle text-primary mb-3">
                            <i class="fa-solid fa-camera"></i>
                        </div>
                        <h5 class="fw-bold">Camera &amp; Upload</h5>
                        <p class="text-muted small mb-0">Capture physical documents with your webcam or mobile camera, or upload JPG/PNG files.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card shadow-sm h-100 p-3">
                    <div class="card-body">
                        <div class="feature-icon bg-success-subtle text-success mb-3">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                        </div>
                        <h5 class="fw-bold">Smart Enhancement</h5>
                        <p class="text-muted small mb-0">Auto-enhance, adjust brightness/contrast, apply grayscale or crisp black &amp; white filters.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card shadow-sm h-100 p-3">
                    <div class="card-body">
                        <div class="feature-icon bg-warning-subtle text-warning mb-3">
                            <i class="fa-solid fa-crop-simple"></i>
                        </div>
                        <h5 class="fw-bold">Crop, Rotate &amp; Resize</h5>
                        <p class="text-muted small mb-0">Remove unwanted backgrounds, rotate pages, and arrange multi-page order effortlessly.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card stat-card shadow-sm h-100 p-3">
                    <div class="card-body">
                        <div class="feature-icon bg-danger-subtle text-danger mb-3">
                            <i class="fa-solid fa-file-pdf"></i>
                        </div>
                        <h5 class="fw-bold">PDF Conversion</h5>
                        <p class="text-muted small mb-0">Combine multiple scanned pages into a single downloadable PDF with custom filenames.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
