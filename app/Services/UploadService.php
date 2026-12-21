<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

class UploadService
{
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private const MAX_FILE_SIZE = 2 * 1024 * 1024; // 2MB

    /**
     * Validate and securely store an uploaded product image.
     *
     * @param array $file The $_FILES['image'] array
     * @return string Relative path to the stored image
     */
    public function uploadProductImage(array $file): string
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('Invalid file upload parameters.');
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                throw new RuntimeException('No file was uploaded.');
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new RuntimeException('Exceeded maximum file size limit (2MB).');
            default:
                throw new RuntimeException('An unknown error occurred during file upload.');
        }

        if ($file['size'] > self::MAX_FILE_SIZE) {
            throw new RuntimeException('Image file size must not exceed 2MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!array_key_exists($mimeType, self::ALLOWED_MIME_TYPES)) {
            throw new RuntimeException('Invalid image format. Only JPG, PNG, and WebP are allowed.');
        }

        $extension = self::ALLOWED_MIME_TYPES[$mimeType];
        $filename = 'item_' . bin2hex(random_bytes(8)) . '.' . $extension;

        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/products';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Failed to create the upload directory.');
        }

        $destination = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Failed to save the uploaded image.');
        }

        return '/uploads/products/' . $filename;
    }
}
