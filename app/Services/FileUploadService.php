<?php
namespace App\Services;

use App\Core\Database;
use App\Helpers\AuditLogger;

/**
 * File Upload Service — secure upload handler
 */
class FileUploadService {
    private int $maxSize;
    private array $allowedTypes;
    private string $uploadPath;

    public function __construct() {
        $this->maxSize      = (int)($_ENV['UPLOAD_MAX_SIZE'] ?? 10485760);
        $this->allowedTypes = explode(',', $_ENV['ALLOWED_FILE_TYPES'] ?? 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png');
        $this->uploadPath   = BASE_PATH . '/storage/uploads';
    }

    public function upload(array $file, string $folder = 'documents', ?int $userId = null): array {
        if ($file['error'] !== UPLOAD_ERR_OK) throw new \RuntimeException('File upload error: ' . $file['error']);
        if ($file['size'] > $this->maxSize) throw new \RuntimeException('File too large. Max size: ' . ($this->maxSize / 1048576) . 'MB');

        $mime   = mime_content_type($file['tmp_name']);
        $ext    = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedTypes)) throw new \RuntimeException("File type '{$ext}' not allowed");

        // Sanitize filename
        $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '', pathinfo($file['name'], PATHINFO_FILENAME));
        $filename = uniqid() . '_' . time() . '_' . $safeName . '.' . $ext;
        $dir      = $this->uploadPath . '/' . $folder;

        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $dest = $dir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) throw new \RuntimeException('Failed to save uploaded file');

        AuditLogger::log('file_upload', 'system', 'file', $filename, null, ['folder' => $folder, 'size' => $file['size']]);

        return [
            'filename'  => $filename,
            'path'      => "storage/uploads/{$folder}/{$filename}",
            'full_path' => $dest,
            'size'      => $file['size'],
            'mime'      => $mime,
            'ext'       => $ext,
        ];
    }

    public function delete(string $relativePath): bool {
        $fullPath = BASE_PATH . '/' . $relativePath;
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        return true;
    }

    public function getUrl(string $relativePath): string {
        $basePath = rtrim($_ENV['APP_URL'] ?? 'http://localhost/kindfund/public', '/');
        return $basePath . '/../' . $relativePath;
    }

    public function scan(string $filePath): bool {
        // Placeholder for antivirus hook (e.g. ClamAV via exec or API)
        // exec("clamscan --no-summary " . escapeshellarg($filePath), $output, $code);
        // return $code === 0;
        return true;
    }
}
