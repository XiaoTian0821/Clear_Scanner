<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/functions/upload.php';
require_once dirname(__DIR__) . '/functions/document_manager.php';
require_login();

$user = current_user();
$errors = [];

// Handle form submission (both uploaded files and camera-captured base64 images)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $docName = trim($_POST['document_name'] ?? '');
        if ($docName === '') {
            $docName = 'Scan_' . date('Y-m-d_His');
        }

        $savedPages = [];

        // 1. Process camera-captured base64 images
        $camImages = $_POST['camera_images'] ?? [];
        if (is_array($camImages)) {
            foreach ($camImages as $b64) {
                if (trim((string)$b64) !== '') {
                    $res = save_base64_image((string)$b64, 'cam_');
                    if ($res['success']) {
                        $savedPages[] = $res;
                    } else {
                        $errors[] = $res['error'];
                    }
                }
            }
        }

        // 2. Process uploaded files
        if (!empty($_FILES['upload_images']['name'][0])) {
            $fileCount = count($_FILES['upload_images']['name']);
            for ($i = 0; $i < $fileCount; $i++) {
                $singleFile = [
                    'name'     => $_FILES['upload_images']['name'][$i],
                    'type'     => $_FILES['upload_images']['type'][$i],
                    'tmp_name' => $_FILES['upload_images']['tmp_name'][$i],
                    'error'    => $_FILES['upload_images']['error'][$i],
                    'size'     => $_FILES['upload_images']['size'][$i],
                ];
                if ($singleFile['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $res = save_uploaded_image($singleFile);
                if ($res['success']) {
                    $savedPages[] = $res;
                } else {
                    $errors[] = $singleFile['name'] . ': ' . $res['error'];
                }
            }
        }

        if (empty($savedPages) && empty($errors)) {
            $errors[] = 'Please capture at least one photo or upload at least one image.';
        }

        if (empty($errors) && !empty($savedPages)) {
            $docId = create_document_with_pages($user['user_id'], $docName, $savedPages);
            set_flash('success', 'Document scanned! You can now enhance and crop your pages.');
            header('Location: ' . base_url('user/editor.php?id=' . $docId));
            exit;
        }
    }
}

