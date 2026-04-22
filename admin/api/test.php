<?php
// Simple test API to debug the issue
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'test_errors.log');

header('Content-Type: application/json');

try {
    // Test basic functionality
    echo json_encode([
        'success' => true,
        'message' => 'API is working',
        'timestamp' => date('Y-m-d H:i:s'),
        'test_data' => ['item1' => 'value1', 'item2' => 'value2']
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
