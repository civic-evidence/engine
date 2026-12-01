<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2

/**
 * Files of a report: photos received from the form and files removed with a
 * report.
 */

/**
 * Decodes an uploaded photo and writes it again in place. The new file holds
 * the pixels only: position, date, device and any other metadata are dropped.
 * JPEG photos are turned upright first, since the orientation tag is dropped
 * too. Returns false when the file is not a readable image.
 */
function linfa_reencode_image(string $path, string $mime): bool
{
    if (!function_exists('imagecreatefromjpeg') || !function_exists('imagecreatefrompng')) {
        // Without the GD extension the file is kept as received: see docs/self-hosting.md
        error_log('LINFA photo not re-encoded: GD extension missing');
        return true;
    }
    if ($mime === 'image/jpeg') {
        $orientation = 0;
        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($path);
            $orientation = (int) ($exif['Orientation'] ?? 0);
        }
        $img = @imagecreatefromjpeg($path);
        if (!$img) {
            return false;
        }
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle !== 0) {
            $rotated = imagerotate($img, $angle, 0);
            if ($rotated) {
                imagedestroy($img);
                $img = $rotated;
            }
        }
        $ok = imagejpeg($img, $path, 92);
    } elseif ($mime === 'image/png') {
        $img = @imagecreatefrompng($path);
        if (!$img) {
            return false;
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $ok = imagepng($img, $path, 6);
    } else {
        return false;
    }
    imagedestroy($img);
    return $ok;
}

/**
 * Removes the photos and the two PDF files of a report. Only files inside
 * uploads/ are touched. Returns the number of files removed.
 */
function linfa_delete_report_files(array $report): int
{
    $root = realpath(__DIR__ . '/..');
    $uploads = $root . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
    $paths = json_decode((string) ($report['photo_paths'] ?? '[]'), true);
    $paths = is_array($paths) ? $paths : [];
    $paths[] = $report['public_pdf_path'] ?? '';
    $paths[] = $report['private_pdf_path'] ?? '';
    $removed = 0;
    foreach ($paths as $relative) {
        if (!is_string($relative) || $relative === '') {
            continue;
        }
        $full = realpath($root . DIRECTORY_SEPARATOR . $relative);
        if ($full !== false && strpos($full, $uploads) === 0 && is_file($full) && @unlink($full)) {
            $removed++;
        }
    }
    return $removed;
}