$pageTitle = 'Document Scanner';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fa-solid fa-camera me-2 text-primary"></i>Document Scanner</h2>
            <p class="text-muted mb-0">Capture physical documents with your camera or upload JPG/PNG images.</p>
        </div>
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

    <form method="POST" action="" enctype="multipart/form-data" id="scannerForm">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="row g-4">
            <!-- Left: Camera & File Upload -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0"><i class="fa-solid fa-video me-2 text-primary"></i>Camera Capture</h5>
                        <div class="d-flex gap-2">
                            <button type="button" id="startCameraBtn" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-play me-1"></i>Start Camera
                            </button>
                            <button type="button" id="captureBtn" class="btn btn-sm btn-success" disabled>
                                <i class="fa-solid fa-camera me-1"></i>Capture Page
                            </button>
                        </div>
                    </div>
                    <div class="card-body text-center">
                        <video id="cameraVideo" class="scanner-video mb-2 d-none" autoplay playsinline></video>
                        <div id="cameraPlaceholder" class="p-5 bg-light rounded-3 border text-muted">
                            <i class="fa-solid fa-camera-retro fa-3x mb-2 opacity-50"></i>
                            <p class="mb-0 small">Click "Start Camera" to use your webcam or mobile camera.</p>
                        </div>
                        <canvas id="captureCanvas" class="d-none"></canvas>
                    </div>
                </div>

                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0"><i class="fa-solid fa-cloud-arrow-up me-2 text-primary"></i>Or Upload Images</h5>
                    </div>
                    <div class="card-body">
                        <label for="uploadImages" class="form-label fw-medium">Select one or more JPG/PNG files</label>
                        <input class="form-control" type="file" id="uploadImages" name="upload_images[]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple>
                        <div class="form-text">Max file size: <?= e(get_setting('max_upload_size_mb', '10')) ?> MB per image.</div>
                    </div>
                </div>
            </div>

            <!-- Right: Document Name & Scanned Pages Queue -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0"><i class="fa-solid fa-layer-group me-2 text-primary"></i>Scanned Pages (<span id="pageCount">0</span>)</h5>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div class="mb-3">
                            <label for="documentName" class="form-label fw-medium">Document Name</label>
                            <input type="text" class="form-control" id="documentName" name="document_name" placeholder="e.g., Invoice_2026" value="<?= e('Scan_' . date('Ymd_His')) ?>">
                        </div>

                        <div id="pagesPreview" class="row g-2 flex-grow-1 align-content-start mb-3" style="min-height: 200px;">
                            <div id="emptyQueueMsg" class="col-12 text-center text-muted py-5 small">
                                No pages added yet. Capture from camera or select files.
                            </div>
                        </div>

                        <div id="cameraInputsContainer"></div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
                            <i class="fa-solid fa-wand-magic-sparkles me-2"></i>Proceed to Image Editor
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php
$extraJs = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    const video = document.getElementById('cameraVideo');
    const placeholder = document.getElementById('cameraPlaceholder');
    const startBtn = document.getElementById('startCameraBtn');
    const captureBtn = document.getElementById('captureBtn');
    const canvas = document.getElementById('captureCanvas');
    const pagesPreview = document.getElementById('pagesPreview');
    const emptyMsg = document.getElementById('emptyQueueMsg');
    const pageCountEl = document.getElementById('pageCount');
    const cameraInputsContainer = document.getElementById('cameraInputsContainer');
    const uploadInput = document.getElementById('uploadImages');

    let stream = null;
    let cameraCount = 0;

    function updateCount() {
        const camItems = cameraInputsContainer.querySelectorAll('input').length;
        const fileItems = uploadInput.files ? uploadInput.files.length : 0;
        const total = camItems + fileItems;
        pageCountEl.textContent = total;
        emptyMsg.classList.toggle('d-none', total > 0);
    }

    startBtn.addEventListener('click', async function () {
        if (stream) {
            stream.getTracks().forEach(t => t.stop());
            stream = null;
            video.classList.add('d-none');
            placeholder.classList.remove('d-none');
            captureBtn.disabled = true;
            startBtn.innerHTML = '<i class="fa-solid fa-play me-1"></i>Start Camera';
            return;
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            video.srcObject = stream;
            video.classList.remove('d-none');
            placeholder.classList.add('d-none');
            captureBtn.disabled = false;
            startBtn.innerHTML = '<i class="fa-solid fa-stop me-1"></i>Stop Camera';
        } catch (err) {
            Swal.fire('Camera Error', 'Could not access camera: ' + err.message, 'error');
        }
    });

    captureBtn.addEventListener('click', function () {
        if (!stream) return;
        canvas.width = video.videoWidth || 1280;
        canvas.height = video.videoHeight || 720;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const dataUrl = canvas.toDataURL('image/jpeg', 0.92);

        cameraCount++;
        const inputId = 'cam_input_' + cameraCount;

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'camera_images[]';
        hidden.value = dataUrl;
        hidden.id = inputId;
        cameraInputsContainer.appendChild(hidden);

        const col = document.createElement('div');
        col.className = 'col-6 position-relative cam-thumb-item';
        col.innerHTML = `
            <div class="border rounded-3 p-1 bg-light position-relative">
                <img src="${dataUrl}" class="img-fluid rounded" style="height:110px;width:100%;object-fit:cover;">
                <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1 remove-cam-btn" title="Remove">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        `;
        col.querySelector('.remove-cam-btn').addEventListener('click', function () {
            col.remove();
            hidden.remove();
            updateCount();
        });
        pagesPreview.appendChild(col);
        updateCount();
    });

    uploadInput.addEventListener('change', function () {
        // Remove previous file previews
        pagesPreview.querySelectorAll('.file-thumb-item').forEach(el => el.remove());
        Array.from(uploadInput.files).forEach(file => {
            const reader = new FileReader();
            reader.onload = function (e) {
                const col = document.createElement('div');
                col.className = 'col-6 file-thumb-item';
                col.innerHTML = `
                    <div class="border rounded-3 p-1 bg-light">
                        <img src="${e.target.result}" class="img-fluid rounded" style="height:110px;width:100%;object-fit:cover;">
                        <div class="small text-truncate mt-1 px-1">${file.name}</div>
                    </div>
                `;
                pagesPreview.appendChild(col);
            };
            reader.readAsDataURL(file);
        });
        updateCount();
    });
});
</script>
HTML;
include dirname(__DIR__) . '/includes/footer.php';
?>
