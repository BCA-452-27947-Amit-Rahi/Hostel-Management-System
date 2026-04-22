<?php

/**

 * Application Configuration

 * SmartHostel - Hostel Management System

 */



// Base URL Configuration

define('BASE_URL', '/HostelManagementSystem/');

define('ROOT_PATH', $_SERVER['DOCUMENT_ROOT'] . '/HostelManagementSystem/');



// Application Settings

define('APP_NAME', 'Smart Hostel');

define('APP_VERSION', '1.0.0');



// Upload Settings

define('UPLOAD_PATH', ROOT_PATH . 'uploads/students/');

define('UPLOAD_URL', BASE_URL . 'uploads/students/');

define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB



// Session Settings

ini_set('session.cookie_httponly', 1);

ini_set('session.use_only_cookies', 1);

ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS



// Error Reporting (Disable in production)

error_reporting(E_ALL);

ini_set('display_errors', 1);



/**

 * Get absolute URL for relative paths

 * @param string $path Relative path from base

 * @return string Absolute URL

 */

function getAbsoluteUrl($path) {

    return BASE_URL . ltrim($path, '/');

}

?>

