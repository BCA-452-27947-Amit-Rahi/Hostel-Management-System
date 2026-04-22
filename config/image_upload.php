<?php
/**
 * Secure Image Upload Helper Class
 * SmartHostel - Student Profile Photo System
 */
require_once __DIR__ . '/config.php';

class ImageUploadHelper {
    
    /**
     * Upload profile photo with security validations
     * @param array $file $_FILES array element
     * @param int $student_id Student ID for unique naming
     * @param string $upload_dir Upload directory path
     * @return array Result array with success/error status and filename
     */
    public static function uploadProfilePhoto($file, $student_id, $upload_dir = null) {
        if ($upload_dir === null) {
            $upload_dir = '../uploads/students/';
        }
        
        $result = [
            'success' => false,
            'filename' => 'default.svg',
            'error' => ''
        ];
        
        // Check if file was uploaded
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $result['error'] = self::getUploadErrorMessage($file['error']);
            return $result;
        }
        
        // Validate file type using MIME type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detected_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($detected_type, $allowed_types)) {
            $result['error'] = "Only JPG, JPEG, and PNG files are allowed";
            return $result;
        }
        
        // Validate file size
        if ($file['size'] > MAX_FILE_SIZE) {
            $result['error'] = "File size must be less than " . round(MAX_FILE_SIZE / 1024 / 1024, 1) . "MB";
            return $result;
        }
        
        // Additional security: check file extension matches MIME type
        $allowed_extensions = ['jpg', 'jpeg', 'png'];
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_extensions)) {
            $result['error'] = "Invalid file extension";
            return $result;
        }
        
        // Create upload directory if not exists
        if (!file_exists($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                $result['error'] = "Failed to create upload directory";
                return $result;
            }
        }
        
        // Generate unique filename
        $new_filename = 'student_' . $student_id . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        // Move uploaded file with error checking
        if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
            $result['error'] = "Failed to upload file";
            return $result;
        }
        
        // Verify the uploaded file is actually an image
        if (!getimagesize($upload_path)) {
            unlink($upload_path); // Remove invalid file
            $result['error'] = "Uploaded file is not a valid image";
            return $result;
        }
        
        $result['success'] = true;
        $result['filename'] = $new_filename;
        return $result;
    }
    
    /**
     * Delete old profile photo (except default)
     * @param string $filename Filename to delete
     * @param string $upload_dir Upload directory path
     * @return bool Success status
     */
    public static function deleteOldPhoto($filename, $upload_dir = '../uploads/students/') {
        if (!empty($filename) && $filename !== 'default.png') {
            $old_photo_path = $upload_dir . $filename;
            if (file_exists($old_photo_path)) {
                return unlink($old_photo_path);
            }
        }
        return true;
    }
    
    /**
     * Get human-readable upload error message
     * @param int $error_code PHP upload error code
     * @return string Error message
     */
    private static function getUploadErrorMessage($error_code) {
        switch ($error_code) {
            case UPLOAD_ERR_INI_SIZE:
                return "The uploaded file exceeds the upload_max_filesize directive in php.ini";
            case UPLOAD_ERR_FORM_SIZE:
                return "The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form";
            case UPLOAD_ERR_PARTIAL:
                return "The uploaded file was only partially uploaded";
            case UPLOAD_ERR_NO_FILE:
                return "No file was uploaded";
            case UPLOAD_ERR_NO_TMP_DIR:
                return "Missing a temporary folder";
            case UPLOAD_ERR_CANT_WRITE:
                return "Failed to write file to disk";
            case UPLOAD_ERR_EXTENSION:
                return "A PHP extension stopped the file upload";
            default:
                return "Unknown upload error";
        }
    }
    
    /**
     * Validate image dimensions (optional)
     * @param string $file_path Path to image file
     * @param int $max_width Maximum allowed width
     * @param int $max_height Maximum allowed height
     * @return bool True if dimensions are valid
     */
    public static function validateImageDimensions($file_path, $max_width = 2000, $max_height = 2000) {
        $image_info = getimagesize($file_path);
        if ($image_info === false) {
            return false;
        }
        
        list($width, $height) = $image_info;
        return $width <= $max_width && $height <= $max_height;
    }
}
?>
