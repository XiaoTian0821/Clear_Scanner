<?php
/**
 * Document CRUD & Ownership Validation Functions
 * Clear Scanner System
 */

require_once dirname(__DIR__) . '/includes/auth.php';

/**
 * Create a new document record with one or more pages.
 * $pages = [['filename' => '...', 'original_name' => '...'], ...]
 */
function create_document_with_pages(int $userId, string $documentName, array $pages): int
{
    $pdo = get_pdo();
    $pdo->beginTransaction();

    try {
        $firstOriginal = $pages[0]['original_name'] ?? 'scan.jpg';
        $stmt = $pdo->prepare(
            'INSERT INTO documents (user_id, document_name, original_filename, total_pages, status) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $documentName, $firstOriginal, count($pages), 'draft']);
        $documentId = (int)$pdo->lastInsertId();

        $pageStmt = $pdo->prepare(
            'INSERT INTO document_pages (document_id, image_filename, page_number) VALUES (?, ?, ?)'
        );
        foreach ($pages as $idx => $page) {
            $pageStmt->execute([$documentId, $page['filename'], $idx + 1]);
        }

        $pdo->commit();
        log_activity($userId, $documentId, 'DOCUMENT_SCANNED', 'Scanned ' . count($pages) . ' page(s)');
        return $documentId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Fetch a document and its pages, validating ownership (unless $isAdmin = true).
 */
function get_document_with_pages(int $documentId, int $userId, bool $isAdmin = false): ?array
{
    $pdo = get_pdo();
    if ($isAdmin) {
        $stmt = $pdo->prepare('SELECT * FROM documents WHERE document_id = ? LIMIT 1');
        $stmt->execute([$documentId]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM documents WHERE document_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$documentId, $userId]);
    }
    $doc = $stmt->fetch();
    if (!$doc) {
        return null;
    }

    $pStmt = $pdo->prepare('SELECT * FROM document_pages WHERE document_id = ? ORDER BY page_number ASC');
    $pStmt->execute([$documentId]);
    $doc['pages'] = $pStmt->fetchAll();

    return $doc;
}

/**
 * Delete a document and its associated image/PDF files.
 */
function delete_document_by_id(int $documentId, int $userId, bool $isAdmin = false): bool
{
    $doc = get_document_with_pages($documentId, $userId, $isAdmin);
    if (!$doc) {
        return false;
    }

    foreach ($doc['pages'] as $page) {
        $imgPath = UPLOAD_DOC_PATH . '/' . basename($page['image_filename']);
        if (is_file($imgPath)) {
            @unlink($imgPath);
        }
    }

    if (!empty($doc['pdf_filename'])) {
        $pdfPath = UPLOAD_PDF_PATH . '/' . basename($doc['pdf_filename']);
        if (is_file($pdfPath)) {
            @unlink($pdfPath);
        }
    }

    $pdo = get_pdo();
    $del = $pdo->prepare('DELETE FROM documents WHERE document_id = ?');
    $del->execute([$documentId]);

    log_activity($userId, null, 'DOCUMENT_DELETED', 'Deleted document: ' . $doc['document_name']);
    return true;
}
