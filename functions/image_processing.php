<?php
/**
 * Server-Side Image Processing Functions (PHP GD)
 * Clear Scanner System
 */

require_once dirname(__DIR__) . '/config/database.php';

/**
 * Load a GD image resource from a file path.
 */
function gd_load_image(string $path): ?GdImage
{
    if (!is_file($path)) {
        return null;
    }
    $info = @getimagesize($path);
    if (!$info) {
        return null;
    }
    return match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($path) ?: null,
        IMAGETYPE_PNG  => @imagecreatefrompng($path) ?: null,
        default        => null,
    };
}

/**
 * Save a GD image resource back to disk.
 */
function gd_save_image(GdImage $img, string $path): bool
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return match ($ext) {
        'png'  => imagepng($img, $path, 6),
        default => imagejpeg($img, $path, 92),
    };
}

/**
 * Apply enhancements to a stored document image using PHP GD.
 * Supported options: brightness (-100..100), contrast (-100..100),
 * filter ('none'|'grayscale'|'bw'|'auto'), rotate (0|90|180|270).
 */
function gd_enhance_image(string $filename, array $options = []): bool
{
    $path = UPLOAD_DOC_PATH . '/' . basename($filename);
    $img = gd_load_image($path);
    if (!$img) {
        return false;
    }

    $filter     = $options['filter'] ?? 'none';
    $brightness = (int)($options['brightness'] ?? 0);
    $contrast   = (int)($options['contrast'] ?? 0);
    $rotate     = (int)($options['rotate'] ?? 0);

    if ($filter === 'auto') {
        imagefilter($img, IMG_FILTER_CONTRAST, -18);
        imagefilter($img, IMG_FILTER_BRIGHTNESS, 10);
    } elseif ($filter === 'grayscale') {
        imagefilter($img, IMG_FILTER_GRAYSCALE);
    } elseif ($filter === 'bw') {
        imagefilter($img, IMG_FILTER_GRAYSCALE);
        imagefilter($img, IMG_FILTER_CONTRAST, -50);
    }

    if ($brightness !== 0) {
        $b = max(-255, min(255, (int)round($brightness * 2.55)));
        imagefilter($img, IMG_FILTER_BRIGHTNESS, $b);
    }

    if ($contrast !== 0) {
        // GD contrast: negative values increase contrast
        $c = max(-100, min(100, -$contrast));
        imagefilter($img, IMG_FILTER_CONTRAST, $c);
    }

    if ($rotate !== 0 && in_array($rotate, [90, 180, 270], true)) {
        $rotated = imagerotate($img, -$rotate, 0);
        if ($rotated) {
            imagedestroy($img);
            $img = $rotated;
        }
    }

    $saved = gd_save_image($img, $path);
    imagedestroy($img);
    return $saved;
}
