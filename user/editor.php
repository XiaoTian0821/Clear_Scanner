<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/functions/document_manager.php';
require_once dirname(__DIR__) . '/functions/upload.php';
require_login();

$user = current_user();
$docId = (int)($_GET['id'] ?? 0);
$doc = get_document_with_pages($docId, $user['user_id'], is_admin());

if (!$doc) {
    set_flash('error', 'Document not found or access denied.');
    header('Location: ' . base_url('user/my_documents.php'));
    exit;
}

// Handle AJAX save of edited page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_page') {
    header('Content-Type: application/json');
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF token.']);
        exit;
    }

    $pageId = (int)($_POST['page_id'] ?? 0);
    $imageData = $_POST['image_data'] ?? '';

    $pdo = get_pdo();
    $pStmt = $pdo->prepare('SELECT * FROM document_pages WHERE page_id = ? AND document_id = ? LIMIT 1');
    $pStmt->execute([$pageId, $docId]);
    $page = $pStmt->fetch();

    if (!$page) {
        echo json_encode(['success' => false, 'error' => 'Page not found.']);
        exit;
    }

    $res = save_base64_image($imageData, 'edit_');
    if (!$res['success']) {
        echo json_encode($res);
        exit;
    }

    // Delete old image file
    $oldPath = UPLOAD_DOC_PATH . '/' . basename($page['image_filename']);
    if (is_file($oldPath)) {
        @unlink($oldPath);
    }

    $upd = $pdo->prepare('UPDATE document_pages SET image_filename = ? WHERE page_id = ?');
    $upd->execute([$res['filename'], $pageId]);

    log_activity($user['user_id'], $docId, 'IMAGE_ENHANCED', 'Enhanced page #' . $page['page_number']);

    echo json_encode([
        'success'  => true,
        'filename' => $res['filename'],
        'url'      => base_url('uploads/documents/' . $res['filename']),
    ]);
    exit;
}

