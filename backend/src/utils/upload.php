<?php
require_once __DIR__ . '/../config/env.php';

class Upload {
    private static $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    private static $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];

    public static function handle($file, $subfolder = '') {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new Exception('Invalid file upload');
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File upload error');
        }

        if ($file['size'] > MAX_FILE_SIZE) {
            throw new Exception('File size exceeds maximum allowed size');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!in_array($mimeType, self::$allowedTypes)) {
            throw new Exception('Invalid file type');
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::$allowedExtensions)) {
            throw new Exception('Invalid file extension');
        }

        $uploadDir = UPLOAD_DIR . ($subfolder ? '/' . $subfolder : '');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fileName = uniqid() . '_' . time() . '.' . $extension;
        $filePath = $uploadDir . '/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            throw new Exception('Failed to move uploaded file');
        }

        return [
            'file_path' => $subfolder ? $subfolder . '/' . $fileName : $fileName,
            'file_name' => $file['name'],
            'file_size' => $file['size'],
            'mime_type' => $mimeType
        ];
    }

    public static function getFilePath($relativePath) {
        return UPLOAD_DIR . '/' . $relativePath;
    }

    public static function delete($relativePath) {
        $filePath = self::getFilePath($relativePath);
        if (file_exists($filePath)) {
            return unlink($filePath);
        }
        return false;
    }
}
