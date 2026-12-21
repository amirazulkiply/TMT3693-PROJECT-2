<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;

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
            throw new DomainException('Invalid file upload parameters.');
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                throw new DomainException('No file was uploaded.');
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new DomainException('Exceeded maximum file size limit (2MB).');
            default:
                throw new DomainException('An unknown error occurred during file upload.');
        }

        if ($file['size'] > self::MAX_FILE_SIZE) {
            throw new DomainException('Image file size must not exceed 2MB.');
        }

        // Inspect the actual image, even on hosts without the optional fileinfo extension.
        $info = @getimagesize($file['tmp_name']);
        $mimeType = $info['mime'] ?? '';
        if (!isset(self::ALLOWED_MIME_TYPES[$mimeType])
            || (class_exists(\finfo::class) && (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== $mimeType)) {
            throw new DomainException('Invalid image format. Only JPG, PNG, and WebP are allowed.');
        }

        $extension = self::ALLOWED_MIME_TYPES[$mimeType];
        $filename = 'item_' . bin2hex(random_bytes(8)) . '.' . $extension;

        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/products';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new DomainException('Failed to create the upload directory.');
        }

        $destination = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new DomainException('Failed to save the uploaded image.');
        }

        return '/uploads/products/' . $filename;
    }
}
