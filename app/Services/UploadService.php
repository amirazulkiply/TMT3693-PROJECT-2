<?php
declare(strict_types=1);

namespace App\Services;

class UploadService {
    private string $uploadDir;
    private int $maxSize = 2 * 1024 * 1024; // 2 MB
    private array $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(?string $uploadDir = null) {
        $this->uploadDir = $uploadDir ?? __DIR__ . '/../../public/assets/uploads/products/';
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    public function uploadProductImage(array $file): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Error occurred while uploading the image.'];
        }
        if (($file['size'] ?? 0) > $this->maxSize) {
            return ['ok' => false, 'error' => 'Image size must not exceed 2 MB.'];
        }

        // Check actual MIME type of the file (prevents .php files disguised as images)
        $info = @getimagesize($file['tmp_name']);
        $mime = $info['mime'] ?? '';
        if (!isset($this->allowedMimes[$mime])
            || (class_exists(\finfo::class) && (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== $mime)) {
            return ['ok' => false, 'error' => 'Allowed formats: JPG, PNG, or WebP only.'];
        }

        // Rename file on the server to ensure it is unique and secure
        $ext = $this->allowedMimes[$mime];
        $newFilename = 'kraf-' . bin2hex(random_bytes(8)) . '.' . $ext;
        $targetPath = $this->uploadDir . $newFilename;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ['ok' => false, 'error' => 'Failed to save the image file to the server.'];
        }

        return ['ok' => true, 'filename' => $newFilename];
    }
}
