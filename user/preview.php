<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/functions/document_manager.php';
require_once dirname(__DIR__) . '/functions/pdf_generator.php';
require_login();

$user = current_user();
$docId = (int)($_GET['id'] ?? 0);
$doc = get_document_with_pages($docId, $user['user_id'], is_admin());

if (!$doc) {
    set_flash('error', 'Document not found or access denied.');
    header('Location: ' . base_url('user/my_documents.php'));
    exit;
}

// Handle AJAX save PDF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_pdf') {
    header('Content-Type: application/json');
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF token.']);
        exit;
    }

    $pdfBase64 = $_POST['pdf_data'] ?? '';
    $docName   = trim($_POST['document_name'] ?? '');
    $res = save_generated_pdf($docId, (int)$doc['user_id'], $pdfBase64, $docName);
    if ($res['success']) {
        $res['download_url'] = base_url('uploads/pdf/' . $res['pdf_filename']);
    }
    echo json_encode($res);
    exit;
}

$pageTitle = 'PDF Preview & Export';
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-0"><i class="fa-solid fa-file-pdf me-2 text-danger"></i>PDF Preview &amp; Export</h3>
            <small class="text-muted">Arrange page order, rename your PDF, preview, and download.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= e(base_url('user/editor.php?id=' . $docId)) ?>" class="btn btn-outline-primary">
                <i class="fa-solid fa-sliders me-1"></i>Back to Editor
            </a>
            <a href="<?= e(base_url('user/my_documents.php')) ?>" class="btn btn-outline-secondary">My Documents</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white fw-bold py-3">PDF Settings</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="pdfDocName" class="form-label fw-medium">PDF Document Name</label>
                        <input type="text" id="pdfDocName" class="form-control" value="<?= e($doc['document_name']) ?>">
                    </div>
                    <div class="d-grid gap-2">
                        <button type="button" id="btnGeneratePdf" class="btn btn-primary fw-semibold">
                            <i class="fa-solid fa-gears me-2"></i>Generate &amp; Preview PDF
                        </button>
                        <button type="button" id="btnSavePdf" class="btn btn-success fw-semibold" disabled>
                            <i class="fa-solid fa-cloud-arrow-up me-2"></i>Save PDF to Account
                        </button>
                        <a href="<?= !empty($doc['pdf_filename']) ? e(base_url('uploads/pdf/' . $doc['pdf_filename'])) : '#' ?>"
                           id="btnDownloadPdf"
                           download="<?= e($doc['document_name']) ?>.pdf"
                           class="btn btn-outline-danger fw-semibold <?= empty($doc['pdf_filename']) ? 'disabled' : '' ?>">
                            <i class="fa-solid fa-download me-2"></i>Download PDF
                        </a>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white fw-bold py-3">Arrange Page Order</div>
                <div class="card-body p-2" id="pageOrderList">
                    <?php foreach ($doc['pages'] as $idx => $p): ?>
                        <div class="d-flex align-items-center justify-content-between border rounded-3 p-2 mb-2 bg-light page-order-item"
                             data-img-url="<?= e(base_url('uploads/documents/' . $p['image_filename'])) ?>">
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= e(base_url('uploads/documents/' . $p['image_filename'])) ?>" style="width:48px;height:60px;object-fit:cover;" class="rounded border">
                                <span class="fw-medium small">Page <?= (int)$p['page_number'] ?></span>
                            </div>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary move-up-btn" title="Move Up"><i class="fa-solid fa-arrow-up"></i></button>
                                <button type="button" class="btn btn-outline-secondary move-down-btn" title="Move Down"><i class="fa-solid fa-arrow-down"></i></button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white fw-bold py-3">Live PDF Preview</div>
                <div class="card-body p-2" style="min-height: 560px;">
                    <?php if (!empty($doc['pdf_filename'])): ?>
                        <iframe id="pdfPreviewFrame" src="<?= e(base_url('uploads/pdf/' . $doc['pdf_filename'])) ?>" class="w-100 h-100 border-0 rounded" style="min-height: 540px;"></iframe>
                    <?php else: ?>
                        <iframe id="pdfPreviewFrame" class="w-100 h-100 border-0 rounded d-none" style="min-height: 540px;"></iframe>
                        <div id="pdfPlaceholder" class="d-flex flex-column align-items-center justify-content-center h-100 text-muted py-5">
                            <i class="fa-solid fa-file-pdf fa-4x mb-3 opacity-50"></i>
                            <p class="mb-0">Click <strong>"Generate &amp; Preview PDF"</strong> to build your PDF.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
const CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
</script>
<?php
$extraJs = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    const list = document.getElementById('pageOrderList');
    const previewFrame = document.getElementById('pdfPreviewFrame');
    const placeholder = document.getElementById('pdfPlaceholder');
    const btnGenerate = document.getElementById('btnGeneratePdf');
    const btnSave = document.getElementById('btnSavePdf');
    const btnDownload = document.getElementById('btnDownloadPdf');
    const pdfDocName = document.getElementById('pdfDocName');

    let generatedPdfDataUri = null;

    list.addEventListener('click', function (e) {
        const upBtn = e.target.closest('.move-up-btn');
        const downBtn = e.target.closest('.move-down-btn');
        const item = e.target.closest('.page-order-item');
        if (!item) return;

        if (upBtn && item.previousElementSibling) {
            list.insertBefore(item, item.previousElementSibling);
        } else if (downBtn && item.nextElementSibling) {
            list.insertBefore(item.nextElementSibling, item);
        }
    });

    function loadImage(url) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => resolve(img);
            img.onerror = reject;
            img.src = url + '?t=' + Date.now();
        });
    }

    btnGenerate.addEventListener('click', async function () {
        const items = list.querySelectorAll('.page-order-item');
        if (!items.length) return;

        btnGenerate.disabled = true;
        btnGenerate.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Generating...';

        try {
            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF({ orientation: 'p', unit: 'mm', format: 'a4' });
            const pageW = pdf.internal.pageSize.getWidth();
            const pageH = pdf.internal.pageSize.getHeight();

            for (let i = 0; i < items.length; i++) {
                if (i > 0) pdf.addPage();
                const img = await loadImage(items[i].dataset.imgUrl);

                const canvas = document.createElement('canvas');
                canvas.width = img.width;
                canvas.height = img.height;
                canvas.getContext('2d').drawImage(img, 0, 0);
                const imgData = canvas.toDataURL('image/jpeg', 0.92);

                const ratio = Math.min((pageW - 16) / img.width, (pageH - 16) / img.height);
                const drawW = img.width * ratio;
                const drawH = img.height * ratio;
                const x = (pageW - drawW) / 2;
                const y = (pageH - drawH) / 2;

                pdf.addImage(imgData, 'JPEG', x, y, drawW, drawH);
            }

            generatedPdfDataUri = pdf.output('datauristring');
            const blobUrl = pdf.output('bloburl');
            previewFrame.src = blobUrl;
            previewFrame.classList.remove('d-none');
            if (placeholder) placeholder.classList.add('d-none');

            btnSave.disabled = false;
            btnDownload.href = blobUrl;
            btnDownload.download = (pdfDocName.value.trim() || 'document') + '.pdf';
            btnDownload.classList.remove('disabled');
        } catch (err) {
            Swal.fire('Error', 'Failed to generate PDF: ' + err.message, 'error');
        } finally {
            btnGenerate.disabled = false;
            btnGenerate.innerHTML = '<i class="fa-solid fa-gears me-2"></i>Generate & Preview PDF';
        }
    });

    btnSave.addEventListener('click', async function () {
        if (!generatedPdfDataUri) return;

        btnSave.disabled = true;
        const formData = new FormData();
        formData.append('action', 'save_pdf');
        formData.append('csrf_token', CSRF_TOKEN);
        formData.append('document_name', pdfDocName.value.trim());
        formData.append('pdf_data', generatedPdfDataUri);

        try {
            const resp = await fetch(window.location.href, { method: 'POST', body: formData });
            const json = await resp.json();
            if (json.success) {
                btnDownload.href = json.download_url;
                btnDownload.download = json.document_name + '.pdf';
                Swal.fire('Saved!', 'Your PDF has been saved to your account.', 'success');
            } else {
                Swal.fire('Error', json.error || 'Could not save PDF.', 'error');
            }
        } catch (err) {
            Swal.fire('Error', 'Network error while saving PDF.', 'error');
        } finally {
            btnSave.disabled = false;
        }
    });
});
</script>
HTML;
include dirname(__DIR__) . '/includes/footer.php';
?>
