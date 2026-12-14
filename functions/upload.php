<?php
/**
 * File Upload & Base64 Image Storage Functions
 * Clear Scanner System
 */

require_once dirname(__DIR__) . '/includes/auth.php';

/**
 * Ensure upload directories exist.
 */
function ensure_upload_dirs(): void
{
    if (!is_dir(UPLOAD_DOC_PATH)) {
        mkdir(UPLOAD_DOC_PATH, 0755, true);
    }
    if (!is_dir(UPLOAD_PDF_PATH)) {
        mkdir(UPLOAD_PDF_PATH, 0755, true);
    }
}

/**
 * Validate and save an uploaded image file ($_FILES entry).
 * Returns ['success' => bool, 'filename' => string, 'original_name' => string, 'error' => string].
 */
function save_uploaded_image(array $file): array
{
    ensure_upload_dirs();

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'File upload failed with error code ' . ($file['error'] ?? -1)];
    }

    $maxMb = (int)get_setting('max_upload_size_mb', '10');
    $maxBytes = $maxMb * 1024 * 1024;
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['success' => false, 'error' => "File exceeds maximum allowed size of {$maxMb} MB."];
    }

    $allowedExts = array_map('trim', explode(',', strtolower(get_setting('allowed_extensions', 'jpg,jpeg,png'))));
    $originalName = basename((string)($file['name'] ?? 'document.jpg'));
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['success' => false, 'error' => 'Invalid file type. Allowed: ' . implode(', ', $allowedExts)];
    }

    // Verify actual MIME type using finfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg'];
    if (!in_array($mime, $allowedMimes, true)) {
        return ['success' => false, 'error' => 'Uploaded file is not a valid JPG or PNG image.'];
    }

    $uniqueName = 'scan_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    $destPath = UPLOAD_DOC_PATH . '/' . $uniqueName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['success' => false, 'error' => 'Failed to move uploaded file.'];
    }

    return [
        'success'       => true,
        'filename'      => $uniqueName,
        'original_name' => $originalName,
    ];
}

/**
 * Save a base64-encoded image (from webcam or canvas editor).
 */
function save_base64_image(string $dataUrl, string $prefix = 'cam_'): array
{
    ensure_upload_dirs();

    if (!preg_match('/^data:image\/(png|jpeg|jpg);base64,/', $dataUrl, $matches)) {
        return ['success' => false, 'error' => 'Invalid image data format.'];
    }

    $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
    $raw = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
    if ($raw === false) {
        return ['success' => false, 'error' => 'Failed to decode base64 image.'];
    }

    $maxMb = (int)get_setting('max_upload_size_mb', '10');
    if (strlen($raw) > $maxMb * 1024 * 1024) {
        return ['success' => false, 'error' => "Image exceeds maximum allowed size of {$maxMb} MB."];
    }

    $uniqueName = $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $destPath = UPLOAD_DOC_PATH . '/' . $uniqueName;

    if (file_put_contents($destPath, $raw) === false) {
        return ['success' => false, 'error' => 'Failed to write image to disk.'];
    }

    return [
        'success'       => true,
        'filename'      => $uniqueName,
        'original_name' => $uniqueName,
    ];
}
