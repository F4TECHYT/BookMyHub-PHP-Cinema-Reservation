<?php
/**
 * Validation Utility Class
 * 
 * Provides reusable validation functions for form inputs
 */

class Validation {
    /**
     * Validate email address
     * 
     * @param string $email Email to validate
     * @return bool True if valid, false otherwise
     */
    public static function validateEmail($email) {
        return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Validate phone number (basic validation)
     * 
     * @param string $phone Phone number to validate
     * @return bool True if valid, false otherwise
     */
    public static function validatePhone($phone) {
        $phone = preg_replace('/[^\d+]/', '', trim($phone));
        return strlen($phone) >= 10;
    }
    
    /**
     * Validate required field
     * 
     * @param mixed $value Value to check
     * @return bool True if not empty, false otherwise
     */
    public static function required($value) {
        return !empty(trim((string)$value));
    }
    
    /**
     * Validate string length
     * 
     * @param string $value Value to check
     * @param int $min Minimum length
     * @param int $max Maximum length
     * @return bool True if within range, false otherwise
     */
    public static function length($value, $min = 0, $max = PHP_INT_MAX) {
        $len = strlen(trim((string)$value));
        return $len >= $min && $len <= $max;
    }
    
    /**
     * Validate numeric value
     * 
     * @param mixed $value Value to check
     * @param float $min Minimum value
     * @param float $max Maximum value
     * @return bool True if valid numeric and in range
     */
    public static function numeric($value, $min = null, $max = null) {
        if (!is_numeric($value)) {
            return false;
        }
        $num = (float)$value;
        if ($min !== null && $num < $min) {
            return false;
        }
        if ($max !== null && $num > $max) {
            return false;
        }
        return true;
    }
    
    /**
     * Sanitize string input
     * 
     * @param string $value Value to sanitize
     * @return string Sanitized string
     */
    public static function sanitizeString($value) {
        return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validate date format
     * 
     * @param string $date Date string
     * @param string $format Expected format (default: Y-m-d)
     * @return bool True if valid date
     */
    public static function validateDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    
    /**
     * Validate time format
     * 
     * @param string $time Time string
     * @return bool True if valid time
     */
    public static function validateTime($time) {
        return (bool)preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time);
    }
    
    /**
     * Validate file upload
     * 
     * @param array $file $_FILES array element
     * @param array $allowedTypes Allowed MIME types
     * @param int $maxSize Maximum file size in bytes
     * @return array ['valid' => bool, 'error' => string]
     */
    public static function validateFileUpload($file, $allowedTypes = null, $maxSize = null) {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'error' => 'File upload error occurred'];
        }
        
        if ($maxSize !== null && $file['size'] > $maxSize) {
            return ['valid' => false, 'error' => 'File size exceeds maximum allowed'];
        }
        
        if ($allowedTypes !== null) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mimeType, $allowedTypes)) {
                return ['valid' => false, 'error' => 'File type not allowed'];
            }
        }
        
        return ['valid' => true, 'error' => ''];
    }
}

