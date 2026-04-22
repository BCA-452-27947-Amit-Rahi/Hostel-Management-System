<?php
// Application configuration
require_once 'config/config.php';

// Redirect to login page
header("Location: " . getAbsoluteUrl('auth/login.php'));
exit();
?>
