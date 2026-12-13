<?php
/**
 * File uploads: type checked from the file contents, size limited, renamed on save.
 */
class Upload
{
    const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    const DOC_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
    const VIDEO_TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];
    const VIDEO_MAX_MB = 50;

    /**
     * Save $_FILES[$field] into $dir. Returns [stored name, mime, size, original name],
     * null when no file was sent; throws RuntimeException with a readable message.
     */
    public static function save(string $field, string $dir, array $types, int $maxBytes): ?array
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($f['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The file could not be uploaded (error ' . $f['error'] . ').');
        }
        if ($f['size'] > $maxBytes) {
            throw new RuntimeException('The file is larger than ' . round($maxBytes / 1048576) . ' MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset($types[$mime])) {
            throw new RuntimeException('This file type is not allowed. Allowed: ' . strtoupper(implode(', ', array_unique($types))) . '.');
        }
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = bin2hex(random_bytes(12)) . '.' . $types[$mime];
        if (!move_uploaded_file($f['tmp_name'], rtrim($dir, '/') . '/' . $name)) {
            throw new RuntimeException('The file could not be saved.');
        }
        return [$name, $mime, (int) $f['size'], basename($f['name'])];
    }

    /** Public image (website, staff photos) under /uploads/{folder}; returns the web path */
    public static function image(string $field, string $folder): ?string
    {
        $saved = self::save($field, ROOT . '/uploads/' . $folder, self::IMAGE_TYPES, 5 * 1048576);
        return $saved ? 'uploads/' . $folder . '/' . $saved[0] : null;
    }

    /** Public video (gallery) under /uploads/{folder}; returns the web path */
    public static function video(string $field, string $folder): ?string
    {
        $saved = self::save($field, ROOT . '/uploads/' . $folder, self::VIDEO_TYPES, self::VIDEO_MAX_MB * 1048576);
        return $saved ? 'uploads/' . $folder . '/' . $saved[0] : null;
    }
}
