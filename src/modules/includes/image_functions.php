<?php
// src/modules/includes/image_functions.php

require_once __DIR__ . '/config.php';

/**
 * Sprema upload sliku — large + thumb varijanta.
 * Vrača ekstenziju ako uspješno, null ako greška.
 */
function saveImage(array $file, int $newsId): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK) return null;

    // Provjera MIME tipa čitanjem fajla (ne $_FILES['type'] koji se može lažirati)
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES, true)) return null;

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) return null;

    $uploadDir = UPLOAD_DIR . $newsId . '/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $largePath = $uploadDir . 'large.jpg';
    $thumbPath = $uploadDir . 'thumb.jpg';

    // Kreiraj GD resurs
    $src = match ($mimeType) {
        'image/jpeg' => imagecreatefromjpeg($file['tmp_name']),
        'image/png'  => imagecreatefrompng($file['tmp_name']),
        'image/webp' => imagecreatefromwebp($file['tmp_name']),
        default      => null,
    };

    if (!$src) return null;

    $w = imagesx($src);
    $h = imagesy($src);

    // ── LARGE (max 800px širina) ──────────────────────────────────────────
    $largeWidth = IMG_SIZES['large'] ?? 1400;
    if ($w > $largeWidth) {
        $newH     = intval($h * ($largeWidth / $w));
        $largeImg = imagecreatetruecolor($largeWidth, $newH);
        // Zadrži transparentnost za PNG
        imagealphablending($largeImg, false);
        imagesavealpha($largeImg, true);
        imagecopyresampled($largeImg, $src, 0, 0, 0, 0, $largeWidth, $newH, $w, $h);
    } else {
        $largeImg = $src;
    }
    imagejpeg($largeImg, $largePath, 85);

    // ── THUMB (center crop kvadrat) ───────────────────────────────────────
    $thumbSize = IMG_SIZES['thumb'] ?? 300;
    $thumbImg  = imagecreatetruecolor($thumbSize, $thumbSize);
    $scale     = min($w, $h);
    $srcX      = (int)(($w - $scale) / 2);
    $srcY      = (int)(($h - $scale) / 2);
    imagecopyresampled($thumbImg, $src, 0, 0, $srcX, $srcY, $thumbSize, $thumbSize, $scale, $scale);
    imagejpeg($thumbImg, $thumbPath, 85);

    // Čišćenje memorije
    imagedestroy($src);
    if ($largeImg !== $src) imagedestroy($largeImg);
    imagedestroy($thumbImg);

    return $ext;
}

/**
 * Briše direktorij s uploadanim slikama za jednu vijest.
 */
function deleteNewsImages(int $newsId): bool
{
    $dir = UPLOAD_DIR . $newsId . '/';
    if (!is_dir($dir)) return true;

    foreach (glob($dir . '*') as $file) {
        if (is_file($file)) unlink($file);
    }

    return rmdir($dir);
}