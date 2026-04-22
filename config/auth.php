<?php
// Authentication functions
require_once __DIR__ . '/config.php';
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isStudent() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'student';
}

function requireAuth() {
    if (!isLoggedIn()) {
        header("Location: " . getAbsoluteUrl('auth/login.php'));
        exit();
    }
}

function requireAdmin() {
    if (!isLoggedIn() || !isAdmin()) {
        header("Location: " . getAbsoluteUrl('auth/login.php'));
        exit();
    }
}

function requireStudent() {
    if (!isLoggedIn() || !isStudent()) {
        header("Location: " . getAbsoluteUrl('auth/login.php'));
        exit();
    }
}

function logout() {
    session_destroy();
    header("Location: " . getAbsoluteUrl('auth/login.php'));
    exit();
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>
