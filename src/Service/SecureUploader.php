<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Saves user uploads safely.
 *
 * - The file type is detected from the file's content, never from the name the
 *   user sent, and only a short allow-list of image/video types is accepted
 *   (no SVG: it can carry JavaScript).
 * - The saved name is random and its extension comes from the detected type, so
 *   an upload such as "shell.php" can never be stored as a runnable script.
 * - Size is capped.
 */
class SecureUploader
{
    public const IMAGE_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public const VIDEO_TYPES = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/ogg' => 'ogv',
        'video/quicktime' => 'mov',
    ];

    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024;   // 5 MB
    private const MAX_VIDEO_BYTES = 50 * 1024 * 1024;  // 50 MB

    /**
     * @param array<string,string> $allowed MIME type => extension
     *
     * @return string|null|false the stored file name, null when no file was sent,
     *                           false when the file was rejected
     */
    public function upload(?UploadedFile $file, string $targetDir, array $allowed = self::IMAGE_TYPES): string|null|false
    {
        if (!$file) {
            return null;
        }
        if (!$file->isValid()) {
            return false;
        }

        $mime = $file->getMimeType(); // detected from content (finfo)
        if (!isset($allowed[$mime])) {
            return false;
        }

        $max = str_starts_with($mime, 'video/') ? self::MAX_VIDEO_BYTES : self::MAX_IMAGE_BYTES;
        if ($file->getSize() === false || $file->getSize() > $max) {
            return false;
        }

        if (str_starts_with($mime, 'image/') && @getimagesize($file->getPathname()) === false) {
            return false; // not a real image
        }

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return false;
        }

        $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

        try {
            $file->move($targetDir, $name);
        } catch (\Throwable) {
            return false;
        }

        return $name;
    }
}
