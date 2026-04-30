<?php
/**
 * Secure File Upload Handler
 * 
 * Provides secure file upload functionality with validation
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/Validation.php';

class FileUpload {
    private $conn;
    private $allowedTypes;
    private $maxSize;
    private $uploadDir;
    
    /**
     * Constructor
     * 
     * @param mysqli $conn Database connection
     * @param string $uploadDir Base upload directory
     * @param array $allowedTypes Allowed MIME types
     * @param int $maxSize Maximum file size in bytes
     */
    public function __construct($conn, $uploadDir = null, $allowedTypes = null, $maxSize = null) {
        $this->conn = $conn;
        $this->uploadDir = $uploadDir ?? UPLOAD_DIR;
        $this->allowedTypes = $allowedTypes ?? ALLOWED_IMAGE_TYPES;
        $this->maxSize = $maxSize ?? MAX_FILE_SIZE;
        
        // Ensure upload directory exists
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }
    
    /**
     * Validate and upload file
     * 
     * @param array $file $_FILES array element
     * @param string $prefix File name prefix (e.g., 'movie', 'auditorium')
     * @param string $subdirectory Subdirectory within uploads (optional)
     * @return array ['success' => bool, 'path' => string, 'error' => string]
     */
    public function upload($file, $prefix = 'file', $subdirectory = '') {
        // Check if file was uploaded
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return [
                'success' => false,
                'path' => null,
                'error' => $this->getUploadErrorMessage($file['error'] ?? UPLOAD_ERR_NO_FILE)
            ];
        }
        
        // Validate file using Validation class
        $validation = Validation::validateFileUpload($file, $this->allowedTypes, $this->maxSize);
        if (!$validation['valid']) {
            return [
                'success' => false,
                'path' => null,
                'error' => $validation['error']
            ];
        }
        
        // Additional security checks
        $tmpName = $file['tmp_name'];
        
        // Verify it's actually an uploaded file (prevent path traversal)
        if (!is_uploaded_file($tmpName)) {
            return [
                'success' => false,
                'path' => null,
                'error' => 'Invalid file upload'
            ];
        }
        
        // Get safe file extension
        $originalName = basename($file['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        
        if (!in_array($extension, $allowedExtensions)) {
            return [
                'success' => false,
                'path' => null,
                'error' => 'Invalid file extension'
            ];
        }
        
        // Verify MIME type matches extension
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $tmpName);
        finfo_close($finfo);
        
        $mimeExtensionMap = [
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png'],
            'image/webp' => ['webp'],
            'image/gif' => ['gif']
        ];
        
        if (!isset($mimeExtensionMap[$mimeType]) || 
            !in_array($extension, $mimeExtensionMap[$mimeType])) {
            return [
                'success' => false,
                'path' => null,
                'error' => 'File type mismatch detected'
            ];
        }
        
        // Generate safe filename
        $safeFileName = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        
        // Determine target directory
        $targetDir = $this->uploadDir;
        if ($subdirectory) {
            $targetDir .= rtrim($subdirectory, '/') . '/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
        }
        
        // Ensure directory is writable
        if (!is_writable($targetDir)) {
            return [
                'success' => false,
                'path' => null,
                'error' => 'Upload directory is not writable'
            ];
        }
        
        $targetPath = $targetDir . $safeFileName;
        
        // Move uploaded file
        if (move_uploaded_file($tmpName, $targetPath)) {
            // Return relative path from public directory
            $relativePath = $subdirectory ? 
                'uploads/' . $subdirectory . '/' . $safeFileName :
                'uploads/' . $safeFileName;
            
            return [
                'success' => true,
                'path' => $relativePath,
                'error' => null
            ];
        }
        
        return [
            'success' => false,
            'path' => null,
            'error' => 'Failed to save uploaded file'
        ];
    }
    
    /**
     * Upload multiple files
     * 
     * @param array $files $_FILES array with multiple files
     * @param string $prefix File name prefix
     * @param string $subdirectory Subdirectory within uploads
     * @return array Array of upload results
     */
    public function uploadMultiple($files, $prefix = 'file', $subdirectory = '') {
        $results = [];
        
        if (!isset($files['name']) || !is_array($files['name'])) {
            return $results;
        }
        
        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }
            
            $file = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            ];
            
            $result = $this->upload($file, $prefix . '_' . $i, $subdirectory);
            $results[] = $result;
        }
        
        return $results;
    }
    
    /**
     * Delete uploaded file
     * 
     * @param string $filePath Relative path from public directory
     * @return bool True if deleted successfully
     */
    public function delete($filePath) {
        if (empty($filePath) || strpos($filePath, '../') !== false) {
            return false; // Prevent path traversal
        }
        
        $fullPath = __DIR__ . '/../public/' . ltrim($filePath, '/');
        
        if (file_exists($fullPath) && is_file($fullPath)) {
            // Only delete files in uploads directory
            if (strpos($filePath, 'uploads/') === 0) {
                return @unlink($fullPath);
            }
        }
        
        return false;
    }
    
    /**
     * Get upload error message
     * 
     * @param int $errorCode Upload error code
     * @return string Error message
     */
    private function getUploadErrorMessage($errorCode) {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'File size exceeds maximum allowed';
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'File upload stopped by extension';
            default:
                return 'Unknown upload error';
        }
    }
}