$pageTitle = 'Image Editor';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-0"><i class="fa-solid fa-sliders me-2 text-primary"></i>Image Editor: <?= e($doc['document_name']) ?></h3>
            <small class="text-muted">Enhance, crop, rotate, and resize each page before PDF conversion.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= e(base_url('user/my_documents.php')) ?>" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i>Back
            </a>
            <a href="<?= e(base_url('user/preview.php?id=' . $docId)) ?>" class="btn btn-success fw-semibold">
                <i class="fa-solid fa-file-pdf me-1"></i>Convert to PDF
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Page Selector -->
        <div class="col-lg-2">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white fw-bold py-2">Pages (<?= count($doc['pages']) ?>)</div>
                <div class="card-body p-2 d-flex flex-lg-column gap-2 overflow-auto" style="max-height: 540px;">
                    <?php foreach ($doc['pages'] as $idx => $p): ?>
                        <button type="button"
                                class="btn btn-outline-primary p-1 page-select-btn <?= $idx === 0 ? 'active' : '' ?>"
                                data-page-id="<?= (int)$p['page_id'] ?>"
                                data-img-url="<?= e(base_url('uploads/documents/' . $p['image_filename'])) ?>">
                            <img src="<?= e(base_url('uploads/documents/' . $p['image_filename'])) ?>" class="img-fluid rounded" style="height:80px;width:100%;object-fit:cover;">
                            <div class="small mt-1">Page <?= (int)$p['page_number'] ?></div>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Canvas Area -->
        <div class="col-lg-7">
            <div class="editor-canvas-wrap">
                <canvas id="editorCanvas"></canvas>
            </div>
            <div class="text-muted small mt-2">
                <i class="fa-solid fa-circle-info me-1"></i>Tip: Drag on the canvas to select a crop area, then click "Apply Crop".
            </div>
        </div>

        <!-- Controls -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white fw-bold py-3">Enhancement Tools</div>
                <div class="card-body">
                    <div class="d-grid gap-2 mb-3">
                        <button type="button" id="btnAutoEnhance" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i>Auto Enhance
                        </button>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold d-flex justify-content-between">
                            <span>Brightness</span><span id="valBrightness">0</span>
                        </label>
                        <input type="range" class="form-range" id="rangeBrightness" min="-100" max="100" value="0">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold d-flex justify-content-between">
                            <span>Contrast</span><span id="valContrast">0</span>
                        </label>
                        <input type="range" class="form-range" id="rangeContrast" min="-100" max="100" value="0">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Filters</label>
                        <div class="btn-group w-100" role="group">
                            <button type="button" class="btn btn-outline-secondary btn-sm filter-btn active" data-filter="none">Normal</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm filter-btn" data-filter="grayscale">Grayscale</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm filter-btn" data-filter="bw">B&amp;W</button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Transform</label>
                        <div class="d-flex gap-2">
                            <button type="button" id="btnRotate" class="btn btn-outline-dark btn-sm flex-fill">
                                <i class="fa-solid fa-rotate-right me-1"></i>Rotate 90&deg;
                            </button>
                            <button type="button" id="btnCrop" class="btn btn-outline-dark btn-sm flex-fill">
                                <i class="fa-solid fa-crop me-1"></i>Apply Crop
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Resize Width (px)</label>
                        <div class="input-group input-group-sm">
                            <input type="number" id="resizeWidth" class="form-control" min="100" max="4000" placeholder="e.g. 1200">
                            <button type="button" id="btnResize" class="btn btn-outline-secondary">Apply</button>
                        </div>
                    </div>

                    <hr>
                    <div class="d-grid gap-2">
                        <button type="button" id="btnReset" class="btn btn-outline-secondary btn-sm">
                            <i class="fa-solid fa-arrow-rotate-left me-1"></i>Reset Changes
                        </button>
                        <button type="button" id="btnSavePage" class="btn btn-success fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i>Save Page
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
</script>
<?php
$extraJs = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('editorCanvas');
    const ctx = canvas.getContext('2d');
    const rangeBrightness = document.getElementById('rangeBrightness');
    const rangeContrast = document.getElementById('rangeContrast');
    const valBrightness = document.getElementById('valBrightness');
    const valContrast = document.getElementById('valContrast');

    let currentPageId = null;
    let originalImg = new Image();
    let activeFilter = 'none';
    let rotation = 0;
    let cropRect = null;
    let isDragging = false;
    let startX = 0, startY = 0;

    function loadPage(pageId, url) {
        currentPageId = pageId;
        originalImg = new Image();
        originalImg.crossOrigin = 'anonymous';
        originalImg.onload = function () {
            resetControls();
            renderCanvas();
        };
        originalImg.src = url + '?t=' + Date.now();
    }

    function resetControls() {
        rangeBrightness.value = 0;
        rangeContrast.value = 0;
        valBrightness.textContent = '0';
        valContrast.textContent = '0';
        activeFilter = 'none';
        rotation = 0;
        cropRect = null;
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.toggle('active', b.dataset.filter === 'none'));
    }

    function renderCanvas() {
        if (!originalImg.width) return;
        const rad = rotation * Math.PI / 180;
        const swap = (rotation % 180 !== 0);
        const w = swap ? originalImg.height : originalImg.width;
        const h = swap ? originalImg.width : originalImg.height;

        canvas.width = w;
        canvas.height = h;
        ctx.save();
        ctx.translate(w / 2, h / 2);
        ctx.rotate(rad);
        ctx.drawImage(originalImg, -originalImg.width / 2, -originalImg.height / 2);
        ctx.restore();

        // Apply pixel-level brightness, contrast, and filters
        const imgData = ctx.getImageData(0, 0, w, h);
        const d = imgData.data;
        const b = parseInt(rangeBrightness.value, 10) * 2.55;
        const cVal = parseInt(rangeContrast.value, 10);
        const factor = (259 * (cVal + 255)) / (255 * (259 - cVal));

        for (let i = 0; i < d.length; i += 4) {
            let r = d[i], g = d[i + 1], bl = d[i + 2];

            // Brightness & Contrast
            r = factor * (r - 128) + 128 + b;
            g = factor * (g - 128) + 128 + b;
            bl = factor * (bl - 128) + 128 + b;

            if (activeFilter === 'grayscale' || activeFilter === 'bw') {
                const avg = 0.299 * r + 0.587 * g + 0.114 * bl;
                if (activeFilter === 'bw') {
                    const bw = avg >= 128 ? 255 : 0;
                    r = g = bl = bw;
                } else {
                    r = g = bl = avg;
                }
            }

            d[i] = Math.max(0, Math.min(255, r));
            d[i + 1] = Math.max(0, Math.min(255, g));
            d[i + 2] = Math.max(0, Math.min(255, bl));
        }
        ctx.putImageData(imgData, 0, 0);

        if (cropRect && cropRect.w > 5 && cropRect.h > 5) {
            ctx.strokeStyle = '#0d6efd';
            ctx.lineWidth = 3;
            ctx.setLineDash([6, 4]);
            ctx.strokeRect(cropRect.x, cropRect.y, cropRect.w, cropRect.h);
            ctx.setLineDash([]);
        }
    }

    // Page selection
    document.querySelectorAll('.page-select-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.page-select-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            loadPage(this.dataset.pageId, this.dataset.imgUrl);
        });
    });

    // Init first page
    const firstBtn = document.querySelector('.page-select-btn');
    if (firstBtn) {
        loadPage(firstBtn.dataset.pageId, firstBtn.dataset.imgUrl);
    }

    rangeBrightness.addEventListener('input', () => { valBrightness.textContent = rangeBrightness.value; renderCanvas(); });
    rangeContrast.addEventListener('input', () => { valContrast.textContent = rangeContrast.value; renderCanvas(); });

    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            activeFilter = this.dataset.filter;
            renderCanvas();
        });
    });

    document.getElementById('btnAutoEnhance').addEventListener('click', () => {
        rangeBrightness.value = 12;
        rangeContrast.value = 28;
        valBrightness.textContent = '12';
        valContrast.textContent = '28';
        renderCanvas();
    });

    document.getElementById('btnRotate').addEventListener('click', () => {
        rotation = (rotation + 90) % 360;
        cropRect = null;
        renderCanvas();
    });

    // Crop mouse events
    canvas.addEventListener('mousedown', (e) => {
        const rect = canvas.getBoundingClientRect();
        const scaleX = canvas.width / rect.width;
        const scaleY = canvas.height / rect.height;
        startX = (e.clientX - rect.left) * scaleX;
        startY = (e.clientY - rect.top) * scaleY;
        isDragging = true;
    });

    canvas.addEventListener('mousemove', (e) => {
        if (!isDragging) return;
        const rect = canvas.getBoundingClientRect();
        const scaleX = canvas.width / rect.width;
        const scaleY = canvas.height / rect.height;
        const curX = (e.clientX - rect.left) * scaleX;
        const curY = (e.clientY - rect.top) * scaleY;
        cropRect = {
            x: Math.min(startX, curX),
            y: Math.min(startY, curY),
            w: Math.abs(curX - startX),
            h: Math.abs(curY - startY)
        };
        renderCanvas();
    });

    canvas.addEventListener('mouseup', () => { isDragging = false; });

    document.getElementById('btnCrop').addEventListener('click', () => {
        if (!cropRect || cropRect.w < 10 || cropRect.h < 10) {
            Swal.fire('Crop', 'Drag on the image to select a crop region first.', 'info');
            return;
        }
        const temp = document.createElement('canvas');
        temp.width = cropRect.w;
        temp.height = cropRect.h;
        // Render without crop border
        const savedRect = cropRect;
        cropRect = null;
        renderCanvas();
        temp.getContext('2d').drawImage(canvas, savedRect.x, savedRect.y, savedRect.w, savedRect.h, 0, 0, savedRect.w, savedRect.h);
        originalImg.src = temp.toDataURL('image/jpeg', 0.95);
        rotation = 0;
    });

    document.getElementById('btnResize').addEventListener('click', () => {
        const targetW = parseInt(document.getElementById('resizeWidth').value, 10);
        if (!targetW || targetW < 100) {
            Swal.fire('Resize', 'Enter a valid width (>= 100px).', 'warning');
            return;
        }
        const ratio = canvas.height / canvas.width;
        const targetH = Math.round(targetW * ratio);
        const temp = document.createElement('canvas');
        temp.width = targetW;
        temp.height = targetH;
        temp.getContext('2d').drawImage(canvas, 0, 0, targetW, targetH);
        originalImg.src = temp.toDataURL('image/jpeg', 0.95);
        rotation = 0;
    });

    document.getElementById('btnReset').addEventListener('click', () => {
        const activeBtn = document.querySelector('.page-select-btn.active');
        if (activeBtn) {
            loadPage(activeBtn.dataset.pageId, activeBtn.dataset.imgUrl);
        }
    });

    document.getElementById('btnSavePage').addEventListener('click', async () => {
        cropRect = null;
        renderCanvas();
        const dataUrl = canvas.toDataURL('image/jpeg', 0.92);

        const formData = new FormData();
        formData.append('action', 'save_page');
        formData.append('csrf_token', CSRF_TOKEN);
        formData.append('page_id', currentPageId);
        formData.append('image_data', dataUrl);

        try {
            const resp = await fetch(window.location.href, { method: 'POST', body: formData });
            const json = await resp.json();
            if (json.success) {
                const activeBtn = document.querySelector('.page-select-btn.active');
                if (activeBtn) {
                    activeBtn.dataset.imgUrl = json.url;
                    activeBtn.querySelector('img').src = json.url + '?t=' + Date.now();
                }
                Swal.fire('Saved!', 'Page enhancements saved successfully.', 'success');
            } else {
                Swal.fire('Error', json.error || 'Failed to save page.', 'error');
            }
        } catch (err) {
            Swal.fire('Error', 'Network error while saving.', 'error');
        }
    });
});
</script>
HTML;
include dirname(__DIR__) . '/includes/footer.php';
?>
