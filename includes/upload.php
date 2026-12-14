<?php
/**
 * Hardened image uploads: extension + real MIME verification (finfo),
 * size limits, randomized filenames, directory traversal prevention and
 * per-subdirectory storage. PHP execution in /uploads is also blocked by
 * uploads/.htaccess as a second layer.
 */
declare(strict_types=1);

/**
 * Store an uploaded image. Returns the randomized filename, relative to
 * UPLOAD_DIR (e.g. "products/a3f...jpg"). Throws RuntimeException with a
 * user-presentable message on any failure.
 */
function upload_image(array $file, string $subdir): string
{
    $subdir = preg_replace('/[^a-z0-9_-]/', '', $subdir);
    $targetDir = UPLOAD_DIR . '/' . $subdir;

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException(match ($file['error'] ?? -1) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Image is larger than the allowed upload size.',
            UPLOAD_ERR_NO_FILE => 'No image file was selected.',
            default => 'Image upload failed. Please try again.',
        });
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('Image must be between 1 byte and ' . (int)(UPLOAD_MAX_BYTES / 1048576) . ' MB.');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid upload request.');
    }

    // Extension whitelist
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        throw new RuntimeException('Allowed image types: JPG, PNG, WebP, GIF.');
    }

    // Real MIME check — the browser-reported type is never trusted
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, UPLOAD_ALLOWED_MIME, true)) {
        throw new RuntimeException('That file is not a valid image.');
    }

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        throw new RuntimeException('Upload directory is not writable.');
    }

    $name = bin2hex(random_bytes(16)) . '.' . $ext; // unpredictable, original name discarded
    $dest = $targetDir . '/' . $name;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Could not save the uploaded image.');
    }
    @chmod($dest, 0644);

    return $subdir . '/' . $name;
}

/**
 * Verify a stored filename stays inside /uploads (defence for filenames
 * read back from the database or request).
 */
function safe_upload_path(string $relative): ?string
{
    $base = realpath(UPLOAD_DIR);
    $full = realpath(UPLOAD_DIR . '/' . $relative);
    if ($base === false || $full === false || !str_starts_with($full, $base . DIRECTORY_SEPARATOR)) {
        return null;
    }
    return $full;
}

/** Delete an image file inside /uploads if it exists there. */
function delete_upload(string $relative): void
{
    $path = safe_upload_path($relative);
    if ($path !== null && is_file($path)) {
        @unlink($path);
    }
}
