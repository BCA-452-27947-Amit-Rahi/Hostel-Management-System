<?php
// Test the API directly
header('Content-Type: application/json');

try {
    // Test database connection
    $host = "localhost";
    $username = "root";
    $password = "";
    $dbname = "smart_hostel";
    
    $conn = new mysqli($host, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        echo json_encode([
            'success' => false,
            'error' => 'Database connection failed: ' . $conn->connect_error
        ]);
        exit;
    }
    
    // Test query
    $result = $conn->query("SELECT COUNT(*) as count FROM fees");
    $row = $result->fetch_assoc();
    
    // Test file creation
    $test_content = '<html><body><h1>Test Report</h1><p>Generated: ' . date('Y-m-d H:i:s') . '</p></body></html>';
    $test_file = '../../uploads/pdfs/test_' . date('Y-m-d_H-i-s') . '.html';
    
    if (file_put_contents($test_file, $test_content)) {
        echo json_encode([
            'success' => true,
            'message' => 'API working correctly',
            'fee_count' => $row['count'],
            'test_file' => $test_file,
            'uploads_dir_exists' => file_exists('../../uploads/pdfs/'),
            'current_dir' => __DIR__
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Failed to create test file',
            'uploads_dir_exists' => file_exists('../../uploads/pdfs/'),
            'current_dir' => __DIR__
        ]);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
