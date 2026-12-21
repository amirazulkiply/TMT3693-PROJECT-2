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
            return ['ok' => false, 'error' => 'Ralat semasa memuat naik gambar.'];
        }
        if (($file['size'] ?? 0) > $this->maxSize) {
            return ['ok' => false, 'error' => 'Saiz gambar mesti tidak melebihi 2 MB.'];
        }

        // Semak MIME type sebenar fail (elak fail .php menyamar jadi gambar)
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset($this->allowedMimes[$mime])) {
            return ['ok' => false, 'error' => 'Format dibenarkan: JPG, PNG, atau WebP sahaja.'];
        }

        // Rename fail oleh server supaya unik & selamat
        $ext = $this->allowedMimes[$mime];
        $newFilename = 'kraf-' . bin2hex(random_bytes(8)) . '.' . $ext;
        $targetPath = $this->uploadDir . $newFilename;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan fail gambar ke pelayan.'];
        }

        return ['ok' => true, 'filename' => $newFilename];
    }
}
